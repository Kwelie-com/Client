<?php
/**
 * Widget Name: Top Clients
 * Description: The five clients with the largest total invoiced value.
 * Required Role: clients_view
 */

if (!defined('CORE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$topClients = [];
try {
    $stmt = $pdo->prepare(
        "SELECT c.client_name, SUM(ci.grand_total) AS invoiced, COUNT(*) AS invoice_count
         FROM client_invoices ci
         JOIN clients c ON ci.client_id = c.id
         WHERE ci.is_deleted = 0 AND ci.status NOT IN ('draft', 'cancelled')
         GROUP BY ci.client_id
         ORDER BY invoiced DESC
         LIMIT 5"
    );
    $stmt->execute();
    $topClients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $topClients = [];
}
?>
<?php if (empty($topClients)): ?>
    <div class="w-empty">No invoices yet.</div>
<?php else: ?>
    <table class="w-list">
        <thead>
            <tr><th>Client</th><th class="num">Invoiced</th></tr>
        </thead>
        <tbody>
            <?php foreach ($topClients as $row): ?>
                <tr>
                    <td class="ellipsis" title="<?php echo htmlspecialchars($row['client_name']); ?>">
                        <?php echo htmlspecialchars($row['client_name']); ?>
                        <div class="muted"><?php echo (int)$row['invoice_count']; ?> invoice<?php echo (int)$row['invoice_count'] === 1 ? '' : 's'; ?></div>
                    </td>
                    <td class="num"><?php echo number_format((float)$row['invoiced'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="dash-widget-footer">
        <a href="clients.php" class="button button-sm">All Clients</a>
    </div>
<?php endif; ?>