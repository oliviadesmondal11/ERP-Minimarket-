"""Local ERP website for RantauMart. Uses Python standard library and SQLite."""
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from contextlib import contextmanager
from http.cookies import SimpleCookie
from pathlib import Path
from urllib.parse import parse_qs, urlencode, urlsplit
from decimal import Decimal, ROUND_HALF_UP
from datetime import date
import hashlib, html, json, os, secrets, shutil, sqlite3, threading, traceback, webbrowser

ROOT = Path(__file__).resolve().parent
DB = Path(os.environ.get("DATABASE_PATH", ROOT / "database" / "rantaumart.db"))
BASELINE = Path(os.environ.get("BASELINE_PATH", ROOT / "database" / "baseline.db"))
HOST, PORT = os.environ.get("HOST", "127.0.0.1"), int(os.environ.get("PORT", "8020"))
FORCE_PASSWORD_ROTATION = os.environ.get("FORCE_PASSWORD_ROTATION", "").lower() in {"1", "true", "yes"}
COOKIE_SECURE = os.environ.get("COOKIE_SECURE", "").lower() in {"1", "true", "yes"}
DEMO_LOGIN_ENABLED = os.environ.get("DEMO_LOGIN_ENABLED", "true").lower() in {"1", "true", "yes"}
SESSIONS, LOCK = {}, threading.Lock()
HOME = {"sales":"crm", "warehouse":"delivery", "procurement":"purchase", "finance":"accounting", "cashier":"pos", "owner":"dashboard"}
# Two seeded accounts were stored as PHP bcrypt hashes. The demo accounts in
# this database all use the documented password below.
LEGACY_DEMO_HASH_USERS = {"sales.putri", "owner.budi"}
PAGES = {
    "dashboard":{"finance","owner"}, "crm":{"sales","owner"}, "sales":{"sales","owner"},
    "delivery":{"sales","warehouse","finance","owner"}, "purchase":{"procurement","owner"},
    "receipt":{"warehouse","procurement","finance","owner"}, "accounting":{"finance","owner"}, "ledger":{"finance","owner"},
    "pos":{"cashier","owner"}, "pos_close":{"cashier","finance","owner"},
    "pos_history":{"cashier","finance","owner"}, "returns":{"cashier","warehouse","finance","owner"},
    "stock":{"warehouse","finance","owner"}, "products":{"sales","warehouse","procurement","owner"},
    "contacts":{"sales","procurement","finance","owner"}, "audit":{"finance","owner"},
    "password":{"sales","warehouse","procurement","finance","cashier","owner"}}
ACTIONS = {
    "logout":{"sales","warehouse","procurement","finance","cashier","owner"}, "reset_baseline":{"owner"},
    "create_lead":{"sales","owner"}, "convert_lead":{"sales","owner"}, "create_quotation":{"sales","owner"}, "confirm_quotation":{"sales","owner"},
    "validate_delivery":{"warehouse","owner"}, "create_po":{"procurement","owner"}, "confirm_po":{"procurement","owner"},
    "validate_receipt":{"warehouse","procurement","owner"}, "create_customer_invoice":{"finance","owner"}, "create_vendor_bill":{"finance","owner"},
    "register_payment":{"finance","owner"}, "open_pos_session":{"cashier","owner"}, "pos_checkout":{"cashier","owner"},
    "close_pos_session":{"cashier","finance","owner"}, "approve_pos_close":{"finance","owner"},
    "process_pos_refund":{"cashier","finance","owner"}, "process_b2b_return":{"warehouse","finance","owner"},
    "create_stock_transfer":{"warehouse","owner"},
    "change_password":{"sales","warehouse","procurement","finance","cashier","owner"}}
NAV = [("crm","CRM",{"sales","owner"}),("sales","Penjualan",{"sales","owner"}),
       ("delivery","Pengiriman",{"sales","warehouse","finance","owner"}),("purchase","Pembelian",{"procurement","owner"}),
       ("receipt","Penerimaan",{"warehouse","procurement","finance","owner"}),("stock","Persediaan",{"warehouse","finance","owner"}),
       ("accounting","Keuangan",{"finance","owner"}),("pos","Kasir",{"cashier","owner"}),
       ("pos_close","Tutup Kasir",{"cashier","finance","owner"}),("pos_history","Riwayat Struk",{"cashier","finance","owner"}),
       ("returns","Retur",{"cashier","warehouse","finance","owner"}),("products","Produk",{"sales","warehouse","procurement","owner"}),
        ("contacts","Kontak",{"sales","procurement","finance","owner"}),("dashboard","Ringkasan",{"finance","owner"}),
        ("ledger","Jurnal",{"finance","owner"}),("audit","Aktivitas",{"finance","owner"})]

APP_ICON_PATHS = {
    "crm":'<circle cx="9" cy="8" r="3"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><path d="M16 8.5a3 3 0 0 1 0 5.8"/><path d="M17 16a5 5 0 0 1 3.5 4"/>',
    "sales":'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
    "delivery":'<path d="M3 7h11v10H3z"/><path d="M14 10h4l3 3v4h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="18" cy="18" r="1.6"/>',
    "purchase":'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M8 9h8M8 13h8M8 17h4"/>',
    "receipt":'<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.7 7.5 4.2 7.5-4.2M12 12v9"/>',
    "stock":'<path d="m3 10 9-6 9 6v10H3V10Z"/><path d="M7 20v-6h4v6M14 13h4M14 17h4"/>',
    "accounting":'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M14 11h2M8 15h2M14 15h2M8 18h2M14 18h2"/>',
    "ledger":'<path d="M5 4h14v16H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/><path d="M7 4v16M11 8h5M11 12h5M11 16h4"/>',
    "pos":'<path d="M4 10h16v10H4zM7 10V6h10v4"/><path d="M8 14h3M8 17h3M15 14h2M15 17h2"/><path d="M8 3h8"/>',
    "pos_close":'<path d="M3 9h18v11H3zM6 9V5h12v4"/><path d="M7 13h10M8 17h4"/><path d="m15 16 1.5 1.5L20 14"/>',
    "pos_history":'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h4"/><circle cx="15.5" cy="15.5" r="3.5"/><path d="M15.5 13.5v2l1.5 1"/>',
    "returns":'<path d="M9 7 5 11l4 4"/><path d="M5 11h9a5 5 0 0 1 0 10h-2"/><path d="m15 3 4 4-4 4"/><path d="M19 7h-3a4 4 0 0 0-4 4"/>',
    "products":'<path d="M3 7V4h6l11 11-5 5L3 9V7Z"/><circle cx="7.5" cy="7.5" r="1.2"/><path d="M11 9v3M14 12v3M17 15v3"/>',
    "contacts":'<circle cx="9" cy="8" r="3"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16 15a5 5 0 0 1 4.5 5"/>',
    "dashboard":'<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/>',
    "audit":'<path d="M12 3 20 6v5c0 5-3.3 8.3-8 10-4.7-1.7-8-5-8-10V6l8-3Z"/><path d="m8.5 12 2.3 2.3 4.8-5"/>'}
APP_ICON_COLORS = {
    "crm":("#f3e8ff","#7e22ce"),"sales":("#f3e8ff","#714b67"),"delivery":("#dbeafe","#2563eb"),
    "purchase":("#fef3c7","#b45309"),"receipt":("#e0f2fe","#0369a1"),"stock":("#dbeafe","#1d4ed8"),
    "accounting":("#dcfce7","#047857"),"ledger":("#dcfce7","#047857"),"pos":("#d1fae5","#047857"),
    "pos_close":("#d1fae5","#047857"),"pos_history":("#dbeafe","#1d4ed8"),"returns":("#fee2e2","#be123c"),
    "products":("#e0e7ff","#4338ca"),"contacts":("#f3e8ff","#7e22ce"),"dashboard":("#e2e8f0","#334155"),
    "audit":("#e0e7ff","#4338ca")}

def module_icon(name):
    paths=APP_ICON_PATHS.get(name,APP_ICON_PATHS["dashboard"])
    return f'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{paths}</svg>'

class RuleError(Exception): pass

@contextmanager
def db():
    database_url=os.environ.get("DATABASE_URL")
    if database_url:
        from postgres_store import connect as connect_postgres
        with connect_postgres(database_url, DB) as c:
            yield c
        return
    if os.environ.get("VERCEL"):
        raise RuntimeError("DATABASE_URL database belum tersedia. Hubungkan Supabase ke project Vercel.")
    c=sqlite3.connect(DB,timeout=8); c.row_factory=sqlite3.Row
    c.execute("PRAGMA foreign_keys=ON"); c.execute("PRAGMA busy_timeout=8000")
    try:
        yield c
        if not read_only:c.commit()
    except Exception:
        if not read_only:c.rollback()
        raise
    finally: c.close()

def ensure_runtime_schema(path):
    c=sqlite3.connect(path,timeout=8)
    try:
        c.execute("PRAGMA foreign_keys=ON")
        c.execute("""CREATE TABLE IF NOT EXISTS inventory_transfers(
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transfer_number TEXT NOT NULL UNIQUE,
            product_id INTEGER NOT NULL REFERENCES products(id),
            from_location_id INTEGER NOT NULL REFERENCES locations(id),
            to_location_id INTEGER NOT NULL REFERENCES locations(id),
            quantity INTEGER NOT NULL CHECK(quantity > 0),
            status TEXT NOT NULL DEFAULT 'done',
            created_by INTEGER REFERENCES users(id),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )""")
        c.execute("""CREATE TABLE IF NOT EXISTS action_requests(
            request_key TEXT PRIMARY KEY,
            actor_username TEXT NOT NULL,
            action_name TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'pending',
            destination TEXT,
            message TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )""")
        c.commit()
    finally:c.close()

def e(v): return html.escape("" if v is None else str(v),quote=True)
def business_year(): return date.today().year
def money(v): return "Rp "+f"{int(v or 0):,}".replace(",",".")
def round_idr(value): return int(Decimal(str(value)).quantize(Decimal("1"),rounding=ROUND_HALF_UP))
def hash_password(password):
    salt=secrets.token_hex(16); rounds=310000
    digest=hashlib.pbkdf2_hmac("sha256",password.encode("utf-8"),bytes.fromhex(salt),rounds).hex()
    return f"pbkdf2_sha256${rounds}${salt}${digest}"
def verify_password(username,stored,password):
    stored=str(stored or "")
    if stored.startswith("pbkdf2_sha256$"):
        try:
            _,rounds,salt,digest=stored.split("$",3)
            actual=hashlib.pbkdf2_hmac("sha256",password.encode("utf-8"),bytes.fromhex(salt),int(rounds)).hex()
            return secrets.compare_digest(actual,digest)
        except (ValueError,TypeError): return False
    if secrets.compare_digest(stored,password): return True
    return username in LEGACY_DEMO_HASH_USERS and stored.startswith("$2") and secrets.compare_digest(password,"password123")
def n(v,label="jumlah",minimum=None):
    try: out=int(v)
    except (TypeError,ValueError): raise RuleError(f"{label.capitalize()} harus berupa angka bulat.")
    if minimum is not None and out<minimum: raise RuleError(f"{label.capitalize()} minimal {minimum}.")
    return out
def one(f,k,default=""):
    vals=f.get(k,[default]); return vals[-1] if vals else default
def form(action,fields,button,klass=""):
    return f'<form method="post" action="/action" class="{klass}"><input type="hidden" name="action" value="{e(action)}"><input type="hidden" name="request_key" value="{secrets.token_urlsafe(24)}">{fields}<button>{e(button)}</button></form>'
def audit(c,u,action,entity,ref,detail,old=None):
    c.execute("INSERT INTO audit_logs(actor_username,action,entity_name,entity_id,old_values,new_values) VALUES(?,?,?,?,?,?)",(u["username"] if u else "system",action,entity,str(ref),old,detail))
def journal(c,ref,memo,items):
    debit_total=sum(int(x[2]) for x in items); credit_total=sum(int(x[3]) for x in items)
    if debit_total!=credit_total:raise RuleError(f"Jurnal {ref} tidak seimbang; perubahan dibatalkan.")
    seq=int(c.execute("SELECT COALESCE(MAX(id),0)+1 FROM account_journal_entries").fetchone()[0]); no=f"JRNL/{business_year()}/{seq:05d}"
    cur=c.execute("INSERT INTO account_journal_entries(entry_number,entry_date,ref_doc,memo,is_posted) VALUES(?,date('now'),?,?,1)",(no,ref,memo))
    for account,partner,debit,credit in items:
        c.execute("INSERT INTO account_journal_items(entry_id,account_id,partner_id,debit,credit) VALUES(?,?,?,?,?)",(cur.lastrowid,account,partner,int(debit),int(credit)))
    return no
def opts(rows,key,label): return "".join(f'<option value="{e(r[key])}">{e(label(r))}</option>' for r in rows)
def table(headers,rows,klass=""):
    empty=f'<tr><td colspan="{len(headers)}" class="empty">Belum ada data.</td></tr>' if not rows else ''
    return f'<div class="scroll"><table class="{e(klass)}"><thead><tr>'+''.join(f'<th>{e(h)}</th>' for h in headers)+'</tr></thead><tbody>'+empty+''.join('<tr>'+''.join(f'<td>{x}</td>' for x in row)+'</tr>' for row in rows)+'</tbody></table></div>'
def badge(s):
    value=str(s or "-")
    cls="green" if value in {"done","paid","closed","posted","aktif"} else "amber" if value in {"rfq","confirmed","opened","pending_approval","partially_received","delivered_partial","draft","lead","opportunity","quotation"} else ""
    labels={"done":"Selesai","paid":"Lunas","closed":"Ditutup","posted":"Dibukukan","aktif":"Aktif","rfq":"Permintaan Harga","confirmed":"Dikonfirmasi","opened":"Aktif","pending_approval":"Menunggu Persetujuan","partially_received":"Diterima Sebagian","delivered_partial":"Dikirim Sebagian","draft":"Draf","lead":"Prospek","opportunity":"Peluang","quotation":"Penawaran"}
    return f'<span class="badge {cls}">{e(labels.get(value,value.replace("_"," ").capitalize()))}</span>'
def panel(title,body,hint=""):
    note=f'<p class="note">{e(hint)}</p>' if hint else ''
    return f'<section class="panel"><div class="panel-heading"><h2>{e(title)}</h2>{note}</div><div class="panel-body">{body}</div></section>'
