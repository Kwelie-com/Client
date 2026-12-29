<?php

require_once CORE_PATH . 'core_clients.php';

function client_action_definitions(): array {
    $f = __DIR__ . '/client_actions.php';
    $read  = ['category' => 'read',  'destructive' => false];
    $write = ['category' => 'write', 'destructive' => true];
    $defs = [];

    $defs[] = [
        'name' => 'list_clients',
        'label' => 'List clients',
        'description' => "List clients with optional filters. Returns each client's id, name, account code, email and phone, plus pagination totals. Read-only. Optional filters: client_name (substring, case-insensitive), email (substring). Optional pagination: page (1-based, default 1), page_size (default 20).",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_name' => ['type' => 'string'],
            'email'       => ['type' => 'string'],
            'page'        => ['type' => 'integer'],
            'page_size'   => ['type' => 'integer'],
        ], 'required' => [], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_list_clients'],
        'requiredRole' => ['clients_view'],
    ] + $read;

    $defs[] = [
        'name' => 'client_balance',
        'label' => 'Client statement balance',
        'description' => "Get one client's accounts-receivable statement as of a date: the running balance (the closing balance of the last AR transaction on or before the date), the list of AR transactions (date, description, debit, credit, running balance), and the aging breakdown (current, 30/60/90/120-plus days, total_due). Read-only. client_id is the client id; as_of_date is YYYY-MM-DD.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'  => ['type' => 'integer'],
            'as_of_date' => ['type' => 'string'],
        ], 'required' => ['client_id', 'as_of_date'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_client_balance'],
        'requiredRole' => ['clients_view'],
    ] + $read;

    $defs[] = [
        'name' => 'create_invoice',
        'label' => 'Create a client invoice',
        'description' => "Create a client invoice (a journal entry debiting the client's accounts-receivable account and crediting the default sales account, plus a VAT-payable line when any item has a vat_rate_id). Each item is a line with description, quantity, unit_price and optional vat_rate_id; the line total is quantity × unit_price and VAT is computed from the rate. date is YYYY-MM-DD and must fall within an open financial period (and, if any item has VAT, an open VAT period). Returns the new invoice id and number. Reversible by crediting/cancelling the invoice.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'    => ['type' => 'integer'],
            'date'         => ['type' => 'string'],
            'items'        => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'description' => ['type' => 'string'],
                'quantity'    => ['type' => 'number'],
                'unit_price'  => ['type' => 'number'],
                'vat_rate_id' => ['type' => 'integer'],
            ], 'required' => ['description'], 'additionalProperties' => false]],
            'due_date'     => ['type' => 'string'],
            'notes'        => ['type' => 'string'],
            'order_number' => ['type' => 'string'],
        ], 'required' => ['client_id', 'date', 'items'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_create_invoice'],
        'requiredRole' => ['client_invoices_add'],
    ] + $write;


    $defs[] = [
        'name' => 'get_client',
        'label' => 'Get one client',
        'description' => "Get one client's details: id, name, account code, phone, email, info, and the current accounts-receivable balance (sum of AR debits minus AR credits on the client's AR sub-account). Read-only. client_id is the client id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id' => ['type' => 'integer'],
        ], 'required' => ['client_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_get_client'],
        'requiredRole' => ['clients_view'],
    ] + $read;

    $defs[] = [
        'name' => 'list_client_invoices',
        'label' => 'List client invoices',
        'description' => "List client invoices, optionally filtered by client_id and/or status. Returns each invoice's id, number, date, grand total, status and client. Read-only. Optional: client_id, status (draft/invoiced/paid/partially_paid/overdue/credited/cancelled). Most recent 100.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id' => ['type' => 'integer'],
            'status'    => ['type' => 'string'],
        ], 'required' => [], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_list_client_invoices'],
        'requiredRole' => ['client_invoices_view'],
    ] + $read;

    $defs[] = [
        'name' => 'list_client_requests',
        'label' => 'List quotes / estimates / pro-forma',
        'description' => "List client requests (quotes, estimates, pro-forma invoices), optionally filtered by client_id, document_type and/or status. Returns each request's id, number, date, document type, grand total, status and client. Read-only. Optional: client_id, document_type (quote/estimate/pro_forma), status (draft/sent/converted_to_invoice/converted_to_process/cancelled/revised). Most recent 100.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'    => ['type' => 'integer'],
            'document_type'=> ['type' => 'string', 'enum' => ['quote', 'estimate', 'pro_forma']],
            'status'       => ['type' => 'string'],
        ], 'required' => [], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_list_client_requests'],
        'requiredRole' => ['client_requests_view'],
    ] + $read;

    $defs[] = [
        'name' => 'list_client_processes',
        'label' => 'List job cards / delivery notes',
        'description' => "List client process documents (job cards, delivery notes), optionally filtered by client_id and/or document_type. Returns each process's id, number, date, document type, status and client. Read-only. Optional: client_id, document_type (job_card/delivery_note). Most recent 100.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'    => ['type' => 'integer'],
            'document_type'=> ['type' => 'string', 'enum' => ['job_card', 'delivery_note']],
        ], 'required' => [], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_list_client_processes'],
        'requiredRole' => ['client_processes_view'],
    ] + $read;

    $defs[] = [
        'name' => 'list_predefined_items',
        'label' => 'List predefined line items',
        'description' => "List the predefined line-item templates (reusable description + unit price). Returns each item's id, description and unit price. Read-only. No arguments.",
        'inputSchema' => ['type' => 'object', 'properties' => [], 'required' => [], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_list_predefined_items'],
        'requiredRole' => ['predefined_items_manage'],
    ] + $read;

    $defs[] = [
        'name' => 'create_client',
        'label' => 'Create a client',
        'description' => "Create a new client. Also creates the client's own accounts-receivable sub-account (an Asset under the AR parent 1120, code = client_account_code). Non-posting. client_account_code is unique, letters/numbers/underscores/hyphens, max 20 chars. Returns the new client id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_account_code' => ['type' => 'string'],
            'client_name'         => ['type' => 'string'],
            'phone'               => ['type' => 'string'],
            'email'               => ['type' => 'string'],
            'client_information'  => ['type' => 'string'],
        ], 'required' => ['client_account_code', 'client_name'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_create_client'],
        'requiredRole' => ['clients_add'],
    ] + $write;

    $defs[] = [
        'name' => 'edit_client',
        'label' => 'Edit a client',
        'description' => "Edit a client's name, phone, email and info. The account code is not editable. Any omitted field keeps its current value (partial edit). Renaming the client also renames its AR sub-account. Returns the client id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'          => ['type' => 'integer'],
            'client_name'         => ['type' => 'string'],
            'phone'               => ['type' => 'string'],
            'email'               => ['type' => 'string'],
            'client_information'  => ['type' => 'string'],
        ], 'required' => ['client_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_edit_client'],
        'requiredRole' => ['clients_edit'],
    ] + $write;

    $defs[] = [
        'name' => 'delete_client',
        'label' => 'Delete a client',
        'description' => "Soft-delete a client (marks the clients row deleted; the AR sub-account is released from the module). If the AR account already has transactions the client row is still soft-deleted but the AR account remains — the result message states this. Not reversible via the AI.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id' => ['type' => 'integer'],
        ], 'required' => ['client_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_delete_client'],
        'requiredRole' => ['clients_delete'],
    ] + $write;

    $defs[] = [
        'name' => 'create_request',
        'label' => 'Create a quote / estimate / pro-forma',
        'description' => "Create a client request — a quote, estimate or pro-forma invoice. Non-posting (no journal entry). Each item is a line with description, quantity, unit_price and optional vat_rate_id; the line total is quantity x unit_price and VAT is computed from the rate. document_type is quote, estimate or pro_forma; date is YYYY-MM-DD. Returns the new request id and number.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'      => ['type' => 'integer'],
            'document_type'  => ['type' => 'string', 'enum' => ['quote', 'estimate', 'pro_forma']],
            'date'           => ['type' => 'string'],
            'valid_date'     => ['type' => 'string'],
            'notes'          => ['type' => 'string'],
            'attention_name'   => ['type' => 'string'],
            'attention_number' => ['type' => 'string'],
            'items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'description' => ['type' => 'string'],
                'quantity'    => ['type' => 'number'],
                'unit_price'  => ['type' => 'number'],
                'vat_rate_id' => ['type' => 'integer'],
            ], 'required' => ['description'], 'additionalProperties' => false]],
        ], 'required' => ['client_id', 'document_type', 'date', 'items'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_create_request'],
        'requiredRole' => ['client_requests_add'],
    ] + $write;

    $defs[] = [
        'name' => 'edit_request',
        'label' => 'Edit a draft quote / estimate / pro-forma',
        'description' => "Edit a DRAFT client request (quote/estimate/pro-forma). Only draft requests can be edited. items, when provided, fully replace the existing lines; any omitted header field keeps its current value. The revision number is bumped by one. Returns the request id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'request_id'       => ['type' => 'integer'],
            'date'             => ['type' => 'string'],
            'valid_date'       => ['type' => 'string'],
            'notes'            => ['type' => 'string'],
            'attention_name'   => ['type' => 'string'],
            'attention_number' => ['type' => 'string'],
            'items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'description' => ['type' => 'string'],
                'quantity'    => ['type' => 'number'],
                'unit_price'  => ['type' => 'number'],
                'vat_rate_id' => ['type' => 'integer'],
            ], 'required' => ['description'], 'additionalProperties' => false]],
        ], 'required' => ['request_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_edit_request'],
        'requiredRole' => ['client_requests_edit'],
    ] + $write;

    $defs[] = [
        'name' => 'delete_request',
        'label' => 'Delete a draft quote / estimate / pro-forma',
        'description' => "Soft-delete a DRAFT client request (quote/estimate/pro-forma). Only draft requests can be deleted. Returns the request id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'request_id' => ['type' => 'integer'],
        ], 'required' => ['request_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_delete_request'],
        'requiredRole' => ['client_requests_delete'],
    ] + $write;

    $defs[] = [
        'name' => 'create_credit_note',
        'label' => 'Issue a credit note against an invoice',
        'description' => "Issue a credit note against a posted client invoice (status must not be draft/cancelled/credited). Posts a mirror journal entry on today's date (credits the client's AR, debits sales and VAT-payable) and marks the invoice 'credited'. Today must fall within an open financial period. Returns the new credit note id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'invoice_id' => ['type' => 'integer'],
            'reason'     => ['type' => 'string'],
        ], 'required' => ['invoice_id', 'reason'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_create_credit_note'],
        'requiredRole' => ['client_invoices_credit_note'],
    ] + $write;

    $defs[] = [
        'name' => 'create_process',
        'label' => 'Create a job card / delivery note',
        'description' => "Create a client process document — a job card, a delivery note, or both. Non-posting (no journal entry). document_type is job_card, delivery_note or both (both creates one of each). Optionally link to a source request via client_request_id. Returns the new process id and number(s).",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'client_id'        => ['type' => 'integer'],
            'document_type'    => ['type' => 'string', 'enum' => ['job_card', 'delivery_note', 'both']],
            'date'             => ['type' => 'string'],
            'order_number'       => ['type' => 'string'],
            'supplier_number'    => ['type' => 'string'],
            'notes'            => ['type' => 'string'],
            'attention_name'   => ['type' => 'string'],
            'attention_number' => ['type' => 'string'],
            'client_request_id'=> ['type' => 'integer'],
        ], 'required' => ['client_id', 'document_type', 'date'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_create_process'],
        'requiredRole' => ['client_processes_add'],
    ] + $write;

    $defs[] = [
        'name' => 'delete_process',
        'label' => 'Delete a job card / delivery note',
        'description' => "Soft-delete a client process document (job card or delivery note). A process that has already been converted to an invoice or completed cannot be deleted. Returns the process id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'process_id' => ['type' => 'integer'],
        ], 'required' => ['process_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_delete_process'],
        'requiredRole' => ['client_processes_delete'],
    ] + $write;

    $defs[] = [
        'name' => 'create_predefined_item',
        'label' => 'Create a predefined line item',
        'description' => "Create a reusable predefined line-item template (description + unit price) for quick reuse on quotes/invoices. The description must be unique. Returns the new item id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'description'  => ['type' => 'string'],
            'unit_price'   => ['type' => 'number'],
        ], 'required' => ['description', 'unit_price'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_create_predefined_item'],
        'requiredRole' => ['predefined_items_manage'],
    ] + $write;

    $defs[] = [
        'name' => 'delete_predefined_item',
        'label' => 'Delete a predefined line item',
        'description' => "Permanently delete a predefined line-item template. Returns the item id.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'predefined_item_id' => ['type' => 'integer'],
        ], 'required' => ['predefined_item_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_delete_predefined_item'],
        'requiredRole' => ['predefined_items_manage'],
    ] + $write;

    $defs[] = [
        'name' => 'convert_request_to_invoice',
        'label' => 'Convert a quote / estimate / pro-forma to an invoice',
        'description' => "Convert a client request (quote/estimate/pro-forma) into a posted invoice. Copies the request's line items; posts a journal entry debiting the client's AR and crediting sales (+ VAT payable for VAT items); marks the request 'converted to invoice'. The invoice date defaults to today (or a provided date) and must fall within an open financial period (and an open VAT period if the request has VAT). Returns the new invoice id and number.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'request_id' => ['type' => 'integer'],
            'date'       => ['type' => 'string'],
            'notes'      => ['type' => 'string'],
        ], 'required' => ['request_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_convert_request_to_invoice'],
        'requiredRole' => ['client_requests_convert'],
    ] + $write;

    $defs[] = [
        'name' => 'convert_request_to_process',
        'label' => 'Convert a quote / estimate / pro-forma to a job card / delivery note',
        'description' => "Convert a client request (quote/estimate/pro-forma) into a process document (job card, delivery note, or both). Non-posting. Links the new process to the request's line items and marks the request 'converted to process'. document_type is job_card, delivery_note or both. The process date defaults to today (or a provided date). Returns the new process id and number(s).",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'request_id'    => ['type' => 'integer'],
            'document_type'  => ['type' => 'string', 'enum' => ['job_card', 'delivery_note', 'both']],
            'date'          => ['type' => 'string'],
        ], 'required' => ['request_id', 'document_type'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_convert_request_to_process'],
        'requiredRole' => ['client_requests_convert'],
    ] + $write;

    $defs[] = [
        'name' => 'convert_process_to_invoice',
        'label' => 'Convert a job card / delivery note to an invoice',
        'description' => "Convert a client process document (job card or delivery note) into a posted invoice. Copies the process's linked line items (from its source quote/estimate/pro-forma); posts a journal entry debiting the client's AR and crediting sales (+ VAT payable for VAT items); marks the process 'converted to invoice' (and the source request, if any). The invoice date defaults to today (or a provided date) and must fall within an open financial period (and an open VAT period if the items have VAT). A process with no linked items (not created from a request) cannot be auto-converted. Returns the new invoice id and number.",
        'inputSchema' => ['type' => 'object', 'properties' => [
            'process_id' => ['type' => 'integer'],
            'date'       => ['type' => 'string'],
            'notes'      => ['type' => 'string'],
        ], 'required' => ['process_id'], 'additionalProperties' => false],
        'handler' => ['file' => $f, 'function' => 'client_action_convert_process_to_invoice'],
        'requiredRole' => ['client_processes_convert'],
    ] + $write;

    return $defs;
}


