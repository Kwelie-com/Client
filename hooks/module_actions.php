<?php
require_once dirname(__DIR__) . '/actions/client_actions.php';

foreach (client_action_definitions() as $def) {
    $context['actions'][] = $def;
}