def page_start(title):
    css=r'''@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
:root{--purple:#714B67;--dark-purple:#593B52;--teal:#017E84;--ink:#1e293b;--muted:#64748b;--line:#e2e8f0;--bg:#f1f5f9;--amber:#fbbf24}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px 'Plus Jakarta Sans',Arial,sans-serif;min-height:100vh;display:flex;flex-direction:column}.odoo-header{background:var(--purple);color:white;position:sticky;top:0;z-index:50;box-shadow:0 2px 8px #0f172a24}.odoo-topbar{max-width:1600px;margin:auto;min-height:54px;padding:8px 20px;display:flex;align-items:center;justify-content:space-between;gap:14px}.header-left,.header-right,.brand-row,.user-button,.header-nav{display:flex;align-items:center}.header-left{gap:12px;min-width:0}.brand-row{gap:9px;white-space:nowrap}.brand-name{font-weight:800;font-size:15px;letter-spacing:-.3px}.brand-badge{background:#ffffff26;color:#fff;padding:3px 8px;border-radius:5px;font-size:10px}.app-wrap,.user-wrap{position:relative}.app-toggle,.user-button{background:transparent;color:white;border:0;cursor:pointer}.app-toggle{padding:8px;border-radius:9px;display:flex;align-items:center;gap:8px;font-weight:700}.app-toggle:hover,.user-button:hover{background:#ffffff18}.app-dots{display:flex;align-items:center;justify-content:center}.app-dots svg{fill:#fcd34d}.header-nav{gap:3px;margin-left:7px;white-space:nowrap}.header-nav a{color:#ffffffcc;text-decoration:none;padding:7px 9px;border-radius:6px;font-size:11px;font-weight:650}.header-nav a:hover,.header-nav a.active{background:#ffffff29;color:#fff}.header-nav a.pos-link{background:#10b981;color:white;font-weight:800}.header-right{gap:9px;flex-shrink:0}.db-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 8px;border:1px solid #ffffff30;background:#ffffff16;border-radius:999px;color:#ffffffd9;font:10px monospace}.db-dot{width:7px;height:7px;border-radius:50%;background:#34d399}.reset-link{border:1px solid #fbbf244d;background:#fbbf2422;border-radius:6px;padding:6px 9px;color:#fde68a;font-size:10px}.reset-link button{background:transparent;color:inherit;padding:0;font:inherit}.user-button{gap:8px;border-left:1px solid #ffffff44;padding:1px 0 1px 10px;text-align:right}.user-avatar{width:29px;height:29px;border-radius:50%;background:#fcd34d;color:#0f172a;font-weight:800;display:grid;place-items:center;font-size:11px}.user-name{font-size:11px;font-weight:700;display:block}.user-role{font-size:9px;color:#ffffffb3;display:block}.dropdown{position:absolute;top:calc(100% + 8px);background:white;color:#1e293b;border:1px solid var(--line);border-radius:15px;box-shadow:0 18px 35px #0f172a26;padding:12px;z-index:60}.app-dropdown{left:0;width:min(370px,90vw)}.user-dropdown{right:0;width:240px}.dropdown-title{font-size:10px;color:#94a3b8;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:5px 7px 10px}.app-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:4px}.app-tile{padding:11px 5px;border-radius:10px;text-align:center;text-decoration:none;color:#334155;font-size:10px;font-weight:700}.app-tile:hover{background:#f1f5f9}.app-icon{display:grid;place-items:center;width:36px;height:36px;margin:0 auto 6px;border-radius:10px;background:#f1f5f9;color:#475569;font-size:10px;font-weight:800;letter-spacing:.03em}.user-summary{padding:8px;border-bottom:1px solid #f1f5f9;margin-bottom:6px}.user-summary strong,.user-summary small{display:block}.user-summary small{font-family:monospace;color:#64748b;margin-top:3px}.user-summary span{display:inline-block;background:#f3e8ff;color:#6b21a8;border-radius:5px;padding:3px 7px;margin-top:5px;font-size:9px;font-weight:800}.menu-action{display:block;width:100%;padding:9px;border-radius:9px;color:#475569;text-decoration:none;font-size:11px;font-weight:650}.menu-action:hover{background:#f1f5f9}.menu-action button{background:transparent;color:inherit;padding:0;font:inherit}.menu-action button:hover{background:transparent}.logout-action{color:#e11d48}.hidden{display:none!important}.main-content{width:100%;max-width:1600px;margin:0 auto;padding:24px 24px 30px;flex:1}.wide-delivery{min-width:1420px}.wide-sales{min-width:1280px}.badge.blue{background:#dbeafe;color:#1e40af}.money-cell{font-family:monospace;font-weight:800}.location-code{font-family:monospace;color:#714b67;font-weight:800}.text-link{color:#4f46e5;font-weight:800;text-decoration:none}.text-link:hover{text-decoration:underline}.header-action{font-size:12px;padding:11px 15px}.modal{position:fixed;inset:0;background:#0f172a80;backdrop-filter:blur(3px);z-index:70;display:grid;place-items:center;padding:16px}.modal.hidden{display:none!important}.modal-card{background:white;border-radius:16px;border:1px solid var(--line);box-shadow:0 24px 55px #0f172a33;width:min(620px,100%);max-height:92vh;overflow:auto;padding:22px}.modal-card h2{margin:0 0 6px;font-size:16px}.modal-card p{font-size:10px;color:#64748b;margin:0 0 14px}.quote-line{display:grid;grid-template-columns:6fr 1.5fr 1.5fr 1.3fr;gap:7px;align-items:center;margin:8px 0}.quote-line input,.quote-line select{padding:8px;font-size:10px}.remove-line{background:transparent;color:#be123c;padding:6px}.remove-line:hover{background:#fff1f2}.quote-lines-head,.modal-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:13px 0}.quote-lines-head{font-size:10px}.plain-action{background:transparent;color:#4338ca;padding:4px}.plain-action:hover{background:#eef2ff}.modal-actions{justify-content:flex-end;padding-top:12px;border-top:1px solid #f1f5f9}.page-title-card{background:#fff;border:1px solid var(--line);border-radius:13px;padding:19px 22px;box-shadow:0 1px 3px #0f172a0b;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:15px}.breadcrumb{display:flex;gap:9px;color:#64748b;font-size:11px;font-weight:650;margin-bottom:3px}.breadcrumb strong{color:#1e293b}.page-title-card h1{font-size:27px;line-height:1.2;font-weight:800;letter-spacing:-.8px;color:#0f172a;margin:0}.page-chip{white-space:nowrap;padding:7px 11px;border:1px solid #e9d5ff;border-radius:9px;background:#faf5ff;color:#6b21a8;font-size:11px;font-weight:700}.panel,.card{background:white;border:1px solid var(--line);border-radius:12px;box-shadow:0 1px 3px #0f172a0c;margin-bottom:16px;overflow:hidden}.panel-heading{background:#f8fafc;border-bottom:1px solid var(--line);padding:13px 16px;display:flex;justify-content:space-between;align-items:center;gap:12px}.panel-heading h2{font-size:13px;font-weight:800;color:#1e293b;margin:0}.panel-heading .note{margin:0;text-align:right}.panel-body{padding:15px}.panel-body>.scroll{margin:-15px}.panel-body>.empty{margin:0}.hero{padding:19px 21px;display:flex;align-items:center;justify-content:space-between;gap:15px}.hero h1{font-size:25px;margin:2px 0;font-weight:800;letter-spacing:-.6px}.hero .muted{margin:4px 0 0}.muted,.note{color:var(--muted);font-size:11px}.note{margin:7px 0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}.metric{padding:17px!important;text-decoration:none;color:inherit;display:block;transition:background .15s}.metric:hover{background:#faf9fb}.metric label{font-size:10px;color:#64748b;font-weight:800;text-transform:uppercase;letter-spacing:.06em}.metric strong{display:block;font-size:23px;margin:9px 0;color:#0f172a}.scroll{overflow:auto;border:0;border-radius:0}table{width:100%;border-collapse:collapse;min-width:680px}th,td{padding:11px 12px;border-bottom:1px solid #f1f5f9;font-size:11px;text-align:left;vertical-align:middle}th{background:#f1f5f9;color:#64748b;font-size:10px;text-transform:uppercase;letter-spacing:.05em}tbody tr:hover{background:#f8fafc}tr:last-child td{border-bottom:0}.empty{padding:20px;color:#94a3b8;text-align:center;font-size:11px}.formgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:11px;align-items:end}.field label{display:block;font-weight:800;font-size:10px;color:#475569;margin-bottom:5px}input,select{border:1px solid #cbd5e1;border-radius:8px;padding:9px 10px;font:12px 'Plus Jakarta Sans',Arial,sans-serif;background:#fff;width:100%;color:#1e293b}input:focus,select:focus{outline:2px solid #714b6744;border-color:#714b67}button,.btn{background:var(--purple);color:white;border:0;border-radius:7px;padding:8px 12px;font:700 11px 'Plus Jakarta Sans',Arial,sans-serif;cursor:pointer;text-decoration:none;display:inline-block;white-space:nowrap}button:hover,.btn:hover{background:var(--dark-purple)}.greenbtn{background:#059669}.danger{background:#e11d48}.gray{background:#475569}.inline{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.inline input{width:82px}.badge{background:#e0e7ff;color:#4338ca;border-radius:5px;padding:4px 7px;font-weight:800;font-size:9px;display:inline-block;white-space:nowrap}.badge.green{background:#dcfce7;color:#166534}.badge.amber{background:#fef3c7;color:#92400e}.alert{padding:13px 15px;border-radius:10px;margin-bottom:14px;font-weight:700;font-size:11px}.alert.ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#166534}.alert.err{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239}.two{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px}.flow{padding:12px 15px;border-radius:9px;background:#f3edf3;color:#714b67;margin:8px 0;font-weight:750}.productgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:9px}.product{background:white;border:1px solid var(--line);border-radius:10px;padding:12px}.footer{background:white;border-top:1px solid var(--line);margin-top:auto;padding:18px 24px;color:#64748b;font-size:10px}.footer-inner{max-width:1500px;margin:auto;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.login-page{min-height:100vh;display:flex;flex-direction:column;justify-content:space-between}.login-top{background:var(--purple);color:white;padding:11px 24px;box-shadow:0 1px 4px #0f172a1a}.login-top-inner{max-width:1152px;margin:auto;display:flex;align-items:center;justify-content:space-between}.login-brand{display:flex;align-items:center;gap:11px}.login-logo{width:36px;height:36px;border-radius:11px;background:#fbbf24;color:#0f172a;font-weight:900;display:grid;place-items:center;font-size:12px;box-shadow:0 2px 5px #0f172a25}.login-brand strong{display:block;font-size:14px}.login-brand small{font-size:10px;color:#ffffffb3}.login-main{max-width:1152px;width:100%;padding:27px 16px;margin:auto;flex:1;display:flex;align-items:center}.login-content{max-width:1152px;width:100%;margin:auto}.login-single{max-width:450px}.login-grid{display:grid;grid-template-columns:5fr 7fr;gap:26px;width:100%;align-items:start}.login-panel{background:white;border:1px solid var(--line);border-radius:16px;padding:23px;box-shadow:0 1px 3px #0f172a0c}.login-tag{display:inline-block;padding:5px 9px;border-radius:5px;background:#f3e8ff;color:#714b67;font-size:10px;font-weight:800;margin-bottom:8px}.login-panel h2{font-size:23px;line-height:1.2;color:#0f172a;letter-spacing:-.5px;margin:0 0 6px;font-weight:900}.login-panel p{font-size:10px;color:#64748b;line-height:1.55;margin:0 0 15px}.login-form{display:grid;gap:13px}.login-form label{display:block;font-size:9px;font-weight:800;letter-spacing:.08em;color:#475569;margin-bottom:5px;text-transform:uppercase}.login-form input{padding:10px 12px;background:#f8fafc;border-radius:9px;font-size:12px}.login-submit{width:100%;padding:12px}.login-divider{border-top:1px solid #f1f5f9;margin:19px 0 13px}.login-small{text-align:center;font-size:10px;color:#64748b}.login-small a{color:var(--purple);font-weight:800}.account-title{font-size:14px!important;margin:0!important;color:#0f172a!important;font-weight:900!important}.account-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-top:13px}.account-card{display:flex;align-items:flex-start;gap:10px;padding:11px;border:1px solid #e2e8f0;border-radius:11px;text-decoration:none;color:inherit;transition:.15s}.account-card:hover{background:#faf5ff;border-color:#c4b5fd;transform:translateY(-1px)}.account-avatar{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;flex-shrink:0;font-size:13px;font-weight:900}.account-details{min-width:0;flex:1}.account-row{display:flex;align-items:center;justify-content:space-between;gap:5px}.account-name{font-size:11px;font-weight:800;color:#0f172a}.account-role{font-size:9px;font-weight:800;padding:3px 6px;border-radius:5px;white-space:nowrap}.account-desc{display:block;font-size:10px;color:#64748b;margin-top:3px}.account-user{display:block;font:10px monospace;color:#94a3b8;margin-top:3px}.db-status{margin-top:16px;padding:10px 11px;border-radius:10px;background:#f8fafc;border:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:7px;color:#475569;font-size:9px}.db-status strong{color:#334155}.login-footer{text-align:center;padding:12px;border-top:1px solid var(--line);font-size:9px;color:#94a3b8}.list-reset{margin:0;padding:0;list-style:none}@media(max-width:1100px){.header-nav{display:none}.main-content{padding:18px}.page-title-card h1{font-size:22px}}@media(max-width:780px){.odoo-topbar{padding:8px 12px}.brand-badge,.db-pill{display:none}.header-right{gap:5px}.reset-link{display:none}.main-content{padding:14px 11px}.page-title-card{align-items:flex-start;flex-direction:column;padding:15px}.page-title-card h1{font-size:20px}.page-chip{white-space:normal}.panel-heading{align-items:flex-start;flex-direction:column}.panel-heading .note{text-align:left}.login-grid{grid-template-columns:1fr;gap:13px}.login-main{padding:16px 11px}.login-panel{padding:17px}.account-grid{gap:7px}.account-card{padding:9px;gap:8px}.account-avatar{width:36px;height:36px}.login-panel h2{font-size:21px}.user-name,.user-role{display:none}}@media(max-width:450px){.account-grid{grid-template-columns:1fr}.app-toggle{padding:6px}.brand-name{font-size:13px}.header-left{gap:6px}}'''
    extra_css='<style media="print">@page{size:80mm auto;margin:5mm}body{background:#fff!important}body *{visibility:hidden!important}#receipt,#receipt *{visibility:visible!important}#receipt{position:absolute!important;left:0!important;top:0!important;width:70mm!important;max-width:70mm!important;border:0!important;box-shadow:none!important;margin:0!important;padding:0!important}button,a{display:none!important}</style>' if title=="Struk POS" else ""
    return f'''<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{e(title)} · PT RantauMart Riau</title><style>{css}</style>{extra_css}</head><body>'''
def render(title,body,user,page,query):
    role=user["role_code"]
    menu=''.join(f'<a class="app-tile" href="/{s}" title="{e(label)}" style="display:flex;flex-direction:column;align-items:center;justify-content:flex-start;gap:7px;min-height:78px"><span class="app-icon" style="width:42px;height:42px;border-radius:12px;background:{APP_ICON_COLORS.get(s,("#f1f5f9","#475569"))[0]};color:{APP_ICON_COLORS.get(s,("#f1f5f9","#475569"))[1]}">{module_icon(s)}</span><span>{e(label)}</span></a>' for s,label,roles in NAV if role in roles)
    header_order=[("dashboard","Ringkasan"),("sales","Pesanan"),("delivery","Pengiriman"),("purchase","Pembelian"),("receipt","Penerimaan"),("stock","Persediaan"),("accounting","Tagihan"),("ledger","Jurnal"),("returns","Retur"),("pos","Kasir")]
    links=''.join(f'<a class="{"active" if s==page else ""} {"pos-link" if s=="pos" else ""}" href="/{s}">{e(label)}</a>' for s,label in header_order if role in PAGES.get(s,set()))
    alerts=(f'<div class="alert ok">{e(query["success"])}</div>' if query.get("success") else '')+(f'<div class="alert err">{e(query["error"])}</div>' if query.get("error") else '')
    reset=''
    if role=="owner":reset=f'<form method="post" action="/action" class="reset-link" onsubmit="return confirm(\'Kembalikan seluruh data ke kondisi awal?\')"><input type="hidden" name="action" value="reset_baseline"><input type="hidden" name="request_key" value="{secrets.token_urlsafe(24)}"><button>Reset data</button></form>'
    name=e(user["full_name"]); role_name=e(user["role_name"]); initials=e(user["full_name"][:2].upper())
    password_menu='<a class="menu-action" href="/password">Ubah kata sandi</a>' if not DEMO_LOGIN_ENABLED else ''
    head=f'''<header class="odoo-header"><div class="odoo-topbar"><div class="header-left"><div class="app-wrap"><button class="app-toggle" data-menu="appDropdown" onclick="toggleMenu('appDropdown')"><span class="app-dots" aria-hidden="true"><svg viewBox="0 0 18 18" width="18" height="18"><rect x="1" y="1" width="4" height="4" rx="1"/><rect x="7" y="1" width="4" height="4" rx="1"/><rect x="13" y="1" width="4" height="4" rx="1"/><rect x="1" y="7" width="4" height="4" rx="1"/><rect x="7" y="7" width="4" height="4" rx="1"/><rect x="13" y="7" width="4" height="4" rx="1"/><rect x="1" y="13" width="4" height="4" rx="1"/><rect x="7" y="13" width="4" height="4" rx="1"/><rect x="13" y="13" width="4" height="4" rx="1"/></svg></span><span>Menu</span></button><div id="appDropdown" class="dropdown app-dropdown hidden"><div class="dropdown-title">Ruang kerja</div><div class="app-grid">{menu}</div></div></div><span style="color:#ffffff55">|</span><div class="brand-row"><span class="brand-name">RantauMart</span><span class="brand-badge">Operasional Ritel</span></div><nav class="header-nav">{links}</nav></div><div class="header-right"><span class="db-pill"><span class="db-dot"></span> Aktif</span>{reset}<div class="user-wrap"><button class="user-button" data-menu="userDropdown" onclick="toggleMenu('userDropdown')"><span class="user-avatar">{initials}</span><span><span class="user-name">{name}</span><span class="user-role">{role_name}</span></span><span style="font-size:10px;color:#ffffffaa">⌄</span></button><div id="userDropdown" class="dropdown user-dropdown hidden"><div class="user-summary"><strong>{name}</strong><small>{e(user["username"])}</small><span>{role_name}</span></div>{password_menu}<a class="menu-action" href="/login">Ganti akun</a>{form("logout","","Keluar","menu-action logout-action")}</div></div></div></div></header><script>function toggleMenu(id){{document.getElementById(id).classList.toggle('hidden')}}document.addEventListener('click',function(ev){{['appDropdown','userDropdown'].forEach(function(id){{let box=document.getElementById(id);if(box&&!ev.target.closest('#'+id)&&!ev.target.closest('[data-menu="'+id+'"]'))box.classList.add('hidden')}})}})</script>'''
    page_titles={
        "crm":("Penjualan","Prospek","Peluang Pelanggan","Kelola prospek dan peluang pelanggan."),
        "sales":("Penjualan","Pesanan","Pesanan Penjualan & Penawaran","Buat penawaran dan kelola pesanan pelanggan."),
        "delivery":("Pengiriman","Surat Jalan","Pengiriman Barang","Pantau barang yang siap dikirim dan sisa pengiriman."),
        "purchase":("Pembelian","Pemasok","Pesanan Pembelian","Buat pesanan pemasok dan pantau penerimaan."),
        "receipt":("Persediaan","Penerimaan","Penerimaan dan Pemeriksaan Barang","Periksa barang yang datang sebelum masuk persediaan."),
        "accounting":("Keuangan","Tagihan","Faktur dan Pembayaran","Kelola tagihan pelanggan, pemasok, dan pembayaran."),
        "ledger":("Keuangan","Jurnal","Riwayat Keuangan","Lihat transaksi dan pergerakan rekening."),
        "pos":("Kasir","Transaksi","Kasir RantauMart","Catat penjualan dan cetak struk."),
        "pos_close":("Kasir","Penutupan","Penutupan Sesi","Hitung kas dan selesaikan giliran kasir."),
        "pos_history":("Kasir","Transaksi","Riwayat Transaksi","Lihat kembali transaksi toko."),
        "returns":("Pelanggan","Retur","Retur dan Pengembalian","Proses pengembalian barang pelanggan."),
        "stock":("Persediaan","Stok","Persediaan per Lokasi","Pantau barang di gudang dan toko."),
        "products":("Persediaan","Produk","Katalog Produk","Lihat dan cari produk aktif."),
        "contacts":("Rekanan","Kontak","Pelanggan dan Pemasok","Kelola informasi pelanggan dan pemasok."),
        "audit":("Administrasi","Aktivitas","Riwayat Aktivitas","Perubahan dan percobaan akses tercatat."),
        "password":("Akun","Keamanan","Ubah Kata Sandi","Gunakan kata sandi unik untuk akun ini.")}
    info=page_titles.get(page)
    page_action='<a class="btn header-action" href="/sales?new_quote=1">+ Buat Penawaran</a>' if page=="sales" else f'<span class="page-chip">{e(info[3])}</span>' if info else ''
    page_header=f'<section class="page-title-card"><div><div class="breadcrumb"><span>{e(info[0])}</span><span>/</span><strong>{e(info[1])}</strong></div><h1>{e(info[2])}</h1></div>{page_action}</section>' if info else ''
    return page_start(title)+head+f'<main class="main-content">{alerts}{page_header}{body}</main></body></html>'

