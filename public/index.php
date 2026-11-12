<?php

// Mulai session untuk otentikasi login pengguna
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoload simple PSR-4 style app classes
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use App\Database;
use App\Helpers;
use App\Models\DashboardModel;

Database::loadEnv(dirname(__DIR__) . '/.env');
$pdo = Database::getConnection();

// Helper untuk mencatat jejak audit (Audit Trail) sistem secara persisten
if (!function_exists('addAudit')) {
    function addAudit(PDO $pdo, string $action, string $entity, string $entityId, string $details, ?string $oldValues = null): void {
        $actor = $_SESSION['user']['username'] ?? 'system';
        $stmt = $pdo->prepare("INSERT INTO audit_logs (actor_username, action, entity_name, entity_id, old_values, new_values) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$actor, $action, $entity, (string)$entityId, $oldValues, $details]);
    }
}

// Revalidate the user's role from SQLite on every request so old sessions cannot
// retain a dashboard or permissions after an account/role change.
if (isset($_SESSION['user'])) {
    $sessionUserId = (int)($_SESSION['user']['id'] ?? 0);
    $sessionUserStmt = $pdo->prepare('SELECT u.id, u.username, u.full_name, u.email, u.role_id, u.is_active, r.name AS role_name, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? LIMIT 1');
    $sessionUserStmt->execute([$sessionUserId]);
    $currentIdentity = $sessionUserStmt->fetch(PDO::FETCH_ASSOC);
    if (!$currentIdentity || !(int)$currentIdentity['is_active']) {
        addAudit($pdo, 'SESSION_REVOKED', 'users', (string)($_SESSION['user']['username'] ?? $sessionUserId), 'reason=session account missing or inactive; request_uri=' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
        unset($_SESSION['user']);
    } else {
        $_SESSION['user'] = [
            'id' => $currentIdentity['id'],
            'username' => $currentIdentity['username'],
            'full_name' => $currentIdentity['full_name'],
            'email' => $currentIdentity['email'],
            'role_id' => $currentIdentity['role_id'],
            'role_name' => $currentIdentity['role_name'],
            'role_code' => $currentIdentity['role_code'],
        ];
    }
}

// -----------------------------------------------------------------------------
// CONTROLLER ACTIONS (POST / GET)
// -----------------------------------------------------------------------------
$action = $_GET['action'] ?? '';

// Requests that change business state must be authenticated and authorized.
$publicActions = ['login', 'register'];
$requestedPage = $_GET['page'] ?? 'dashboard';
$roleHomePages = [
    'sales' => 'crm',
    'warehouse' => 'delivery',
    'procurement' => 'purchase',
    'finance' => 'accounting',
    'cashier' => 'pos',
    'owner' => 'dashboard',
];
$roleHomePage = static fn(string $role): string => $roleHomePages[$role] ?? 'dashboard';
$publicPageRequest = $action === '' && in_array($requestedPage, ['login', 'register'], true);
if (!in_array($action, $publicActions, true) && !$publicPageRequest && !isset($_SESSION['user'])) {
    addAudit($pdo, 'ACCESS_DENIED', $action !== '' ? 'actions' : 'pages', $action !== '' ? $action : $requestedPage, 'reason=authentication required; actor_role=guest; request_method=' . ($_SERVER['REQUEST_METHOD'] ?? 'unknown') . '; request_uri=' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
    header('Location: ?page=login&error=' . urlencode('Silakan masuk sebelum memproses tindakan. Percobaan akses sudah dicatat.'));
    exit;
}

$actionRoles = [
    'quick_login' => ['owner'], 'reset_baseline' => ['owner'], 'logout' => ['sales', 'warehouse', 'procurement', 'finance', 'cashier', 'owner'],
    'create_lead' => ['sales', 'owner'], 'convert_lead' => ['sales', 'owner'], 'create_so' => ['sales', 'owner'], 'create_quotation' => ['sales', 'owner'], 'confirm_quotation' => ['sales', 'owner'],
    'validate_delivery' => ['warehouse', 'owner'], 'internal_transfer' => ['warehouse', 'owner'],
    'create_po' => ['procurement', 'owner'], 'confirm_po' => ['procurement', 'owner'], 'validate_receipt' => ['warehouse', 'owner'],
    'create_customer_invoice' => ['finance', 'owner'], 'create_vendor_bill' => ['finance', 'owner'], 'register_payment' => ['finance', 'owner'],
    'close_pos_session' => ['cashier', 'finance', 'owner'], 'approve_pos_close' => ['finance', 'owner'], 'open_pos_session' => ['cashier', 'owner'],
    'pos_checkout' => ['cashier', 'owner'], 'process_pos_refund' => ['cashier', 'finance', 'owner'], 'process_b2b_return' => ['warehouse', 'finance', 'owner'],
];
$allRoleCodes = ['sales', 'warehouse', 'procurement', 'finance', 'cashier', 'owner'];
$isPublicAction = in_array($action, $publicActions, true);
$knownAction = $action === '' || $isPublicAction || isset($actionRoles[$action]);
if (!$knownAction || ($action !== '' && !$isPublicAction && !in_array($_SESSION['user']['role_code'] ?? '', $actionRoles[$action] ?? [], true))) {
    http_response_code(403);
    $actorRole = (string)($_SESSION['user']['role_code'] ?? 'guest');
    $reason = !$knownAction ? 'unknown action denied' : 'role is not allowed for action';
    addAudit($pdo, 'ACCESS_DENIED', 'actions', $action, "reason={$reason}; actor_role={$actorRole}; request_method=" . ($_SERVER['REQUEST_METHOD'] ?? 'unknown') . '; request_uri=' . ($_SERVER['REQUEST_URI'] ?? 'unknown'), 'allowed_roles=' . implode(',', $actionRoles[$action] ?? []));
    if (isset($_SESSION['user'])) {
        header('Location: ?page=' . $roleHomePage($actorRole) . '&error=' . urlencode('Aksi diblokir. Alasan dan percobaan akses sudah dicatat pada audit log.'));
    } else {
        header('Location: ?page=login&error=' . urlencode('Aksi tidak dikenal atau tidak diizinkan.'));
    }
    exit;
}

// AUTH: Login Standar (POST)
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("
        SELECT u.*, r.name AS role_name, r.code AS role_code 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE (u.username = ? OR u.email = ?) AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
    $user = $stmt->fetch();

    if ($user) {
        // Verify the account's own credential; never accept a shared fallback password.
        $validRole = in_array($user['role_code'], $allRoleCodes, true);
        $valid = $validRole && (password_verify($password, $user['password_hash']) || hash_equals((string)$user['password_hash'], $password));

        if ($valid) {
            if (!password_get_info($user['password_hash'])['algo']) {
                $upgrade = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role_id' => $user['role_id'],
                'role_name' => $user['role_name'],
                'role_code' => $user['role_code']
            ];
            addAudit($pdo, 'LOGIN', 'users', $user['username'], "Pengguna {$user['full_name']} berhasil login ke sistem.");
            header('Location: ?page=' . $roleHomePage($user['role_code']) . '&success=' . urlencode("Selamat datang kembali, {$user['full_name']}!"));
            exit;
        }
    }

    addAudit($pdo, 'LOGIN_DENIED', 'users', $usernameOrEmail, 'reason=' . (isset($user) && $user && !in_array($user['role_code'], $allRoleCodes, true) ? 'role is not recognized' : 'invalid username or password') . '; request_method=POST; ip=' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    header('Location: ?page=login&error=' . urlencode('Nama pengguna atau kata sandi yang Anda masukkan salah.'));
    exit;
}

// AUTH: Quick Login / Switcher 1-Click
if ($action === 'quick_login') {
    $uname = trim($_GET['username'] ?? '');
    $stmt = $pdo->prepare("
        SELECT u.*, r.name AS role_name, r.code AS role_code 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.username = ? AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$uname]);
    $user = $stmt->fetch();

    if ($user) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role_id' => $user['role_id'],
            'role_name' => $user['role_name'],
            'role_code' => $user['role_code']
        ];
        addAudit($pdo, 'QUICK_LOGIN', 'users', $user['username'], "Login cepat sebagai {$user['full_name']} ({$user['role_name']}).");
        header('Location: ?page=' . $roleHomePage($user['role_code']) . '&success=' . urlencode("Berhasil masuk sebagai {$user['full_name']} ({$user['role_name']})"));
        exit;
    }

    header('Location: ?page=login&error=' . urlencode('Profil pengguna staf tidak ditemukan.'));
    exit;
}

// AUTH: Sign Up / Pendaftaran Pengguna Baru (POST)
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    // Public self-registration cannot grant elevated application privileges.
    $roleId = 1;
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
        header('Location: ?page=register&error=' . urlencode('Mohon lengkapi semua kolom bertanda bintang.'));
        exit;
    }

    if ($password !== $confirm) {
        header('Location: ?page=register&error=' . urlencode('Konfirmasi kata sandi tidak cocok.'));
        exit;
    }

    // Cek duplikasi username atau email
    $exists = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
    $exists->execute([$username, $email]);
    if ($exists->fetchColumn() > 0) {
        header('Location: ?page=register&error=' . urlencode('Username atau alamat email sudah terdaftar sebelumnya.'));
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (role_id, username, full_name, email, password_hash, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$roleId, $username, $fullName, $email, $hash]);
    $userId = $pdo->lastInsertId();

    $roleName = $pdo->query("SELECT name FROM roles WHERE id = {$roleId}")->fetchColumn();

    $_SESSION['user'] = [
        'id' => $userId,
        'username' => $username,
        'full_name' => $fullName,
        'email' => $email,
        'role_id' => $roleId,
        'role_name' => $roleName,
        'role_code' => 'sales'
    ];

    addAudit($pdo, 'REGISTER_USER', 'users', $username, "Pendaftaran akun baru: {$fullName} ({$roleName})");
    header('Location: ?page=' . $roleHomePage('sales') . '&success=' . urlencode("Akun berhasil dibuat! Selamat datang di ERP RantauMart Riau, {$fullName}."));
    exit;
}

// AUTH: Logout
if ($action === 'logout') {
    if (isset($_SESSION['user']['username'])) {
        addAudit($pdo, 'LOGOUT', 'users', $_SESSION['user']['username'], "Pengguna telah keluar dari sistem.");
    }
    unset($_SESSION['user']);
    session_destroy();
    header('Location: ?page=login&success=' . urlencode('Anda telah berhasil keluar dari akun.'));
    exit;
}

