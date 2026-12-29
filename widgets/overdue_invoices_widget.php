<?php
/**
 * Widget Name: Overdue Invoices
 * Description: Lists the top 5 clients with overdue invoices.
 * Required Role: client_invoices_view
 */

if (!defined('CORE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$overdueInvoices = [];
$overdueCount = 0;
try {
    $where = "ci.is_deleted = 0
            AND (
                ci.status = 'overdue'
                OR (ci.due_date IS NOT NULL AND ci.due_date < date('now')
                    AND ci.status IN ('invoiced', 'partially_paid'))
            )";
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM client_invoices ci WHERE $where");
    $countStmt->execute();
    $overdueCount = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT ci.invoice_number, ci.grand_total, ci.due_date, c.client_name
         FROM client_invoices ci
         JOIN clients c ON ci.client_id = c.id
         WHERE $where
         ORDER BY ci.due_date ASC
         LIMIT 5"
    );
    $stmt->execute();
    $overdueInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $overdueInvoices = [];
    $overdueCount = 0;
}

$badgeClass = $overdueCount > 0 ? 'dash-widget-badge warn' : 'dash-widget-badge';
?>
<span class="<?php echo $badgeClass; ?>" data-widget-badge><?php echo htmlspecialchars((string)$overdueCount); ?> overdue</span>
<?php if (empty($overdueInvoices)): ?>
    <div class="w-empty">No overdue invoices.</div>
<?php else: ?>
    <table class="w-list">
        <tbody>
            <?php foreach ($overdueInvoices as $inv): ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($inv['client_name']); ?>
                        <div class="muted"><?php echo htmlspecialchars($inv['invoice_number']); ?> &middot; due <?php echo htmlspecialchars($inv['due_date']); ?></div>
                    </td>
                    <td class="num" style="color:var(--color-danger);font-weight:700;"><?php echo number_format((float)$inv['grand_total'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($overdueCount > count($overdueInvoices)): ?>
        <div class="w-more">+<?php echo $overdueCount - count($overdueInvoices); ?> more&hellip;</div>
    <?php endif; ?>
<?php endif; ?>
<div class="dash-widget-footer">
    <a href="client_invoices.php" class="button button-sm">All Invoices</a>
</div>