def login_page(query):
    alert=f'<div class="alert err">{e(query["error"])}</div>' if query.get("error") else (f'<div class="alert ok">{e(query["success"])}</div>' if query.get("success") else '')
    with db() as c:accounts=c.execute("SELECT u.username,u.full_name,r.code role_code FROM users u JOIN roles r ON r.id=u.role_id WHERE u.is_active=1 ORDER BY CASE r.code WHEN 'sales' THEN 1 WHEN 'warehouse' THEN 2 WHEN 'procurement' THEN 3 WHEN 'finance' THEN 4 WHEN 'cashier' THEN 5 WHEN 'owner' THEN 6 ELSE 7 END,u.username").fetchall()
    role_info={
        "sales":("Sales","Manajer Penjualan & CRM","#f3e8ff","#7e22ce"),
        "warehouse":("Gudang","Kepala Gudang & Persediaan","#dbeafe","#1d4ed8"),
        "procurement":("Pengadaan","Manajer Pengadaan / PO","#fef3c7","#b45309"),
        "finance":("Finance","Kepala Finance & Akuntansi","#dcfce7","#047857"),
        "cashier":("Kasir Toko","Supervisor Kasir Toko PKU","#fee2e2","#b91c1c"),
        "owner":("Direksi","Direktur Operasional & Pemilik","#e0e7ff","#4338ca")}
    cards=[]
    for r in accounts:
        tag,description,bg,fg=role_info.get(r["role_code"],(r["role_code"].title(),r["role_code"].title(),"#f1f5f9","#475569"))
        initials="".join(part[0] for part in r["full_name"].split()[:2]).upper()
        if DEMO_LOGIN_ENABLED:
            cards.append(f'<form class="account-card" method="post" action="/login" style="width:100%;background:#fff;text-align:left;align-items:center"><input type="hidden" name="username" value="{e(r['username'])}"><input type="hidden" name="password" value="demo"><input type="hidden" name="quick_login" value="1"><span class="account-avatar" style="background:{bg};color:{fg}">{e(initials)}</span><span class="account-details"><span class="account-row"><span class="account-name">{e(r['full_name'])}</span><span class="account-role" style="background:{bg};color:{fg}">{e(tag)}</span></span><span class="account-desc">{e(description)}</span><span class="account-user">{e(r['username'])}</span></span><button class="account-login" type="submit">Masuk</button></form>')
        else:
            cards.append(f'<div class="account-card"><span class="account-avatar" style="background:{bg};color:{fg}">{e(initials)}</span><span class="account-details"><span class="account-row"><span class="account-name">{e(r['full_name'])}</span><span class="account-role" style="background:{bg};color:{fg}">{e(tag)}</span></span><span class="account-desc">{e(description)}</span><span class="account-user">{e(r['username'])}</span></span></div>')
    password_hint="Untuk akun demo, kata sandi apa pun dapat digunakan." if DEMO_LOGIN_ENABLED else "Masukkan kata sandi akun perusahaan Anda."
    html_page=page_start("Masuk").replace("<body>","<body class=\"login-page\">",1)+f'''<style>.login-grid{{grid-template-columns:minmax(310px,5fr) minmax(0,7fr)}}.account-card{{min-height:88px}}.account-card form{{margin:0}}.account-login{{margin-left:auto;padding:8px 10px}}.login-accounts-copy{{font-size:10px;color:#64748b;margin:3px 0 12px}}.login-panel .alert{{margin-bottom:12px}}@media(max-width:780px){{.login-grid{{grid-template-columns:1fr}}}}</style><header class="login-top"><div class="login-top-inner"><div class="login-brand"><div class="login-logo">RM</div><div><strong>PT RantauMart Riau</strong><small>Operasional toko & distribusi</small></div></div><span style="font-size:10px;font-weight:700;color:#ffffffd9">Portal Karyawan</span></div></header><main class="login-main"><div class="login-content"><div class="login-grid"><section class="login-panel">{alert}<span class="login-tag">Akses Karyawan</span><h1>Masuk ke RantauMart</h1><p>Gunakan nama pengguna Anda untuk membuka ruang kerja sesuai role.</p><form id="loginForm" class="login-form" method="post" action="/login"><div><label>Nama pengguna</label><input type="text" name="username" id="input_username" required autocomplete="username" placeholder="Nama pengguna"></div><div><label>Kata sandi</label><input type="password" name="password" id="input_password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></div><button class="login-submit">Masuk →</button></form><div class="login-divider"></div><div class="login-small">{e(password_hint)}</div></section><section class="login-panel"><h2 class="account-title">Pilih Akun Karyawan</h2><p class="login-accounts-copy">Tekan tombol Masuk pada profil untuk langsung melanjutkan.</p><div class="account-grid">{''.join(cards)}</div></section></div></div></main></body></html>'''
    return html_page

def page_password(query=None):
    query=query or {}
    fields='<div class="field"><label>Kata sandi saat ini</label><input type="password" name="current_password" autocomplete="current-password" required></div><div class="field"><label>Kata sandi baru</label><input type="password" name="new_password" minlength="12" autocomplete="new-password" required></div><div class="field"><label>Ulangi kata sandi baru</label><input type="password" name="confirm_password" minlength="12" autocomplete="new-password" required></div>'
    notice='<div class="alert err">Buat kata sandi baru untuk melanjutkan.</div>' if query.get("force")=="1" else ''
    return notice+panel("Ubah Kata Sandi",form("change_password",f'<div class="formgrid">{fields}</div>',"Simpan Kata Sandi"),"Gunakan minimal 12 karakter dan jangan gunakan kata sandi akun lain.")

def page_dashboard(u):
    with db() as c:
        stock=c.execute("SELECT COALESCE(SUM(s.on_hand_qty),0),COALESCE(SUM(s.on_hand_qty*p.cost_price),0),COALESCE(SUM(s.reserved_qty),0) FROM stock_quants s JOIN products p ON p.id=s.product_id").fetchone()
        ar=c.execute("SELECT COALESCE(SUM(CASE WHEN invoice_type='customer_invoice' THEN amount_residual WHEN invoice_type='customer_refund' THEN -amount_residual ELSE 0 END),0) FROM account_invoices WHERE status='posted'").fetchone()[0]
        ap=c.execute("SELECT COALESCE(SUM(amount_residual),0) FROM account_invoices WHERE invoice_type='vendor_bill' AND status='posted'").fetchone()[0]
        balances=c.execute("SELECT coa.code,COALESCE(SUM(i.debit-i.credit),0) balance FROM chart_of_accounts coa LEFT JOIN account_journal_items i ON i.account_id=coa.id WHERE coa.code IN ('1010','1020') GROUP BY coa.code").fetchall()
        balances={r["code"]:r["balance"] for r in balances}
        open_cash=c.execute("SELECT COALESCE(opening_cash,0) FROM pos_sessions WHERE status='opened' ORDER BY id DESC LIMIT 1").fetchone()
        pos_sales=c.execute("SELECT COALESCE(SUM(grand_total),0) FROM pos_orders WHERE status='paid'").fetchone()[0]
        deliveries=c.execute("SELECT COUNT(DISTINCT so.id) FROM sales_orders so WHERE so.status IN ('confirmed','delivered_partial')").fetchone()[0]
        receipts=c.execute("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('confirmed','partially_received')").fetchone()[0]
        unpaid=c.execute("SELECT COUNT(*) FROM account_invoices WHERE status='posted' AND amount_residual>0").fetchone()[0]
        pending=c.execute("SELECT COUNT(*) FROM pos_sessions WHERE status='pending_approval'").fetchone()[0]
    cash=int(balances.get("1020",0)) or int(open_cash[0] if open_cash else 0)
    stats=[("Persediaan",f'{int(stock[0]):,} unit',f'{money(stock[1])} nilai · {int(stock[2]):,} dipesan',"/stock"),("Piutang pelanggan",money(ar),"Tagihan belum lunas","/accounting"),("Utang pemasok",money(ap),"Tagihan belum dibayar","/accounting"),("Saldo rekening",money(balances.get("1010",0)),"Buka buku kas","/ledger"),("Kas toko",money(cash),"Buka buku kas","/ledger"),("Penjualan toko",money(pos_sales),"Lihat transaksi","/pos_history")]
    cards=''.join(f'<a class="card metric" href="{href}"><label>{e(label)}</label><strong>{e(value)}</strong><span class="muted">{e(detail)}</span></a>' for label,value,detail,href in stats)
    tasks=[]
    if u["role_code"]=="owner" and deliveries:tasks.append(["Pengiriman",f"{deliveries} pesanan menunggu penyelesaian",'<a class="text-link" href="/delivery">Buka →</a>'])
    if u["role_code"]=="owner" and receipts:tasks.append(["Penerimaan",f"{receipts} pesanan menunggu barang masuk",'<a class="text-link" href="/purchase">Buka →</a>'])
    if unpaid:tasks.append(["Pembayaran",f"{unpaid} tagihan masih memiliki sisa",'<a class="text-link" href="/accounting">Buka →</a>'])
    if pending and u["role_code"] in {"owner","finance"}:tasks.append(["Kasir",f"{pending} penutupan kas menunggu persetujuan",'<a class="text-link" href="/pos_close">Buka →</a>'])
    task_rows=tasks or [["Operasional","Tidak ada pekerjaan yang menunggu.",""]]
    task_html=panel("Perlu ditindaklanjuti",table(["Bagian","Status",""],task_rows))
    return f'<section class="panel hero"><div><h1>Ringkasan Operasional</h1><p class="muted">Pantau persediaan, penjualan, dan tagihan perusahaan.</p></div></section><div class="grid">{cards}</div>{task_html}'

def page_ledger():
    with db() as c:
        rows=c.execute("""SELECT e.entry_number,e.entry_date,e.ref_doc,e.memo,coa.code,coa.name,p.code partner_code,
            i.debit,i.credit,e.is_posted FROM account_journal_entries e
            JOIN account_journal_items i ON i.entry_id=e.id
            JOIN chart_of_accounts coa ON coa.id=i.account_id
            LEFT JOIN partners p ON p.id=i.partner_id
            ORDER BY e.id DESC,i.id""").fetchall()
    data=[[e(r["entry_number"]),e(r["entry_date"]),e(r["ref_doc"]),e(r["memo"]),e(r["code"]+" · "+r["name"]),e(r["partner_code"] or "—"),money(r["debit"]),money(r["credit"]),badge("posted" if r["is_posted"] else "draft")] for r in rows]
    return panel("Buku Besar dan Jurnal",table(["Nomor Jurnal","Tanggal","Dokumen","Keterangan","Akun","Mitra","Debit","Kredit","Status"],data),"Riwayat transaksi keuangan dan pergerakan rekening perusahaan.")

def page_crm():
    with db() as c:
        customers=c.execute("SELECT id,code,name FROM partners WHERE partner_type='customer' ORDER BY code").fetchall()
        rows=c.execute("SELECT l.*,p.code,p.name customer FROM crm_leads l JOIN partners p ON p.id=l.partner_id ORDER BY l.id DESC").fetchall()
    fs='<div class="field"><label>Nama lead</label><input name="lead_name" required></div><div class="field"><label>Pelanggan</label><select name="partner_id">'+opts(customers,"id",lambda r:f'{r["code"]} · {r["name"]}')+'</select></div><div class="field"><label>Perkiraan revenue</label><input type="number" name="expected_revenue" min="0" value="0"></div>'
    data=[]
    for r in rows:
        act=form("convert_lead",f'<input type="hidden" name="lead_id" value="{r["id"]}">',"Jadikan Peluang") if r["stage"]=="lead" else f'<a class="btn" href="/sales?lead_id={r["id"]}">Buat Penawaran</a>' if r["stage"] in {"opportunity","quotation"} else "—"
        data.append([e(r["lead_number"]),e(r["name"]),e(r["code"]+" · "+r["customer"]),badge(r["stage"]),act])
    return panel("Tambah Prospek",form("create_lead",f'<div class="formgrid">{fs}</div>',"Simpan Prospek"))+panel("Daftar Peluang Pelanggan",table(["Nomor","Peluang","Pelanggan","Tahap","Aksi"],data))

def page_sales(query):
    with db() as c:
        customers=c.execute("SELECT id,code,name,credit_limit FROM partners WHERE partner_type='customer' ORDER BY code").fetchall()
        products=c.execute("SELECT id,sku,name,sales_price FROM products WHERE is_active=1 ORDER BY sku").fetchall()
        leads=c.execute("SELECT id,lead_number,name,partner_id FROM crm_leads WHERE stage='opportunity' ORDER BY id DESC").fetchall()
        qs=c.execute("SELECT q.*,p.code,p.name customer,l.lead_number,loc.code location FROM sales_quotations q JOIN partners p ON p.id=q.partner_id JOIN locations loc ON loc.id=q.location_id LEFT JOIN crm_leads l ON l.id=q.lead_id ORDER BY q.id DESC").fetchall()
        orders=c.execute("SELECT so.*,p.code,p.name customer,loc.code location,l.id line_id,pr.sku,l.ordered_qty,l.delivered_qty FROM sales_orders so JOIN partners p ON p.id=so.partner_id JOIN locations loc ON loc.id=so.location_id LEFT JOIN sales_order_lines l ON l.order_id=so.id LEFT JOIN products pr ON pr.id=l.product_id ORDER BY so.id DESC,l.id").fetchall()
    qrows=[]
    for q in qs:
        action=form("confirm_quotation",f'<input type="hidden" name="quotation_id" value="{q["id"]}">',"Konfirmasi → SO","inline") if q["status"]=="draft" else badge(q["status"])
        qrows.append([e(q["quote_number"]),e(q["lead_number"] or "Manual"),e(q["code"]+" - "+q["customer"]),e(q["location"]),f'<span class="money-cell">{money(q["grand_total"])}</span>',badge(q["status"]),action])
    orows=[]
    for r in orders:
        qty=f'{r["delivered_qty"] or 0}/{r["ordered_qty"] or 0}'
        item=e(r["sku"] or "—")+f' <span class="muted">({r["ordered_qty"] or 0} pcs)</span>'
        if r["status"] in {"confirmed","delivered_partial"} and (r["delivered_qty"] or 0)<(r["ordered_qty"] or 0):
            action=f'<a class="btn" href="/delivery?so_id={r["id"]}">Kirim Barang →</a>'
        elif r["status"]=="done":action='<span class="muted">Terkirim Selesai</span>'
        else:action=badge(r["status"])
        status=badge("done" if r["status"]=="done" else "confirmed" if r["status"]=="confirmed" else r["status"])
        orows.append([e(r["order_number"]),e(r["order_date"]),f'<b>{e(r["code"])}</b> - {e(r["customer"])}',e(r["location"]),item,money(r["subtotal"]),money(r["tax_amount"]),f'<b>{money(r["grand_total"])}</b>',status,action])
    lead_id=query.get("lead_id","0")
    try: lead_id=str(int(lead_id or 0))
    except ValueError: lead_id="0"
    selected_lead=next((l for l in leads if str(l["id"])==lead_id),None)
    selected_partner=selected_lead["partner_id"] if selected_lead else 0
    customer_opts=''.join(f'<option value="{r["id"]}"{" selected" if r["id"]==selected_partner else ""}>{e(r["code"])} - {e(r["name"])} (Limit: {money(r["credit_limit"])})</option>' for r in customers)
    lead_opts='<option value="0">Manual</option>'+''.join(f'<option value="{r["id"]}"{" selected" if str(r["id"])==lead_id else ""}>{e(r["lead_number"])} · {e(r["name"])}</option>' for r in leads)
    product_opts=''.join(f'<option value="{r["id"]}">{e(r["sku"])} - {e(r["name"])} ({money(r["sales_price"])})</option>' for r in products)
    line=f'<div class="quote-line"><select name="product_id[]" required>{product_opts}</select><input type="number" name="ordered_qty[]" value="20" min="1" required aria-label="Kuantitas"><input type="number" name="discount[]" value="0" min="0" max="10" step="0.01" aria-label="Diskon persen"><button type="button" class="remove-line" onclick="this.closest(\'.quote-line\').remove()">Hapus</button></div>'
    template=line.replace('value="20"','value="1"')
    modal_hidden="" if query.get("new_quote")=="1" else " hidden"
    modal=f'<div id="modalNewSO" class="modal{modal_hidden}"><section class="modal-card"><h2>Buat Penawaran Penjualan</h2><p>Penawaran dapat diperiksa sebelum disetujui. Persediaan dipesan setelah pesanan dikonfirmasi.</p><form method="post" action="/action"><input type="hidden" name="action" value="create_quotation"><input type="hidden" name="request_key" value="{secrets.token_urlsafe(24)}"><div class="formgrid"><div class="field"><label>Pelanggan</label><select name="partner_id" required>{customer_opts}</select></div><div class="field"><label>Peluang pelanggan</label><select name="lead_id">{lead_opts}</select></div><input type="hidden" name="location_id" value="1"></div><div class="quote-lines-head"><b>Produk</b><button type="button" class="plain-action" onclick="addQuotationLine()">+ Tambah produk</button></div><div id="quotationLines">{line}</div><p class="muted">Diskon maksimal 10% per produk.</p><template id="quotationLineTemplate">{template}</template><div class="modal-actions"><button type="button" class="gray" onclick="document.getElementById(\'modalNewSO\').classList.add(\'hidden\')">Batal</button><button type="submit">Simpan Penawaran</button></div></form></section></div><script>function addQuotationLine(){{document.getElementById("quotationLines").appendChild(document.getElementById("quotationLineTemplate").content.cloneNode(true))}}</script>'
    body=panel("Penawaran Pelanggan",table(["Nomor","Sumber","Pelanggan","Lokasi","Total","Status","Aksi"],qrows),"Stok dan batas kredit diperiksa saat penawaran disetujui.")
    body+=panel("Pesanan Penjualan",table(["Nomor Pesanan","Tanggal","Pelanggan","Gudang","Produk & Jumlah","Subtotal","Pajak","Total Tagihan","Status","Tindakan"],orows,"wide-sales"),"Diskon maksimal 10%. Pesanan diperiksa sebelum persediaan dipesan.")
    return body+modal

