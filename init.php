<?php
if (!defined('MODULE_BOOTSTRAP_LOADED')) {
    require_once(__DIR__ . '/../config.php');
}
require_once(CORE_PATH . 'accounts.php');
require_once(__DIR__ . '/core_clients.php');

$moduleManifestPath = __DIR__ . '/module.json';
$moduleConfigPath = __DIR__ . '/config.php';

if (!file_exists($moduleManifestPath)) die("Module manifest file not found for Client module.");
if (!file_exists($moduleConfigPath)) die("Module config file not found. Please activate through the Module Manager UI.");

$manifest = json_decode(file_get_contents($moduleManifestPath), true);
$clientModuleConfig = require($moduleConfigPath);
$moduleName = $manifest['name'] ?? 'Client';
$modulePath = basename(__DIR__);

try {
    if (!isset($pdo) || !$pdo instanceof PDO) {
        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
} catch (PDOException $e) {
    die("Database Connection Failed in Client init: " . $e->getMessage());
}

$stmt = $pdo->prepare("SELECT * FROM modules WHERE path = :path");
$stmt->execute([':path' => $modulePath]);
if ($stmt->fetch(PDO::FETCH_ASSOC)) {
    die("Module '$moduleName' is already initialized.\n");
}

$pdo->beginTransaction();
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS clients (id INTEGER PRIMARY KEY AUTOINCREMENT, client_account_code TEXT NOT NULL, client_name TEXT NOT NULL, phone TEXT, email TEXT, client_information TEXT, created_by INTEGER NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, is_deleted INTEGER DEFAULT 0, FOREIGN KEY (created_by) REFERENCES users(id), FOREIGN KEY (client_account_code) REFERENCES accounts(code));");
    $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_clients_name_active ON clients(client_name) WHERE is_deleted = 0;");
    $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_clients_code_active ON clients(client_account_code) WHERE is_deleted = 0;");
    $pdo->exec("CREATE TABLE IF NOT EXISTS document_sequences (doc_type TEXT PRIMARY KEY, next_number INTEGER NOT NULL DEFAULT 1);");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, request_number TEXT NOT NULL UNIQUE, client_id INTEGER NOT NULL, document_type TEXT NOT NULL CHECK(document_type IN ('quote', 'estimate', 'pro_forma')), attention_name TEXT, attention_number TEXT, phone TEXT, email TEXT, client_information TEXT, date DATE NOT NULL, valid_date DATE, due_date DATE, notes TEXT, total_amount REAL DEFAULT 0, vat_total REAL DEFAULT 0, grand_total REAL DEFAULT 0, status TEXT DEFAULT 'draft' CHECK(status IN ('draft', 'sent', 'converted_to_process', 'converted_to_invoice', 'cancelled', 'revised')), revision_number INTEGER DEFAULT 0, original_request_id INTEGER, created_by INTEGER NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, is_deleted INTEGER DEFAULT 0, converted_to_process_id INTEGER, converted_to_invoice_id INTEGER, FOREIGN KEY (client_id) REFERENCES clients(id), FOREIGN KEY (created_by) REFERENCES users(id), FOREIGN KEY (original_request_id) REFERENCES client_requests(id), FOREIGN KEY (converted_to_process_id) REFERENCES client_processes(id), FOREIGN KEY (converted_to_invoice_id) REFERENCES client_invoices(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_request_items (id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL, description TEXT NOT NULL, quantity REAL NOT NULL, unit_price REAL NOT NULL, vat_rate_id INTEGER DEFAULT 0, vat_amount REAL DEFAULT 0, line_total REAL NOT NULL, order_num INTEGER DEFAULT 0, FOREIGN KEY (request_id) REFERENCES client_requests(id) ON DELETE CASCADE, FOREIGN KEY (vat_rate_id) REFERENCES vat_rates(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS predefined_items (id INTEGER PRIMARY KEY AUTOINCREMENT, description TEXT NOT NULL UNIQUE, unit_price REAL NOT NULL DEFAULT 0, created_by INTEGER, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (created_by) REFERENCES users(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_processes (id INTEGER PRIMARY KEY AUTOINCREMENT, process_number TEXT NOT NULL UNIQUE, client_request_id INTEGER, client_id INTEGER NOT NULL, document_type TEXT NOT NULL CHECK(document_type IN ('job_card', 'delivery_note')), attention_name TEXT, attention_number TEXT, phone TEXT, email TEXT, client_information TEXT, date DATE NOT NULL, order_number TEXT, supplier_number TEXT, notes TEXT, status TEXT DEFAULT 'draft' CHECK(status IN ('draft', 'active', 'converted_to_invoice', 'completed', 'cancelled')), created_by INTEGER NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, is_deleted INTEGER DEFAULT 0, converted_to_invoice_id INTEGER, FOREIGN KEY (client_request_id) REFERENCES client_requests(id), FOREIGN KEY (client_id) REFERENCES clients(id), FOREIGN KEY (created_by) REFERENCES users(id), FOREIGN KEY (converted_to_invoice_id) REFERENCES client_invoices(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_process_items (id INTEGER PRIMARY KEY AUTOINCREMENT, process_id INTEGER NOT NULL, item_id INTEGER NOT NULL, FOREIGN KEY (process_id) REFERENCES client_processes(id) ON DELETE CASCADE, FOREIGN KEY (item_id) REFERENCES client_request_items(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_invoices (id INTEGER PRIMARY KEY AUTOINCREMENT, invoice_number TEXT NOT NULL UNIQUE, client_id INTEGER NOT NULL, client_request_id INTEGER, client_process_id INTEGER, attention_name TEXT, attention_number TEXT, phone TEXT, email TEXT, client_information TEXT, date DATE NOT NULL, due_date DATE, order_number TEXT, supplier_number TEXT, notes TEXT, sub_total REAL DEFAULT 0, vat_total REAL DEFAULT 0, grand_total REAL DEFAULT 0, journal_entry_id INTEGER, status TEXT DEFAULT 'draft' CHECK(status IN ('draft', 'invoiced', 'paid', 'partially_paid', 'overdue', 'credited', 'cancelled')), created_by INTEGER NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, is_deleted INTEGER DEFAULT 0, FOREIGN KEY (client_id) REFERENCES clients(id), FOREIGN KEY (client_request_id) REFERENCES client_requests(id), FOREIGN KEY (client_process_id) REFERENCES client_processes(id), FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id), FOREIGN KEY (created_by) REFERENCES users(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_invoice_items (id INTEGER PRIMARY KEY AUTOINCREMENT, invoice_id INTEGER NOT NULL, description TEXT NOT NULL, quantity REAL NOT NULL, unit_price REAL NOT NULL, vat_rate_id INTEGER DEFAULT 0, vat_amount REAL DEFAULT 0, line_total REAL NOT NULL, order_num INTEGER DEFAULT 0, original_request_item_id INTEGER, FOREIGN KEY (invoice_id) REFERENCES client_invoices(id) ON DELETE CASCADE, FOREIGN KEY (vat_rate_id) REFERENCES vat_rates(id), FOREIGN KEY (original_request_item_id) REFERENCES client_request_items(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_credit_notes (id INTEGER PRIMARY KEY AUTOINCREMENT, credit_note_number TEXT NOT NULL UNIQUE, invoice_id INTEGER NOT NULL, client_id INTEGER NOT NULL, date DATE NOT NULL, reason TEXT, sub_total REAL DEFAULT 0, vat_total REAL DEFAULT 0, grand_total REAL DEFAULT 0, journal_entry_id INTEGER, created_by INTEGER NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, is_deleted INTEGER DEFAULT 0, FOREIGN KEY (invoice_id) REFERENCES client_invoices(id), FOREIGN KEY (client_id) REFERENCES clients(id), FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id), FOREIGN KEY (created_by) REFERENCES users(id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_credit_note_items (id INTEGER PRIMARY KEY AUTOINCREMENT, credit_note_id INTEGER NOT NULL, description TEXT NOT NULL, quantity REAL NOT NULL, unit_price REAL NOT NULL, vat_rate_id INTEGER DEFAULT 0, vat_amount REAL DEFAULT 0, line_total REAL NOT NULL, order_num INTEGER DEFAULT 0, original_invoice_item_id INTEGER, FOREIGN KEY (credit_note_id) REFERENCES client_credit_notes(id) ON DELETE CASCADE, FOREIGN KEY (vat_rate_id) REFERENCES vat_rates(id), FOREIGN KEY (original_invoice_item_id) REFERENCES client_invoice_items(id));");

    client_ledger_ensure_schema($pdo);
    backfillClientLedger($pdo);

    $stmtOrder = $pdo->prepare("SELECT MAX(order_num) as max_order FROM menu_items WHERE parent_id IS NULL AND order_num < 900");
    $stmtOrder->execute();
    $maxOrder = $stmtOrder->fetchColumn();
    $nextParentOrder = $maxOrder ? (int)$maxOrder + 1 : 5;

    $stmtMenu = $pdo->prepare("INSERT INTO menu_items (name, url, parent_id, order_num, is_dropdown, is_visible, is_system, required_role) VALUES (?, ?, ?, ?, ?, ?, 0, ?)");
    $stmtMenu->execute(['Clients', null, null, $nextParentOrder, 1, 1, 'clients_view']);
    $clientParentId = $pdo->lastInsertId();

    $clientMenuItems = [
        ['Manage Clients', 'manage_clients.php', $clientParentId, 1, 'clients_view'],
        ['Client Requests', 'client_requests.php', $clientParentId, 2, 'client_requests_view'],
        ['Client Processes', 'client_processes.php', $clientParentId, 3, 'client_processes_view'],
        ['Client Invoices', 'client_invoices.php', $clientParentId, 4, 'client_invoices_view'],
        ['Bulk Statements', 'client_bulk_statements.php', $clientParentId, 5, 'client_bulk_statement_view'],
        ['Predefined Items', 'client_predefined_items.php', $clientParentId, 6, 'predefined_items_manage'],
        ['Opening Balance', 'client_opening_balance.php', $clientParentId, 7, 'clients_view']
    ];
    foreach ($clientMenuItems as $item) {
        $stmtMenu->execute([$item[0], $item[1], $item[2], $item[3], 0, 1, $item[4]]);
    }

$helpStmt = $pdo->prepare("SELECT id FROM menu_items WHERE name = 'Help' AND parent_id IS NULL");
$helpStmt->execute();
$helpParentId = $helpStmt->fetchColumn();
if ($helpParentId) {
    $stmtMenu->execute(['Client Module', '#help-client', $helpParentId, 1, 0, 1, 'clients_view']);
}

    $clientRoles = [
        'clients_view', 'clients_add', 'clients_edit', 'clients_delete',
        'client_requests_view', 'client_requests_add', 'client_requests_edit', 'client_requests_delete', 'client_requests_convert', 'client_requests_print',
        'client_processes_view', 'client_processes_add', 'client_processes_edit', 'client_processes_delete', 'client_processes_convert', 'client_processes_print',
        'client_invoices_view', 'client_invoices_add', 'client_invoices_credit_note', 'client_invoices_print',
        'predefined_items_manage', 'client_statement_view', 'client_bulk_statement_view'
    ];
    $stmtRole = $pdo->prepare("INSERT OR IGNORE INTO roles (name, is_system) VALUES (?, 0)");
    foreach ($clientRoles as $roleName) {
        $stmtRole->execute([$roleName]);
    }

    $stmtModule = $pdo->prepare("INSERT INTO modules (name, path, is_active) VALUES (:name, :path, 1)");
    $stmtModule->execute([':name' => $moduleName, ':path' => $modulePath]);
    $clientModuleId = $pdo->lastInsertId();

    require_once(CORE_PATH . 'users.php');
    stampRoleModuleId($pdo, (int)$clientModuleId, $clientRoles);



    if ($clientModuleId > 0 && isset($clientModuleConfig['accounts_receivable_parent_code'])) {
        $arParentCode = $clientModuleConfig['accounts_receivable_parent_code'];
        $stmtUpdateParent = $pdo->prepare("UPDATE accounts SET module_id = ? WHERE code = ?");
        $stmtUpdateParent->execute([$clientModuleId, $arParentCode]);
        echo "INFO: Linked Accounts Receivable parent account ($arParentCode) to Client module.\n";
    }

    function copy_recursive_client($src, $dst) {
        if (is_dir($src)) {
            if (!is_dir($dst)) mkdir($dst, 0777, true);
            $files = scandir($src);
            foreach ($files as $file) {
                if ($file != "." && $file != "..") copy_recursive_client("$src/$file", "$dst/$file");
            }
        } else if (file_exists($src)) {
            copy($src, $dst);
        }
    }

    $configDestDir = STATIC_CONFIG_PATH . 'client';
    if (!is_dir($configDestDir)) mkdir($configDestDir, 0777, true);
    copy(__DIR__ . '/config.php', $configDestDir . '/config.php');
    copy(__DIR__ . '/core_clients.php', CORE_PATH . 'core_clients.php');

    $moduleFilesToCopy = [
        'manage_clients.php', 'add_client.php', 'edit_client.php', 'delete_client.php',
        'client_requests.php', 'add_request.php', 'edit_request.php',
        'client_invoices.php', 'add_invoice.php', 'add_credit_note.php',
        'client_predefined_items.php', 'client_processes.php', 'add_process_document.php',
        'client_convert.php', 'client_history.php', 'client_statement.php', 'client_bulk_statements.php',
        'client_opening_balance.php'
    ];
    foreach ($moduleFilesToCopy as $file) {
        copy(__DIR__ . '/' . $file, PUBLIC_PATH . $file);
    }

    $typeDirsToCopy = ['client_request', 'client_process', 'client_invoice', 'client_statement'];
    foreach ($typeDirsToCopy as $typeDir) {
        copy_recursive_client(__DIR__ . '/type/' . $typeDir, PUBLIC_PATH . 'documents/type/' . $typeDir);
    }

    $layoutFilesToCopy = ['Default_Client_Request.layout', 'Default_Client_Process.layout', 'Default_Client_Invoice.layout', 'Default_Client_Statement.layout'];
    foreach ($layoutFilesToCopy as $layoutFile) {
        copy(__DIR__ . '/layouts/' . $layoutFile, PUBLIC_PATH . 'documents/' . $layoutFile);
    }

    if (is_dir(__DIR__ . '/help')) {
        copy_recursive_client(__DIR__ . '/help', PUBLIC_PATH . 'help/client');
    }

    $pdo->commit();
    echo "Client module initialized successfully.\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Error during Client module initialization: " . $e->getMessage() . "\n");
}
?>