// Reset Data Awal (Baseline Fixture)
if ($action === 'reset_baseline') {
    Database::resetFixture();
    header('Location: ?page=dashboard&success=' . urlencode('Seluruh data master, saldo awal, dan persediaan berhasil disinkronkan kembali ke standar PT RantauMart Riau!'));
    exit;
}

// CRM: Konversi Prospek (Lead) ke Opportunity
if ($action === 'convert_lead') {
    $leadId = (int)($_GET['id'] ?? 0);
    $lead = $pdo->query("SELECT * FROM crm_leads WHERE id = {$leadId}")->fetch();
    if ($lead) {
        if ($lead['stage'] !== 'lead') {
            header('Location: ?page=crm&error=' . urlencode('Pemberitahuan: Prospek ini sudah pernah dikonversi menjadi Opportunity sebelumnya.'));
            exit;
        }
        $pdo->exec("UPDATE crm_leads SET stage = 'opportunity' WHERE id = {$leadId}");
        addAudit($pdo, 'CONVERT_LEAD', 'crm_leads', (string)$leadId, "status=opportunity; {$lead['lead_number']}", 'status=lead');
        header('Location: ?page=crm&success=' . urlencode("Prospek {$lead['lead_number']} berhasil ditingkatkan menjadi Opportunity!"));
        exit;
    }
}

// CRM: Buat Prospek Baru
if ($action === 'create_lead' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['lead_name'] ?? '');
    $partnerId = (int)$_POST['partner_id'];
    $expRev = (int)$_POST['expected_revenue'];
    $count = (int)$pdo->query("SELECT COUNT(*) FROM crm_leads")->fetchColumn() + 1;
    $leadNo = 'LEAD-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    
    $stmt = $pdo->prepare("INSERT INTO crm_leads (lead_number, partner_id, name, expected_revenue, stage) VALUES (?, ?, ?, ?, 'lead')");
    $stmt->execute([$leadNo, $partnerId, $name, $expRev]);
    addAudit($pdo, 'CREATE_LEAD', 'crm_leads', $leadNo, "Prospek baru ditambahkan: {$name}");
    header('Location: ?page=crm&success=' . urlencode("Prospek baru {$leadNo} berhasil dicatat ke dalam pipeline CRM!"));
    exit;
}

