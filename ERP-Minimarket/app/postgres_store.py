"""PostgreSQL adapter and one-time SQLite fixture importer for Supabase Postgres."""
from __future__ import annotations

import re
import sqlite3
from contextlib import contextmanager
from pathlib import Path

import psycopg

MIGRATION_VERSION = 1
MIGRATION_TABLE = "rantau_app_migrations"
LAST_ID_TABLES = {
    "account_journal_entries", "sales_quotations", "sales_orders",
    "purchase_orders", "erp_receipts", "pos_orders", "pos_sessions",
    "return_documents",
}


class Row(dict):
    """A small row object compatible with sqlite3.Row string and index access."""
    def __init__(self, columns, values):
        super().__init__(zip(columns, values))
        self._values = tuple(values)

    def __getitem__(self, key):
        if isinstance(key, int):
            return self._values[key]
        return super().__getitem__(key)


class Cursor:
    def __init__(self, cursor, lastrowid=None):
        self._cursor = cursor
        self.lastrowid = lastrowid
        self.rowcount = cursor.rowcount
        self._columns = [column.name for column in cursor.description] if cursor.description else []

    def fetchone(self):
        values = self._cursor.fetchone()
        return Row(self._columns, values) if values is not None else None

    def fetchall(self):
        return [Row(self._columns, values) for values in self._cursor.fetchall()]


class Connection:
    def __init__(self, raw):
        self.raw = raw

    @staticmethod
    def _sql(sql):
        sql = re.sub(r"date\('now','\+(\d+) days'\)", r"((CURRENT_DATE + INTERVAL '\1 days')::date)::text", sql, flags=re.I)
        sql = re.sub(r"date\('now'\)", "CURRENT_DATE::text", sql, flags=re.I)
        return sql.replace("?", "%s")

    def execute(self, sql, params=()):
        sql = self._sql(sql)
        insert = re.match(r"\s*INSERT\s+INTO\s+([\w\"]+)", sql, flags=re.I)
        wants_id = bool(insert and insert.group(1).strip('"').lower() in LAST_ID_TABLES)
        cursor = self.raw.cursor()
        if wants_id and not re.search(r"\bRETURNING\b", sql, flags=re.I):
            sql = sql.rstrip().rstrip(";") + " RETURNING id"
        cursor.execute(sql, params)
        lastrowid = None
        if wants_id and cursor.description:
            row = cursor.fetchone()
            if row:
                lastrowid = row[0]
        return Cursor(cursor, lastrowid)

    def commit(self):
        self.raw.commit()

    def rollback(self):
        self.raw.rollback()


def _quote(name):
    return '"' + name.replace('"', '""') + '"'


def _connect(database_url):
    # Supabase shared transaction poolers do not support prepared statements.
    # Vercel Functions are short-lived and require encrypted database traffic.
    return psycopg.connect(database_url, prepare_threshold=None, sslmode="require")


def _pg_ddl(sql):
    sql = re.sub(r"INTEGER\s+(?:NOT\s+NULL\s+)?PRIMARY\s+KEY(?:\s+AUTOINCREMENT)?", "BIGSERIAL PRIMARY KEY", sql, flags=re.I)
    sql = re.sub(r"\bINTEGER\b", "BIGINT", sql, flags=re.I)
    sql = re.sub(r"\bREAL\b", "DOUBLE PRECISION", sql, flags=re.I)
    sql = re.sub(r"\bBLOB\b", "BYTEA", sql, flags=re.I)
    sql = re.sub(r"datetime\('now'\)", "CURRENT_TIMESTAMP::text", sql, flags=re.I)
    sql = re.sub(r"date\('now'\)", "CURRENT_DATE::text", sql, flags=re.I)
    sql = re.sub(r"(\bTEXT\s+(?:NOT\s+NULL\s+)?DEFAULT\s+)CURRENT_TIMESTAMP\b", r"\1(CURRENT_TIMESTAMP::text)", sql, flags=re.I)
    sql = re.sub(r"\s+COLLATE\s+NOCASE\b", "", sql, flags=re.I)
    sql = re.sub(r"\s+WITHOUT\s+ROWID\b", "", sql, flags=re.I)
    sql = re.sub(r"\s+STRICT\s*$", "", sql, flags=re.I)
    sql = re.sub(r"CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)", "CREATE TABLE IF NOT EXISTS ", sql, count=1, flags=re.I)
    return sql


def _sqlite_tables(sqlite_path):
    source = sqlite3.connect(f"file:{Path(sqlite_path).resolve().as_posix()}?mode=ro", uri=True)
    source.row_factory = sqlite3.Row
    try:
        items = source.execute(
            "SELECT name,sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL ORDER BY rowid"
        ).fetchall()
        return source, [(row["name"], row["sql"]) for row in items]
    except Exception:
        source.close()
        raise


