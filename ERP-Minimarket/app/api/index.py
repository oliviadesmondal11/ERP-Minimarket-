"""Vercel entry point for the persistent Supabase-backed ERP application."""
from __future__ import annotations

import base64
import hashlib
import hmac
import os
import time
from http.cookies import SimpleCookie
from urllib.parse import parse_qs, urlencode, urlsplit

from app import (
    Handler as BaseHandler,
    db,
    one,
    HOME,
    DEMO_LOGIN_ENABLED,
    verify_password,
    audit,
    COOKIE_SECURE,
)

DATABASE_URL = os.environ.get("DATABASE_URL", "")
SESSION_SECRET = os.environ.get("SESSION_SECRET", DATABASE_URL).encode("utf-8")


def _signature(username: str, expires: int) -> str:
    payload = f"{username}|{expires}".encode("utf-8")
    return hmac.new(SESSION_SECRET, payload, hashlib.sha256).hexdigest()


class handler(BaseHandler):
    """Stateless session cookies let logins survive separate function instances."""

    def _restore_route(self):
        parsed = urlsplit(self.path)
        params = parse_qs(parsed.query, keep_blank_values=True)
        route = params.pop("__route", [parsed.path])[0] or "/"
        query = {key: vals[-1] for key, vals in params.items()}
        self.path = route + ("?" + urlencode(query) if query else "")
        return route

    def current_user(self):
        cookie = SimpleCookie()
        cookie.load(self.headers.get("Cookie", ""))
        token = cookie.get("rm_session")
        if not token or not SESSION_SECRET:
            return None, None
        try:
            raw = base64.urlsafe_b64decode(token.value + "=" * (-len(token.value) % 4)).decode("utf-8")
            username, expires_text, signature = raw.rsplit("|", 2)
            expires = int(expires_text)
        except Exception:
            return None, None
        if expires < int(time.time()) or not hmac.compare_digest(signature, _signature(username, expires)):
            return None, None
        with db() as conn:
            row = conn.execute(
                "SELECT u.id,u.username,u.full_name,u.is_active,r.code role_code,r.name role_name "
                "FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=?",
                (username,),
            ).fetchone()
        return (dict(row), token.value) if row and row["is_active"] else (None, None)

    def do_GET(self):
        self._restore_route()
        return super().do_GET()

    def do_POST(self):
        route = self._restore_route()
        if route != "/login":
            return super().do_POST()

        length = int(self.headers.get("Content-Length", "0") or 0)
        values = parse_qs(self.rfile.read(length).decode("utf-8"), keep_blank_values=True)
        username = one(values, "username").strip()
        password = one(values, "password")
        with db() as conn:
            row = conn.execute(
                "SELECT u.username,u.password_hash,u.is_active,r.code role_code "
                "FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=?",
                (username,),
            ).fetchone()
            valid = bool(row and row["is_active"])
            if valid and not DEMO_LOGIN_ENABLED:
                valid = verify_password(username, row["password_hash"], password)
            audit(
                conn,
                {"username": username or "unknown"},
                "LOGIN" if valid else "LOGIN_FAILED",
                "users",
                username or "unknown",
                "Login berhasil." if valid else "Username atau kata sandi tidak sesuai.",
            )
        if not valid:
            self.redirect("/login?error=Username+atau+kata+sandi+tidak+sesuai.")
            return

        expires = int(time.time()) + 8 * 60 * 60
        payload = f"{username}|{expires}|{_signature(username, expires)}".encode("utf-8")
        token = base64.urlsafe_b64encode(payload).decode("ascii").rstrip("=")
        self.send_response(303)
        self.send_header("Location", "/" + HOME[row["role_code"]])
        cookie = f"rm_session={token}; HttpOnly; SameSite=Lax; Path=/; Max-Age=28800"
        if COOKIE_SECURE or os.environ.get("VERCEL"):
            cookie += "; Secure"
        self.send_header("Set-Cookie", cookie)
        self.end_headers()