def page_delivery(user):
    with db() as c:
        rows=c.execute("SELECT so.id soid,so.order_number,so.status,p.code,p.name customer,loc.code location,l.id line_id,l.product_id,l.ordered_qty,l.delivered_qty,pr.sku,pr.name product FROM sales_orders so JOIN partners p ON p.id=so.partner_id JOIN locations loc ON loc.id=so.location_id JOIN sales_order_lines l ON l.order_id=so.id JOIN products pr ON pr.id=l.product_id WHERE so.status IN ('confirmed','delivered_partial','done') ORDER BY so.id DESC,l.id").fetchall()
    data=[]
    for r in rows:
        rem=max(0,r["ordered_qty"]-r["delivered_qty"])
        reserved=rem
        if r["delivered_qty"]>=r["ordered_qty"]:status='<span class="badge green">Selesai</span>'
        elif r["delivered_qty"]>0:status='<span class="badge blue">Dikirim Sebagian</span>'
        else:status='<span class="badge amber">Siap Dikirim</span>'
        if rem and user["role_code"] in {"warehouse","owner"}:
            fields=f'<input type="hidden" name="so_id" value="{r["soid"]}"><input type="hidden" name="product_id" value="{r["product_id"]}"><input type="number" name="done_qty" value="{min(12,rem)}" min="1" max="{rem}" aria-label="Jumlah dikirim">'
            action=form("validate_delivery",fields,"Validasi Kirim","inline")
        elif rem:action='<span class="muted">Menunggu validasi Gudang</span>'
        elif user["role_code"] in {"finance","owner"}:action='<a href="/accounting" class="text-link">Siap Ditagihkan →</a>'
        else:action='<span class="muted">Selesai · menunggu Finance</span>'
        data.append([e(f'WH/OUT/{r["line_id"]:05d}'),e(r["order_number"]),f'<b>{e(r["customer"])}</b>',f'<span class="location-code">{e(r["location"])}</span>',e(r["sku"]),str(r["ordered_qty"]),str(reserved),str(r["delivered_qty"]),str(rem),status,action])
    return panel("Surat Jalan dan Pengiriman",table(["Nomor Surat Jalan","Nomor Pesanan","Pelanggan","Gudang Asal","SKU","Jumlah Pesanan","Sisa Dipesan","Terkirim","Belum Terkirim","Status","Tindakan"],data,"wide-delivery"),"Stok gudang diperbarui saat pengiriman divalidasi.")

def page_purchase():
    with db() as c:
        vendors=c.execute("SELECT id,code,name FROM partners WHERE partner_type='vendor' ORDER BY code").fetchall()
        choices=c.execute("SELECT vp.vendor_id,vp.product_id,vp.unit_price,vp.minimum_qty,p.sku,p.name,pa.code vendor_code,pa.name vendor_name FROM vendor_pricelist vp JOIN products p ON p.id=vp.product_id JOIN partners pa ON pa.id=vp.vendor_id WHERE p.is_active=1 ORDER BY pa.code,p.sku").fetchall()
        orders=c.execute("SELECT po.id,po.po_number,po.order_date,po.status,v.code vendor_code,v.name vendor_name,loc.code location_code,p.sku,l.ordered_qty,l.unit_price,l.subtotal,l.tax_amount,po.grand_total FROM purchase_orders po JOIN partners v ON v.id=po.partner_id JOIN locations loc ON loc.id=po.location_id JOIN purchase_order_lines l ON l.po_id=po.id JOIN products p ON p.id=l.product_id ORDER BY po.id DESC").fetchall()
    vendor_options=opts(vendors,"id",lambda r:f'{r["code"]} · {r["name"]}')
    product_options=''.join(f'<option value="{r["product_id"]}" data-vendor="{r["vendor_id"]}" data-price="{r["unit_price"]}" data-min="{r["minimum_qty"]}">{e(r["sku"])} · {e(r["name"])} · {money(r["unit_price"])} (min {r["minimum_qty"]})</option>' for r in choices)
    rows=[]
    for r in orders:
        if r["status"]=="rfq":action=form("confirm_po",f'<input type="hidden" name="po_id" value="{r["id"]}">',"Setujui Pesanan")
        elif r["status"] in {"confirmed","partially_received"}:action=f'<a class="btn" href="/receipt">Proses Penerimaan →</a>'
        else:action=badge("done")
        rows.append([e(r["po_number"]),e(r["order_date"]),e(r["vendor_code"]+" · "+r["vendor_name"]),e(r["location_code"]),e(r["sku"])+f' ({r["ordered_qty"]} pcs)',money(r["unit_price"]),money(r["subtotal"]),money(r["tax_amount"]),money(r["grand_total"]),badge(r["status"]),action])
    modal=f'''<button class="btn" onclick="document.getElementById('modalNewPO').classList.remove('hidden')">+ Buat Pesanan Pembelian</button>
    <div id="modalNewPO" class="modal hidden"><section class="modal-card"><h2>Pesanan Pembelian Baru</h2><p>Harga mengikuti daftar harga pemasok. Persediaan bertambah setelah barang diterima dan diperiksa.</p>
    <form method="post" action="/action"><input type="hidden" name="action" value="create_po"><input type="hidden" name="request_key" value="{secrets.token_urlsafe(24)}">
    <div class="formgrid"><div class="field"><label>Pemasok</label><select id="purchaseVendor" name="partner_id" required onchange="filterPricelistProducts()">{vendor_options}</select></div>
    <div class="field"><label>Gudang penerimaan</label><select name="location_id"><option value="1">WH-PKU · Gudang Pusat Pekanbaru</option></select></div>
    <div class="field"><label>Produk dan harga pemasok</label><select id="purchaseProduct" name="product_id" required onchange="syncVendorPrice()">{product_options}</select></div>
    <div class="field"><label>Kuantitas · pcs</label><input id="purchaseQty" name="ordered_qty" type="number" value="100" min="1" required></div>
    <div class="field"><label>Harga satuan · sebelum PPN</label><input id="vendorPrice" readonly></div></div>
    <div class="modal-actions"><button type="button" class="gray" onclick="document.getElementById('modalNewPO').classList.add('hidden')">Batal</button><button type="submit">Simpan Pesanan</button></div></form></section></div>
    <script>function filterPricelistProducts(){{const v=document.getElementById('purchaseVendor').value,s=document.getElementById('purchaseProduct');let first=null;for(const o of s.options){{o.hidden=o.dataset.vendor!==v;o.disabled=o.hidden;if(!o.disabled&&!first)first=o}}if(!s.selectedOptions.length||s.selectedOptions[0].disabled)s.value=first?first.value:'';syncVendorPrice()}}function syncVendorPrice(){{const s=document.getElementById('purchaseProduct'),o=s.selectedOptions[0];document.getElementById('vendorPrice').value=o?'Rp '+new Intl.NumberFormat('id-ID').format(+o.dataset.price):'';document.getElementById('purchaseQty').min=o?o.dataset.min:1}}filterPricelistProducts()</script>'''
    return panel("Pesanan Pembelian ke Pemasok",modal,"Pilih pemasok dan produk untuk membuat pesanan pembelian.")+panel("Daftar Pesanan Pembelian",table(["Nomor Pesanan","Tanggal","Pemasok","Gudang","Produk & Jumlah","Harga Satuan","Subtotal","Pajak","Total","Status","Tindakan"],rows),"Persediaan bertambah setelah barang diterima dan diperiksa.")

def page_receipt(user):
    with db() as c: rows=c.execute("SELECT po.id poid,po.po_number,po.status,p.code,p.name vendor,l.product_id,l.ordered_qty,l.received_qty,pr.sku FROM purchase_orders po JOIN partners p ON p.id=po.partner_id JOIN purchase_order_lines l ON l.po_id=po.id JOIN products pr ON pr.id=l.product_id WHERE po.status IN ('confirmed','partially_received') ORDER BY po.id DESC").fetchall()
    data=[]
    for r in rows:
        rem=r["ordered_qty"]-r["received_qty"]; fs=f'<input type="hidden" name="po_id" value="{r["poid"]}"><input type="hidden" name="product_id" value="{r["product_id"]}"><input name="received_qty" type="number" min="1" max="{rem}" value="{rem}"><input name="accepted_qty" type="number" min="0" value="{rem}"><input name="rejected_qty" type="number" min="0" value="0">'
        process=form("validate_receipt",fs,"Simpan QC","inline") if user["role_code"] in {"warehouse","procurement","owner"} else '<span class="muted">Menunggu proses Gudang/QC</span>'
        data.append([e(r["po_number"]),e(r["code"]+" · "+r["vendor"]),e(r["sku"]),f'{r["received_qty"]}/{r["ordered_qty"]}',process])
    return panel("Penerimaan dan Pemeriksaan Barang",table(["Nomor Pesanan","Pemasok","SKU","Diterima/Pesan","Jumlah datang · layak · ditolak"],data),"Catat hasil pemeriksaan sebelum barang masuk persediaan.")

def page_accounting():
    with db() as c:
        sales=c.execute("SELECT so.id,so.order_number,p.name customer FROM sales_orders so JOIN partners p ON p.id=so.partner_id WHERE EXISTS(SELECT 1 FROM sales_order_lines l WHERE l.order_id=so.id AND l.delivered_qty>l.invoiced_qty)").fetchall()
        pos=c.execute("SELECT po.id,po.po_number,p.name vendor FROM purchase_orders po JOIN partners p ON p.id=po.partner_id WHERE EXISTS(SELECT 1 FROM purchase_order_lines l WHERE l.po_id=po.id AND l.accepted_qty>l.billed_qty)").fetchall()
        invoices=c.execute("SELECT i.*,p.name partner FROM account_invoices i LEFT JOIN partners p ON p.id=i.partner_id ORDER BY i.id DESC").fetchall()
    f1='<div class="field"><label>SO terkirim</label><select name="so_id">'+opts(sales,"id",lambda r:f'{r["order_number"]} · {r["customer"]}')+'</select></div>'
    f2='<div class="field"><label>PO lolos QC</label><select name="po_id">'+opts(pos,"id",lambda r:f'{r["po_number"]} · {r["vendor"]}')+'</select></div>'
    invrows=[]
    for r in invoices:
        if r["invoice_type"] in {"customer_invoice","vendor_bill"} and r["amount_residual"]>0:
            f=f'<input type="hidden" name="invoice_id" value="{r["id"]}"><input name="amount" type="number" min="1" max="{r["amount_residual"]}" value="{r["amount_residual"]}"><select name="journal_code"><option value="1010">Bank</option><option value="1020">Kas</option></select>'
            action=form("register_payment",f,"Catat")
        else: action="—"
        kind={"customer_invoice":"Tagihan pelanggan","vendor_bill":"Tagihan pemasok","customer_refund":"Pengembalian pelanggan"}.get(r["invoice_type"],r["invoice_type"])
        invrows.append([e(r["invoice_number"]),e(r["partner"] or "—"),e(kind),money(r["amount_total"]),money(r["amount_residual"]),badge(r["status"]),action])
    return '<div class="two">'+panel("Tagihan Pelanggan",form("create_customer_invoice",f1,"Terbitkan Tagihan") if sales else '<p class=note>Belum ada barang terkirim yang dapat ditagihkan.</p>')+panel("Tagihan Pemasok",form("create_vendor_bill",f2,"Terbitkan Tagihan") if pos else '<p class=note>Belum ada barang lolos pemeriksaan yang dapat ditagihkan.</p>')+'</div>'+panel("Tagihan dan Pembayaran",table(["Nomor","Mitra","Jenis","Total","Sisa","Status","Pembayaran"],invrows))