function client_action_list_clients(PDO $pdo, array $args, int $userId): array {
    $filters = [];
    foreach (['client_name', 'email'] as $k) {
        if (isset($args[$k]) && $args[$k] !== '') {
            $filters[$k] = (string)$args[$k];
        }
    }
    $page = isset($args['page']) ? max(1, (int)$args['page']) : 1;
    $pageSize = isset($args['page_size']) ? max(1, (int)$args['page_size']) : 20;

    $res = listClients($pdo, $filters, $page, $pageSize);
    $out = [];
    foreach ($res['data'] as $c) {
        $out[] = [
            'id'                  => $c['id'],
            'client_name'         => $c['client_name'],
            'client_account_code' => $c['client_account_code'],
            'email'               => $c['email'] ?? '',
            'phone'               => $c['phone'] ?? '',
        ];
    }
    return ['ok' => true, 'result' => [
        'data'           => $out,
        'total_records'  => $res['total_records'],
        'current_page'   => $res['current_page'],
        'page_size'      => $res['page_size'],
        'total_pages'    => $res['total_pages'],
    ], 'message' => $res['total_records'] . ' client(s)'];
}

function client_action_client_balance(PDO $pdo, array $args, int $userId): array {
    $clientId = (int)$args['client_id'];
    $asOfDate = (string)$args['as_of_date'];

    $client = getClient($pdo, $clientId);
    if (!$client) {
        return ['ok' => false, 'message' => 'Client not found.'];
    }

    $stmt = getClientStatementData($pdo, $clientId, $asOfDate);
    $runningBalance = 0.0;
    if (!empty($stmt['transactions'])) {
        $last = end($stmt['transactions']);
        $runningBalance = (float)$last['balance'];
    }
    return ['ok' => true, 'result' => [
        'client_id'      => $clientId,
        'client_name'    => $client['client_name'],
        'as_of_date'     => $asOfDate,
        'running_balance'=> $runningBalance,
        'transactions'   => $stmt['transactions'],
        'aging'          => $stmt['aging'],
    ], 'message' => 'Balance as of ' . $asOfDate . ': ' . number_format($runningBalance, 2)];
}

