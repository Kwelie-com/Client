<?php
$entry = $context['entry'] ?? null;
if (!$entry || $entry['module_id'] == 0) {
    return null;
}

$stmt_client = $GLOBALS['pdo']->prepare("SELECT id FROM modules WHERE path = 'Client'");
$stmt_client->execute();
$client_module_id = $stmt_client->fetchColumn();

if ($client_module_id && $entry['module_id'] == $client_module_id) {
    $stmt_inv = $GLOBALS['pdo']->prepare("SELECT id FROM client_invoices WHERE journal_entry_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt_inv->execute([$entry['id']]);
    $invoice = $stmt_inv->fetch();
    if ($invoice) {
        echo '<a href="client_invoices.php?highlight_id=' . htmlspecialchars($invoice['id']) . '" class="button" style="background-color: #17a2b8;">View Invoice</a>';
        return true;
    }

    $stmt_cn = $GLOBALS['pdo']->prepare("SELECT id, invoice_id FROM client_credit_notes WHERE journal_entry_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt_cn->execute([$entry['id']]);
    $creditNote = $stmt_cn->fetch();
    if ($creditNote) {
        echo '<a href="client_invoices.php?highlight_id=' . htmlspecialchars($creditNote['invoice_id']) . '" class="button" style="background-color: #dc3545;">View Credit Note</a>';
        return true;
    }
}

return null;
?>