// SALES: Quotation terhubung ke Lead/Opportunity; stok dan kredit dicek saat konfirmasi.
if ($action === 'create_quotation' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $leadId = (int)($_POST['lead_id'] ?? 0);
    $partnerId = (int)($_POST['partner_id'] ?? 0);
    $locationId = (int)($_POST['location_id'] ?? 1);
    $productIds = $_POST['product_ids'] ?? [];
    $quantities = $_POST['ordered_qtys'] ?? [];
    $discounts = $_POST['discount_percents'] ?? [];
    $partner = $pdo->query("SELECT * FROM partners WHERE id = {$partnerId} AND partner_type = 'customer'")->fetch();
    $lead = $leadId ? $pdo->query("SELECT * FROM crm_leads WHERE id = {$leadId} AND partner_id = {$partnerId}")->fetch() : null;
    if (!$partner || $locationId !== 1 || !is_array($productIds) || !$productIds || count($productIds) !== count($quantities) || count($productIds) !== count($discounts) || ($leadId && (!$lead || $lead['stage'] !== 'opportunity'))) {
        header('Location: ?page=sales&error=' . urlencode('Quotation ditolak: data pelanggan, opportunity, atau baris produk tidak valid.'));
        exit;
    }
    $lines = [];
    $seenProducts = [];
    $subtotal = 0; $discountTotal = 0; $taxTotal = 0;
    foreach ($productIds as $i => $rawId) {
        $productId = (int)$rawId; $qty = (int)$quantities[$i]; $discount = (float)$discounts[$i];
        $product = $pdo->query("SELECT * FROM products WHERE id = {$productId} AND is_active = 1")->fetch();
        if (!$product || $qty <= 0 || $discount < 0 || $discount > 10 || isset($seenProducts[$productId])) {
            header('Location: ?page=sales&error=' . urlencode('Quotation ditolak: SKU harus unik per quotation, jumlah positif, dan diskon 0–10%.'));
            exit;
        }
        $seenProducts[$productId] = true;
        $grossLine = $qty * (int)$product['sales_price'];
        $lineDiscount = (int)round($grossLine * $discount / 100, 0, PHP_ROUND_HALF_UP);
        $lineNet = $grossLine - $lineDiscount;
        $lineTax = (int)round($lineNet * 0.11, 0, PHP_ROUND_HALF_UP);
        $lineTotal = $lineNet + $lineTax;
        $lines[] = ['product_id'=>$productId, 'qty'=>$qty, 'price'=>(int)$product['sales_price'], 'discount'=>$discount, 'net'=>$lineNet, 'discount_amount'=>$lineDiscount, 'tax'=>$lineTax, 'total'=>$lineTotal];
        $subtotal += $lineNet; $discountTotal += $lineDiscount; $taxTotal += $lineTax;
    }
    $grandTotal = $subtotal + $taxTotal;
    $number = 'Q' . str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM sales_quotations')->fetchColumn()), 5, '0', STR_PAD_LEFT);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO sales_quotations (quote_number, lead_id, partner_id, location_id, status, subtotal, discount_amount, tax_amount, grand_total, created_by, valid_until) VALUES (?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, date('now', '+14 days'))");
        $stmt->execute([$number, $leadId ?: null, $partnerId, $locationId, $subtotal, $discountTotal, $taxTotal, $grandTotal, (int)$_SESSION['user']['id']]);
        $quoteId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO sales_quotation_lines (quotation_id, product_id, ordered_qty, unit_price, discount_percent, subtotal, tax_amount, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($lines as $line) $stmt->execute([$quoteId, $line['product_id'], $line['qty'], $line['price'], $line['discount'], $line['net'], $line['tax'], $line['total']]);
        if ($leadId) $pdo->prepare("UPDATE crm_leads SET stage = 'quotation' WHERE id = ? AND stage = 'opportunity'")->execute([$leadId]);
        addAudit($pdo, 'CREATE_QUOTATION', 'sales_quotations', $number, 'status=draft; quotation multi-baris dibuat; stok belum direservasi.', $leadId ? 'lead_status=opportunity' : null);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    header('Location: ?page=sales&success=' . urlencode("Quotation {$number} berhasil dibuat untuk {$partner['name']}; belum mengunci stok."));
    exit;
}

if ($action === 'confirm_quotation' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $quoteId = (int)($_POST['quotation_id'] ?? 0);
    $q = $pdo->query("SELECT * FROM sales_quotations WHERE id = {$quoteId}")->fetch();
    $lines = $pdo->query("SELECT ql.*, p.sku FROM sales_quotation_lines ql JOIN products p ON p.id = ql.product_id WHERE ql.quotation_id = {$quoteId} ORDER BY ql.id")->fetchAll();
    if (!$q || $q['status'] !== 'draft' || !$lines) {
        header('Location: ?page=sales&error=' . urlencode('Quotation sudah diproses atau tidak ditemukan.'));
        exit;
    }
    $stockRequirements = [];
    foreach ($lines as $line) $stockRequirements[$line['product_id']] = ($stockRequirements[$line['product_id']] ?? 0) + (int)$line['ordered_qty'];
    foreach ($stockRequirements as $productId => $required) {
        $stock = $pdo->query("SELECT on_hand_qty, reserved_qty FROM stock_quants WHERE product_id = {$productId} AND location_id = {$q['location_id']}")->fetch();
        if (!$stock || $required > ((int)$stock['on_hand_qty'] - (int)$stock['reserved_qty'])) {
            header('Location: ?page=sales&error=' . urlencode('Konfirmasi ditolak: Available stock tidak cukup untuk seluruh baris.'));
            exit;
        }
    }
    $ar = (int)$pdo->query("SELECT COALESCE(SUM(CASE WHEN invoice_type = 'customer_invoice' THEN amount_residual ELSE -amount_residual END), 0) FROM account_invoices WHERE partner_id = {$q['partner_id']} AND invoice_type IN ('customer_invoice', 'customer_refund') AND status = 'posted'")->fetchColumn();
    $committed = (int)$pdo->query("SELECT COALESCE(SUM(CASE WHEN sol.ordered_qty > 0 THEN ROUND(so.grand_total * (sol.ordered_qty - sol.invoiced_qty) / sol.ordered_qty) ELSE 0 END), 0) FROM sales_orders so JOIN sales_order_lines sol ON sol.order_id = so.id WHERE so.partner_id = {$q['partner_id']} AND so.status IN ('confirmed', 'delivered_partial', 'done') AND sol.invoiced_qty < sol.ordered_qty")->fetchColumn();
    $customer = $pdo->query("SELECT credit_limit FROM partners WHERE id = {$q['partner_id']}")->fetch();
    if ((int)$customer['credit_limit'] > 0 && $ar + $committed + (int)$q['grand_total'] > (int)$customer['credit_limit']) {
        header('Location: ?page=sales&error=' . urlencode('Konfirmasi ditolak: Credit Exposure akan melampaui limit pelanggan.'));
        exit;
    }
    $pdo->beginTransaction();
    try {
        $claim = $pdo->prepare("UPDATE sales_quotations SET status = 'confirmed' WHERE id = ? AND status = 'draft'");
        $claim->execute([$quoteId]);
        if ($claim->rowCount() !== 1) throw new RuntimeException('Quotation sudah dikonfirmasi.');
        $number = 'S' . str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 7 FROM sales_orders')->fetchColumn()), 5, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("INSERT INTO sales_orders (order_number, partner_id, location_id, order_date, status, subtotal, discount_amount, tax_amount, grand_total) VALUES (?, ?, ?, date('now'), 'confirmed', ?, ?, ?, ?)");
        $stmt->execute([$number, $q['partner_id'], $q['location_id'], $q['subtotal'], $q['discount_amount'], $q['tax_amount'], $q['grand_total']]);
        $orderId = (int)$pdo->lastInsertId();
        $orderLine = $pdo->prepare('INSERT INTO sales_order_lines (order_id, product_id, ordered_qty, unit_price, discount_percent, subtotal, tax_amount, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $reserve = $pdo->prepare('UPDATE stock_quants SET reserved_qty = reserved_qty + ? WHERE product_id = ? AND location_id = ? AND on_hand_qty - reserved_qty >= ?');
        foreach ($lines as $line) {
            $orderLine->execute([$orderId, $line['product_id'], $line['ordered_qty'], $line['unit_price'], $line['discount_percent'], $line['subtotal'], $line['tax_amount'], $line['total']]);
            $reserve->execute([$line['ordered_qty'], $line['product_id'], $q['location_id'], $line['ordered_qty']]);
            if ($reserve->rowCount() !== 1) throw new RuntimeException('Stock berubah selama konfirmasi.');
        }
        $pdo->prepare('INSERT INTO sales_order_sources (order_id, quotation_id, lead_id) VALUES (?, ?, ?)')->execute([$orderId, $quoteId, $q['lead_id']]);
        if ($q['lead_id']) $pdo->prepare("UPDATE crm_leads SET stage = 'won' WHERE id = ?")->execute([$q['lead_id']]);
        addAudit($pdo, 'CONFIRM_QUOTATION', 'sales_orders', $number, "quotation_status=confirmed; so_status=confirmed; source={$q['quote_number']}", 'quotation_status=draft; stock_reservation=0');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ?page=sales&error=' . urlencode('Konfirmasi quotation gagal dan seluruh perubahan dibatalkan.'));
        exit;
    }
    header('Location: ?page=sales&success=' . urlencode("Quotation {$q['quote_number']} dikonfirmasi menjadi Sales Order {$number}."));
    exit;
}

if ($action === 'create_so' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: ?page=sales&error=' . urlencode('Buat Quotation terlebih dahulu, lalu konfirmasi setelah limit kredit dan ketersediaan stok diperiksa.'));
    exit;
}

// INVENTORY: Validasi Pengiriman Surat Jalan (Delivery Order)
if ($action === 'validate_delivery' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $soId = (int)($_POST['so_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);
    $doneQty = (int)($_POST['done_qty'] ?? 0);
    $line = $pdo->query("SELECT sol.*, so.order_number, so.status AS order_status, so.location_id, p.cost_price, p.sku FROM sales_order_lines sol JOIN sales_orders so ON so.id = sol.order_id JOIN products p ON p.id = sol.product_id WHERE sol.order_id = {$soId} AND sol.product_id = {$productId}")->fetch();
    $quant = $line ? $pdo->query("SELECT * FROM stock_quants WHERE product_id = {$productId} AND location_id = {$line['location_id']}")->fetch() : false;
    if (!$line || !$quant || !in_array($line['order_status'], ['confirmed', 'delivered_partial'], true) || $doneQty <= 0 || $doneQty > ((int)$line['ordered_qty'] - (int)$line['delivered_qty']) || $doneQty > (int)$quant['reserved_qty'] || $doneQty > (int)$quant['on_hand_qty']) {
        header('Location: ?page=delivery&error=' . urlencode('Pengiriman ditolak: status, sisa pesanan, reservasi, atau stok fisik tidak memenuhi syarat.'));
        exit;
    }
    $oldStatus = $line['order_status'];
    $newDelivered = (int)$line['delivered_qty'] + $doneQty;
    $newStatus = $newDelivered >= (int)$line['ordered_qty'] ? 'done' : 'delivered_partial';
    $cogsValue = $doneQty * (int)$line['cost_price'];
    $pdo->beginTransaction();
    try {
        $lineUpdate = $pdo->prepare('UPDATE sales_order_lines SET delivered_qty = ? WHERE id = ? AND delivered_qty = ?');
        $lineUpdate->execute([$newDelivered, $line['id'], $line['delivered_qty']]);
        if ($lineUpdate->rowCount() !== 1) throw new RuntimeException('Delivery line sudah diubah.');
        $stockUpdate = $pdo->prepare('UPDATE stock_quants SET on_hand_qty = on_hand_qty - ?, reserved_qty = reserved_qty - ? WHERE id = ? AND on_hand_qty >= ? AND reserved_qty >= ?');
        $stockUpdate->execute([$doneQty, $doneQty, $quant['id'], $doneQty, $doneQty]);
        if ($stockUpdate->rowCount() !== 1) throw new RuntimeException('Stok atau reservasi berubah.');
        $pdo->prepare('UPDATE sales_orders SET status = ? WHERE id = ?')->execute([$newStatus, $soId]);
        $jeNo = 'JRNL/2026/' . str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM account_journal_entries')->fetchColumn()), 5, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES (?, date('now'), ?, ?, 1)")->execute([$jeNo, $line['order_number'], "Delivery {$doneQty} pcs {$line['sku']} COGS"]);
        $jeId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES (?, 14, ?, 0), (?, 4, 0, ?)')->execute([$jeId, $cogsValue, $jeId, $cogsValue]);
        addAudit($pdo, 'DELIVERY_DONE', 'sales_orders', $line['order_number'], "status={$newStatus}; delivered_qty={$newDelivered}; COGS={$cogsValue}", "status={$oldStatus}; delivered_qty={$line['delivered_qty']}");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ?page=delivery&error=' . urlencode('Delivery gagal; stok, reservasi, status, dan jurnal dikembalikan.'));
        exit;
    }
    header('Location: ?page=delivery&success=' . urlencode("Pengiriman {$doneQty} pcs {$line['sku']} berhasil; HPP " . Helpers::formatRupiah($cogsValue) . " dicatat."));
    exit;
}

// INVENTORY: Transfer Stok Antar Gudang / Toko
if ($action === 'internal_transfer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fromLoc = (int)$_POST['from_location_id'];
    $toLoc = (int)$_POST['to_location_id'];
    $productId = (int)$_POST['product_id'];
    $qty = (int)$_POST['qty'];

    if ($fromLoc === $toLoc) {
        header('Location: ?page=stock&error=' . urlencode("Lokasi asal dan lokasi tujuan transfer tidak boleh sama!"));
        exit;
    }

    $sourceQuant = $pdo->query("SELECT sq.*, p.sku, l.code AS loc_code FROM stock_quants sq JOIN products p ON sq.product_id = p.id JOIN locations l ON sq.location_id = l.id WHERE sq.product_id = {$productId} AND sq.location_id = {$fromLoc}")->fetch();
    
    $destQuant = $pdo->query("SELECT id FROM stock_quants WHERE product_id = {$productId} AND location_id = {$toLoc}")->fetch();
    $available = $sourceQuant ? (int)$sourceQuant['on_hand_qty'] - (int)$sourceQuant['reserved_qty'] : 0;
    if (!$sourceQuant || !$destQuant || $qty <= 0 || $qty > $available) {
        header('Location: ?page=stock&error=' . urlencode("Transfer ditolak: jumlah harus positif, tujuan valid, dan tidak boleh melebihi stok tersedia ({$available} pcs)."));
        exit;
    }

    $pdo->exec("UPDATE stock_quants SET on_hand_qty = on_hand_qty - {$qty} WHERE id = {$sourceQuant['id']}");
    $pdo->exec("UPDATE stock_quants SET on_hand_qty = on_hand_qty + {$qty} WHERE product_id = {$productId} AND location_id = {$toLoc}");

    addAudit($pdo, 'INTERNAL_TRANSFER', 'stock_quants', $sourceQuant['sku'], "Mutasi {$qty} pcs dari {$sourceQuant['loc_code']}. Valuasi total perusahaan konsisten.");
    header('Location: ?page=stock&success=' . urlencode("Mutasi stok {$qty} pcs {$sourceQuant['sku']} antar lokasi berhasil dilaksanakan."));
    exit;
}

// PURCHASE: Buat Purchase Order ke Pemasok
if ($action === 'create_po' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $partnerId = (int)$_POST['partner_id'];
    $locationId = (int)$_POST['location_id'];
    $productId = (int)$_POST['product_id'];
    $orderedQty = (int)$_POST['ordered_qty'];
    $vendor = $pdo->query("SELECT id FROM partners WHERE id = {$partnerId} AND partner_type = 'vendor'")->fetch();
    $priceRow = $pdo->query("SELECT unit_price, minimum_qty FROM vendor_pricelist WHERE vendor_id = {$partnerId} AND product_id = {$productId}")->fetch();
    if (!$vendor || !$priceRow || $locationId !== 1 || $orderedQty <= 0 || $orderedQty < (int)$priceRow['minimum_qty']) {
        header('Location: ?page=purchase&error=' . urlencode('PO ditolak: vendor, lokasi gudang, kuantitas minimum, atau pricelist tidak cocok.'));
        exit;
    }
    // Purchase price is authoritative from the selected vendor price list.
    $unitPrice = (int)$priceRow['unit_price'];

    $subtotal = $orderedQty * $unitPrice;
    $tax = (int)round($subtotal * 0.11);
    $grandTotal = $subtotal + $tax;

    $count = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 7 FROM purchase_orders")->fetchColumn();
    $poNo = 'PO' . str_pad($count, 5, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("INSERT INTO purchase_orders (po_number, partner_id, location_id, order_date, status, subtotal, tax_amount, grand_total) VALUES (?, ?, ?, date('now'), 'rfq', ?, ?, ?)");
    $stmt->execute([$poNo, $partnerId, $locationId, $subtotal, $tax, $grandTotal]);
    $poId = $pdo->lastInsertId();

    $stmtLine = $pdo->prepare("INSERT INTO purchase_order_lines (po_id, product_id, ordered_qty, unit_price, subtotal, tax_amount, total) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmtLine->execute([$poId, $productId, $orderedQty, $unitPrice, $subtotal, $tax, $grandTotal]);

    addAudit($pdo, 'CREATE_RFQ', 'purchase_orders', $poNo, "RFQ dibuat dari pricelist vendor, total Rp " . number_format($grandTotal,0,',','.'));
    header('Location: ?page=purchase&success=' . urlencode("RFQ {$poNo} disimpan; konfirmasi sebelum penerimaan."));
    exit;
}

if ($action === 'confirm_po' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $poId = (int)($_POST['po_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE purchase_orders SET status = 'confirmed' WHERE id = ? AND status = 'rfq'");
    $stmt->execute([$poId]);
    if ($stmt->rowCount() !== 1) {
        header('Location: ?page=purchase&error=' . urlencode('RFQ sudah diproses atau tidak ditemukan.'));
        exit;
    }
    $po = $pdo->query("SELECT po_number FROM purchase_orders WHERE id = {$poId}")->fetch();
    addAudit($pdo, 'CONFIRM_PO', 'purchase_orders', $po['po_number'], 'status=confirmed', 'status=rfq');
    header('Location: ?page=purchase&success=' . urlencode("RFQ {$po['po_number']} dikonfirmasi menjadi PO."));
    exit;
}

// INVENTORY: Penerimaan Barang & Quality Control (QC)
if ($action === 'validate_receipt' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $poId = (int)($_POST['po_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);
    $received = (int)($_POST['received_qty'] ?? 0);
    $accepted = (int)($_POST['accepted_qty'] ?? 0);
    $rejected = (int)($_POST['rejected_qty'] ?? 0);
    $line = $pdo->query("SELECT pol.*, po.po_number, po.status AS po_status, po.location_id, p.cost_price, p.sku FROM purchase_order_lines pol JOIN purchase_orders po ON po.id = pol.po_id JOIN products p ON p.id = pol.product_id WHERE pol.po_id = {$poId} AND pol.product_id = {$productId}")->fetch();
    if (!$line || !in_array($line['po_status'], ['confirmed', 'partially_received'], true) || $received <= 0 || $accepted < 0 || $rejected < 0 || $accepted + $rejected !== $received || (int)$line['received_qty'] + $received > (int)$line['ordered_qty']) {
        header('Location: ?page=receipt&error=' . urlencode('Receipt ditolak: PO harus dikonfirmasi, received harus positif, QC harus lengkap, dan total tidak boleh melampaui pesanan.'));
        exit;
    }
    $newReceived = (int)$line['received_qty'] + $received;
    $newAccepted = (int)$line['accepted_qty'] + $accepted;
    $newRejected = (int)$line['rejected_qty'] + $rejected;
    $receiptNo = 'RCV/2026/' . str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM erp_receipts')->fetchColumn()), 5, '0', STR_PAD_LEFT);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO erp_receipts (receipt_number, po_id, location_id, status, created_by) VALUES (?, ?, ?, ?, ?)');
        $receiptStatus = $newReceived === (int)$line['ordered_qty'] ? 'done' : 'partially_received';
        $stmt->execute([$receiptNo, $poId, $line['location_id'], $receiptStatus, (int)$_SESSION['user']['id']]);
        $receiptId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO erp_receipt_lines (receipt_id, po_line_id, product_id, received_qty, accepted_qty, rejected_qty) VALUES (?, ?, ?, ?, ?, ?)')->execute([$receiptId, $line['id'], $productId, $received, $accepted, $rejected]);
        $pdo->prepare('UPDATE purchase_order_lines SET received_qty = ?, accepted_qty = ?, rejected_qty = ? WHERE id = ?')->execute([$newReceived, $newAccepted, $newRejected, $line['id']]);
        $pdo->prepare('UPDATE purchase_orders SET status = ? WHERE id = ?')->execute([$receiptStatus, $poId]);
        if ($accepted > 0) {
            $stockValue = $accepted * (int)$line['cost_price'];
            $stockUpdate = $pdo->prepare('UPDATE stock_quants SET on_hand_qty = on_hand_qty + ? WHERE product_id = ? AND location_id = ?');
            $stockUpdate->execute([$accepted, $productId, $line['location_id']]);
            if ($stockUpdate->rowCount() !== 1) throw new RuntimeException('Stock quant gudang tidak ditemukan.');
            $journal = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM account_journal_entries')->fetchColumn();
            $entryNo = 'JRNL/2026/' . str_pad((string)$journal, 5, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES (?, date('now'), ?, ?, 1)")->execute([$entryNo, $receiptNo, "Penerimaan accepted {$accepted} pcs {$line['sku']} dari {$line['po_number']}"]);
            $entryId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES (?, 4, ?, 0), (?, 6, 0, ?)')->execute([$entryId, $stockValue, $entryId, $stockValue]);
        }
        addAudit($pdo, 'RECEIPT_QC', 'erp_receipts', $receiptNo, "status={$receiptStatus}; received={$received}; accepted={$accepted}; rejected={$rejected}; po={$line['po_number']}", 'status=' . $line['po_status']);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ?page=receipt&error=' . urlencode('Receipt gagal; perubahan stok dan jurnal dibatalkan.'));
        exit;
    }
    header('Location: ?page=receipt&success=' . urlencode("Receipt {$receiptNo} tersimpan. {$accepted} pcs lolos QC masuk stok; {$rejected} pcs ditolak."));
    exit;
}

// ACCOUNTING: Penerbitan Faktur Penjualan (Customer Invoice)
if ($action === 'create_customer_invoice' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $soId = (int)$_POST['so_id'];
    $so = $pdo->query("SELECT so.*, p.name AS customer_name, sol.ordered_qty, sol.delivered_qty, sol.invoiced_qty, sol.unit_price, sol.product_id, pr.sku FROM sales_orders so JOIN partners p ON so.partner_id = p.id JOIN sales_order_lines sol ON so.id = sol.order_id JOIN products pr ON sol.product_id = pr.id WHERE so.id = {$soId}")->fetch();

    $invoiceableQty = $so['delivered_qty'] - $so['invoiced_qty'];

    // Aturan Penagihan: Hanya barang yang sudah terkirim fisik (Delivered) yang boleh ditagihkan!
    if ($invoiceableQty <= 0) {
        header('Location: ?page=accounting&tab=invoices&error=' . urlencode("Peringatan: Penerbitan faktur ditolak! Tidak ditemukan barang berstatus terkirim (Delivered) yang belum ditagihkan."));
        exit;
    }

    $net = $invoiceableQty * (int)$so['unit_price'];
    $vat = (int)round($net * 0.11);
    $gross = $net + $vat;

    $invCount = (int)$pdo->query("SELECT COUNT(*) FROM account_invoices WHERE invoice_type = 'customer_invoice'")->fetchColumn() + 1;
    $invNo = 'INV/2026/' . str_pad($invCount, 5, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("INSERT INTO account_invoices (invoice_number, invoice_type, partner_id, reference_doc, invoice_date, due_date, status, amount_untaxed, amount_tax, amount_total, amount_paid, amount_residual) VALUES (?, 'customer_invoice', ?, ?, date('now'), date('now', '+30 days'), 'posted', ?, ?, ?, 0, ?)");
    $stmt->execute([$invNo, $so['partner_id'], $so['order_number'], $net, $vat, $gross, $gross]);

    $pdo->exec("UPDATE sales_order_lines SET invoiced_qty = invoiced_qty + {$invoiceableQty} WHERE order_id = {$soId}");

    // Jurnal Piutang Usaha: DR 1100 Piutang / CR 4010 Pendapatan + CR 2030 PPN Keluaran
    $jeCount = (int)$pdo->query("SELECT COUNT(*) FROM account_journal_entries")->fetchColumn() + 1;
    $jeNo = 'JRNL/2026/' . str_pad($jeCount, 5, '0', STR_PAD_LEFT);
    $pdo->exec("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES ('{$jeNo}', date('now'), '{$invNo}', 'Pencatatan Piutang Penjualan {$invNo}', 1)");
    $jeId = $pdo->lastInsertId();

    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, partner_id, debit, credit) VALUES ({$jeId}, 3, {$so['partner_id']}, {$gross}, 0)");
    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 11, 0, {$net})");
    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 9, 0, {$vat})");

    addAudit($pdo, 'POST_INVOICE', 'account_invoices', $invNo, "Faktur Penjualan diterbitkan sebesar Rp " . number_format($gross,0,',','.'));
    header('Location: ?page=accounting&tab=invoices&success=' . urlencode("Faktur Penjualan {$invNo} berhasil diterbitkan untuk {$invoiceableQty} pcs barang terkirim."));
    exit;
}

// ACCOUNTING: Penerbitan Tagihan Pemasok (Vendor Bill)
if ($action === 'create_vendor_bill' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $poId = (int)$_POST['po_id'];
    $po = $pdo->query("SELECT po.*, p.name AS vendor_name, pol.ordered_qty, pol.accepted_qty, pol.billed_qty, pol.unit_price, pol.product_id, pr.sku, pr.cost_price FROM purchase_orders po JOIN partners p ON po.partner_id = p.id JOIN purchase_order_lines pol ON po.id = pol.po_id JOIN products pr ON pol.product_id = pr.id WHERE po.id = {$poId}")->fetch();

    $billableQty = $po['accepted_qty'] - $po['billed_qty'];

    // Aturan: Tagihan pemasok hanya boleh diterbitkan untuk kuantitas yang lolos QC (Accepted)
    if ($billableQty <= 0) {
        header('Location: ?page=accounting&tab=bills&error=' . urlencode("Peringatan: Tagihan ditolak! Tidak ada kuantitas barang lolos QC (Accepted) yang belum ditagihkan."));
        exit;
    }

    $buyPrice = (int)$po['unit_price'];
    $standardCost = (int)$po['cost_price'];
    $net = $billableQty * $buyPrice;
    $standardValue = $billableQty * $standardCost;
    $ppv = $net - $standardValue;
    $tax = (int)round($net * 0.11);
    $gross = $net + $tax;

    $billCount = (int)$pdo->query("SELECT COUNT(*) FROM account_invoices WHERE invoice_type = 'vendor_bill'")->fetchColumn() + 1;
    $billNo = 'BILL/2026/' . str_pad($billCount, 5, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("INSERT INTO account_invoices (invoice_number, invoice_type, partner_id, reference_doc, invoice_date, due_date, status, amount_untaxed, amount_tax, amount_total, amount_paid, amount_residual) VALUES (?, 'vendor_bill', ?, ?, date('now'), date('now', '+14 days'), 'posted', ?, ?, ?, 0, ?)");
    $stmt->execute([$billNo, $po['partner_id'], $po['po_number'], $net, $tax, $gross, $gross]);

    $pdo->exec("UPDATE purchase_order_lines SET billed_qty = billed_qty + {$billableQty} WHERE po_id = {$poId}");

    // Jurnal Utang Usaha (3-Way Matching): DR 1150 Interim + DR 1140 PPN Masukan + DR 5110 PPV / CR 2010 Utang
    $jeCount = (int)$pdo->query("SELECT COUNT(*) FROM account_journal_entries")->fetchColumn() + 1;
    $jeNo = 'JRNL/2026/' . str_pad($jeCount, 5, '0', STR_PAD_LEFT);
    $pdo->exec("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES ('{$jeNo}', date('now'), '{$billNo}', 'Tagihan Pemasok {$billNo} Verifikasi 3-Way', 1)");
    $jeId = $pdo->lastInsertId();

    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 6, {$standardValue}, 0)");
    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 5, {$tax}, 0)");
    if ($ppv !== 0) {
        $ppvDebit = max(0, $ppv);
        $ppvCredit = max(0, -$ppv);
        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 15, {$ppvDebit}, {$ppvCredit})");
    }
    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, partner_id, debit, credit) VALUES ({$jeId}, 8, {$po['partner_id']}, 0, {$gross})");

    addAudit($pdo, 'POST_VENDOR_BILL', 'account_invoices', $billNo, "Tagihan Vendor dicatat sebesar Rp " . number_format($gross,0,',','.'));
    header('Location: ?page=accounting&tab=bills&success=' . urlencode("Tagihan Pemasok {$billNo} berhasil dibukukan untuk {$billableQty} pcs barang diterima."));
    exit;
}

// ACCOUNTING: Pembayaran Piutang / Pelunasan Utang (Register Payment)
if ($action === 'register_payment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $invId = (int)$_POST['invoice_id'];
    $amount = (int)$_POST['amount'];
    $journalCode = $_POST['journal_code'];

    $inv = $pdo->query("SELECT * FROM account_invoices WHERE id = {$invId}")->fetch();
    if (!$inv || !in_array($inv['invoice_type'], ['customer_invoice', 'vendor_bill'], true) || !in_array($inv['status'], ['posted'], true) || $amount <= 0 || !in_array($journalCode, ['1010', '1020'], true)) {
        header('Location: ?page=accounting&error=' . urlencode('Pembayaran ditolak: invoice, metode journal, status, atau nominal tidak valid.'));
        exit;
    }

    if ($amount > $inv['amount_residual']) {
        header('Location: ?page=accounting&error=' . urlencode("Peringatan: Jumlah pembayaran Rp " . number_format($amount,0,',','.') . " ditolak! Melebihi sisa saldo tagihan (" . Helpers::formatRupiah($inv['amount_residual']) . ")."));
        exit;
    }

    $newPaid = $inv['amount_paid'] + $amount;
    $newResidual = $inv['amount_residual'] - $amount;
    $status = ($newResidual === 0) ? 'paid' : 'posted';

    $pdo->exec("UPDATE account_invoices SET amount_paid = {$newPaid}, amount_residual = {$newResidual}, status = '{$status}' WHERE id = {$invId}");

    $jeCount = (int)$pdo->query("SELECT COUNT(*) FROM account_journal_entries")->fetchColumn() + 1;
    $jeNo = 'JRNL/2026/' . str_pad($jeCount, 5, '0', STR_PAD_LEFT);
    $pdo->exec("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES ('{$jeNo}', date('now'), '{$inv['invoice_number']}', 'Pembayaran Faktur {$inv['invoice_number']}', 1)");
    $jeId = $pdo->lastInsertId();

    $bankAccId = ($journalCode === '1010') ? 1 : 2;

    if ($inv['invoice_type'] === 'customer_invoice') {
        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, {$bankAccId}, {$amount}, 0)");
        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, partner_id, debit, credit) VALUES ({$jeId}, 3, {$inv['partner_id']}, 0, {$amount})");
    } else {
        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, partner_id, debit, credit) VALUES ({$jeId}, 8, {$inv['partner_id']}, {$amount}, 0)");
        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, {$bankAccId}, 0, {$amount})");
    }

    addAudit($pdo, 'REGISTER_PAYMENT', 'account_invoices', $inv['invoice_number'], "Pembayaran Rp " . number_format($amount,0,',','.') . " dicatat. Sisa saldo: Rp " . number_format($newResidual,0,',','.'));
    header('Location: ?page=accounting&success=' . urlencode("Pembayaran Rp " . number_format($amount,0,',','.') . " berhasil dibukukan! Sisa saldo: " . Helpers::formatRupiah($newResidual)));
    exit;
}