function client_action_create_invoice(PDO $pdo, array $args, int $userId): array {
    $clientId = (int)$args['client_id'];
    $date     = (string)$args['date'];
    $items    = $args['items'] ?? [];

    if (count($items) < 1) {
        return ['ok' => false, 'message' => 'At least one item is required.'];
    }

    if (!getFinancialPeriodIdByDate($pdo, $date)) {
        return ['ok' => false, 'message' => 'The selected invoice date does not fall within an open financial period.'];
    }
    $hasVat = false;
    foreach ($items as $item) {
        if (!empty($item['vat_rate_id']) && (int)$item['vat_rate_id'] > 0) {
            $hasVat = true;
            break;
        }
    }
    if ($hasVat && !isDateInOpenVATPeriod($pdo, $date)) {
        return ['ok' => false, 'message' => 'The selected invoice date does not fall within an open VAT period, which is required for items with VAT.'];
    }

    $data = [
        'client_id' => $clientId,
        'date'      => $date,
        'items'     => $items,
    ];
    if (isset($args['due_date']) && $args['due_date'] !== '')     $data['due_date']     = (string)$args['due_date'];
    if (isset($args['notes']) && $args['notes'] !== '')           $data['notes']        = (string)$args['notes'];
    if (isset($args['order_number']) && $args['order_number'] !== '') $data['order_number'] = (string)$args['order_number'];

    $result = createClientInvoice($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id'], 'number' => $result['number']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to create invoice.'];
}



