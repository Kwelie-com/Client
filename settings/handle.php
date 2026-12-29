<?php
if (!function_exists('client_settings_handle')) {
    function client_settings_handle(PDO $pdo, int $userId, array $post): array {
        if (!defined('STATIC_CONFIG_PATH') && defined('CONFIG_PATH')) {
            define('STATIC_CONFIG_PATH', CONFIG_PATH);
        }

        if (($post['action'] ?? '') === 'rebuild_ledger') {
            require_once(CORE_PATH . 'core_clients.php');
            $inserted = backfillClientLedger($pdo);
            createAuditLog($pdo, $userId, 'update', 'client_ledger', 0, "Rebuilt client ledger: $inserted line(s) inserted");
            return ['flash' => "Client ledger rebuilt — $inserted line(s) added from existing transactions."];
        }

        $arParent    = trim((string)($post['accounts_receivable_parent_code'] ?? ''));
        $salesAcct   = trim((string)($post['default_sales_account_code'] ?? ''));
        $cltPrefix   = trim((string)($post['client_account_prefix'] ?? ''));
        $padding     = (int)($post['document_number_padding'] ?? 5);
        if ($arParent === '' || $salesAcct === '' || $cltPrefix === '' || $padding < 1) {
            return ['error' => 'AR Parent Account, Default Sales Account, Client Acc Prefix, and Doc Number Padding (≥1) are all required.'];
        }

        $currentCfg = @include __DIR__ . '/../config.php';
        if (!is_array($currentCfg)) $currentCfg = [];
        $vatRateId = (int)($currentCfg['default_vat_rate_id'] ?? 0);

        $configData = [
            'accounts_receivable_parent_code' => $arParent,
            'client_account_prefix'           => $cltPrefix,
            'quote_prefix'                    => trim((string)($post['quote_prefix'] ?? 'QN')),
            'estimate_prefix'                 => trim((string)($post['estimate_prefix'] ?? 'ES')),
            'pro_forma_invoice_prefix'        => trim((string)($post['pro_forma_invoice_prefix'] ?? 'PF')),
            'job_card_prefix'                 => trim((string)($post['job_card_prefix'] ?? 'JC')),
            'delivery_note_prefix'            => trim((string)($post['delivery_note_prefix'] ?? 'DN')),
            'invoice_prefix'                  => trim((string)($post['invoice_prefix'] ?? 'INV')),
            'credit_note_prefix'              => trim((string)($post['credit_note_prefix'] ?? 'CN')),
            'request_start_number'             => (int)($post['request_start_number'] ?? 1),
            'process_start_number'             => (int)($post['process_start_number'] ?? 1),
            'invoice_start_number'             => (int)($post['invoice_start_number'] ?? 1),
            'credit_note_start_number'         => (int)($post['credit_note_start_number'] ?? 1),
            'document_number_padding'          => $padding,
            'default_sales_account_code'       => $salesAcct,
            'default_vat_rate_id'              => $vatRateId,
        ];

        $phpConfigString = "<?php\n\nreturn " . var_export($configData, true) . ";\n";

        $moduleConfigPath = __DIR__ . '/../config.php';
        if (file_put_contents($moduleConfigPath, $phpConfigString) === false) {
            return ['error' => 'Failed to write the Client module config file. Check file permissions for: ' . $moduleConfigPath];
        }

        $staticDir = (defined('STATIC_CONFIG_PATH') ? STATIC_CONFIG_PATH : (defined('CONFIG_PATH') ? CONFIG_PATH : '')) . 'client';
        if ($staticDir !== '' && !is_dir($staticDir)) @mkdir($staticDir, 0775, true);
        $staticConfigPath = $staticDir . '/config.php';
        if ($staticDir === '' || file_put_contents($staticConfigPath, $phpConfigString) === false) {
            return ['error' => 'Failed to write the Client static config file. Check file permissions for: ' . $staticConfigPath];
        }

        return ['flash' => 'Client settings saved.'];
    }
}