def page_pos():
    with db() as c:
        sess=c.execute("SELECT s.*,l.code location FROM pos_sessions s JOIN locations l ON l.id=s.location_id WHERE s.status IN ('opened','pending_approval') ORDER BY s.id DESC").fetchone()
        location_id=int(sess["location_id"]) if sess else 2
        products=c.execute("SELECT p.id,p.sku,p.name,p.sales_price,COALESCE(s.on_hand_qty,0)-COALESCE(s.reserved_qty,0) avail,COALESCE(pc.name,'Umum') category FROM products p LEFT JOIN stock_quants s ON s.product_id=p.id AND s.location_id=? LEFT JOIN product_categories pc ON pc.id=p.category_id WHERE p.is_active=1 ORDER BY p.name",(location_id,)).fetchall()
        locations=c.execute("SELECT id,code,name FROM locations WHERE id IN (2,3)").fetchall()
    style=r'''<style>
.pos-open{max-width:780px;margin:30px auto}.pos-open h2{font-size:18px;margin:0 0 6px}.pos-open p{color:#64748b;font-size:12px;margin:0 0 18px}.pos-open .panel-body{padding:20px}.pos-session{display:flex;align-items:center;justify-content:space-between;gap:14px}.pos-session-info{display:flex;align-items:center;gap:12px}.pos-session-mark{width:42px;height:42px;border-radius:12px;background:#f3edf3;color:#714b67;display:grid;place-items:center;font-size:20px}.pos-session-info strong,.pos-session-info small{display:block}.pos-session-info small{color:#ffffffbb;font-size:10px;margin-top:3px}.pos-session-actions{display:flex;gap:7px;align-items:center}.pos-session-actions .btn{background:#ffffff20;color:#fff;border:1px solid #ffffff35}.pos-shell{display:grid;grid-template-columns:minmax(0,1fr) 370px;gap:18px;align-items:start}.pos-catalog{min-width:0}.pos-toolbar{display:flex;gap:10px;margin-bottom:14px}.pos-search{flex:1;min-width:180px}.pos-category{width:210px}.pos-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(185px,1fr));gap:12px}.pos-product{background:#fff;border:1px solid #e2e8f0;border-radius:11px;padding:14px;display:flex;flex-direction:column;min-height:196px;transition:border-color .15s,box-shadow .15s}.pos-product:hover{border-color:#c4b5fd;box-shadow:0 5px 16px #33415512}.pos-product-top{display:flex;justify-content:space-between;align-items:center;gap:6px}.pos-sku{font-size:10px;font-weight:800;color:#714b67}.pos-stock{font-size:9px;background:#f1f5f9;color:#475569;padding:4px 6px;border-radius:5px;white-space:nowrap}.pos-stock.low{background:#fff7ed;color:#c2410c}.pos-product h3{font-size:13px;line-height:1.4;margin:13px 0 4px;color:#1e293b}.pos-product-category{font-size:10px;color:#64748b}.pos-price{font-size:15px;font-weight:800;color:#111827;margin:12px 0}.pos-product button{margin-top:auto;width:100%;padding:9px;background:#714b67}.pos-product button:disabled{background:#e2e8f0;color:#64748b;cursor:not-allowed}.pos-cart{position:sticky;top:74px;background:white;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 3px 14px #0f172a0a;overflow:hidden}.pos-cart-head{padding:15px 16px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between}.pos-cart-head h2{font-size:14px;margin:0}.pos-cart-head span{font-size:10px;color:#64748b}.pos-cart-items{padding:8px 14px;max-height:38vh;overflow:auto;min-height:90px}.pos-empty{text-align:center;padding:24px 8px;color:#94a3b8;font-size:11px}.pos-cart-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px;padding:10px 0;border-bottom:1px solid #f1f5f9}.pos-cart-name{font-size:11px;font-weight:700;color:#1e293b}.pos-cart-sub{font-size:10px;color:#64748b;margin-top:3px}.pos-cart-price{font-size:11px;font-weight:750;text-align:right}.pos-cart-controls{display:flex;align-items:center;gap:6px;margin-top:6px}.pos-qty-btn,.pos-remove{background:#f1f5f9;color:#334155;padding:3px 8px;border:0;border-radius:5px;font-size:11px}.pos-remove{color:#be123c;background:transparent;padding:3px}.pos-summary{padding:11px 16px;border-top:1px solid #e2e8f0}.pos-total-line{display:flex;justify-content:space-between;gap:10px;padding:4px 0;color:#64748b;font-size:11px}.pos-total-line.grand{padding-top:9px;margin-top:5px;border-top:1px solid #e2e8f0;color:#111827;font-size:15px;font-weight:800}.pos-payment{padding:0 16px 16px}.pos-payment .field{margin:9px 0}.pos-change{font-size:10px;color:#047857;margin-top:5px}.pos-submit{width:100%;padding:12px;background:#047857;font-size:12px}.pos-submit:hover{background:#065f46}.pos-submit:disabled{background:#cbd5e1;color:#64748b;cursor:not-allowed}.pos-shortcuts{display:flex;justify-content:space-between;margin-top:10px;font-size:10px}.pos-shortcuts a{color:#714b67;font-weight:700;text-decoration:none}.pos-shortcuts a:hover{text-decoration:underline}.pos-no-results{grid-column:1/-1;padding:28px;text-align:center;color:#64748b;font-size:12px}@media(max-width:1000px){.pos-shell{grid-template-columns:minmax(0,1fr) 330px;gap:12px}.pos-grid{grid-template-columns:repeat(auto-fill,minmax(165px,1fr))}}@media(max-width:760px){.pos-shell{grid-template-columns:1fr}.pos-cart{position:static}.pos-cart-items{max-height:none}.pos-toolbar{flex-direction:column}.pos-category{width:100%}.pos-session{align-items:flex-start;flex-direction:column}.pos-session-actions{width:100%}.pos-session-actions a{flex:1;text-align:center}}</style>'''
    if not sess:
        fields='<div class="field"><label>Lokasi toko</label><select name="location_id" required>'+opts(locations,"id",lambda r:f'{r["code"]} · {r["name"]}')+'</select></div><div class="field"><label>Saldo awal kas</label><input type="number" name="opening_cash" value="200000" min="0" step="1" required></div>'
        open_body=f'<div class="pos-open"><h2>Mulai giliran kasir</h2><p>Pilih lokasi dan masukkan saldo kas awal sebelum melayani transaksi.</p>{form("open_pos_session",f"<div class=\"formgrid\">{fields}</div>","Buka Kasir")}</div>'
        return style+panel("Kasir POS",open_body)
    if sess["status"]!="opened":
        return style+panel("Kasir POS",f'<div class="panel-body"><h2>Penutupan menunggu persetujuan</h2><p>Sesi {e(sess["session_number"])} · {e(sess["location"])}</p><p>Finance perlu memeriksa selisih kas sebelum sesi selesai.</p><a class="btn" href="/pos_close">Buka penutupan kas →</a></div>')
    categories=sorted({r["category"] for r in products})
    category_options='<option value="">Semua kategori</option>'+''.join(f'<option value="{e(cat)}">{e(cat)}</option>' for cat in categories)
    product_cards=''.join(f'''<article class="pos-product" data-product data-search="{e((r["sku"]+" "+r["name"]).lower())}" data-category="{e(r["category"])}">
        <div class="pos-product-top"><span class="pos-sku">{e(r["sku"])}</span><span class="pos-stock{" low" if r["avail"]<6 else ""}">{int(r["avail"])} tersedia</span></div>
        <h3>{e(r["name"])}</h3><span class="pos-product-category">{e(r["category"])}</span><strong class="pos-price">{money(r["sales_price"])}</strong>
        <button type="button" data-add="{r["id"]}" data-sku="{e(r["sku"])}" data-name="{e(r["name"])}" data-price="{r["sales_price"]}" data-avail="{int(r["avail"])}"{" disabled" if r["avail"]<=0 else ""}>{"Stok habis" if r["avail"]<=0 else "Tambah ke keranjang"}</button></article>''' for r in products)
    header=f'''<div class="pos-session"><div class="pos-session-info"><span class="pos-session-mark">RM</span><span><strong>{e(sess["location"])} · Kasir aktif</strong><small>Sesi {e(sess["session_number"])} · Saldo awal {money(sess["opening_cash"])}</small></span></div><div class="pos-session-actions"><a class="btn" href="/pos_history">Riwayat struk</a><a class="btn" href="/pos_close">Tutup sesi</a></div></div>'''
    cart_form=f'''<aside class="pos-cart"><div class="pos-cart-head"><h2>Keranjang</h2><span id="cartCount">0 barang</span></div><div class="pos-cart-items" id="cartItems"><div class="pos-empty">Belum ada barang. Pilih produk untuk memulai transaksi.</div></div>
        <div class="pos-summary"><div class="pos-total-line"><span>Subtotal</span><b id="subtotalView">Rp 0</b></div><div class="pos-total-line"><span>Pajak</span><b id="taxView">Rp 0</b></div><div class="pos-total-line grand"><span>Total</span><b id="grandView">Rp 0</b></div></div>
        <form id="checkout" class="pos-payment" method="post" action="/action"><input type="hidden" name="action" value="pos_checkout"><input type="hidden" name="request_key" value="{secrets.token_urlsafe(24)}"><input type="hidden" name="session_id" value="{sess["id"]}"><input type="hidden" id="cart_json" name="cart_json">
        <div class="field"><label for="method">Pembayaran</label><select name="payment_method" id="method"><option value="cash">Tunai</option><option value="card">Kartu</option><option value="bank">Transfer bank</option></select></div>
        <div class="field" id="tenderWrap"><label for="cashTender">Uang diterima</label><div class="inline"><input id="cashTender" type="number" name="cash_tendered" min="0" step="1" value="0" style="width:auto;flex:1"><button type="button" class="gray" id="exactCash">Uang pas</button></div><div class="pos-change" id="changeView">Kembalian Rp 0</div><p class="note" id="cashError" hidden>Uang yang diterima belum mencukupi.</p></div>
        <button class="pos-submit" id="checkoutBtn" type="submit" disabled>Selesaikan pembayaran</button>
        </form></aside>'''
    body=f'''{style}<section class="panel"><div class="panel-body">{header}</div></section><div class="pos-shell"><section class="pos-catalog"><div class="pos-toolbar"><input class="pos-search" type="search" id="productSearch" placeholder="Cari nama produk atau SKU" aria-label="Cari produk"><select class="pos-category" id="categoryFilter" aria-label="Pilih kategori">{category_options}</select></div><div class="pos-grid" id="posGrid">{product_cards}<div class="pos-no-results" id="posNoResults" hidden>Produk tidak ditemukan.</div></div></section>{cart_form}</div>'''
    js=r'''<script>
(function(){
const cart={}, fmt=new Intl.NumberFormat('id-ID');
const idr=v=>Math.floor(v+0.5), moneyText=v=>'Rp '+fmt.format(v);
const safe=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const list=document.getElementById('cartItems'), tender=document.getElementById('cashTender');
let lastAutoTender='0', total=0;
function refresh(){
 const items=Object.values(cart), qty=items.reduce((n,x)=>n+x.qty,0), subtotal=items.reduce((n,x)=>n+x.price*x.qty,0), tax=items.reduce((n,x)=>n+idr(x.price*x.qty*.11),0); total=subtotal+tax;
 document.getElementById('cart_json').value=JSON.stringify(items.map(x=>({id:x.id,qty:x.qty})));
 document.getElementById('cartCount').textContent=qty+' barang';
 document.getElementById('subtotalView').textContent=moneyText(subtotal); document.getElementById('taxView').textContent=moneyText(tax); document.getElementById('grandView').textContent=moneyText(total);
 document.getElementById('checkoutBtn').disabled=!items.length;
 if(!items.length){list.innerHTML='<div class="pos-empty">Belum ada barang. Pilih produk untuk memulai transaksi.</div>'}
 else{list.innerHTML=items.map(x=>'<div class="pos-cart-row"><div><div class="pos-cart-name">'+safe(x.name)+'</div><div class="pos-cart-sub">'+safe(x.sku)+' · '+moneyText(x.price)+'</div><div class="pos-cart-controls"><button type="button" class="pos-qty-btn" data-cart-action="minus" data-id="'+x.id+'" aria-label="Kurangi '+safe(x.name)+'">−</button><b>'+x.qty+'</b><button type="button" class="pos-qty-btn" data-cart-action="plus" data-id="'+x.id+'" aria-label="Tambah '+safe(x.name)+'">+</button><button type="button" class="pos-remove" data-cart-action="remove" data-id="'+x.id+'">Hapus</button></div></div><strong class="pos-cart-price">'+moneyText(x.price*x.qty)+'</strong></div>').join('')}
 if(tender.value===''||tender.value===lastAutoTender){tender.value=String(total);lastAutoTender=String(total)}
 updateCash();
}
function updateCash(){const method=document.getElementById('method').value, cash=Number(tender.value||0);document.getElementById('tenderWrap').hidden=method!=='cash';document.getElementById('changeView').textContent='Kembalian '+moneyText(Math.max(0,cash-total));document.getElementById('exactCash').hidden=method!=='cash';}
document.querySelectorAll('[data-add]').forEach(b=>b.addEventListener('click',()=>{const id=b.dataset.add;cart[id]??={id:Number(id),sku:b.dataset.sku,name:b.dataset.name,price:Number(b.dataset.price),avail:Number(b.dataset.avail),qty:0};if(cart[id].qty>=cart[id].avail)return;cart[id].qty++;refresh()}));
list.addEventListener('click',ev=>{const b=ev.target.closest('[data-cart-action]');if(!b)return;const x=cart[b.dataset.id];if(!x)return;if(b.dataset.cartAction==='remove'||(b.dataset.cartAction==='minus'&&x.qty<=1))delete cart[b.dataset.id];else if(b.dataset.cartAction==='minus')x.qty--;else if(b.dataset.cartAction==='plus'&&x.qty<x.avail)x.qty++;refresh()});
document.getElementById('productSearch').addEventListener('input',filterProducts);document.getElementById('categoryFilter').addEventListener('change',filterProducts);
function filterProducts(){const term=document.getElementById('productSearch').value.trim().toLowerCase(),cat=document.getElementById('categoryFilter').value;let shown=0;document.querySelectorAll('[data-product]').forEach(card=>{const match=card.dataset.search.includes(term)&&(!cat||card.dataset.category===cat);card.hidden=!match;if(match)shown++});document.getElementById('posNoResults').hidden=shown>0;}
document.getElementById('method').addEventListener('change',updateCash);tender.addEventListener('input',()=>{lastAutoTender='';updateCash()});document.getElementById('exactCash').addEventListener('click',()=>{tender.value=String(total);lastAutoTender=String(total);updateCash()});
document.getElementById('checkout').addEventListener('submit',ev=>{if(!Object.keys(cart).length){ev.preventDefault();return}if(document.getElementById('method').value==='cash'&&Number(tender.value||0)<total){ev.preventDefault();const error=document.getElementById('cashError');error.hidden=false;tender.focus()} });
refresh();
})();
</script>'''
    return header+body+js

def page_pos_close(user):
    with db() as c: s=c.execute("SELECT s.*,l.code FROM pos_sessions s JOIN locations l ON l.id=s.location_id WHERE s.status IN ('opened','pending_approval') ORDER BY s.id DESC").fetchone()
    if not s:return panel("Penutupan kasir","Tidak ada sesi terbuka.")
    content=f'<p>Sesi {e(s["session_number"])} · {e(s["code"])}</p><p>Kas yang diharapkan: <b>{money(s["expected_cash"])}</b></p>'
    if s["status"]=="opened": content+=form("close_pos_session",f'<input type="hidden" name="session_id" value="{s["id"]}"><div class="field"><label>Kas fisik</label><input type="number" name="counted_cash" value="{s["expected_cash"]}" min="0"></div>',"Hitung dan Tutup Sesi")
    else:
        content+=f'<p>Status: {badge(s["status"])} · Selisih {money(abs(s["cash_variance"]))}</p>'
        if user["role_code"] in {"finance","owner"}:content+=form("approve_pos_close",f'<input type="hidden" name="session_id" value="{s["id"]}">',"Finance: setujui dan tutup")
        else:content+='<p class="note">Menunggu pemeriksaan dan persetujuan Finance.</p>'
    return panel("Hitung Kas dan Persetujuan",content,"Selisih nol ditutup langsung. Jika ada selisih, Finance memeriksa sebelum penutupan selesai.")

def page_pos_history():
    with db() as c: rows=c.execute("SELECT o.*,l.code FROM pos_orders o JOIN locations l ON l.id=o.location_id ORDER BY o.id DESC").fetchall()
    method={"cash":"Tunai","card":"Kartu","bank":"Transfer bank"}
    return panel("Riwayat Transaksi",table(["Nomor","Lokasi","Total","Pembayaran","Status","Struk"],[[e(r["order_number"]),e(r["code"]),money(r["grand_total"]),method.get(r["payment_method"],r["payment_method"]),badge(r["status"]),f'<a class=btn href="/pos_receipt/{r["id"]}">Lihat / Cetak</a>'] for r in rows]))

def page_returns(user):
    with db() as c:
        pos=c.execute("SELECT * FROM pos_orders WHERE status='paid' ORDER BY id DESC").fetchall(); pl=c.execute("SELECT l.*,p.sku,p.name product FROM pos_order_lines l JOIN products p ON p.id=l.product_id").fetchall()
        so=c.execute("SELECT so.*,p.code,p.name customer FROM sales_orders so JOIN partners p ON p.id=so.partner_id WHERE so.status IN ('done','delivered_partial') ORDER BY so.id DESC").fetchall(); sl=c.execute("SELECT l.*,p.sku,p.name product FROM sales_order_lines l JOIN products p ON p.id=l.product_id WHERE l.delivered_qty>0").fetchall()
        pr=c.execute("SELECT d.source_id,l.source_line_id,SUM(l.qty) qty FROM return_documents d JOIN return_lines l ON l.return_id=d.id WHERE d.source_type='pos' GROUP BY d.source_id,l.source_line_id").fetchall(); br=c.execute("SELECT d.source_id,l.source_line_id,SUM(l.qty) qty FROM return_documents d JOIN return_lines l ON l.return_id=d.id WHERE d.source_type='b2b' GROUP BY d.source_id,l.source_line_id").fetchall()
    pr={(r["source_id"],r["source_line_id"]):r["qty"] for r in pr}; br={(r["source_id"],r["source_line_id"]):r["qty"] for r in br}
    pforms=[]; bforms=[]
    for o in pos:
        opts2=''.join(f'<option value="{l["id"]}">{e(l["sku"])} · sisa {l["qty"]-pr.get((o["id"],l["id"]),0)}</option>' for l in pl if l["order_id"]==o["id"] and l["qty"]>pr.get((o["id"],l["id"]),0))
        if opts2:
            fs=f'<input type="hidden" name="source_order_id" value="{o["id"]}"><label>Struk {e(o["order_number"])}</label><select name="line_id">{opts2}</select><input name="return_qty" type="number" min="1" value="1"><select name="condition"><option value="resalable">Layak jual</option><option value="damaged">Rusak</option></select>'
            pforms.append(form("process_pos_refund",fs,"Proses Pengembalian"))
    for o in so:
        opts2=''.join(f'<option value="{l["id"]}">{e(l["sku"])} · sisa {l["delivered_qty"]-br.get((o["id"],l["id"]),0)}</option>' for l in sl if l["order_id"]==o["id"] and l["delivered_qty"]>br.get((o["id"],l["id"]),0))
        if opts2:
            fs=f'<input type="hidden" name="source_order_id" value="{o["id"]}"><label>SO {e(o["order_number"])} · {e(o["customer"])}</label><select name="line_id">{opts2}</select><input name="return_qty" type="number" min="1" value="1"><select name="condition"><option value="resalable">Layak jual</option><option value="damaged">Rusak</option></select>'
            bforms.append(form("process_b2b_return",fs,"Proses Retur Pesanan"))
    with db() as c: history=c.execute("SELECT d.return_number,d.source_type,d.source_id,l.qty,l.condition,d.status FROM return_documents d JOIN return_lines l ON l.return_id=d.id ORDER BY d.id DESC LIMIT 30").fetchall()
    pos_content=''.join(pforms) if user["role_code"] in {"cashier","finance","owner"} else '<p class="note">Refund struk POS hanya dapat diproses Kasir atau Finance.</p>'
    b2b_content=''.join(bforms) if user["role_code"] in {"warehouse","finance","owner"} else '<p class="note">Retur pesanan diproses Gudang atau Finance.</p>'
    source_type={"pos":"Penjualan toko","b2b":"Pesanan pelanggan"}; condition={"resalable":"Layak jual","damaged":"Rusak"}
    return '<div class="two">'+panel("Pengembalian dari Struk Kasir",pos_content or '<p>Belum ada struk yang dapat dikembalikan.</p>')+panel("Pengembalian Pesanan Pelanggan",b2b_content or '<p>Belum ada pesanan terkirim yang dapat dikembalikan.</p>')+'</div>'+panel("Riwayat Pengembalian",table(["Nomor","Sumber","Referensi","Jumlah","Kondisi","Status"],[[e(r["return_number"]),source_type.get(r["source_type"],r["source_type"]),e(r["source_id"]),str(r["qty"]),condition.get(r["condition"],r["condition"]),badge(r["status"])] for r in history]),"Kondisi barang dicatat saat diperiksa. Barang layak jual menambah kembali persediaan.")