function client_action_get_client(PDO $pdo, array $args, int $userId): array {
    $clientId = (int)$args['client_id'];
    $client = getClient($pdo, $clientId);
    if (!$client) {
        return ['ok' => false, 'message' => 'Client not found.'];
    }
    $arCode = (string)$client['client_account_code'];
    $balStmt = $pdo->prepare(
        "SELECT (SELECT COALESCE(SUM(amount),0) FROM transactions WHERE debit_account = ? AND is_deleted = 0)"
        . " - (SELECT COALESCE(SUM(amount),0) FROM transactions WHERE credit_account = ? AND is_deleted = 0)"
    );
    $balStmt->execute([$arCode, $arCode]);
    $balance = (float)$balStmt->fetchColumn();
    return ['ok' => true, 'result' => [
        'id'                  => (int)$client['id'],
        'client_name'         => (string)$client['client_name'],
        'client_account_code' => $arCode,
        'phone'               => (string)($client['phone'] ?? ''),
        'email'               => (string)($client['email'] ?? ''),
        'client_information'  => (string)($client['client_information'] ?? ''),
        'ar_balance'          => $balance,
    ], 'message' => 'Client ' . $client['client_name'] . ' (AR balance ' . number_format($balance, 2) . ')'];
}

function client_action_list_client_invoices(PDO $pdo, array $args, int $userId): array {
    $sql = "SELECT ci.id, ci.invoice_number, ci.date, ci.grand_total, ci.status, ci.client_id, c.client_name
            FROM client_invoices ci JOIN clients c ON ci.client_id = c.id WHERE ci.is_deleted = 0";
    $params = [];
    if (!empty($args['client_id'])) { $sql .= " AND ci.client_id = ?"; $params[] = (int)$args['client_id']; }
    if (!empty($args['status']))    { $sql .= " AND ci.status = ?";    $params[] = (string)$args['status']; }
    $sql .= " ORDER BY ci.date DESC, ci.id DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[] = ['id' => (int)$r['id'], 'invoice_number' => (string)$r['invoice_number'], 'date' => (string)$r['date'], 'grand_total' => (float)$r['grand_total'], 'status' => (string)$r['status'], 'client_id' => (int)$r['client_id'], 'client_name' => (string)$r['client_name']];
    }
    return ['ok' => true, 'result' => ['data' => $out, 'count' => count($out)], 'message' => count($out) . ' invoice(s)'];
}

