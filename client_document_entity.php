<?php

if (!function_exists('client_doc_table')) {
    function client_doc_table(string $type): ?string
    {
        return [
            'client'             => 'clients',
            'client_request'     => 'client_requests',
            'client_process'     => 'client_processes',
            'client_invoice'     => 'client_invoices',
            'client_credit_note' => 'client_credit_notes',
        ][$type] ?? null;
    }
}

if (!function_exists('client_doc_exists')) {
    function client_doc_exists(PDO $pdo, string $type, string $id): bool
    {
        $table = client_doc_table($type);
        if (!$table) {
            return false;
        }
        try {
            $stmt = $pdo->prepare("SELECT id FROM $table WHERE id = ? AND is_deleted = 0");
            $stmt->execute([(int)$id]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('client_doc_label')) {
    function client_doc_label(PDO $pdo, string $type, string $id): string
    {
        $id = (int)$id;
        try {
            switch ($type) {
                case 'client':
                    $stmt = $pdo->prepare("SELECT client_name, client_account_code FROM clients WHERE id = ?");
                    $stmt->execute([$id]);
                    $r = $stmt->fetch(PDO::FETCH_ASSOC);
                    return 'Client ' . $id . (($r && $r['client_name'] !== '') ? ' — ' . $r['client_name'] . ' (' . $r['client_account_code'] . ')' : '');
                case 'client_request':
                    $stmt = $pdo->prepare("SELECT r.request_number, c.client_name FROM client_requests r LEFT JOIN clients c ON c.id = r.client_id WHERE r.id = ?");
                    $stmt->execute([$id]);
                    $r = $stmt->fetch(PDO::FETCH_ASSOC);
                    return 'Request ' . ($r['request_number'] ?? $id) . (($r['client_name'] !== '' && $r['client_name'] !== null) ? ' — ' . $r['client_name'] : '');
                case 'client_process':
                    $stmt = $pdo->prepare("SELECT p.process_number, c.client_name FROM client_processes p LEFT JOIN clients c ON c.id = p.client_id WHERE p.id = ?");
                    $stmt->execute([$id]);
                    $r = $stmt->fetch(PDO::FETCH_ASSOC);
                    return 'Process ' . ($r['process_number'] ?? $id) . (($r['client_name'] !== '' && $r['client_name'] !== null) ? ' — ' . $r['client_name'] : '');
                case 'client_invoice':
                    $stmt = $pdo->prepare("SELECT i.invoice_number, c.client_name FROM client_invoices i LEFT JOIN clients c ON c.id = i.client_id WHERE i.id = ?");
                    $stmt->execute([$id]);
                    $r = $stmt->fetch(PDO::FETCH_ASSOC);
                    return 'Invoice ' . ($r['invoice_number'] ?? $id) . (($r['client_name'] !== '' && $r['client_name'] !== null) ? ' — ' . $r['client_name'] : '');
                case 'client_credit_note':
                    $stmt = $pdo->prepare("SELECT cn.credit_note_number, c.client_name FROM client_credit_notes cn LEFT JOIN clients c ON c.id = cn.client_id WHERE cn.id = ?");
                    $stmt->execute([$id]);
                    $r = $stmt->fetch(PDO::FETCH_ASSOC);
                    return 'Credit Note ' . ($r['credit_note_number'] ?? $id) . (($r['client_name'] !== '' && $r['client_name'] !== null) ? ' — ' . $r['client_name'] : '');
            }
        } catch (Throwable $e) {
        }
        return $type . ' ' . $id;
    }
}

if (!function_exists('client_doc_options')) {
    function client_doc_options(PDO $pdo, string $type, string $search, string $start, string $end, int $limit = 200): array
    {
        $rows = [];
        $search = trim($search);
        $limit = max(1, min(500, $limit));
        try {
            switch ($type) {
                case 'client':
                    $where = ['c.is_deleted = 0'];
                    $params = [];
                    if ($search !== '') {
                        $where[] = '(c.client_name LIKE :s1 OR c.client_account_code LIKE :s2)';
                        $params[':s1'] = '%' . $search . '%';
                        $params[':s2'] = '%' . $search . '%';
                    }
                    $sql = "SELECT c.id, c.client_name, c.client_account_code
                            FROM clients c
                            WHERE " . implode(' AND ', $where) . "
                            ORDER BY c.client_name
                            LIMIT " . $limit;
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $rows[] = ['id' => (string)$r['id'], 'label' => $r['client_name'] . ' (' . $r['client_account_code'] . ')', 'meta' => 'Client'];
                    }
                    break;
                case 'client_request':
                case 'client_process':
                case 'client_invoice':
                case 'client_credit_note':
                    $map = [
                        'client_request'     => ['t' => 'client_requests',     'no' => 'request_number',     'date' => 'date'],
                        'client_process'     => ['t' => 'client_processes',     'no' => 'process_number',     'date' => 'date'],
                        'client_invoice'     => ['t' => 'client_invoices',      'no' => 'invoice_number',     'date' => 'date'],
                        'client_credit_note' => ['t' => 'client_credit_notes',  'no' => 'credit_note_number', 'date' => 'date'],
                    ][$type];
                    $t = $map['t'];
                    $where = ["$t.is_deleted = 0"];
                    $params = [];
                    if ($search !== '') {
                        $where[] = "($t.{$map['no']} LIKE :s1 OR CAST($t.id AS TEXT) LIKE :s2 OR c.client_name LIKE :s3)";
                        $params[':s1'] = '%' . $search . '%';
                        $params[':s2'] = '%' . $search . '%';
                        $params[':s3'] = '%' . $search . '%';
                    }
                    if ($start !== '' && $end !== '') {
                        $where[] = "date($t.{$map['date']}) BETWEEN :d1 AND :d2";
                        $params[':d1'] = $start;
                        $params[':d2'] = $end;
                    } elseif ($start !== '') {
                        $where[] = "date($t.{$map['date']}) >= :d1";
                        $params[':d1'] = $start;
                    } elseif ($end !== '') {
                        $where[] = "date($t.{$map['date']}) <= :d2";
                        $params[':d2'] = $end;
                    }
                    $sql = "SELECT $t.id, $t.{$map['no']} AS doc_no, c.client_name, $t.{$map['date']} AS doc_date
                            FROM $t
                            LEFT JOIN clients c ON c.id = $t.client_id
                            WHERE " . implode(' AND ', $where) . "
                            ORDER BY $t.{$map['date']} DESC, $t.id DESC
                            LIMIT " . $limit;
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $label = $r['doc_no'] . (($r['client_name'] !== '' && $r['client_name'] !== null) ? ' — ' . $r['client_name'] : '');
                        $rows[] = ['id' => (string)$r['id'], 'label' => $label, 'meta' => (string)$r['doc_date']];
                    }
                    break;
            }
        } catch (Throwable $e) {
        }
        return $rows;
    }
}


if (!function_exists('client_exists')) {
    function client_exists(PDO $pdo, string $id): bool { return client_doc_exists($pdo, 'client', $id); }
}
if (!function_exists('client_label')) {
    function client_label(PDO $pdo, string $id): string { return client_doc_label($pdo, 'client', $id); }
}
if (!function_exists('client_options')) {
    function client_options(PDO $pdo, string $search, string $start, string $end, int $limit = 200): array { return client_doc_options($pdo, 'client', $search, $start, $end, $limit); }
}

if (!function_exists('client_request_exists')) {
    function client_request_exists(PDO $pdo, string $id): bool { return client_doc_exists($pdo, 'client_request', $id); }
}
if (!function_exists('client_request_label')) {
    function client_request_label(PDO $pdo, string $id): string { return client_doc_label($pdo, 'client_request', $id); }
}
if (!function_exists('client_request_options')) {
    function client_request_options(PDO $pdo, string $search, string $start, string $end, int $limit = 200): array { return client_doc_options($pdo, 'client_request', $search, $start, $end, $limit); }
}

if (!function_exists('client_process_exists')) {
    function client_process_exists(PDO $pdo, string $id): bool { return client_doc_exists($pdo, 'client_process', $id); }
}
if (!function_exists('client_process_label')) {
    function client_process_label(PDO $pdo, string $id): string { return client_doc_label($pdo, 'client_process', $id); }
}
if (!function_exists('client_process_options')) {
    function client_process_options(PDO $pdo, string $search, string $start, string $end, int $limit = 200): array { return client_doc_options($pdo, 'client_process', $search, $start, $end, $limit); }
}

if (!function_exists('client_invoice_exists')) {
    function client_invoice_exists(PDO $pdo, string $id): bool { return client_doc_exists($pdo, 'client_invoice', $id); }
}
if (!function_exists('client_invoice_label')) {
    function client_invoice_label(PDO $pdo, string $id): string { return client_doc_label($pdo, 'client_invoice', $id); }
}
if (!function_exists('client_invoice_options')) {
    function client_invoice_options(PDO $pdo, string $search, string $start, string $end, int $limit = 200): array { return client_doc_options($pdo, 'client_invoice', $search, $start, $end, $limit); }
}

if (!function_exists('client_credit_note_exists')) {
    function client_credit_note_exists(PDO $pdo, string $id): bool { return client_doc_exists($pdo, 'client_credit_note', $id); }
}
if (!function_exists('client_credit_note_label')) {
    function client_credit_note_label(PDO $pdo, string $id): string { return client_doc_label($pdo, 'client_credit_note', $id); }
}
if (!function_exists('client_credit_note_options')) {
    function client_credit_note_options(PDO $pdo, string $search, string $start, string $end, int $limit = 200): array { return client_doc_options($pdo, 'client_credit_note', $search, $start, $end, $limit); }
}