// POS: Transaksi Checkout Kasir Toko
if ($action === 'open_pos_session' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $locationId = (int)($_POST['location_id'] ?? 2);
    $openingCash = (int)($_POST['opening_cash'] ?? 0);
    $location = $pdo->query("SELECT id, code FROM locations WHERE id = {$locationId} AND id IN (2, 3)")->fetch();
    $active = $pdo->query("SELECT id FROM pos_sessions WHERE location_id = {$locationId} AND status IN ('opened', 'pending_approval') LIMIT 1")->fetch();
    if (!$location || $active || $openingCash < 0) {
        header('Location: ?page=pos&error=' . urlencode('Lokasi tidak valid, sesi untuk register ini sudah terbuka, atau modal awal tidak valid.'));
        exit;
    }
    $next = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pos_sessions')->fetchColumn();
    $sessionNumber = 'POS-SESSION-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    $stmt = $pdo->prepare("INSERT INTO pos_sessions (session_number, location_id, user_id, opening_cash, expected_cash, status) VALUES (?, ?, ?, ?, ?, 'opened')");
    $stmt->execute([$sessionNumber, $locationId, (int)$_SESSION['user']['id'], $openingCash, $openingCash]);
    addAudit($pdo, 'OPEN_POS_SESSION', 'pos_sessions', $sessionNumber, "Sesi kasir dibuka di {$location['code']} dengan modal awal Rp " . number_format($openingCash,0,',','.'));
    header('Location: ?page=pos&success=' . urlencode("Sesi {$sessionNumber} berhasil dibuka."));
    exit;
}