function client_action_list_client_requests(PDO $pdo, array $args, int $userId): array {
    $sql = "SELECT cr.id, cr.request_number, cr.date, cr.document_type, cr.grand_total, cr.status, cr.client_id, c.client_name
            FROM client_requests cr JOIN clients c ON cr.client_id = c.id WHERE cr.is_deleted = 0";
    $params = [];
    if (!empty($args['client_id']))     { $sql .= " AND cr.client_id = ?";     $params[] = (int)$args['client_id']; }
    if (!empty($args['document_type'])) { $sql .= " AND cr.document_type = ?"; $params[] = (string)$args['document_type']; }
    if (!empty($args['status']))        { $sql .= " AND cr.status = ?";        $params[] = (string)$args['status']; }
    $sql .= " ORDER BY cr.date DESC, cr.id DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[] = ['id' => (int)$r['id'], 'request_number' => (string)$r['request_number'], 'date' => (string)$r['date'], 'document_type' => (string)$r['document_type'], 'grand_total' => (float)$r['grand_total'], 'status' => (string)$r['status'], 'client_id' => (int)$r['client_id'], 'client_name' => (string)$r['client_name']];
    }
    return ['ok' => true, 'result' => ['data' => $out, 'count' => count($out)], 'message' => count($out) . ' request(s)'];
}

