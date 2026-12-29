<?php
$context['types'][] = [
    'type'         => 'client',
    'label'        => 'Client',
    'module_path'  => 'Client',
    'handler_file' => __DIR__ . '/../client_document_entity.php',
    'exists_fn'    => 'client_exists',
    'label_fn'     => 'client_label',
    'options_fn'   => 'client_options',
];
$context['types'][] = [
    'type'         => 'client_request',
    'label'        => 'Client Request / Quote',
    'module_path'  => 'Client',
    'handler_file' => __DIR__ . '/../client_document_entity.php',
    'exists_fn'    => 'client_request_exists',
    'label_fn'     => 'client_request_label',
    'options_fn'   => 'client_request_options',
];
$context['types'][] = [
    'type'         => 'client_process',
    'label'        => 'Job Card / Delivery Note',
    'module_path'  => 'Client',
    'handler_file' => __DIR__ . '/../client_document_entity.php',
    'exists_fn'    => 'client_process_exists',
    'label_fn'     => 'client_process_label',
    'options_fn'   => 'client_process_options',
];
$context['types'][] = [
    'type'         => 'client_invoice',
    'label'        => 'Client Invoice',
    'module_path'  => 'Client',
    'handler_file' => __DIR__ . '/../client_document_entity.php',
    'exists_fn'    => 'client_invoice_exists',
    'label_fn'     => 'client_invoice_label',
    'options_fn'   => 'client_invoice_options',
];
$context['types'][] = [
    'type'         => 'client_credit_note',
    'label'        => 'Credit Note',
    'module_path'  => 'Client',
    'handler_file' => __DIR__ . '/../client_document_entity.php',
    'exists_fn'    => 'client_credit_note_exists',
    'label_fn'     => 'client_credit_note_label',
    'options_fn'   => 'client_credit_note_options',
];