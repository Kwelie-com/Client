<?php
require_once(CORE_PATH . 'core_clients.php');
client_ledger_handle_event($context['pdo'] ?? null, $context);