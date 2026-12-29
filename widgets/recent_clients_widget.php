<?php
/**
 * Widget Name: Recent Client Activity
 * Description: A list of the 5 most recently created or updated clients.
 * Required Role: clients_view
 */

if (!defined('CORE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

$recentClients = [];
try {
    $stmt = $pdo->prepare(
        "SELECT client_name, email, updated_at
         FROM clients
         WHERE is_deleted = 0
         ORDER BY updated_at DESC
         LIMIT 5"
    );
    $stmt->execute();
    $recentClients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recentClients = [];
}
?>
<?php if (empty($recentClients)): ?>
    <div class="w-empty">No clients yet.</div>
<?php else: ?>
    <table class="w-list">
        <tbody>
            <?php foreach ($recentClients as $cl): ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($cl['client_name']); ?>
                        <?php if (!empty($cl['email'])): ?>
                            <div class="muted"><?php echo htmlspecialchars($cl['email']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="num muted"><?php echo htmlspecialchars(substr((string)$cl['updated_at'], 0, 10)); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<div class="dash-widget-footer">
    <a href="manage_clients.php" class="button button-sm">Manage Clients</a>
</div>