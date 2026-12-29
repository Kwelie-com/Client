<?php
$account = $context['account'] ?? null;
if (!$account) {
    return null;
}

$clientModuleConfig = require(MODULES_PATH . 'Client/config.php');
$arParentCode = $clientModuleConfig['accounts_receivable_parent_code'] ?? '1120';

if ($account['code'] === $arParentCode) {
    echo '<a href="manage_clients.php" class="button">Manage Clients</a>';
    return true;
}
return null;
?>