def _ordered_tables(tables):
    names = {name for name, _ in tables}
    definitions = dict(tables)
    dependencies = {}
    for name, ddl in tables:
        found = set(re.findall(r"\bREFERENCES\s+[\"`]?([A-Za-z_][A-Za-z_0-9]*)", ddl, flags=re.I))
        dependencies[name] = (found & names) - {name}
    ordered = []
    pending = set(names)
    while pending:
        ready = sorted(name for name in pending if not (dependencies[name] & pending))
        if not ready:
            # Keep the original table order for any cyclic references.
            ready = [name for name, _ in tables if name in pending]
        ordered.extend(ready)
        pending.difference_update(ready)
    return [(name, definitions[name]) for name in ordered]


def _seed_from_sqlite(pg, sqlite_path, truncate=False):
    source, tables = _sqlite_tables(sqlite_path)
    tables = _ordered_tables(tables)
    try:
        if truncate:
            names = {name for name, _ in tables}
            names.update({"inventory_transfers", "action_requests"})
            identifiers = ", ".join(_quote(name) for name in sorted(names))
            if identifiers:
                pg.execute(f"TRUNCATE TABLE {identifiers} RESTART IDENTITY CASCADE")
        else:
            for _, ddl in tables:
                pg.execute(_pg_ddl(ddl))
            # These two operational tables are added by the Python application
            # at local startup, and may not exist in an older bundled fixture.
            pg.execute("""CREATE TABLE IF NOT EXISTS inventory_transfers (
                id BIGSERIAL PRIMARY KEY, transfer_number TEXT NOT NULL UNIQUE,
                product_id BIGINT NOT NULL REFERENCES products(id),
                from_location_id BIGINT NOT NULL REFERENCES locations(id),
                to_location_id BIGINT NOT NULL REFERENCES locations(id),
                quantity BIGINT NOT NULL CHECK(quantity > 0), status TEXT NOT NULL DEFAULT 'done',
                created_by BIGINT REFERENCES users(id), created_at TEXT NOT NULL DEFAULT (CURRENT_TIMESTAMP::text))""")
            pg.execute("""CREATE TABLE IF NOT EXISTS action_requests (
                request_key TEXT PRIMARY KEY, actor_username TEXT NOT NULL, action_name TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending', destination TEXT, message TEXT,
                created_at TEXT NOT NULL DEFAULT (CURRENT_TIMESTAMP::text))""")
        for name, _ in tables:
            columns = [row["name"] for row in source.execute(f"PRAGMA table_info({_quote(name)})").fetchall()]
            if not columns:
                continue
            rows = source.execute(f"SELECT * FROM {_quote(name)}").fetchall()
            if rows:
                colsql = ", ".join(_quote(column) for column in columns)
                valuesql = ", ".join(["%s"] * len(columns))
                insert = f"INSERT INTO {_quote(name)} ({colsql}) VALUES ({valuesql})"
                with pg.cursor() as cursor:
                    cursor.executemany(insert, [tuple(row) for row in rows])
        indexes = source.execute(
            "SELECT sql FROM sqlite_master WHERE type='index' AND sql IS NOT NULL ORDER BY name"
        ).fetchall()
        for row in indexes:
            index_sql = _pg_ddl(row["sql"])
            index_sql = re.sub(r"CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS", "CREATE INDEX IF NOT EXISTS", index_sql, count=1, flags=re.I)
            index_sql = re.sub(r"CREATE\s+UNIQUE\s+INDEX\s+IF\s+NOT\s+EXISTS", "CREATE UNIQUE INDEX IF NOT EXISTS", index_sql, count=1, flags=re.I)
            pg.execute(index_sql)
        for name, _ in tables:
            if source.execute(f"PRAGMA table_info({_quote(name)})").fetchone() and any(
                row["name"] == "id" and row["pk"] for row in source.execute(f"PRAGMA table_info({_quote(name)})").fetchall()
            ):
                pg.execute(
                    "SELECT setval(pg_get_serial_sequence(%s, 'id'), GREATEST(COALESCE((SELECT MAX(id) FROM "
                    + _quote(name) + "), 1), 1), COALESCE((SELECT MAX(id) FROM " + _quote(name) + "), 0) > 0)",
                    (name,),
                )
    finally:
        source.close()


def ensure_postgres_schema(database_url, sqlite_path):
    with _connect(database_url) as pg:
        pg.execute("SELECT pg_advisory_xact_lock(718240611)")
        pg.execute(f"CREATE TABLE IF NOT EXISTS {_quote(MIGRATION_TABLE)} (version INTEGER PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP)")
        applied = pg.execute(f"SELECT 1 FROM {_quote(MIGRATION_TABLE)} WHERE version=%s", (MIGRATION_VERSION,)).fetchone()
        if not applied:
            _seed_from_sqlite(pg, sqlite_path)
            pg.execute(f"INSERT INTO {_quote(MIGRATION_TABLE)} (version) VALUES (%s)", (MIGRATION_VERSION,))


def reset_postgres(database_url, baseline_path):
    with _connect(database_url) as pg:
        pg.execute("SELECT pg_advisory_xact_lock(718240611)")
        _seed_from_sqlite(pg, baseline_path, truncate=True)


@contextmanager
def connect(database_url, sqlite_path):
    ensure_postgres_schema(database_url, sqlite_path)
    raw = _connect(database_url)
    try:
        yield Connection(raw)
        raw.commit()
    except Exception:
        raw.rollback()
        raise
    finally:
        raw.close()