def page_stock(user):
    with db() as c:
        rows=c.execute("SELECT p.sku,p.name,l.code,s.on_hand_qty,s.reserved_qty,s.on_hand_qty-s.reserved_qty available FROM stock_quants s JOIN products p ON p.id=s.product_id JOIN locations l ON l.id=s.location_id ORDER BY p.sku,l.id").fetchall()
        products=c.execute("SELECT id,sku,name FROM products WHERE is_active=1 ORDER BY sku").fetchall()
        locations=c.execute("SELECT id,code,name FROM locations ORDER BY id").fetchall()
        transfers=c.execute("SELECT t.transfer_number,p.sku,p.name src,fl.code from_code,tl.code to_code,t.quantity,t.status,t.created_at,u.username FROM inventory_transfers t JOIN products p ON p.id=t.product_id JOIN locations fl ON fl.id=t.from_location_id JOIN locations tl ON tl.id=t.to_location_id LEFT JOIN users u ON u.id=t.created_by ORDER BY t.id DESC LIMIT 50").fetchall()
    fs='<div class="field"><label>Produk</label><select name="product_id">'+opts(products,"id",lambda r:f'{r["sku"]} · {r["name"]}')+'</select></div><div class="field"><label>Dari lokasi</label><select name="from_location_id">'+opts(locations,"id",lambda r:f'{r["code"]} · {r["name"]}')+'</select></div><div class="field"><label>Ke lokasi</label><select name="to_location_id">'+opts(locations,"id",lambda r:f'{r["code"]} · {r["name"]}')+'</select></div><div class="field"><label>Jumlah pcs</label><input type="number" name="quantity" min="1" value="1" required></div>'
    transfer_form=form("create_stock_transfer",f'<div class="formgrid">{fs}</div>',"Simpan Transfer") if user["role_code"] in {"warehouse","owner"} else '<p class="note">Mutasi antar lokasi hanya dapat diproses oleh tim Gudang.</p>'
    transfer_rows=[[e(r["transfer_number"]),e(r["sku"]),e(r["from_code"]),e(r["to_code"]),str(r["quantity"]),badge(r["status"]),e(r["username"] or "-"),e(r["created_at"])] for r in transfers]
    stock_rows=[[e(r["sku"]),e(r["name"]),e(r["code"]),str(r["on_hand_qty"]),str(r["reserved_qty"]),str(r["available"])] for r in rows]
    transfer_panel=panel("Transfer antar lokasi",transfer_form,"Pilih barang dan lokasi tujuan. Stok yang tersedia akan diperiksa sebelum disimpan.") if user["role_code"] in {"warehouse","owner"} else ""
    return transfer_panel+panel("Persediaan per lokasi",table(["SKU","Produk","Lokasi","Stok Fisik","Dipesan","Tersedia"],stock_rows))+panel("Riwayat Mutasi",table(["Nomor Mutasi","SKU","Dari","Ke","Jumlah","Status","Pengguna","Waktu"],transfer_rows))
def page_products():
    with db() as c: rows=c.execute("SELECT p.*,c.name category FROM products p LEFT JOIN product_categories c ON c.id=p.category_id ORDER BY p.sku").fetchall()
    return panel("Katalog Produk",table(["SKU","Produk","Ukuran","Kategori","Harga jual","Biaya"],[[e(r["sku"]),e(r["name"]),e(r["size"]),e(r["category"]),money(r["sales_price"]),money(r["cost_price"])] for r in rows]))
def page_contacts():
    with db() as c: rows=c.execute("SELECT * FROM partners ORDER BY partner_type,code").fetchall()
    return panel("Pelanggan dan Pemasok",table(["Kode","Nama","Jenis","Kota","Batas kredit","Termin pembayaran"],[[e(r["code"]),e(r["name"]),"Pelanggan" if r["partner_type"]=="customer" else "Pemasok",e(r["city"]),money(r["credit_limit"]),e(r["payment_terms"])] for r in rows]))
def page_audit():
    with db() as c: rows=c.execute("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 150").fetchall()
    return panel("Riwayat Aktivitas",table(["Pengguna","Aktivitas","Bagian","Referensi","Keterangan","Waktu"],[[e(r["actor_username"]),e(r["action"].replace("_"," ").title()),e(r["entity_name"].replace("_"," ").title()),e(r["entity_id"]),e(r["new_values"]),e(r["created_at"])] for r in rows]))


def receipt_page(order_id):
    with db() as c:
        o=c.execute("SELECT o.*,s.session_number,u.full_name cashier,l.name location_name FROM pos_orders o LEFT JOIN pos_sessions s ON s.id=o.session_id LEFT JOIN users u ON u.id=s.user_id JOIN locations l ON l.id=o.location_id WHERE o.id=?",(order_id,)).fetchone()
        lines=c.execute("SELECT l.*,p.name product,p.sku FROM pos_order_lines l JOIN products p ON p.id=l.product_id WHERE l.order_id=?",(order_id,)).fetchall()
    if not o:return page_start("Struk")+'<main><section class="panel"><h1>Struk tidak ditemukan</h1></section></main></body></html>'
    details=''.join(f'<p>{e(r["product"])}<br><small>{e(r["sku"])} · {r["qty"]} × {money(r["unit_price"])}</small></p>' for r in lines)
    cash=f'<p>Tunai diterima <span style="float:right">{money(o["cash_tendered"])}</span></p><p>Kembalian <span style="float:right">{money(o["change_amount"])}</span></p>' if o["payment_method"]=="cash" else ''
    return page_start("Struk POS")+f'<main style="max-width:480px"><section class="panel" id="receipt"><div style="text-align:center"><h2>RANTAU MART</h2>{e(o["location_name"])}<p>Struk Pembayaran</p></div><hr><p>No struk <span style="float:right">{e(o["order_number"])}</span></p><p>Kasir <span style="float:right">{e(o["cashier"] or "-")}</span></p><hr>{details}<hr><p>Subtotal <span style="float:right">{money(o["total_amount"])}</span></p><p>PPN <span style="float:right">{money(o["tax_amount"])}</span></p><h3>Total <span style="float:right">{money(o["grand_total"])}</span></h3><p>Metode <span style="float:right">{e(o["payment_method"])}</span></p>{cash}<hr><div style="text-align:center">Terima kasih telah berbelanja</div></section><button onclick="window.print()">Cetak Struk</button> <a class="btn gray" href="/pos_history">Riwayat</a></main></body></html>'