function client_action_list_client_processes(PDO $pdo, array $args, int $userId): array {
    $sql = "SELECT cp.id, cp.process_number, cp.date, cp.document_type, cp.status, cp.client_id, c.client_name
            FROM client_processes cp JOIN clients c ON cp.client_id = c.id WHERE cp.is_deleted = 0";
    $params = [];
    if (!empty($args['client_id']))     { $sql .= " AND cp.client_id = ?";     $params[] = (int)$args['client_id']; }
    if (!empty($args['document_type'])) { $sql .= " AND cp.document_type = ?"; $params[] = (string)$args['document_type']; }
    $sql .= " ORDER BY cp.date DESC, cp.id DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[] = ['id' => (int)$r['id'], 'process_number' => (string)$r['process_number'], 'date' => (string)$r['date'], 'document_type' => (string)$r['document_type'], 'status' => (string)$r['status'], 'client_id' => (int)$r['client_id'], 'client_name' => (string)$r['client_name']];
    }
    return ['ok' => true, 'result' => ['data' => $out, 'count' => count($out)], 'message' => count($out) . ' process document(s)'];
}

function client_action_list_predefined_items(PDO $pdo, array $args, int $userId): array {
    $rows = listPredefinedItems($pdo);
    $out = [];
    foreach ($rows as $r) {
        $out[] = ['id' => (int)$r['id'], 'description' => (string)$r['description'], 'unit_price' => (float)$r['unit_price']];
    }
    return ['ok' => true, 'result' => ['data' => $out, 'count' => count($out)], 'message' => count($out) . ' predefined item(s)'];
}


