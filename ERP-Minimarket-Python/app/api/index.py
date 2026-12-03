"""Vercel entry point for the read-only ERP demo."""
from __future__ import annotations

import base64
import hashlib
import hmac
import os
import re
from urllib.parse import parse_qs, urlencode, urlsplit

from app import Handler as BaseHandler, db, one, HOME, ACTIONS, COOKIE_SECURE

DEMO_SECRET = os.environ.get("VERCEL_DEMO_SECRET", "public-demo-session-key-change-me").encode()
READ_ONLY_NOTICE = (
    '<div style="background:#fff7ed;border-bottom:1px solid #fed7aa;color:#9a3412;'
    'padding:9px 16px;text-align:center;font:600 12px Arial,sans-serif">'
    'MODE DEMO — data contoh; perubahan tidak disimpan dan tidak dibagikan ke pengguna lain.'
    '</div>'
)


def _sign(username: str) -> str:
    return hmac.new(DEMO_SECRET, username.encode(), hashlib.sha256).hexdigest()


class handler(BaseHandler):
    """Vercel's Python runtime calls this request handler for each invocation."""

    def _restore_route(self) -> tuple[str, dict[str, str]]:
        parsed = urlsplit(self.path)
        params = parse_qs(parsed.query, keep_blank_values=True)
        route = params.pop("__route", [parsed.path])[0] or "/"
        query = {key: vals[-1] for key, vals in params.items()}
        self.path = route + ("?" + urlencode(query) if query else "")
        return route, query

    def send_html(self, body, status=200, cookie=None):
        body = re.sub(r"(<body\b[^>]*>)", r"\1" + READ_ONLY_NOTICE, body, count=1, flags=re.I)
        return super().send_html(body, status=status, cookie=cookie)

    def current_user(self):
        cookie = self.headers.get("Cookie", "")
        from http.cookies import SimpleCookie
        parsed = SimpleCookie()
        parsed.load(cookie)
        morsel = parsed.get("rm_demo")
        if not morsel:
            return None, None
        try:
            raw = base64.urlsafe_b64decode(morsel.value + "=" * (-len(morsel.value) % 4)).decode()
            username, signature = raw.rsplit(":", 1)
        except Exception:
            return None, None
        if not hmac.compare_digest(signature, _sign(username)):
            return None, None
        with db() as conn:
            row = conn.execute(
                "SELECT u.id,u.username,u.full_name,u.is_active,r.code role_code,r.name role_name "
                "FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=?",
                (username,),
            ).fetchone()
        return (dict(row), username) if row and row["is_active"] else (None, None)

    def access(self, user, resource):
        # This hosted demo is read-only, so denied access attempts are shown but not persisted.
        self.redirect("/" + HOME[user["role_code"]] + "?error=Akses+ditolak+untuk+role+ini.")

    def do_GET(self):
        self._restore_route()
        return super().do_GET()

    def do_POST(self):
        route, _ = self._restore_route()
        length = int(self.headers.get("Content-Length", "0") or 0)
        from urllib.parse import parse_qs as parse_form
        values = parse_form(self.rfile.read(length).decode("utf-8"), keep_blank_values=True)

        if route == "/login":
            username = one(values, "username").strip()
            with db() as conn:
                user = conn.execute(
                    "SELECT u.username,u.is_active,r.code role_code FROM users u "
                    "JOIN roles r ON r.id=u.role_id WHERE u.username=?",
                    (username,),
                ).fetchone()
            if not user or not user["is_active"]:
                self.redirect("/login?error=Akun+demo+tidak+ditemukan.")
                return
            encoded = base64.urlsafe_b64encode(
                f"{username}:{_sign(username)}".encode()
            ).decode().rstrip("=")
            self.send_response(303)
            self.send_header("Location", "/" + HOME[user["role_code"]])
            self.send_header(
                "Set-Cookie",
                f"rm_demo={encoded}; HttpOnly; SameSite=Lax; Path=/; Max-Age=28800"
                + ("; Secure" if COOKIE_SECURE or os.environ.get("VERCEL") else ""),
            )
            self.end_headers()
            return

        user, _ = self.current_user()
        if not user:
            self.redirect("/login")
            return
        action = one(values, "action")
        if action == "logout":
            self.send_response(303)
            self.send_header("Location", "/login?success=Berhasil+keluar.")
            self.send_header("Set-Cookie", "rm_demo=; Max-Age=0; Path=/; HttpOnly; SameSite=Lax")
            self.end_headers()
            return
        if user["role_code"] not in ACTIONS.get(action, set()):
            page = HOME[user["role_code"]]
            message = "Aksi+ditolak+untuk+role+ini."
        else:
            targets = {
                "create_lead": "crm", "convert_lead": "crm", "create_quotation": "sales",
                "confirm_quotation": "sales", "validate_delivery": "delivery", "create_po": "purchase",
                "confirm_po": "purchase", "validate_receipt": "receipt", "create_customer_invoice": "accounting",
                "create_vendor_bill": "accounting", "register_payment": "accounting", "open_pos_session": "pos",
                "pos_checkout": "pos", "close_pos_session": "pos_close", "approve_pos_close": "pos_close",
                "process_pos_refund": "returns", "process_b2b_return": "returns", "reset_baseline": "dashboard",
                "change_password": "password", "create_stock_transfer": "stock",
            }
            page = targets.get(action, HOME[user["role_code"]])
            message = "Mode+demo%3A+transaksi+tidak+disimpan."
        self.redirect("/" + page + "?error=" + message)