def do_action(action,f,u):
    if action=="logout":return "logout","Anda berhasil keluar."
    if action=="reset_baseline":
        database_url=os.environ.get("DATABASE_URL")
        if database_url:
            from postgres_store import reset_postgres
            reset_postgres(database_url, BASELINE)
        else:
            temp=DB.with_suffix(".reset.tmp"); shutil.copy2(BASELINE,temp); os.replace(temp,DB)
        with db() as c:audit(c,u,"RESET_BASELINE","system","baseline","Progress transaksi dikembalikan ke data awal.","previous_progress=cleared")
        return "dashboard","Progress berhasil direset ke data awal."
    with db() as c:
        if action=="change_password":
            current=one(f,"current_password"); new=one(f,"new_password"); confirm=one(f,"confirm_password")
            row=c.execute("SELECT password_hash FROM users WHERE id=? AND is_active=1",(u["id"],)).fetchone()
            if not row or not verify_password(u["username"],row["password_hash"],current):raise RuleError("Kata sandi saat ini tidak sesuai.")
            if len(new)<12:raise RuleError("Kata sandi baru minimal 12 karakter.")
            if new!=confirm:raise RuleError("Ulangi kata sandi baru dengan benar.")
            if secrets.compare_digest(current,new):raise RuleError("Kata sandi baru harus berbeda dari kata sandi saat ini.")
            encoded=hash_password(new); c.execute("UPDATE users SET password_hash=? WHERE id=?",(encoded,u["id"]))
            audit(c,u,"CHANGE_PASSWORD","users",u["username"],"Kata sandi akun diperbarui.")
            if BASELINE.exists() and not os.environ.get("DATABASE_URL"):
                base=sqlite3.connect(BASELINE)
                try:base.execute("UPDATE users SET password_hash=? WHERE username=?",(encoded,u["username"]));base.commit()
                finally:base.close()
            return "password","Kata sandi berhasil diperbarui."
        if action=="create_lead":
            name=one(f,"lead_name").strip(); pid=n(one(f,"partner_id"),"pelanggan",1); amount=n(one(f,"expected_revenue",0),"perkiraan pendapatan",0)
            if not name or not c.execute("SELECT 1 FROM partners WHERE id=? AND partner_type='customer'",(pid,)).fetchone():raise RuleError("Nama lead atau pelanggan tidak valid.")
            seq=c.execute("SELECT COALESCE(MAX(id),0)+1 FROM crm_leads").fetchone()[0]; no=f"LEAD-{int(seq):04d}"
            c.execute("INSERT INTO crm_leads(lead_number,partner_id,name,expected_revenue,stage) VALUES(?,?,?,?,'lead')",(no,pid,name,amount)); audit(c,u,"CREATE_LEAD","crm_leads",no,"Lead dibuat.")
            return "crm",f"Lead {no} tersimpan."
        if action=="convert_lead":
            lead_id=n(one(f,"lead_id"),"lead",1); cur=c.execute("UPDATE crm_leads SET stage='opportunity' WHERE id=? AND stage='lead'",(lead_id,))
            if cur.rowcount!=1:raise RuleError("Lead sudah diproses atau tidak ditemukan.")
            row=c.execute("SELECT lead_number FROM crm_leads WHERE id=?",(lead_id,)).fetchone(); audit(c,u,"CONVERT_LEAD","crm_leads",row["lead_number"],"Lead menjadi opportunity.")
            return "crm",f"{row['lead_number']} menjadi Opportunity."
        if action=="create_quotation":
            pid=n(one(f,"partner_id"),"pelanggan",1); lead_id=n(one(f,"lead_id",0),"lead",0); cust=c.execute("SELECT * FROM partners WHERE id=? AND partner_type='customer'",(pid,)).fetchone()
            lead=c.execute("SELECT * FROM crm_leads WHERE id=? AND partner_id=?",(lead_id,pid)).fetchone() if lead_id else None
            if not cust or (lead_id and (not lead or lead["stage"]!="opportunity")):raise RuleError("Pelanggan atau opportunity sumber tidak valid.")
            pids=f.get("product_id[]",f.get("product_id",[])); qtys=f.get("ordered_qty[]",f.get("ordered_qty",[])); discounts=f.get("discount[]",f.get("discount",[])); lines=[]; seen=set(); subtotal=discount_total=tax_total=0
            for i,raw in enumerate(pids):
                if not raw:continue
                pid2=n(raw,"SKU",1); qty=n(qtys[i] if i<len(qtys) else 0,"jumlah",1); disc=float(discounts[i] if i<len(discounts) else 0); p=c.execute("SELECT * FROM products WHERE id=? AND is_active=1",(pid2,)).fetchone()
                if not p or pid2 in seen or disc<0 or disc>10:raise RuleError("SKU harus aktif dan unik; diskon maksimal 10%.")
                seen.add(pid2); gross=qty*p["sales_price"]; off=round_idr(gross*disc/100); net=gross-off; tax=round_idr(net*.11); lines.append((p,qty,disc,net,tax)); subtotal+=net; discount_total+=off; tax_total+=tax
            if not lines:raise RuleError("Pilih setidaknya satu produk.")
            no=f"Q{int(c.execute('SELECT COALESCE(MAX(id),0)+1 FROM sales_quotations').fetchone()[0]):05d}"
            cur=c.execute("INSERT INTO sales_quotations(quote_number,lead_id,partner_id,location_id,status,subtotal,discount_amount,tax_amount,grand_total,created_by,valid_until) VALUES(?,?,?,1,'draft',?,?,?,?,?,date('now','+14 days'))",(no,lead_id or None,pid,subtotal,discount_total,tax_total,subtotal+tax_total,u["id"]))
            for p,qty,disc,net,tax in lines:c.execute("INSERT INTO sales_quotation_lines(quotation_id,product_id,ordered_qty,unit_price,discount_percent,subtotal,tax_amount,total) VALUES(?,?,?,?,?,?,?,?)",(cur.lastrowid,p["id"],qty,p["sales_price"],disc,net,tax,net+tax))
            if lead_id:c.execute("UPDATE crm_leads SET stage='quotation' WHERE id=?",(lead_id,))
            audit(c,u,"CREATE_QUOTATION","sales_quotations",no,"Quotation tersimpan; stok belum dicadangkan.")
            return "sales",f"Quotation {no} tersimpan; stok belum dikunci."
        if action=="confirm_quotation":
            qid=n(one(f,"quotation_id"),"quotation",1); q=c.execute("SELECT * FROM sales_quotations WHERE id=? AND status='draft'",(qid,)).fetchone(); lines=c.execute("SELECT * FROM sales_quotation_lines WHERE quotation_id=?",(qid,)).fetchall()
            if not q or not lines:raise RuleError("Quotation tidak ditemukan atau tidak memiliki barang.")
            for l in lines:
                s=c.execute("SELECT on_hand_qty,reserved_qty FROM stock_quants WHERE product_id=? AND location_id=?",(l["product_id"],q["location_id"])).fetchone()
                if not s or l["ordered_qty"]>s["on_hand_qty"]-s["reserved_qty"]:raise RuleError("Available stock tidak cukup.")
            exposure=c.execute("SELECT COALESCE(SUM(CASE WHEN invoice_type='customer_invoice' THEN amount_residual WHEN invoice_type='customer_refund' THEN -amount_residual ELSE 0 END),0) FROM account_invoices WHERE partner_id=? AND status='posted'",(q["partner_id"],)).fetchone()[0]
            committed=0
            open_lines=c.execute("SELECT l.total,l.ordered_qty,l.invoiced_qty FROM sales_order_lines l JOIN sales_orders so ON so.id=l.order_id WHERE so.partner_id=? AND so.status IN ('confirmed','delivered_partial','done')",(q["partner_id"],)).fetchall()
            for line in open_lines:
                remaining=max(0,line["ordered_qty"]-line["invoiced_qty"])
                if line["ordered_qty"]:committed+=round_idr(Decimal(line["total"])*Decimal(remaining)/Decimal(line["ordered_qty"]))
            credit=c.execute("SELECT credit_limit FROM partners WHERE id=?",(q["partner_id"],)).fetchone()[0]
            if credit>0 and exposure+committed+q["grand_total"]>credit:raise RuleError("Credit exposure melewati batas kredit pelanggan.")
            so_no=f"S{int(c.execute('SELECT COALESCE(MAX(id),0)+7 FROM sales_orders').fetchone()[0]):05d}"
            cur=c.execute("INSERT INTO sales_orders(order_number,partner_id,location_id,order_date,status,subtotal,discount_amount,tax_amount,grand_total) VALUES(?,?,?,date('now'),'confirmed',?,?,?,?)",(so_no,q["partner_id"],q["location_id"],q["subtotal"],q["discount_amount"],q["tax_amount"],q["grand_total"]))
            soid=cur.lastrowid
            for l in lines:
                c.execute("INSERT INTO sales_order_lines(order_id,product_id,ordered_qty,delivered_qty,invoiced_qty,unit_price,discount_percent,subtotal,tax_amount,total) VALUES(?,?,?,0,0,?,?,?,?,?)",(soid,l["product_id"],l["ordered_qty"],l["unit_price"],l["discount_percent"],l["subtotal"],l["tax_amount"],l["total"]))
                update=c.execute("UPDATE stock_quants SET reserved_qty=reserved_qty+? WHERE product_id=? AND location_id=? AND on_hand_qty-reserved_qty>=?",(l["ordered_qty"],l["product_id"],q["location_id"],l["ordered_qty"]))
                if update.rowcount!=1:raise RuleError("Stok berubah ketika konfirmasi; dibatalkan.")
            c.execute("UPDATE sales_quotations SET status='confirmed' WHERE id=?",(qid,)); c.execute("INSERT INTO sales_order_sources(order_id,quotation_id,lead_id) VALUES(?,?,?)",(soid,qid,q["lead_id"]))
            if q["lead_id"]:c.execute("UPDATE crm_leads SET stage='won' WHERE id=?",(q["lead_id"],))
            audit(c,u,"CONFIRM_QUOTATION","sales_orders",so_no,"SO dibuat dan stok dicadangkan.")
            return "sales",f"Quotation {q['quote_number']} menjadi Sales Order {so_no}."
        if action=="validate_delivery":
            soid=n(one(f,"so_id"),"SO",1); pid=n(one(f,"product_id"),"produk",1); qty=n(one(f,"done_qty"),"qty terkirim",1)
            l=c.execute("SELECT x.*,so.order_number,so.status so_status,so.location_id,p.cost_price,p.sku FROM sales_order_lines x JOIN sales_orders so ON so.id=x.order_id JOIN products p ON p.id=x.product_id WHERE so.id=? AND x.product_id=?",(soid,pid)).fetchone()
            s=c.execute("SELECT * FROM stock_quants WHERE product_id=? AND location_id=?",(pid,l["location_id"])).fetchone() if l else None
            if not l or not s or l["so_status"] not in {"confirmed","delivered_partial"} or qty>l["ordered_qty"]-l["delivered_qty"] or qty>s["reserved_qty"] or qty>s["on_hand_qty"]:raise RuleError("Jumlah/status/reservasi tidak valid untuk pengiriman.")
            c.execute("UPDATE sales_order_lines SET delivered_qty=delivered_qty+? WHERE id=?",(qty,l["id"])); c.execute("UPDATE stock_quants SET on_hand_qty=on_hand_qty-?,reserved_qty=reserved_qty-? WHERE product_id=? AND location_id=?",(qty,qty,pid,l["location_id"]))
            remaining=c.execute("SELECT COUNT(*) FROM sales_order_lines WHERE order_id=? AND delivered_qty<ordered_qty",(soid,)).fetchone()[0]
            status="done" if remaining==0 else "delivered_partial"; c.execute("UPDATE sales_orders SET status=? WHERE id=?",(status,soid)); value=qty*l["cost_price"]
            journal(c,l["order_number"],"HPP pengiriman",[(14,None,value,0),(4,None,0,value)]); audit(c,u,"VALIDATE_DELIVERY","sales_orders",l["order_number"],f"{qty} pcs {l['sku']} dikirim.")
            return "delivery",f"{qty} pcs {l['sku']} tervalidasi."
        if action=="create_stock_transfer":
            pid=n(one(f,"product_id"),"produk",1); src=n(one(f,"from_location_id"),"lokasi asal",1); dst=n(one(f,"to_location_id"),"lokasi tujuan",1); qty=n(one(f,"quantity"),"jumlah transfer",1)
            if src==dst:raise RuleError("Lokasi asal dan tujuan harus berbeda.")
            product=c.execute("SELECT sku,cost_price FROM products WHERE id=? AND is_active=1",(pid,)).fetchone()
            source=c.execute("SELECT on_hand_qty,reserved_qty FROM stock_quants WHERE product_id=? AND location_id=?",(pid,src)).fetchone()
            target=c.execute("SELECT id FROM stock_quants WHERE product_id=? AND location_id=?",(pid,dst)).fetchone()
            if not product or not source or not target:raise RuleError("Produk atau lokasi transfer tidak valid.")
            if qty>source["on_hand_qty"]-source["reserved_qty"]:raise RuleError("Transfer melebihi available stock setelah reserved.")
            seq=int(c.execute("SELECT COALESCE(MAX(id),0)+1 FROM inventory_transfers").fetchone()[0]); no=f"WH/INT/{seq:05d}"
            moved=c.execute("UPDATE stock_quants SET on_hand_qty=on_hand_qty-? WHERE product_id=? AND location_id=? AND on_hand_qty-reserved_qty>=?",(qty,pid,src,qty))
            if moved.rowcount!=1:raise RuleError("Stok sumber berubah; transfer dibatalkan.")
            c.execute("UPDATE stock_quants SET on_hand_qty=on_hand_qty+? WHERE product_id=? AND location_id=?",(qty,pid,dst))
            c.execute("INSERT INTO inventory_transfers(transfer_number,product_id,from_location_id,to_location_id,quantity,status,created_by) VALUES(?,?,?,?,?,'done',?)",(no,pid,src,dst,qty,u["id"]))
            audit(c,u,"INTERNAL_TRANSFER","inventory_transfers",no,f"{product['sku']} qty={qty}; from={src}; to={dst}; company_value_unchanged=true.")
            return "stock",f"Transfer {no} selesai; stok perusahaan tetap sama."
        if action=="create_po":
            vid=n(one(f,"partner_id"),"vendor",1); pid=n(one(f,"product_id"),"produk",1); qty=n(one(f,"ordered_qty"),"jumlah",1)
            vendor=c.execute("SELECT id FROM partners WHERE id=? AND partner_type='vendor'",(vid,)).fetchone(); price=c.execute("SELECT * FROM vendor_pricelist WHERE vendor_id=? AND product_id=?",(vid,pid)).fetchone()
            if not vendor or not price or qty<price["minimum_qty"]:raise RuleError("Pricelist/vendor/kuantitas minimum tidak cocok.")
            net=qty*price["unit_price"]; tax=round_idr(net*.11); total=net+tax; no=f"PO{int(c.execute('SELECT COALESCE(MAX(id),0)+7 FROM purchase_orders').fetchone()[0]):05d}"
            cur=c.execute("INSERT INTO purchase_orders(po_number,partner_id,location_id,order_date,status,subtotal,tax_amount,grand_total) VALUES(?,?,1,date('now'),'rfq',?,?,?)",(no,vid,net,tax,total))
            c.execute("INSERT INTO purchase_order_lines(po_id,product_id,ordered_qty,unit_price,subtotal,tax_amount,total) VALUES(?,?,?,?,?,?,?)",(cur.lastrowid,pid,qty,price["unit_price"],net,tax,total)); audit(c,u,"CREATE_RFQ","purchase_orders",no,"RFQ memakai pricelist vendor.")
            return "purchase",f"RFQ {no} tersimpan."
        if action=="confirm_po":
            poid=n(one(f,"po_id"),"PO",1); cur=c.execute("UPDATE purchase_orders SET status='confirmed' WHERE id=? AND status='rfq'",(poid,))
            if cur.rowcount!=1:raise RuleError("RFQ tidak ditemukan atau sudah diproses.")
            po=c.execute("SELECT po_number FROM purchase_orders WHERE id=?",(poid,)).fetchone(); audit(c,u,"CONFIRM_PO","purchase_orders",po["po_number"],"RFQ menjadi PO.")
            return "purchase",f"{po['po_number']} dikonfirmasi."
        if action=="validate_receipt":
            poid=n(one(f,"po_id"),"PO",1); pid=n(one(f,"product_id"),"produk",1); received=n(one(f,"received_qty"),"diterima",1); accepted=n(one(f,"accepted_qty"),"lolos QC",0); rejected=n(one(f,"rejected_qty"),"ditolak",0)
            l=c.execute("SELECT x.*,po.po_number,po.status po_status,po.location_id,p.cost_price,p.sku FROM purchase_order_lines x JOIN purchase_orders po ON po.id=x.po_id JOIN products p ON p.id=x.product_id WHERE po.id=? AND x.product_id=?",(poid,pid)).fetchone()
            if not l or l["po_status"] not in {"confirmed","partially_received"} or received!=accepted+rejected or l["received_qty"]+received>l["ordered_qty"]:raise RuleError("Receipt/QC tidak sesuai dengan sisa PO.")
            newr=l["received_qty"]+received; newa=l["accepted_qty"]+accepted; newx=l["rejected_qty"]+rejected; status="done" if newr==l["ordered_qty"] else "partially_received"; no=f"RCV/{business_year()}/{int(c.execute('SELECT COALESCE(MAX(id),0)+1 FROM erp_receipts').fetchone()[0]):05d}"
            cur=c.execute("INSERT INTO erp_receipts(receipt_number,po_id,location_id,status,created_by) VALUES(?,?,?,?,?)",(no,poid,l["location_id"],status,u["id"]))
            c.execute("INSERT INTO erp_receipt_lines(receipt_id,po_line_id,product_id,received_qty,accepted_qty,rejected_qty) VALUES(?,?,?,?,?,?)",(cur.lastrowid,l["id"],pid,received,accepted,rejected)); c.execute("UPDATE purchase_order_lines SET received_qty=?,accepted_qty=?,rejected_qty=? WHERE id=?",(newr,newa,newx,l["id"])); c.execute("UPDATE purchase_orders SET status=? WHERE id=?",(status,poid))
            if accepted:
                c.execute("UPDATE stock_quants SET on_hand_qty=on_hand_qty+? WHERE product_id=? AND location_id=?",(accepted,pid,l["location_id"])); value=accepted*l["cost_price"]; journal(c,no,"Penerimaan barang lolos QC",[(4,None,value,0),(6,None,0,value)])
            audit(c,u,"VALIDATE_RECEIPT","erp_receipts",no,f"accepted={accepted}; rejected={rejected}.")
            return "receipt",f"Receipt {no} tersimpan; {accepted} pcs lolos QC."
        if action in {"create_customer_invoice","create_vendor_bill"}:
            if action=="create_customer_invoice":
                soid=n(one(f,"so_id"),"SO",1); source=c.execute("SELECT * FROM sales_orders WHERE id=?",(soid,)).fetchone(); lines=c.execute("SELECT * FROM sales_order_lines WHERE order_id=? AND delivered_qty>invoiced_qty",(soid,)).fetchall(); kind="customer_invoice"
                if not source or not lines:raise RuleError("Tidak ada barang terkirim yang belum ditagihkan.")
                net=tax=0
                for l in lines:
                    qty=l["delivered_qty"]-l["invoiced_qty"]; amount=qty*round_idr(l["unit_price"]*(1-l["discount_percent"]/100)); net+=amount; tax+=round_idr(amount*.11)
                ref=source["order_number"]; partner=source["partner_id"]; due="date('now','+30 days')"; prefix="INV"; count=c.execute("SELECT COUNT(*)+1 FROM account_invoices WHERE invoice_type='customer_invoice'").fetchone()[0]
            else:
                poid=n(one(f,"po_id"),"PO",1); source=c.execute("SELECT * FROM purchase_orders WHERE id=?",(poid,)).fetchone(); lines=c.execute("SELECT l.*,p.cost_price FROM purchase_order_lines l JOIN products p ON p.id=l.product_id WHERE l.po_id=? AND l.accepted_qty>l.billed_qty",(poid,)).fetchall(); kind="vendor_bill"
                if not source or not lines:raise RuleError("Tidak ada kuantitas accepted yang belum ditagihkan.")
                net=tax=standard=0
                for l in lines:
                    bill_qty=l["accepted_qty"]-l["billed_qty"]; net+=bill_qty*l["unit_price"]; standard+=bill_qty*l["cost_price"]
                tax=round_idr(net*.11); ref=source["po_number"]; partner=source["partner_id"]; due="date('now','+14 days')"; prefix="BILL"; count=c.execute("SELECT COUNT(*)+1 FROM account_invoices WHERE invoice_type='vendor_bill'").fetchone()[0]
            no=f"{prefix}/{business_year()}/{int(count):05d}"; gross=net+tax
            c.execute(f"INSERT INTO account_invoices(invoice_number,invoice_type,partner_id,reference_doc,invoice_date,due_date,status,amount_untaxed,amount_tax,amount_total,amount_paid,amount_residual) VALUES(?,?,?, ?,date('now'),{due},'posted',?,?,?,0,?)",(no,kind,partner,ref,net,tax,gross,gross))
            if kind=="customer_invoice":
                for l in lines:c.execute("UPDATE sales_order_lines SET invoiced_qty=invoiced_qty+? WHERE id=?",(l["delivered_qty"]-l["invoiced_qty"],l["id"]))
                journal(c,no,"Invoice pelanggan",[(3,partner,gross,0),(11,None,0,net),(9,None,0,tax)])
            else:
                for l in lines:c.execute("UPDATE purchase_order_lines SET billed_qty=billed_qty+? WHERE id=?",(l["accepted_qty"]-l["billed_qty"],l["id"]))
                ppv=net-standard; entries=[(6,None,standard,0),(5,None,tax,0),(8,partner,0,gross)]
                if ppv>0:entries.append((15,None,ppv,0))
                elif ppv<0:entries.append((15,None,0,-ppv))
                journal(c,no,"Vendor bill dan purchase price variance",entries)
            audit(c,u,"POST_INVOICE" if kind=="customer_invoice" else "POST_VENDOR_BILL","account_invoices",no,f"Tagihan dibukukan; PPV={net-standard if kind=='vendor_bill' else 0}.")
            return "accounting",f"{no} sebesar {money(gross)} dibukukan."
        if action=="register_payment":
            iid=n(one(f,"invoice_id"),"invoice",1); amount=n(one(f,"amount"),"pembayaran",1); account_code=n(one(f,"journal_code",1010),"akun",1); inv=c.execute("SELECT * FROM account_invoices WHERE id=?",(iid,)).fetchone(); account_row=c.execute("SELECT id FROM chart_of_accounts WHERE code=?",(str(account_code),)).fetchone()
            if not inv or inv["invoice_type"] not in {"customer_invoice","vendor_bill"} or inv["status"]!="posted" or amount>inv["amount_residual"] or account_code not in {1010,1020} or not account_row:raise RuleError("Invoice atau jumlah pembayaran tidak valid.")
            account_id=account_row["id"]
            res=inv["amount_residual"]-amount; c.execute("UPDATE account_invoices SET amount_paid=amount_paid+?,amount_residual=?,status=? WHERE id=?",(amount,res,"paid" if res==0 else "posted",iid))
            entries=[(account_id,inv["partner_id"],amount,0),(3,inv["partner_id"],0,amount)] if inv["invoice_type"]=="customer_invoice" else [(8,inv["partner_id"],amount,0),(account_id,inv["partner_id"],0,amount)]
            journal(c,inv["invoice_number"],"Pembayaran invoice",entries); audit(c,u,"REGISTER_PAYMENT","account_invoices",inv["invoice_number"],f"paid={amount}; residual={res}.")
            return "accounting",f"Pembayaran tercatat; sisa {money(res)}."
        if action=="open_pos_session":
            loc=n(one(f,"location_id"),"lokasi",1); opening=n(one(f,"opening_cash"),"modal",0)
            if loc not in {2,3} or c.execute("SELECT 1 FROM pos_sessions WHERE location_id=? AND status IN ('opened','pending_approval')",(loc,)).fetchone():raise RuleError("Register lokasi ini sudah aktif atau lokasi tidak valid.")
            no=f"POS-SESSION-{int(c.execute('SELECT COALESCE(MAX(id),0)+1 FROM pos_sessions').fetchone()[0]):04d}"; c.execute("INSERT INTO pos_sessions(session_number,location_id,user_id,opening_cash,expected_cash,status) VALUES(?,?,?,?,?,'opened')",(no,loc,u["id"],opening,opening))
            if opening:journal(c,no,"Pemindahan saldo awal kasir",[(2,None,opening,0),(1,None,0,opening)])
            audit(c,u,"OPEN_POS_SESSION","pos_sessions",no,"Sesi kasir dibuka.")
            return "pos",f"Sesi {no} dibuka."
        if action=="pos_checkout":
            sid=n(one(f,"session_id"),"sesi",1); method=one(f,"payment_method","cash"); tender=n(one(f,"cash_tendered",0),"uang diterima",0); s=c.execute("SELECT * FROM pos_sessions WHERE id=? AND status='opened'",(sid,)).fetchone()
            try:cart=json.loads(one(f,"cart_json","[]"))
            except json.JSONDecodeError:raise RuleError("Data keranjang tidak terbaca.")
            if not s or method not in {"cash","card","bank"} or not cart:raise RuleError("Sesi terbuka, metode pembayaran, atau keranjang tidak valid.")
            combined={}
            for x in cart:pid=n(x.get("id"),"produk",1); combined[pid]=combined.get(pid,0)+n(x.get("qty"),"jumlah",1)
            items=[]; net=tax=cogs=0
            for pid,qty in combined.items():
                p=c.execute("SELECT p.*,s.on_hand_qty,s.reserved_qty FROM products p JOIN stock_quants s ON s.product_id=p.id WHERE p.id=? AND s.location_id=? AND p.is_active=1",(pid,s["location_id"])).fetchone()
                if not p or qty>p["on_hand_qty"]-p["reserved_qty"]:raise RuleError("Stok tersedia tidak mencukupi checkout.")
                ln=qty*p["sales_price"]; lt=round_idr(ln*.11); net+=ln; tax+=lt; cogs+=qty*p["cost_price"]; items.append((p,qty,ln,lt))
            gross=net+tax
            if method=="cash" and tender<gross:raise RuleError("Uang diterima kurang dari total belanja.")
            if method!="cash":tender=gross
            location=c.execute("SELECT code FROM locations WHERE id=?",(s["location_id"],)).fetchone()
            if not location:raise RuleError("Lokasi sesi kasir tidak ditemukan.")
            store_code=location["code"].replace("STORE-","")
            no=f"POS/{store_code}/{business_year()}/{int(c.execute('SELECT COALESCE(MAX(id),0)+1 FROM pos_orders').fetchone()[0]):05d}"; cur=c.execute("INSERT INTO pos_orders(order_number,session_id,location_id,total_amount,tax_amount,grand_total,cash_tendered,change_amount,payment_method,status) VALUES(?,?,?,?,?,?,?,?,?,'paid')",(no,sid,s["location_id"],net,tax,gross,tender,tender-gross if method=="cash" else 0,method)); oid=cur.lastrowid
            for p,qty,ln,lt in items:
                c.execute("INSERT INTO pos_order_lines(order_id,product_id,qty,unit_price,tax_amount,subtotal) VALUES(?,?,?,?,?,?)",(oid,p["id"],qty,p["sales_price"],lt,ln)); cur=c.execute("UPDATE stock_quants SET on_hand_qty=on_hand_qty-? WHERE product_id=? AND location_id=? AND on_hand_qty-reserved_qty>=?",(qty,p["id"],s["location_id"],qty))
                if cur.rowcount!=1:raise RuleError("Stok berubah selama checkout.")
            if method=="cash":c.execute("UPDATE pos_sessions SET expected_cash=expected_cash+? WHERE id=?",(gross,sid))
            journal(c,no,"HPP penjualan POS",[(14,None,cogs,0),(4,None,0,cogs)]); audit(c,u,"POS_CHECKOUT","pos_orders",no,f"paid={gross}; payment={method}.")
            return f"pos_receipt/{oid}",f"Transaksi {no} selesai."
        if action=="close_pos_session":
            sid=n(one(f,"session_id"),"sesi",1); counted=n(one(f,"counted_cash"),"kas fisik",0); s=c.execute("SELECT * FROM pos_sessions WHERE id=? AND status='opened'",(sid,)).fetchone()
            if not s:raise RuleError("Sesi sudah tidak terbuka.")
            variance=counted-s["expected_cash"]
            if variance:c.execute("UPDATE pos_sessions SET closing_cash=?,cash_variance=?,status='pending_approval' WHERE id=?",(counted,variance,sid)); audit(c,u,"POS_CLOSE_PENDING","pos_sessions",s["session_number"],f"variance={variance}."); return "pos_close",f"Selisih {money(abs(variance))}; perlu persetujuan Finance."
            c.execute("UPDATE pos_sessions SET closing_cash=?,cash_variance=0,status='closed' WHERE id=?",(counted,sid)); settlement(c,s); audit(c,u,"CLOSE_POS_SESSION","pos_sessions",s["session_number"],"Sesi ditutup."); return "pos_close","Sesi ditutup dan settlement diposting."
        if action=="approve_pos_close":
            sid=n(one(f,"session_id"),"sesi",1); s=c.execute("SELECT * FROM pos_sessions WHERE id=? AND status='pending_approval'",(sid,)).fetchone()
            if not s:raise RuleError("Sesi tidak sedang menunggu persetujuan.")
            c.execute("UPDATE pos_sessions SET status='closed' WHERE id=?",(sid,)); settlement(c,s); audit(c,u,"APPROVE_POS_CLOSE","pos_sessions",s["session_number"],"Selisih disetujui Finance."); return "pos_close","Sesi disetujui dan ditutup."
        if action in {"process_pos_refund","process_b2b_return"}:
            source_id=n(one(f,"source_order_id"),"transaksi asal",1); line_id=n(one(f,"line_id"),"baris barang",1); qty=n(one(f,"return_qty"),"jumlah",1); condition=one(f,"condition")
            if condition not in {"resalable","damaged"}:raise RuleError("Kondisi barang tidak valid.")
            kind="pos" if action=="process_pos_refund" else "b2b"
            if kind=="pos":
                source=c.execute("SELECT * FROM pos_orders WHERE id=? AND status='paid'",(source_id,)).fetchone(); line=c.execute("SELECT l.*,p.sku,p.cost_price FROM pos_order_lines l JOIN products p ON p.id=l.product_id WHERE l.id=? AND l.order_id=?",(line_id,source_id)).fetchone(); max_qty=line["qty"] if line else 0
            else:
                source=c.execute("SELECT * FROM sales_orders WHERE id=? AND status IN ('done','delivered_partial')",(source_id,)).fetchone(); line=c.execute("SELECT l.*,p.sku,p.cost_price FROM sales_order_lines l JOIN products p ON p.id=l.product_id WHERE l.id=? AND l.order_id=?",(line_id,source_id)).fetchone(); max_qty=line["delivered_qty"] if line else 0
            if not source or not line:raise RuleError("Struk atau Sales Order asal tidak valid.")
            prior=c.execute("SELECT COALESCE(SUM(l.qty),0) FROM return_lines l JOIN return_documents d ON d.id=l.return_id WHERE d.source_type=? AND d.source_id=? AND l.source_line_id=?",(kind,source_id,line_id)).fetchone()[0]
            if qty>max_qty-prior:raise RuleError(f"Melebihi sisa barang yang dapat diretur ({max_qty-prior} pcs).")
            if kind=="pos": partner=5; location=source["location_id"]; net=qty*line["unit_price"]; no=f"RET-POS-{int(c.execute('SELECT COALESCE(MAX(id),0)+1 FROM return_documents').fetchone()[0]):05d}"
            else: partner=source["partner_id"]; location=source["location_id"]; unit=round_idr(line["unit_price"]*(1-line["discount_percent"]/100)); net=qty*unit; no=f"CN-{int(c.execute('SELECT COALESCE(MAX(id),0)+1 FROM return_documents').fetchone()[0]):05d}"
            unit=line["unit_price"] if kind=="pos" else unit; tax=round_idr(net*.11); gross=net+tax; cogs=qty*line["cost_price"]
            c.execute("INSERT INTO return_documents(return_number,source_type,source_id,partner_id,location_id,status,created_by) VALUES(?,?,?,?,?,'posted',?)",(no,kind,source_id,partner,location,u["id"])); rid=c.execute("SELECT id FROM return_documents WHERE return_number=?",(no,)).fetchone()[0]
            c.execute("INSERT INTO return_lines(return_id,source_line_id,product_id,qty,condition,unit_price,subtotal,tax_amount) VALUES(?,?,?,?,?,?,?,?)",(rid,line_id,line["product_id"],qty,condition,unit,net,tax))
            if condition=="resalable":c.execute("UPDATE stock_quants SET on_hand_qty=on_hand_qty+? WHERE product_id=? AND location_id=?",(qty,line["product_id"],location))
            if kind=="pos":
                if source["payment_method"]=="cash":c.execute("UPDATE pos_sessions SET expected_cash=expected_cash-? WHERE id=? AND status='opened'",(gross,source["session_id"]))
                cashacct=2 if source["payment_method"]=="cash" else 1; entries=[(13,None,net,0),(9,None,tax,0),(cashacct,None,0,gross)]
                if condition=="resalable":entries += [(4,None,cogs,0),(14,None,0,cogs)]
                journal(c,no,"Refund POS",entries); audit(c,u,"POS_REFUND","return_documents",no,"Refund terkait receipt."); return "returns",f"Refund {no} sebesar {money(gross)} tercatat."
            invno=f"CN/{business_year()}/{rid:05d}"; c.execute("INSERT INTO account_invoices(invoice_number,invoice_type,partner_id,reference_doc,invoice_date,due_date,status,amount_untaxed,amount_tax,amount_total,amount_paid,amount_residual) VALUES(?,'customer_refund',?,?,date('now'),date('now'),'posted',?,?,?,0,?)",(invno,partner,source["order_number"],net,tax,gross,gross))
            entries=[(13,partner,net,0),(9,partner,tax,0),(3,partner,0,gross)]; entries += ([(4,None,cogs,0),(14,None,0,cogs)] if condition=="resalable" else [(17,None,cogs,0),(4,None,0,cogs)])
            journal(c,no,"Credit note B2B",entries); audit(c,u,"CREDIT_NOTE","return_documents",no,"Credit note terkait SO terkirim."); return "returns",f"Credit note {invno} sebesar {money(gross)} tercatat."
    raise RuleError("Tindakan tidak dikenal.")