if ($action === 'pos_checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartData = json_decode($_POST['cart_data'] ?? '[]', true);
    $tendered = (int)($_POST['cash_tendered'] ?? 0);
    $paymentMethod = (string)($_POST['payment_method'] ?? 'cash');
    if (!in_array($paymentMethod, ['cash', 'card', 'bank'], true)) {
        header('Location: ?page=pos&error=' . urlencode('Metode pembayaran tidak valid.'));
        exit;
    }

    if (!is_array($cartData) || empty($cartData)) {
        header('Location: ?page=pos&error=' . urlencode("Keranjang transaksi kasir masih kosong!"));
        exit;
    }

    $sessionId = (int)($_POST['session_id'] ?? 0);
    $session = $pdo->query("SELECT * FROM pos_sessions WHERE id = {$sessionId}")->fetch();
    if (!$session || $session['status'] !== 'opened') {
        header('Location: ?page=pos&error=' . urlencode('Checkout hanya dapat dilakukan pada sesi kasir yang sedang terbuka.'));
        exit;
    }

    // Combine repeated product IDs before stock validation so a crafted basket cannot
    // pass two independent availability checks and oversell the same stock.
    $basket = [];
    foreach ($cartData as $item) {
        $productId = (int)($item['id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        if ($productId <= 0 || $qty <= 0) {
            header('Location: ?page=pos&error=' . urlencode('Produk atau jumlah pada keranjang tidak valid.'));
            exit;
        }
        $basket[$productId] = ($basket[$productId] ?? 0) + $qty;
    }

    $net = 0;
    $cogs = 0;
    $validatedItems = [];
    foreach ($basket as $pId => $qty) {
        
        $quant = $pdo->query("SELECT sq.*, p.cost_price, p.sales_price, p.sku FROM stock_quants sq JOIN products p ON sq.product_id = p.id WHERE sq.product_id = {$pId} AND sq.location_id = {$session['location_id']}")->fetch();
        
        if (!$quant) {
            header('Location: ?page=pos&error=' . urlencode('Produk tidak memiliki stok pada lokasi sesi kasir.'));
            exit;
        }
        $avail = (int)$quant['on_hand_qty'] - (int)$quant['reserved_qty'];
        if ($qty > $avail) {
            header('Location: ?page=pos&error=' . urlencode("Peringatan: Checkout {$qty} pcs {$quant['sku']} ditolak! Kuantitas melebihi stok yang tersedia di toko ({$avail} pcs)."));
            exit;
        }

        $lineNet = $qty * (int)$quant['sales_price'];
        $lineTax = (int)round($lineNet * 0.11, 0, PHP_ROUND_HALF_UP);
        $net += $lineNet;
        $cogs += $qty * (int)$quant['cost_price'];
        $validatedItems[] = ['id' => $pId, 'qty' => $qty, 'price' => (int)$quant['sales_price'], 'subtotal' => $lineNet, 'tax' => $lineTax];
    }

    $vat = array_sum(array_column($validatedItems, 'tax'));
    $gross = $net + $vat;

    if ($paymentMethod === 'cash' && $tendered < $gross) {
        header('Location: ?page=pos&error=' . urlencode("Uang tunai yang diserahkan pembeli kurang dari total belanja!"));
        exit;
    }
    if ($paymentMethod !== 'cash') { $tendered = $gross; }
    $change = $paymentMethod === 'cash' ? $tendered - $gross : 0;
    $orderCount = (int)$pdo->query("SELECT COUNT(*) FROM pos_orders")->fetchColumn() + 1;
    $orderNo = 'POS/PKU/2026/' . str_pad($orderCount, 5, '0', STR_PAD_LEFT);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO pos_orders (order_number, session_id, location_id, total_amount, tax_amount, grand_total, cash_tendered, change_amount, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'paid')");
        $stmt->execute([$orderNo, $sessionId, $session['location_id'], $net, $vat, $gross, $tendered, $change, $paymentMethod]);
    $orderId = $pdo->lastInsertId();

    foreach ($validatedItems as $item) {
        $pId = $item['id'];
        $qty = $item['qty'];
        $price = $item['price'];
        $sub = $item['subtotal'];
        $lineTax = $item['tax'];

        $pdo->exec("INSERT INTO pos_order_lines (order_id, product_id, qty, unit_price, tax_amount, subtotal) VALUES ({$orderId}, {$pId}, {$qty}, {$price}, {$lineTax}, {$sub})");
        $stockUpdate = $pdo->prepare('UPDATE stock_quants SET on_hand_qty = on_hand_qty - ? WHERE product_id = ? AND location_id = ? AND on_hand_qty - reserved_qty >= ?');
        $stockUpdate->execute([$qty, $pId, $session['location_id'], $qty]);
        if ($stockUpdate->rowCount() !== 1) throw new RuntimeException('Stok berubah selama checkout.');
    }

    if ($paymentMethod === 'cash') { $pdo->exec("UPDATE pos_sessions SET expected_cash = expected_cash + {$gross} WHERE id = {$sessionId} AND status = 'opened'"); }

    // Jurnal HPP Penjualan Kasir (DR 5010 COGS / CR 1130 Stock Valuation)
    $jeCount = (int)$pdo->query("SELECT COUNT(*) FROM account_journal_entries")->fetchColumn() + 1;
    $jeNo = 'JRNL/2026/' . str_pad($jeCount, 5, '0', STR_PAD_LEFT);
    $pdo->exec("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES ('{$jeNo}', date('now'), '{$orderNo}', 'HPP Penjualan Struk Kasir {$orderNo}', 1)");
    $jeId = $pdo->lastInsertId();

    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 14, {$cogs}, 0)");
    $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 4, 0, {$cogs})");

        addAudit($pdo, 'POS_CHECKOUT', 'pos_orders', $orderNo, "status=paid; payment={$paymentMethod}; total={$gross}; stock_moves=posted");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ?page=pos&error=' . urlencode('Checkout gagal; receipt, stok, sesi, dan jurnal tidak diposting.'));
        exit;
    }
    header('Location: ?page=pos&success=' . urlencode("Transaksi kasir {$orderNo} berhasil! Total Rp " . number_format($gross,0,',','.') . ", Kembalian: Rp " . number_format($change,0,',','.')));
    exit;
}