function client_action_create_client(PDO $pdo, array $args, int $userId): array {
    $data = [
        'client_account_code' => (string)$args['client_account_code'],
        'client_name'         => (string)$args['client_name'],
    ];
    foreach (['phone', 'email', 'client_information'] as $k) {
        if (isset($args[$k]) && $args[$k] !== '') $data[$k] = (string)$args[$k];
    }
    $result = createClient($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to create client.'];
}

function client_action_edit_client(PDO $pdo, array $args, int $userId): array {
    $clientId = (int)$args['client_id'];
    $client = getClient($pdo, $clientId);
    if (!$client) {
        return ['ok' => false, 'message' => 'Client not found.'];
    }
    $data = [
        'client_name' => (isset($args['client_name']) && $args['client_name'] !== '')
            ? (string)$args['client_name'] : (string)$client['client_name'],
    ];
    foreach (['phone', 'email', 'client_information'] as $k) {
        $data[$k] = isset($args[$k]) ? (string)$args[$k] : (string)($client[$k] ?? '');
    }
    $result = updateClient($pdo, $clientId, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['client_id' => $clientId], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to update client.'];
}

function client_action_delete_client(PDO $pdo, array $args, int $userId): array {
    $clientId = (int)$args['client_id'];
    $result = deleteClient($pdo, $clientId, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['client_id' => $clientId], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to delete client.'];
}

function client_action_create_request(PDO $pdo, array $args, int $userId): array {
    $data = [
        'client_id'    => (int)$args['client_id'],
        'document_type'=> (string)$args['document_type'],
        'date'         => (string)$args['date'],
        'items'        => $args['items'] ?? [],
    ];
    foreach (['valid_date', 'notes', 'attention_name', 'attention_number'] as $k) {
        if (isset($args[$k]) && $args[$k] !== '') $data[$k] = (string)$args[$k];
    }
    $result = createClientRequest($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id'], 'number' => $result['number']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to create request.'];
}

function client_action_edit_request(PDO $pdo, array $args, int $userId): array {
    $requestId = (int)$args['request_id'];
    $existing = getClientRequest($pdo, $requestId);
    if (!$existing) {
        return ['ok' => false, 'message' => 'Request not found.'];
    }
    $data = [
        'attention_name'   => (isset($args['attention_name']) && $args['attention_name'] !== '') ? (string)$args['attention_name'] : (string)$existing['attention_name'],
        'attention_number' => (isset($args['attention_number']) && $args['attention_number'] !== '') ? (string)$args['attention_number'] : (string)$existing['attention_number'],
        'date'             => (isset($args['date']) && $args['date'] !== '') ? (string)$args['date'] : (string)$existing['date'],
        'notes'            => isset($args['notes']) ? (string)$args['notes'] : (string)$existing['notes'],
        'valid_date'       => (isset($args['valid_date']) && $args['valid_date'] !== '') ? (string)$args['valid_date'] : (string)$existing['valid_date'],
        'revision_number'  => (int)$existing['revision_number'] + 1,
    ];
    if (isset($args['items']) && is_array($args['items']) && count($args['items']) > 0) {
        $data['items'] = $args['items'];
    } else {
        $data['items'] = array_map(function ($it) {
            return [
                'description' => (string)$it['description'],
                'quantity'    => (float)$it['quantity'],
                'unit_price'  => (float)$it['unit_price'],
                'vat_rate_id' => (int)($it['vat_rate_id'] ?? 0),
            ];
        }, $existing['items'] ?? []);
    }
    $result = updateClientRequest($pdo, $requestId, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['request_id' => $requestId], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to update request.'];
}

function client_action_delete_request(PDO $pdo, array $args, int $userId): array {
    $requestId = (int)$args['request_id'];
    $result = deleteClientRequest($pdo, $requestId, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['request_id' => $requestId], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to delete request.'];
}

function client_action_create_credit_note(PDO $pdo, array $args, int $userId): array {
    $invoiceId = (int)$args['invoice_id'];
    $reason    = (string)$args['reason'];
    if (!getFinancialPeriodIdByDate($pdo, date('Y-m-d'))) {
        return ['ok' => false, 'message' => "Cannot create credit note: today's date does not fall within an open financial period."];
    }
    $result = createCreditNoteFromInvoice($pdo, $invoiceId, $reason, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to create credit note.'];
}

function client_action_create_process(PDO $pdo, array $args, int $userId): array {
    $data = [
        'client_id'    => (int)$args['client_id'],
        'document_type'=> (string)$args['document_type'],
        'date'         => (string)$args['date'],
    ];
    foreach (['order_number', 'supplier_number', 'notes', 'attention_name', 'attention_number'] as $k) {
        if (isset($args[$k]) && $args[$k] !== '') $data[$k] = (string)$args[$k];
    }
    if (!empty($args['client_request_id'])) $data['client_request_id'] = (int)$args['client_request_id'];
    $result = createClientProcess($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id'], 'number' => $result['number']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to create process document.'];
}

function client_action_delete_process(PDO $pdo, array $args, int $userId): array {
    $processId = (int)$args['process_id'];
    $result = deleteClientProcess($pdo, $processId, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['process_id' => $processId], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to delete process document.'];
}

function client_action_create_predefined_item(PDO $pdo, array $args, int $userId): array {
    $description = (string)$args['description'];
    $unitPrice   = (float)$args['unit_price'];
    $result = createPredefinedItem($pdo, $description, $unitPrice, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to create predefined item.'];
}

function client_action_delete_predefined_item(PDO $pdo, array $args, int $userId): array {
    $itemId = (int)$args['predefined_item_id'];
    $result = deletePredefinedItem($pdo, $itemId, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['predefined_item_id' => $itemId], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to delete predefined item.'];
}


function client_action_convert_request_to_invoice(PDO $pdo, array $args, int $userId): array {
    $requestId = (int)$args['request_id'];
    $request = getClientRequest($pdo, $requestId);
    if (!$request) {
        return ['ok' => false, 'message' => 'Request not found.'];
    }
    if (in_array($request['status'], ['converted_to_invoice', 'converted_to_process', 'cancelled'], true)) {
        return ['ok' => false, 'message' => "Request #{$requestId} cannot be converted (status: {$request['status']})."];
    }
    $date = (isset($args['date']) && $args['date'] !== '') ? (string)$args['date'] : date('Y-m-d');
    if (!getFinancialPeriodIdByDate($pdo, $date)) {
        return ['ok' => false, 'message' => "Cannot convert: the date ({$date}) does not fall within an open financial period."];
    }
    $hasVat = (isset($request['vat_total']) && (float)$request['vat_total'] > 0);
    if (!$hasVat && !empty($request['items'])) {
        foreach ($request['items'] as $it) { if (!empty($it['vat_rate_id']) && (int)$it['vat_rate_id'] > 0) { $hasVat = true; break; } }
    }
    if ($hasVat && !isDateInOpenVATPeriod($pdo, $date)) {
        return ['ok' => false, 'message' => "Cannot convert: the date ({$date}) does not fall within an open VAT period, which is required for requests with VAT."];
    }
    $data = [
        'client_id'         => (int)$request['client_id'],
        'client_request_id' => $requestId,
        'date'              => $date,
        'due_date'          => date('Y-m-d', strtotime($date . ' +30 days')),
        'attention_name'    => (string)$request['attention_name'],
        'attention_number'  => (string)$request['attention_number'],
        'notes'             => (string)$request['notes'],
        'items'             => $request['items'],
    ];
    if (isset($args['notes']) && $args['notes'] !== '') $data['notes'] = (string)$args['notes'];
    $result = createClientInvoice($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id'], 'number' => $result['number']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to convert request to invoice.'];
}

function client_action_convert_request_to_process(PDO $pdo, array $args, int $userId): array {
    $requestId = (int)$args['request_id'];
    $request = getClientRequest($pdo, $requestId);
    if (!$request) {
        return ['ok' => false, 'message' => 'Request not found.'];
    }
    if (in_array($request['status'], ['converted_to_invoice', 'converted_to_process', 'cancelled'], true)) {
        return ['ok' => false, 'message' => "Request #{$requestId} cannot be converted (status: {$request['status']})."];
    }
    $docType = (string)$args['document_type'];
    if (!in_array($docType, ['job_card', 'delivery_note', 'both'], true)) {
        return ['ok' => false, 'message' => 'Invalid process document type.'];
    }
    $date = (isset($args['date']) && $args['date'] !== '') ? (string)$args['date'] : date('Y-m-d');
    $data = [
        'client_id'         => (int)$request['client_id'],
        'client_request_id' => $requestId,
        'document_type'     => $docType,
        'attention_name'    => (string)$request['attention_name'],
        'attention_number'  => (string)$request['attention_number'],
        'date'              => $date,
        'notes'             => (string)$request['notes'],
    ];
    $result = createClientProcess($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id'], 'number' => $result['number']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to convert request to process document.'];
}

function client_action_convert_process_to_invoice(PDO $pdo, array $args, int $userId): array {
    $processId = (int)$args['process_id'];
    $process = getClientProcess($pdo, $processId);
    if (!$process) {
        return ['ok' => false, 'message' => 'Process document not found.'];
    }
    if (in_array($process['status'], ['converted_to_invoice', 'completed', 'cancelled'], true)) {
        return ['ok' => false, 'message' => "Process #{$processId} cannot be converted (status: {$process['status']})."];
    }
    $items = $process['items'] ?? [];
    if (!is_array($items) || count($items) < 1) {
        return ['ok' => false, 'message' => "Process #{$processId} has no line items to convert (it was not created from a quote/estimate/pro-forma). Create an invoice against the client and add the items manually instead."];
    }
    $date = (isset($args['date']) && $args['date'] !== '') ? (string)$args['date'] : date('Y-m-d');
    if (!getFinancialPeriodIdByDate($pdo, $date)) {
        return ['ok' => false, 'message' => "Cannot convert: the date ({$date}) does not fall within an open financial period."];
    }
    $hasVat = false;
    foreach ($items as $it) { if (!empty($it['vat_rate_id']) && (int)$it['vat_rate_id'] > 0) { $hasVat = true; break; } }
    if ($hasVat && !isDateInOpenVATPeriod($pdo, $date)) {
        return ['ok' => false, 'message' => "Cannot convert: the date ({$date}) does not fall within an open VAT period, which is required for documents with VAT."];
    }
    $data = [
        'client_id'         => (int)$process['client_id'],
        'client_process_id' => $processId,
        'date'              => $date,
        'due_date'          => date('Y-m-d', strtotime($date . ' +30 days')),
        'attention_name'    => (string)$process['attention_name'],
        'attention_number'  => (string)$process['attention_number'],
        'notes'             => (string)$process['notes'],
        'order_number'      => (string)$process['order_number'],
        'supplier_number'   => (string)$process['supplier_number'],
        'items'             => $items,
    ];
    if (!empty($process['client_request_id'])) {
        $data['client_request_id'] = (int)$process['client_request_id'];
    }
    if (isset($args['notes']) && $args['notes'] !== '') $data['notes'] = (string)$args['notes'];
    $result = createClientInvoice($pdo, $data, $userId);
    if (!empty($result['success'])) {
        return ['ok' => true, 'result' => ['id' => $result['id'], 'number' => $result['number']], 'message' => $result['message']];
    }
    return ['ok' => false, 'message' => $result['message'] ?? 'Failed to convert process to invoice.'];
}