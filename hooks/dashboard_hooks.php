<?php

if (!isset($context['widgets']) || !is_array($context['widgets'])) {
    return;
}

$client_widgets = [
    [
        'name' => 'Overdue Invoices',
        'description' => 'Lists the top 5 clients with overdue invoices.',
        'file' => 'private/modules/Client/widgets/overdue_invoices_widget.php',
        'required_role' => 'client_invoices_view'
    ],
    [
        'name' => 'Recent Client Activity',
        'description' => 'A list of the 5 most recently created or updated clients.',
        'file' => 'private/modules/Client/widgets/recent_clients_widget.php',
        'required_role' => 'clients_view'
    ],
    [
        'name' => 'Client Receivables',
        'description' => 'Total outstanding amount owed by clients, with the top five debtors.',
        'file' => 'private/modules/Client/widgets/client_receivables_widget.php',
        'required_role' => 'client_invoices_view'
    ],
    [
        'name' => 'Top Clients',
        'description' => 'The five clients with the largest total invoiced value.',
        'file' => 'private/modules/Client/widgets/top_clients_widget.php',
        'required_role' => 'clients_view'
    ]
];

foreach ($client_widgets as $widget) {
    $context['widgets'][] = $widget;
}