// POS: Penutupan Sesi Kasir & Rekonsiliasi Kas Toko
if ($action === 'close_pos_session' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sessionId = (int)$_POST['session_id'];
    $counted = (int)$_POST['counted_cash'];
    $session = $pdo->query("SELECT * FROM pos_sessions WHERE id = {$sessionId}")->fetch();
    if (!$session || $session['status'] !== 'opened' || $counted < 0) {
        header('Location: ?page=pos_close&error=' . urlencode('Sesi tidak terbuka atau nilai kas tidak valid.'));
        exit;
    }
    $expected = (int)$session['expected_cash'];
    $variance = $counted - $expected;

    if ($variance !== 0) {
        $stmt = $pdo->prepare("UPDATE pos_sessions SET closing_cash = ?, cash_variance = ?, status = 'pending_approval' WHERE id = ? AND status = 'opened'");
        $stmt->execute([$counted, $variance, $sessionId]);
        if ($stmt->rowCount() !== 1) {
            header('Location: ?page=pos_close&error=' . urlencode('Sesi sudah diproses oleh permintaan lain.'));
            exit;
        }
        addAudit($pdo, 'POS_CLOSE_PENDING', 'pos_sessions', $session['session_number'], "status=pending_approval; variance={$variance}", 'status=opened');
        header('Location: ?page=pos_close&error=' . urlencode('Selisih kas memerlukan persetujuan Finance sebelum settlement diposting.'));
        exit;
    }

    $stmt = $pdo->prepare("UPDATE pos_sessions SET closing_cash = ?, cash_variance = 0, status = 'closed' WHERE id = ? AND status = 'opened'");
    $stmt->execute([$counted, $sessionId]);
    if ($stmt->rowCount() !== 1) {
        header('Location: ?page=pos_close&error=' . urlencode('Sesi sudah diproses oleh permintaan lain; settlement tidak diposting ulang.'));
        exit;
    }

    $salesNet = (int)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM pos_orders WHERE session_id = {$sessionId}")->fetchColumn();
    $salesVat = (int)$pdo->query("SELECT COALESCE(SUM(tax_amount), 0) FROM pos_orders WHERE session_id = {$sessionId}")->fetchColumn();
    $salesGross = $salesNet + $salesVat;
    $cashGross = (int)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM pos_orders WHERE session_id = {$sessionId} AND payment_method = 'cash'")->fetchColumn();
    $noncashGross = (int)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM pos_orders WHERE session_id = {$sessionId} AND payment_method <> 'cash'")->fetchColumn();

    if ($salesGross > 0) {
        $jeCount = (int)$pdo->query("SELECT COUNT(*) FROM account_journal_entries")->fetchColumn() + 1;
        $jeNo = 'JRNL/2026/' . str_pad($jeCount, 5, '0', STR_PAD_LEFT);
        $pdo->exec("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES ('{$jeNo}', date('now'), '{$session['session_number']}', 'Settlement Penutupan Kasir {$session['session_number']}', 1)");
        $jeId = $pdo->lastInsertId();

        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 2, {$cashGross}, 0), ({$jeId}, 1, {$noncashGross}, 0), ({$jeId}, 12, 0, {$salesNet}), ({$jeId}, 9, 0, {$salesVat})");
    }

    addAudit($pdo, 'CLOSE_POS_SESSION', 'pos_sessions', 'POS-SESSION-0001', "Sesi ditutup. Uang dihitung Rp " . number_format($counted,0,',','.') . ", Selisih Rp " . number_format($variance,0,',','.'));
    header('Location: ?page=dashboard&success=' . urlencode("Sesi kasir berhasil ditutup dan jurnal pendapatan penjualan Rp " . number_format($salesGross,0,',','.') . " resmi dibukukan."));
    exit;
}

if ($action === 'approve_pos_close' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sessionId = (int)($_POST['session_id'] ?? 0);
    $session = $pdo->query("SELECT * FROM pos_sessions WHERE id = {$sessionId}")->fetch();
    if (!$session || $session['status'] !== 'pending_approval') {
        header('Location: ?page=pos_close&error=' . urlencode('Sesi tidak berada dalam antrean persetujuan.'));
        exit;
    }
    $stmt = $pdo->prepare("UPDATE pos_sessions SET status = 'closed' WHERE id = ? AND status = 'pending_approval'");
    $stmt->execute([$sessionId]);
    if ($stmt->rowCount() !== 1) {
        header('Location: ?page=pos_close&error=' . urlencode('Sesi sudah disetujui sebelumnya; settlement tidak diposting ulang.'));
        exit;
    }
    $salesNet = (int)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM pos_orders WHERE session_id = {$sessionId}")->fetchColumn();
    $salesVat = (int)$pdo->query("SELECT COALESCE(SUM(tax_amount), 0) FROM pos_orders WHERE session_id = {$sessionId}")->fetchColumn();
    $salesGross = $salesNet + $salesVat;
    $cashGross = (int)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM pos_orders WHERE session_id = {$sessionId} AND payment_method = 'cash'")->fetchColumn();
    $noncashGross = (int)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM pos_orders WHERE session_id = {$sessionId} AND payment_method <> 'cash'")->fetchColumn();
    if ($salesGross > 0) {
        $jeNo = 'JRNL/2026/' . str_pad((int)$pdo->query("SELECT COUNT(*) + 1 FROM account_journal_entries")->fetchColumn(), 5, '0', STR_PAD_LEFT);
        $pdo->exec("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES ('{$jeNo}', date('now'), '{$session['session_number']}', 'Settlement disetujui Finance {$session['session_number']}', 1)");
        $jeId = $pdo->lastInsertId();
        $variance = (int)$session['cash_variance'];
        $cashDebit = $cashGross + $variance;
        if ($cashDebit < 0) { throw new RuntimeException('Cash short exceeds cash tenders for the session.'); }
        $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 2, {$cashDebit}, 0), ({$jeId}, 1, {$noncashGross}, 0), ({$jeId}, 12, 0, {$salesNet}), ({$jeId}, 9, 0, {$salesVat})");
        if ($variance < 0) {
            $short = abs($variance);
            $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 16, {$short}, 0)");
        } elseif ($variance > 0) {
            $pdo->exec("INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES ({$jeId}, 16, 0, {$variance})");
        }
    }
    addAudit($pdo, 'POS_CLOSE_APPROVED', 'pos_sessions', $session['session_number'], 'status=closed; settlement=posted', 'status=pending_approval');
    header('Location: ?page=dashboard&success=' . urlencode('Penutupan sesi dan settlement telah disetujui Finance.'));
    exit;
}

// RETURNS: source-linked POS refund with cumulative return limit and stock/ledger reversal.
if ($action === 'process_pos_refund' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['source_order_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['return_qty'] ?? 0);
    $condition = $_POST['condition'] ?? '';
    $source = $pdo->query("SELECT * FROM pos_orders WHERE id = {$orderId} AND status = 'paid'")->fetch();
    $line = $pdo->query("SELECT pol.*, p.sku, p.cost_price FROM pos_order_lines pol JOIN products p ON p.id = pol.product_id WHERE pol.order_id = {$orderId} AND pol.product_id = {$productId}")->fetch();
    if (!$source || !$line || $qty <= 0 || !in_array($condition, ['resalable', 'damaged'], true)) {
        header('Location: ?page=returns&error=' . urlencode('Refund ditolak: pilih struk lunas, item dari struk, kuantitas, dan kondisi yang valid.'));
        exit;
    }
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(rl.qty), 0) FROM return_lines rl JOIN return_documents rd ON rd.id = rl.return_id WHERE rd.source_type = 'pos' AND rd.source_id = ? AND rl.source_line_id = ?");
    $stmt->execute([$orderId, $line['id']]);
    $remaining = (int)$line['qty'] - (int)$stmt->fetchColumn();
    if ($qty > $remaining) {
        header('Location: ?page=returns&error=' . urlencode("Refund ditolak: jumlah yang belum diretur dari struk tinggal {$remaining} pcs."));
        exit;
    }
    $net = $qty * (int)$line['unit_price'];
    $vat = (int)round($net * 0.11, 0, PHP_ROUND_HALF_UP);
    $gross = $net + $vat;
    $cogs = $qty * (int)$line['cost_price'];
    $number = 'RET-POS-' . str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM return_documents')->fetchColumn()), 5, '0', STR_PAD_LEFT);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO return_documents (return_number, source_type, source_id, partner_id, location_id, status, created_by) VALUES (?, 'pos', ?, ?, ?, 'posted', ?)");
        $stmt->execute([$number, $orderId, 5, $source['location_id'], (int)$_SESSION['user']['id']]);
        $returnId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO return_lines (return_id, source_line_id, product_id, qty, condition, unit_price, subtotal, tax_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$returnId, $line['id'], $productId, $qty, $condition, $line['unit_price'], $net, $vat]);
        if ($condition === 'resalable') {
            $pdo->prepare('UPDATE stock_quants SET on_hand_qty = on_hand_qty + ? WHERE product_id = ? AND location_id = ?')->execute([$qty, $productId, $source['location_id']]);
        }
        if ($source['payment_method'] === 'cash') {
            $pdo->prepare("UPDATE pos_sessions SET expected_cash = expected_cash - ? WHERE id = ? AND status = 'opened'")->execute([$gross, $source['session_id']]);
        }
        $journal = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM account_journal_entries')->fetchColumn();
        $entryNo = 'JRNL/2026/' . str_pad((string)$journal, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES (?, date('now'), ?, ?, 1)")->execute([$entryNo, $number, "Refund {$source['order_number']} (sumber receipt)"]);
        $entryId = (int)$pdo->lastInsertId();
        $cashAccount = $source['payment_method'] === 'cash' ? 2 : 1;
        $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES (?, 13, ?, 0), (?, 9, ?, 0), (?, ?, 0, ?)')->execute([$entryId, $net, $entryId, $vat, $entryId, $cashAccount, $gross]);
        if ($condition === 'resalable') {
            $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES (?, 4, ?, 0), (?, 14, 0, ?)')->execute([$entryId, $cogs, $entryId, $cogs]);
        }
        addAudit($pdo, 'POS_REFUND', 'return_documents', $number, "Refund {$qty} pcs {$line['sku']} dari receipt {$source['order_number']}.");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ?page=returns&error=' . urlencode('Refund gagal; perubahan stok dan jurnal dibatalkan.'));
        exit;
    }
    header('Location: ?page=returns&success=' . urlencode("Refund {$number} sebesar " . Helpers::formatRupiah($gross) . " sudah ditautkan ke receipt {$source['order_number']}."));
    exit;
}

