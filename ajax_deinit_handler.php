<?php
if (!defined('CONFIG_LOADED')) {
    require_once(__DIR__ . '/../config.php');
}
require_once(CORE_PATH . 'users.php');

if (!checkRole(['module_deactivate'])) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access Denied.']);
    exit;
}

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

try {
    $keepLayouts = isset($_POST['keep_layouts']) && $_POST['keep_layouts'] === 'on';
    $keepData = isset($_POST['keep_data']) && $_POST['keep_data'] === 'on';

    ob_start();
    $_REQUEST['keep_layouts'] = $keepLayouts;
    $_REQUEST['keep_data'] = $keepData;

    include(__DIR__ . '/deinit.php');

    $deinitOutput = ob_get_clean();

    if (str_contains(strtolower($deinitOutput), 'error') || str_contains(strtolower($deinitOutput), 'failed')) {
        throw new Exception("The deactivation script reported an error: \n" . $deinitOutput);
    }

    $response['success'] = true;
    $response['message'] = "Client module deactivated based on your selections.\n\n" . $deinitOutput;
} catch (Exception $e) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    $response['message'] = "Error during deactivation: " . $e->getMessage();
}

echo json_encode($response);
exit;
