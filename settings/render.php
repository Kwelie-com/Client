<?php
$cfg = require __DIR__ . '/../config.php';
if (!is_array($cfg)) $cfg = [];
$selAR    = $cfg['accounts_receivable_parent_code'] ?? '1120';
$selSales = $cfg['default_sales_account_code']      ?? '4100';

require_once PUBLIC_PATH . 'components/form_component.php';

if (!function_exists('client_settings_get_descendants')) {
    function client_settings_get_descendants(PDO $pdo, string $parentCode): array {
        $accounts = [];
        $stmt = $pdo->prepare("SELECT code, name, parent FROM accounts WHERE parent = ? ORDER BY code ASC");
        $stmt->execute([$parentCode]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $child) {
            $accounts[] = $child;
            $descendants = client_settings_get_descendants($pdo, $child['code']);
            if (!empty($descendants)) {
                $accounts = array_merge($accounts, $descendants);
            }
        }
        return $accounts;
    }
    function client_settings_build_tree(array $elements, $parentId = null): array {
        $branch = [];
        foreach ($elements as $element) {
            if ($element['parent'] == $parentId) {
                $children = client_settings_build_tree($elements, $element['code']);
                if ($children) $element['children'] = $children;
                $branch[] = $element;
            }
        }
        return $branch;
    }
    function client_settings_render_options(array $tree, string $selectedValue, int $level = 0): void {
        $indent = str_repeat("\u{00A0}", $level * 3);
        foreach ($tree as $account) {
            $selected = ($account['code'] === $selectedValue) ? ' selected' : '';
            echo '<option value="' . htmlspecialchars($account['code']) . '"' . $selected . '>';
            echo $indent . htmlspecialchars($account['name']) . ' (' . htmlspecialchars($account['code']) . ')';
            echo '</option>';
            if (!empty($account['children'])) {
                client_settings_render_options($account['children'], $selectedValue, $level + 1);
            }
        }
    }
}

$stmtAR = $pdo->prepare("SELECT code, name, parent FROM accounts WHERE code = ?");
$stmtAR->execute([ACCOUNTS_RECEIVABLE_ACC_CODE]);
$arParentAccount = $stmtAR->fetch(PDO::FETCH_ASSOC);
$arDescendants = client_settings_get_descendants($pdo, ACCOUNTS_RECEIVABLE_ACC_CODE);
$allArAccounts = $arParentAccount ? array_merge([$arParentAccount], $arDescendants) : $arDescendants;
$arAccountTree = client_settings_build_tree($allArAccounts, $arParentAccount['parent'] ?? null);

$stmtSales = $pdo->prepare("SELECT code, name, parent FROM accounts WHERE LOWER(account_type) = 'revenue' ORDER BY code ASC");
$stmtSales->execute();
$allSalesAccounts = $stmtSales->fetchAll(PDO::FETCH_ASSOC);
$salesAccountTree = client_settings_build_tree($allSalesAccounts);
?>
<section>
    <h2>Client</h2>
    <p>Set the defaults the Client module uses: the Accounts Receivable parent under which client sub-accounts live, the default sales account for invoices, the client account prefix, document-number padding, the per-document prefixes, and the starting numbers for each document series. These take effect immediately for new clients and documents &mdash; existing records are not renumbered.</p>

    <div class="form-container">
        <form method="post" id="client-settings-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="tab" value="client">
            <input type="hidden" name="action" value="save">

            <div class="top-info-flex">
                <div>
                    <label for="accounts_receivable_parent_code">AR Parent Account</label>
                    <select id="accounts_receivable_parent_code" name="accounts_receivable_parent_code" required>
                        <option value="">Select AR Account...</option>
                        <?php client_settings_render_options($arAccountTree, $selAR); ?>
                    </select>
                    <small>New client sub-accounts are created under this parent.</small>
                </div>
                <div>
                    <label for="default_sales_account_code">Default Sales Account</label>
                    <select id="default_sales_account_code" name="default_sales_account_code" required>
                        <option value="">Select Sales Account...</option>
                        <?php client_settings_render_options($salesAccountTree, $selSales); ?>
                    </select>
                    <small>Used as the income account on new invoices.</small>
                </div>
            </div>

            <div class="top-info-flex">
                <div><?php renderInput('text', 'client_account_prefix', 'Client Acc Prefix', $cfg['client_account_prefix'] ?? 'CLT', true); ?></div>
                <div><?php renderInput('number', 'document_number_padding', 'Doc Number Padding', $cfg['document_number_padding'] ?? 5, true); ?></div>
            </div>

            <hr>
            <h4>Document Prefixes</h4>
            <div class="top-info-flex">
                <div><?php renderInput('text', 'quote_prefix', 'Quote Prefix', $cfg['quote_prefix'] ?? 'QN'); ?></div>
                <div><?php renderInput('text', 'estimate_prefix', 'Estimate Prefix', $cfg['estimate_prefix'] ?? 'ES'); ?></div>
                <div><?php renderInput('text', 'pro_forma_invoice_prefix', 'Pro Forma Prefix', $cfg['pro_forma_invoice_prefix'] ?? 'PF'); ?></div>
            </div>
            <div class="top-info-flex">
                <div><?php renderInput('text', 'job_card_prefix', 'Job Card Prefix', $cfg['job_card_prefix'] ?? 'JC'); ?></div>
                <div><?php renderInput('text', 'delivery_note_prefix', 'Delivery Note Prefix', $cfg['delivery_note_prefix'] ?? 'DN'); ?></div>
                <div><?php renderInput('text', 'invoice_prefix', 'Invoice Prefix', $cfg['invoice_prefix'] ?? 'INV'); ?></div>
                <div><?php renderInput('text', 'credit_note_prefix', 'Credit Note Prefix', $cfg['credit_note_prefix'] ?? 'CN'); ?></div>
            </div>

            <hr>
            <h4>Starting Numbers</h4>
            <div class="top-info-flex">
                <div><?php renderInput('number', 'request_start_number', 'Request Start No.', $cfg['request_start_number'] ?? 1); ?></div>
                <div><?php renderInput('number', 'process_start_number', 'Process Start No.', $cfg['process_start_number'] ?? 1); ?></div>
                <div><?php renderInput('number', 'invoice_start_number', 'Invoice Start No.', $cfg['invoice_start_number'] ?? 1); ?></div>
                <div><?php renderInput('number', 'credit_note_start_number', 'Credit Note Start No.', $cfg['credit_note_start_number'] ?? 1); ?></div>
            </div>

            <div class="button-container">
                <button type="submit" class="button">Save settings</button>
            </div>
        </form>
    </div>

    <hr>
    <h4>Client Ledger</h4>
    <p>The client History page shows a ledger of every transaction on each client's AR account. New transactions are recorded automatically; if you upgrade from an older version (or want to re-sync), rebuild the ledger from the existing transactions. This is safe to run any time &mdash; it never duplicates a line.</p>
    <div class="form-container">
        <form method="post">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="tab" value="client">
            <input type="hidden" name="action" value="rebuild_ledger">
            <div class="button-container">
                <button type="submit" class="button">Rebuild ledger</button>
            </div>
        </form>
    </div>
</section>