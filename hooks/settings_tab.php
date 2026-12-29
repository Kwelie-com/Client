<?php
$context['tabs'][] = [
    'key'           => 'client',
    'label'         => 'Client',
    'order'         => 50,
    'required_role' => ['module_activate'],
    'render_file'   => __DIR__ . '/../settings/render.php',
    'handle_file'   => __DIR__ . '/../settings/handle.php',
    'handle_fn'     => 'client_settings_handle',
];