// RETURNS: B2B credit note limited by delivered, not-yet-returned quantity.
if ($action === 'process_b2b_return' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['source_order_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['return_qty'] ?? 0);
    $condition = $_POST['condition'] ?? 'resalable';
    $order = $pdo->query("SELECT so.*, p.name AS customer_name, p.id AS customer_id FROM sales_orders so JOIN partners p ON p.id = so.partner_id WHERE so.id = {$orderId}")->fetch();
    $line = $pdo->query("SELECT sol.*, pr.sku, pr.cost_price FROM sales_order_lines sol JOIN products pr ON pr.id = sol.product_id WHERE sol.order_id = {$orderId} AND sol.product_id = {$productId}")->fetch();
    if (!$order || !$line || $qty <= 0 || !in_array($condition, ['resalable', 'damaged'], true)) {
        header('Location: ?page=returns&error=' . urlencode('Retur ditolak: pilih Sales Order terkirim, item asal, kuantitas, dan kondisi yang valid.'));
        exit;
    }
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(rl.qty), 0) FROM return_lines rl JOIN return_documents rd ON rd.id = rl.return_id WHERE rd.source_type = 'b2b' AND rd.source_id = ? AND rl.source_line_id = ?");
    $stmt->execute([$orderId, $line['id']]);
    $remaining = (int)$line['delivered_qty'] - (int)$stmt->fetchColumn();
    if ($qty > $remaining) {
        header('Location: ?page=returns&error=' . urlencode("Retur ditolak: jumlah yang belum diretur dari pengiriman tinggal {$remaining} pcs."));
        exit;
    }
    $netUnit = (int)round((int)$line['unit_price'] * (1 - (float)$line['discount_percent'] / 100), 0, PHP_ROUND_HALF_UP);
    $net = $qty * $netUnit;
    $vat = (int)round($net * 0.11, 0, PHP_ROUND_HALF_UP);
    $gross = $net + $vat;
    $cogs = $qty * (int)$line['cost_price'];
    $number = 'CN-' . str_pad((string)((int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM return_documents')->fetchColumn()), 5, '0', STR_PAD_LEFT);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO return_documents (return_number, source_type, source_id, partner_id, location_id, status, created_by) VALUES (?, 'b2b', ?, ?, ?, 'posted', ?)");
        $stmt->execute([$number, $orderId, $order['partner_id'], $order['location_id'], (int)$_SESSION['user']['id']]);
        $returnId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO return_lines (return_id, source_line_id, product_id, qty, condition, unit_price, subtotal, tax_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$returnId, $line['id'], $productId, $qty, $condition, $netUnit, $net, $vat]);
        if ($condition === 'resalable') {
            $pdo->prepare('UPDATE stock_quants SET on_hand_qty = on_hand_qty + ? WHERE product_id = ? AND location_id = ?')->execute([$qty, $productId, $order['location_id']]);
        }
        $invNo = 'CN/2026/' . str_pad((string)$returnId, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO account_invoices (invoice_number, invoice_type, partner_id, reference_doc, invoice_date, due_date, status, amount_untaxed, amount_tax, amount_total, amount_paid, amount_residual) VALUES (?, 'customer_refund', ?, ?, date('now'), date('now'), 'posted', ?, ?, ?, 0, ?)")->execute([$invNo, $order['partner_id'], $order['order_number'], $net, $vat, $gross, $gross]);
        $journal = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM account_journal_entries')->fetchColumn();
        $entryNo = 'JRNL/2026/' . str_pad((string)$journal, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO account_journal_entries (entry_number, entry_date, ref_doc, memo, is_posted) VALUES (?, date('now'), ?, ?, 1)")->execute([$entryNo, $number, "Credit note untuk {$order['order_number']}"]);
        $entryId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, partner_id, debit, credit) VALUES (?, 13, ?, ?, 0), (?, 9, ?, ?, 0), (?, 3, ?, 0, ?)')->execute([$entryId, $order['partner_id'], $net, $entryId, $order['partner_id'], $vat, $entryId, $order['partner_id'], $gross]);
        if ($condition === 'resalable') {
            $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES (?, 4, ?, 0), (?, 14, 0, ?)')->execute([$entryId, $cogs, $entryId, $cogs]);
        } else {
            $pdo->prepare('INSERT INTO account_journal_items (entry_id, account_id, debit, credit) VALUES (?, 17, ?, 0), (?, 4, 0, ?)')->execute([$entryId, $cogs, $entryId, $cogs]);
        }
        addAudit($pdo, 'CREDIT_NOTE', 'return_documents', $number, "Credit note {$qty} pcs {$line['sku']} dari {$order['order_number']}.");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        header('Location: ?page=returns&error=' . urlencode('Nota kredit gagal; transaksi dibatalkan.'));
        exit;
    }
    header('Location: ?page=returns&success=' . urlencode("Credit note {$number} sebesar " . Helpers::formatRupiah($gross) . " ditautkan ke {$order['order_number']}."));
    exit;
}

// -----------------------------------------------------------------------------
// VIEW DISPATCHER & AUTH GUARD
// -----------------------------------------------------------------------------
$page = $_GET['page'] ?? 'dashboard';
if (!isset($_GET['page']) && isset($_SESSION['user'])) { header('Location: ?page=' . $roleHomePage((string)($_SESSION['user']['role_code'] ?? ''))); exit; }

// Halaman Publik (Otentikasi)
if ($page === 'login') {
    require dirname(__DIR__) . '/views/auth/login.php';
    exit;
}

if ($page === 'register') {
    require dirname(__DIR__) . '/views/auth/register.php';
    exit;
}

$pageRoles = [
    'dashboard' => ['owner'],
    'contacts' => ['sales', 'procurement', 'finance', 'owner'], 'crm' => ['sales', 'owner'],
    'sales' => ['sales', 'owner'], 'delivery' => ['sales', 'warehouse', 'owner'],
    'products' => ['sales', 'warehouse', 'procurement', 'owner'], 'stock' => ['warehouse', 'owner'],
    'purchase' => ['procurement', 'owner'], 'receipt' => ['warehouse', 'owner'],
    'accounting' => ['finance', 'owner'], 'pos' => ['cashier', 'owner'],
    'pos_close' => ['cashier', 'finance', 'owner'], 'returns' => ['cashier', 'warehouse', 'finance', 'owner'],
];
if (!isset($pageRoles[$page])) {
    http_response_code(404);
    addAudit($pdo, 'PAGE_NOT_FOUND', 'pages', $page, 'reason=unknown page; actor_role=' . ($_SESSION['user']['role_code'] ?? 'guest') . '; request_uri=' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
    header('Location: ?page=' . $roleHomePage((string)($_SESSION['user']['role_code'] ?? '')) . '&error=' . urlencode('Halaman tidak ditemukan. Percobaan sudah dicatat.'));
    exit;
}
if (!in_array($_SESSION['user']['role_code'] ?? '', $pageRoles[$page], true)) {
    http_response_code(403);
    addAudit($pdo, 'ACCESS_DENIED', 'pages', $page, 'reason=role is not allowed for page; actor_role=' . ($_SESSION['user']['role_code'] ?? 'guest') . '; request_method=' . ($_SERVER['REQUEST_METHOD'] ?? 'unknown') . '; request_uri=' . ($_SERVER['REQUEST_URI'] ?? 'unknown'), 'allowed_roles=' . implode(',', $pageRoles[$page]));
    header('Location: ?page=' . $roleHomePage((string)($_SESSION['user']['role_code'] ?? '')) . '&error=' . urlencode('Halaman diblokir. Alasan dan percobaan akses sudah dicatat pada audit log.'));
    exit;
}

// Jika pengguna belum login, arahkan ke portal login
if (!isset($_SESSION['user'])) {
    header('Location: ?page=login');
    exit;
}

$currentPage = $page;
$dashboardModel = new DashboardModel($pdo);

switch ($page) {
    case 'contacts':
        $pageTitle = 'Master Kontak & Batas Kredit';
        $moduleBadge = 'Contacts';
        $customers = $pdo->query("SELECT * FROM partners WHERE partner_type = 'customer' ORDER BY id ASC")->fetchAll();
        $vendors = $pdo->query("SELECT * FROM partners WHERE partner_type = 'vendor' ORDER BY id ASC")->fetchAll();
        
        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/contacts.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'products':
        $pageTitle = 'Katalog Master Produk & Varian SKU';
        $moduleBadge = 'Inventory';
        $products = $pdo->query("
            SELECT p.*, pt.code AS vendor_code,
                   COALESCE(SUM(sq.on_hand_qty), 0) AS total_on_hand,
                   COALESCE(SUM(sq.on_hand_qty * p.cost_price), 0) AS total_valuation,
                   COALESCE(SUM(CASE WHEN sq.location_id = 1 THEN sq.on_hand_qty ELSE 0 END), 0) AS wh_pku_qty,
                   COALESCE(SUM(CASE WHEN sq.location_id = 2 THEN sq.on_hand_qty ELSE 0 END), 0) AS store_pku_qty,
                   COALESCE(SUM(CASE WHEN sq.location_id = 3 THEN sq.on_hand_qty ELSE 0 END), 0) AS store_dum_qty
            FROM products p
            LEFT JOIN partners pt ON p.default_vendor_id = pt.id
            LEFT JOIN stock_quants sq ON p.id = sq.product_id
            GROUP BY p.id
            ORDER BY p.id ASC
        ")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/products.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'crm':
        $pageTitle = 'Pipeline Penjualan & Prospek';
        $moduleBadge = 'CRM';
        $leads = $pdo->query("SELECT cl.*, p.code AS partner_code, p.name AS partner_name FROM crm_leads cl LEFT JOIN partners p ON cl.partner_id = p.id ORDER BY cl.id ASC")->fetchAll();
        $customers = $pdo->query("SELECT * FROM partners WHERE partner_type = 'customer' ORDER BY id ASC")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/crm.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'sales':
        $pageTitle = 'Pesanan Penjualan (Sales Orders)';
        $moduleBadge = 'Sales';
        $salesOrders = $pdo->query("
            SELECT so.*, p.code AS customer_code, p.name AS customer_name, l.code AS location_code,
                   sol.ordered_qty, sol.delivered_qty, sol.invoiced_qty, pr.sku AS product_sku
            FROM sales_orders so
            JOIN partners p ON so.partner_id = p.id
            JOIN locations l ON so.location_id = l.id
            LEFT JOIN sales_order_lines sol ON so.id = sol.order_id
            LEFT JOIN products pr ON sol.product_id = pr.id
            ORDER BY so.id DESC
        ")->fetchAll();
        $quotations = $pdo->query("SELECT q.*, p.code AS customer_code, p.name AS customer_name, l.code AS location_code, cl.lead_number FROM sales_quotations q JOIN partners p ON p.id = q.partner_id JOIN locations l ON l.id = q.location_id LEFT JOIN crm_leads cl ON cl.id = q.lead_id ORDER BY q.id DESC")->fetchAll();
        $prefillCustomer = (int)($_GET['customer'] ?? 0);
        $prefillLeadId = (int)($_GET['lead_id'] ?? 0);
        $customers = $pdo->query("SELECT * FROM partners WHERE partner_type = 'customer' ORDER BY id ASC")->fetchAll();
        $products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/sales.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'delivery':
        $pageTitle = 'Surat Jalan & Pengiriman Barang';
        $moduleBadge = 'Inventory';
        $deliveries = $pdo->query("
            SELECT sol.id, sol.order_id AS so_id, sol.product_id, sol.ordered_qty, sol.delivered_qty,
                   so.order_number, p.name AS customer_name, l.code AS location_code, pr.sku AS product_sku,
                   sq.reserved_qty
            FROM sales_order_lines sol
            JOIN sales_orders so ON sol.order_id = so.id
            JOIN partners p ON so.partner_id = p.id
            JOIN locations l ON so.location_id = l.id
            JOIN products pr ON sol.product_id = pr.id
            JOIN stock_quants sq ON (sol.product_id = sq.product_id AND so.location_id = sq.location_id)
            ORDER BY so.id DESC
        ")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/delivery.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'stock':
        $pageTitle = 'Persediaan Barang & Transfer Lokasi';
        $moduleBadge = 'Inventory';
        $stockData = $pdo->query("
            SELECT sq.*, p.sku, p.name AS product_name, p.cost_price, l.code AS location_code, l.name AS location_name
            FROM stock_quants sq
            JOIN products p ON sq.product_id = p.id
            JOIN locations l ON sq.location_id = l.id
            ORDER BY l.id ASC, p.id ASC
        ")->fetchAll();
        $products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/stock.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'purchase':
        $pageTitle = 'Pesanan Pengadaan (Purchase Orders)';
        $moduleBadge = 'Purchase';
        $purchaseOrders = $pdo->query("
            SELECT po.*, p.code AS vendor_code, p.name AS vendor_name, l.code AS location_code,
                   pol.ordered_qty, pol.received_qty, pol.accepted_qty, pol.unit_price, pr.sku AS product_sku
            FROM purchase_orders po
            JOIN partners p ON po.partner_id = p.id
            JOIN locations l ON po.location_id = l.id
            LEFT JOIN purchase_order_lines pol ON po.id = pol.po_id
            LEFT JOIN products pr ON pol.product_id = pr.id
            ORDER BY po.id DESC
        ")->fetchAll();
        $vendors = $pdo->query("SELECT * FROM partners WHERE partner_type = 'vendor' ORDER BY id ASC")->fetchAll();
        $products = $pdo->query("SELECT p.*, vp.vendor_id AS pricelist_vendor_id, vp.unit_price AS vendor_unit_price, vp.minimum_qty AS vendor_minimum_qty FROM vendor_pricelist vp JOIN products p ON p.id = vp.product_id ORDER BY vp.vendor_id, p.id")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/purchase.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'receipt':
        $pageTitle = 'Penerimaan Barang & Quality Control';
        $moduleBadge = 'Inventory';
        $receipts = $pdo->query("
            SELECT pol.id, pol.po_id, pol.product_id, pol.ordered_qty, pol.received_qty, pol.accepted_qty, pol.rejected_qty,
                   po.po_number, po.status AS po_status, p.name AS vendor_name, l.code AS location_code, pr.sku AS product_sku
            FROM purchase_order_lines pol
            JOIN purchase_orders po ON pol.po_id = po.id
            JOIN partners p ON po.partner_id = p.id
            JOIN locations l ON po.location_id = l.id
            JOIN products pr ON pol.product_id = pr.id
            ORDER BY po.id DESC
        ")->fetchAll();
        $receiptHistory = $pdo->query("SELECT r.receipt_number, r.status, r.created_at, po.po_number, p.code AS vendor_code, p.name AS vendor_name, pr.sku, rl.received_qty, rl.accepted_qty, rl.rejected_qty FROM erp_receipts r JOIN purchase_orders po ON po.id = r.po_id JOIN partners p ON p.id = po.partner_id JOIN erp_receipt_lines rl ON rl.receipt_id = r.id JOIN products pr ON pr.id = rl.product_id ORDER BY r.id DESC")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/receipt.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'accounting':
        $pageTitle = 'Faktur, Tagihan & Buku Besar';
        $moduleBadge = 'Accounting';
        $customerInvoices = $pdo->query("SELECT ai.*, p.name AS partner_name FROM account_invoices ai JOIN partners p ON ai.partner_id = p.id WHERE ai.invoice_type IN ('customer_invoice', 'customer_refund') ORDER BY ai.id DESC")->fetchAll();
        $vendorBills = $pdo->query("SELECT ai.*, p.name AS partner_name FROM account_invoices ai JOIN partners p ON ai.partner_id = p.id WHERE ai.invoice_type IN ('vendor_bill', 'vendor_refund') ORDER BY ai.id DESC")->fetchAll();
        $journalItems = $pdo->query("
            SELECT aji.*, aje.entry_number, aje.entry_date, aje.ref_doc, aje.memo, coa.code AS account_code, coa.name AS account_name
            FROM account_journal_items aji
            JOIN account_journal_entries aje ON aji.entry_id = aje.id
            JOIN chart_of_accounts coa ON aji.account_id = coa.id
            ORDER BY aje.id DESC, aji.id ASC
        ")->fetchAll();

        $salesOrders = $pdo->query("SELECT so.*, p.name AS customer_name, sol.delivered_qty FROM sales_orders so JOIN partners p ON so.partner_id = p.id JOIN sales_order_lines sol ON so.id = sol.order_id ORDER BY so.id DESC")->fetchAll();
        $purchaseOrders = $pdo->query("SELECT po.*, p.name AS vendor_name, pol.accepted_qty FROM purchase_orders po JOIN partners p ON po.partner_id = p.id JOIN purchase_order_lines pol ON po.id = pol.po_id ORDER BY po.id DESC")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/accounting.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'pos':
        $pageTitle = 'Point of Sale — Kasir Toko Pekanbaru';
        $moduleBadge = 'Point of Sale';
        $session = $pdo->query("SELECT * FROM pos_sessions WHERE status IN ('opened', 'pending_approval') ORDER BY id DESC LIMIT 1")->fetch();
        if (!$session) {
            $session = ['id' => 0, 'location_id' => 2, 'status' => 'closed'];
        }
        $products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();
        $stockRows = $session['id'] ? $pdo->query("SELECT product_id, on_hand_qty, reserved_qty FROM stock_quants WHERE location_id = " . (int)$session['location_id'])->fetchAll() : [];
        $storeStock = [];
        foreach ($stockRows as $sr) {
            $storeStock[$sr['product_id']] = max(0, (int)$sr['on_hand_qty'] - (int)$sr['reserved_qty']);
        }

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/pos.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'pos_close':
        $pageTitle = 'Penutupan Kasir & Rekonsiliasi Kas';
        $moduleBadge = 'Point of Sale';
        $session = $pdo->query("SELECT ps.*, l.name AS location_name FROM pos_sessions ps JOIN locations l ON ps.location_id = l.id ORDER BY CASE WHEN ps.status IN ('opened', 'pending_approval') THEN 0 ELSE 1 END, ps.id DESC LIMIT 1")->fetch();
        $sessionId = (int)($session['id'] ?? 0);
        $cashTenders = $sessionId ? (int)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM pos_orders WHERE session_id = {$sessionId} AND payment_method = 'cash'")->fetchColumn() : 0;
        $session['cash_tenders'] = $cashTenders;
        $session['cash_refunds'] = max(0, (int)$session['opening_cash'] + $cashTenders - (int)$session['expected_cash']);
        $session['expected_cash'] = (int)$session['expected_cash'];

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/pos_close.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'returns':
        $pageTitle = 'Retur Penjualan & Nota Kredit';
        $moduleBadge = 'Inventory';
        $customers = $pdo->query("SELECT * FROM partners WHERE partner_type = 'customer' ORDER BY id ASC")->fetchAll();
        $products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();
        $posReceipts = $pdo->query("SELECT po.*, l.code AS location_code FROM pos_orders po JOIN locations l ON l.id = po.location_id WHERE po.status = 'paid' ORDER BY po.id DESC")->fetchAll();
        $deliveredSalesOrders = $pdo->query("SELECT so.*, p.code AS customer_code, p.name AS customer_name FROM sales_orders so JOIN partners p ON p.id = so.partner_id WHERE so.status IN ('delivered_partial', 'done') ORDER BY so.id DESC")->fetchAll();
        $returnsHistory = $pdo->query("SELECT rd.*, rl.qty, rl.condition, p.sku, p.name AS product_name FROM return_documents rd JOIN return_lines rl ON rl.return_id = rd.id JOIN products p ON p.id = rl.product_id ORDER BY rd.id DESC")->fetchAll();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/returns.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;

    case 'dashboard':
    default:
        $pageTitle = 'Dashboard Eksekutif & Operasional';
        $moduleBadge = 'Dashboard';
        $metrics = $dashboardModel->getBaselineMetrics();
        $summary = $dashboardModel->getSystemSummary();

        require dirname(__DIR__) . '/views/layout/header.php';
        require dirname(__DIR__) . '/views/dashboard.php';
        require dirname(__DIR__) . '/views/layout/footer.php';
        break;
}
