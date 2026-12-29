<?php
if (!defined('MODULE_BOOTSTRAP_LOADED')) {
    require_once(__DIR__ . '/../config.php');
}
global $pdo;
if (!isset($pdo) || !$pdo instanceof PDO) {
    try {
        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("FATAL ERROR: Database Connection Failed during Client module deinit: " . $e->getMessage() . "\n");
    }
}

$keepLayouts = $_REQUEST['keep_layouts'] ?? false;
$keepData = $_REQUEST['keep_data'] ?? false;
$modulePath = basename(__DIR__);
echo "Deinitializing module at path: $modulePath...\n";

$stmtModule = $pdo->prepare("SELECT id FROM modules WHERE path = ?");
$stmtModule->execute([$modulePath]);
$module = $stmtModule->fetch(PDO::FETCH_ASSOC);
$moduleId = $module ? (int)$module['id'] : 0;

try {
    $pdo->beginTransaction();

    $stmtParent = $pdo->prepare("SELECT id FROM menu_items WHERE name = 'Clients' AND parent_id IS NULL");
    $stmtParent->execute();
    $parentMenu = $stmtParent->fetch(PDO::FETCH_ASSOC);
    if ($parentMenu) {
        $parentId = $parentMenu['id'];
        $pdo->prepare("DELETE FROM menu_items WHERE parent_id = ?")->execute([$parentId]);
        $pdo->prepare("DELETE FROM menu_items WHERE id = ?")->execute([$parentId]);
        echo "INFO: Deleted Client menu items.\n";
    }
    $pdo->exec("DELETE FROM menu_items WHERE name = 'Client Module'");
    echo "INFO: Deleted Client Module help menu item.\n";

    $clientRoles = [
        'clients_view', 'clients_add', 'clients_edit', 'clients_delete',
        'client_requests_view', 'client_requests_add', 'client_requests_edit', 'client_requests_delete', 'client_requests_convert', 'client_requests_print',
        'client_processes_view', 'client_processes_add', 'client_processes_edit', 'client_processes_delete', 'client_processes_convert', 'client_processes_print',
        'client_invoices_view', 'client_invoices_add', 'client_invoices_credit_note', 'client_invoices_print',
        'predefined_items_manage', 'client_statement_view', 'client_bulk_statement_view'
    ];
    $placeholders = rtrim(str_repeat('?,', count($clientRoles)), ',');
    $stmtDelRoles = $pdo->prepare("DELETE FROM roles WHERE name IN ($placeholders) AND is_system = 0");
    $stmtDelRoles->execute($clientRoles);
    echo "INFO: Deleted Client roles.\n";

    if ($moduleId > 0) {
        $pdo->prepare("UPDATE accounts SET module_id = 0 WHERE module_id = ?")->execute([$moduleId]);
        echo "INFO: Unlinked module from accounts.\n";
    }

    $pdo->prepare("DELETE FROM modules WHERE path = ?")->execute([$modulePath]);
    echo "INFO: Deleted module record from database.\n";

    $pdo->commit();
    echo "SUCCESS: Metadata cleanup committed.\n";
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    die("Error during metadata cleanup: " . $e->getMessage() . "\n");
}

if (!$keepData) {
    echo "INFO: User chose to delete data tables.\n";
    try {
        $pdo->exec("PRAGMA foreign_keys = OFF;");
        $tablesToDrop = [
            'client_credit_note_items', 'client_credit_notes', 'client_invoice_items', 'client_invoices',
            'client_process_items', 'client_processes', 'client_request_items', 'client_requests',
            'clients', 'predefined_items', 'document_sequences'
        ];
        foreach ($tablesToDrop as $table) {
            $pdo->exec("DROP TABLE IF EXISTS $table;");
            echo "SUCCESS: Dropped table (if existed): $table\n";
        }
        $pdo->exec("PRAGMA foreign_keys = ON;");
    } catch (PDOException $e) {
        echo "WARNING: Error during data table deletion: " . $e->getMessage() . "\n";
    }
}

function rrmdir_client($dir) {
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $file) { if ($file->isDir()) @rmdir($file->getRealPath()); else @unlink($file->getRealPath()); }
    @rmdir($dir);
}

$publicDir = PUBLIC_PATH;
$moduleFilesToDelete = [
    'manage_clients.php', 'add_client.php', 'edit_client.php', 'delete_client.php',
    'client_requests.php', 'add_request.php', 'edit_request.php',
    'client_invoices.php', 'add_invoice.php', 'add_credit_note.php',
    'client_predefined_items.php', 'client_processes.php', 'add_process_document.php',
    'client_convert.php', 'client_history.php', 'client_statement.php', 'client_bulk_statements.php'
];
foreach ($moduleFilesToDelete as $file) {
    if (file_exists($publicDir . $file)) @unlink($publicDir . $file);
}
if(file_exists(CORE_PATH . 'core_clients.php')) @unlink(CORE_PATH . 'core_clients.php');
if(file_exists(STATIC_CONFIG_PATH . 'client/config.php')) @unlink(STATIC_CONFIG_PATH . 'client/config.php');
if(is_dir(STATIC_CONFIG_PATH . 'client')) @rmdir(STATIC_CONFIG_PATH . 'client');
rrmdir_client(PUBLIC_PATH . 'help/client');
echo "INFO: Cleaned up public-facing files and help directory.\n";

if (!$keepLayouts) {
    echo "INFO: User chose to delete layout files and type definitions.\n";
    $typeDirsToDelete = ['client_request', 'client_process', 'client_invoice', 'client_statement'];
    foreach($typeDirsToDelete as $typeDir) rrmdir_client(PUBLIC_PATH . 'documents/type/' . $typeDir);
    $layoutFilesToDelete = ['Default_Client_Request.layout', 'Default_Client_Process.layout', 'Default_Client_Invoice.layout', 'Default_Client_Statement.layout'];
    foreach($layoutFilesToDelete as $layout) if(file_exists(PUBLIC_PATH . 'documents/' . $layout)) @unlink(PUBLIC_PATH . 'documents/' . $layout);
} else {
    echo "INFO: User chose to keep layout files.\n";
}

echo "INFO: Cleaning up dashboard widgets associated with the Client module...\n";
try {
    $clientWidgetFiles = [
        'private/modules/Client/widgets/overdue_invoices_widget.php',
        'private/modules/Client/widgets/recent_clients_widget.php'
    ];
    if (!empty($clientWidgetFiles)) {
        $placeholders = rtrim(str_repeat('?,', count($clientWidgetFiles)), ',');
        $sql = "DELETE FROM user_widget_layouts WHERE widget_file IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($clientWidgetFiles);
        echo "SUCCESS: Removed " . $stmt->rowCount() . " Client widget entries from user dashboards.\n";
    }
} catch (Exception $e) {
    echo "ERROR: Could not clean up dashboard widgets. " . $e->getMessage() . "\n";
}

echo "Client module deinitialization script finished.\n";
?>