def settlement(c,s):
    t=c.execute("SELECT COALESCE(SUM(total_amount),0) net,COALESCE(SUM(tax_amount),0) vat,COALESCE(SUM(CASE WHEN payment_method='cash' THEN grand_total ELSE 0 END),0) cash,COALESCE(SUM(CASE WHEN payment_method<>'cash' THEN grand_total ELSE 0 END),0) noncash FROM pos_orders WHERE session_id=?",(s["id"],)).fetchone()
    items=[(2,None,t["cash"],0),(1,None,t["noncash"],0),(12,None,0,t["net"]),(9,None,0,t["vat"])]
    variance=int(s["cash_variance"] or 0)
    if variance>0:items.extend([(2,None,variance,0),(16,None,0,variance)])
    elif variance<0:items.extend([(16,None,-variance,0),(2,None,0,-variance)])
    if t["net"] or t["vat"] or variance:journal(c,s["session_number"],"Settlement POS dan selisih kas",items)

class Handler(BaseHTTPRequestHandler):
    server_version="RantauMartPython/1.0"
    def log_message(self,fmt,*args):print("[%s] %s"%(self.log_date_time_string(),fmt%args))
    def send_html(self,body,status=200,cookie=None):
        raw=body.encode("utf-8"); self.send_response(status); self.send_header("Content-Type","text/html; charset=utf-8"); self.send_header("Content-Length",str(len(raw))); self.send_header("X-Content-Type-Options","nosniff")
        if cookie:self.send_header("Set-Cookie",cookie)
        self.end_headers(); self.wfile.write(raw)
    def redirect(self,url):self.send_response(303); self.send_header("Location",url); self.end_headers()
    def current_user(self):
        cookie=SimpleCookie(); cookie.load(self.headers.get("Cookie","")); morsel=cookie.get("rm_session"); sid=morsel.value if morsel else None
        with LOCK:uid=SESSIONS.get(sid) if sid else None
        if not uid:return None,sid
        with db() as c:r=c.execute("SELECT u.id,u.username,u.full_name,u.is_active,r.code role_code,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?",(uid,)).fetchone()
        return (dict(r),sid) if r and r["is_active"] else (None,sid)
    def do_GET(self):
        parsed=urlsplit(self.path); page=parsed.path.strip("/") or ""; query={k:v[-1] for k,v in parse_qs(parsed.query).items()}
        if page=="login":self.send_html(login_page(query));return
        user,sid=self.current_user()
        if not user:self.redirect("/login");return
        if not page:page=HOME.get(user["role_code"],"login")
        if FORCE_PASSWORD_ROTATION and not DEMO_LOGIN_ENABLED and page!="password":
            with db() as c:credential=c.execute("SELECT password_hash FROM users WHERE id=?",(user["id"],)).fetchone()
            if credential and verify_password(user["username"],credential["password_hash"],"password123"):
                self.redirect("/password?force=1");return
        if page.startswith("pos_receipt/"):
            if user["role_code"] not in PAGES["pos_history"]:self.access(user,"pos_receipt");return
            try:oid=int(page.split("/",1)[1])
            except ValueError:oid=0
            self.send_html(receipt_page(oid));return
        pages={"dashboard":lambda:page_dashboard(user),"crm":page_crm,"sales":lambda:page_sales(query),"delivery":lambda:page_delivery(user),"purchase":page_purchase,"receipt":lambda:page_receipt(user),"accounting":page_accounting,"ledger":page_ledger,"pos":page_pos,"pos_close":lambda:page_pos_close(user),"pos_history":page_pos_history,"returns":lambda:page_returns(user),"stock":lambda:page_stock(user),"products":page_products,"contacts":page_contacts,"audit":page_audit,"password":lambda:page_password(query)}
        if page not in pages:self.redirect("/"+HOME[user["role_code"]]);return
        if user["role_code"] not in PAGES[page]:self.access(user,page);return
        try:self.send_html(render(page.replace("_"," ").title(),pages[page](),user,page,query))
        except Exception as ex:print(traceback.format_exc());self.send_html(render("Error",panel("Halaman gagal dimuat",e(ex)),user,page,{}),500)
    def access(self,user,resource):
        with db() as c:audit(c,user,"ACCESS_DENIED","pages",resource,"Role tidak memiliki izin.")
        self.redirect("/"+HOME[user["role_code"]]+"?error="+urlencode({"error":"Akses ditolak. Percobaan dicatat di audit log."})[6:])
    def do_POST(self):
        length=int(self.headers.get("Content-Length","0") or 0); values=parse_qs(self.rfile.read(length).decode("utf-8"),keep_blank_values=True); path=urlsplit(self.path).path
        if path=="/login":
            username=one(values,"username").strip(); password=one(values,"password")
            with db() as c:r=c.execute("SELECT u.id,u.username,u.password_hash,r.code role_code FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.is_active=1",(username,)).fetchone()
            password_ok=bool(r) and (DEMO_LOGIN_ENABLED or verify_password(username,r["password_hash"],password))
            if not password_ok:
                with db() as c:audit(c,{"username":username or "unknown"},"LOGIN_FAILED","users",username or "unknown","Username atau kata sandi tidak sesuai.")
                self.redirect("/login?error=Username+atau+kata+sandi+tidak+sesuai.");return
            sid=secrets.token_urlsafe(32)
            with LOCK:SESSIONS[sid]=r["id"]
            with db() as c:audit(c,{"username":username},"LOGIN","users",username,"Login berhasil.")
            self.send_response(303);self.send_header("Location","/"+HOME[r["role_code"]]);self.send_header("Set-Cookie",f"rm_session={sid}; HttpOnly; SameSite=Lax; Path=/"+("; Secure" if COOKIE_SECURE else ""));self.end_headers();return
        user,sid=self.current_user()
        if not user:self.redirect("/login");return
        action=one(values,"action")
        if user["role_code"] not in ACTIONS.get(action,set()):
            with db() as c:audit(c,user,"ACCESS_DENIED","actions",action,"Role tidak diizinkan.")
            self.redirect("/"+HOME[user["role_code"]]+"?error=Aksi+diblokir%3B+hak+akses+tidak+cukup.");return
        request_key=one(values,"request_key").strip()
        if request_key:
            with db() as c:
                prior=c.execute("SELECT * FROM action_requests WHERE request_key=?",(request_key,)).fetchone()
                if prior:
                    audit(c,user,"IDEMPOTENT_REPLAY","actions",action,"Permintaan yang sama diterima ulang; perubahan tidak dijalankan lagi.")
                    if prior["status"]=="complete":
                        self.redirect("/"+prior["destination"]+"?success="+urlencode({"success":prior["message"] or "Aksi sudah diproses."})[8:]);return
                    if prior["status"]=="failed":
                        self.redirect("/"+(prior["destination"] or HOME[user["role_code"]])+"?error="+urlencode({"error":prior["message"] or "Aksi ditolak."})[6:]);return
                    self.redirect("/"+HOME[user["role_code"]]+"?success=Permintaan+sedang+diproses.");return
                c.execute("INSERT INTO action_requests(request_key,actor_username,action_name,status) VALUES(?,?,?,'pending')",(request_key,user["username"],action))
        try:
            dest,msg=do_action(action,values,user)
            if request_key:
                with db() as c:c.execute("UPDATE action_requests SET status='complete',destination=?,message=? WHERE request_key=?",(dest,msg,request_key))
            if dest=="logout":
                with LOCK:SESSIONS.pop(sid,None)
                self.send_response(303);self.send_header("Location","/login?success=Berhasil+keluar.");self.send_header("Set-Cookie","rm_session=;Max-Age=0;Path=/;HttpOnly;SameSite=Lax"+("; Secure" if COOKIE_SECURE else ""));self.end_headers();return
            if dest.startswith("pos_receipt/"):self.redirect("/"+dest);return
            self.redirect("/"+dest+"?success="+urlencode({"success":msg})[8:])
        except RuleError as ex:
            target={"create_lead":"crm","convert_lead":"crm","create_quotation":"sales","confirm_quotation":"sales","validate_delivery":"delivery","create_po":"purchase","confirm_po":"purchase","validate_receipt":"receipt","create_customer_invoice":"accounting","create_vendor_bill":"accounting","register_payment":"accounting","open_pos_session":"pos","pos_checkout":"pos","close_pos_session":"pos_close","approve_pos_close":"pos_close","process_pos_refund":"returns","process_b2b_return":"returns","reset_baseline":"dashboard","change_password":"password"}.get(action,HOME[user["role_code"]])
            with db() as c:
                audit(c,user,"ACTION_REJECTED","actions",action,str(ex))
                if request_key:c.execute("UPDATE action_requests SET status='failed',destination=?,message=? WHERE request_key=?",(target,str(ex),request_key))
            self.redirect("/"+target+"?error="+urlencode({"error":str(ex)})[6:])
        except Exception as ex:
            print(traceback.format_exc())
            with db() as c:
                audit(c,user,"ACTION_ERROR","actions",action,str(ex)[:500])
                if request_key:c.execute("UPDATE action_requests SET status='failed',destination=?,message=? WHERE request_key=?",(HOME[user["role_code"]],"Aksi gagal. Alasan dicatat pada audit log.",request_key))
            self.redirect("/"+HOME[user["role_code"]]+"?error=Kesalahan+aplikasi%3B+alasan+dicatat+pada+audit+log.")

def main():
    bundled_db=ROOT/"database"/"rantaumart.db"
    if not DB.exists():
        DB.parent.mkdir(parents=True,exist_ok=True)
        if bundled_db.exists():shutil.copy2(bundled_db,DB)
        else:raise SystemExit(f"SQLite tidak ditemukan: {DB}")
    ensure_runtime_schema(DB)
    if not BASELINE.exists():
        BASELINE.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(DB,BASELINE)
    ensure_runtime_schema(BASELINE)
    server=ThreadingHTTPServer((HOST,PORT),Handler); print(f"ERP Minimarket Python aktif: http://{HOST}:{PORT}");print("Tekan Ctrl+C untuk menghentikan.")
    if HOST in {"127.0.0.1","localhost"}:threading.Timer(1,lambda:webbrowser.open(f"http://{HOST}:{PORT}")).start()
    try:server.serve_forever()
    except KeyboardInterrupt:print("\nServer dihentikan.")
    finally:server.server_close()

if __name__=="__main__":main()
