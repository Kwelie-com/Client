<?php
/**
 * Widget Name: Client Receivables
 * Description: Total outstanding amount owed by clients, with the top five debtors.
 * Required Role: client_invoices_view
 */

if (!defined('CORE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$openTotal = 0.0;
$openCount = 0;
$topDebtors = [];
try {
    $where = "ci.is_deleted = 0 AND ci.status IN ('invoiced', 'partially_paid', 'overdue')";
    $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(ci.grand_total), 0), COUNT(*) FROM client_invoices ci WHERE $where");
    $sumStmt->execute();
    [$openTotal, $openCount] = $sumStmt->fetch(PDO::FETCH_NUM);
    $openTotal = (float)$openTotal;
    $openCount = (int)$openCount;

    $stmt = $pdo->prepare(
        "SELECT c.client_name, SUM(ci.grand_total) AS owed
         FROM client_invoices ci
         JOIN clients c ON ci.client_id = c.id
         WHERE $where
         GROUP BY ci.client_id
         ORDER BY owed DESC
         LIMIT 5"
    );
    $stmt->execute();
    $topDebtors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $openTotal = 0.0;
    $openCount = 0;
    $topDebtors = [];
}

$badgeClass = $openCount > 0 ? 'dash-widget-badge warn' : 'dash-widget-badge';
?>
<span class="<?php echo $badgeClass; ?>" data-widget-badge><?php echo htmlspecialchars((string)$openCount); ?> open</span>
<div class="w-big-num"><?php echo number_format($openTotal, 2); ?></div>
<div class="w-big-label">outstanding across <?php echo htmlspecialchars((string)$openCount); ?> open invoice<?php echo $openCount === 1 ? '' : 's'; ?></div>
<?php if (empty($topDebtors)): ?>
    <div class="w-empty">Nothing outstanding.</div>
<?php else: ?>
    <table class="w-list">
        <tbody>
            <?php foreach ($topDebtors as $row): ?>
                <tr>
                    <td class="ellipsis" title="<?php echo htmlspecialchars($row['client_name']); ?>"><?php echo htmlspecialchars($row['client_name']); ?></td>
                    <td class="num"><?php echo number_format((float)$row['owed'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<div class="dash-widget-footer">
    <a href="client_invoices.php" class="button button-sm">All Invoices</a>
</div>