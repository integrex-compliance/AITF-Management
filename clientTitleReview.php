<?php
require_once __DIR__ . '/include/session_helper.php';
aitf_start_session();
require_once __DIR__ . '/include/rbac_matrix.php';

if (empty($_SESSION['username'])) {
    header('Location: login.php?reason=login_required');
    exit;
}

if (!aitf_has_access('Client List')) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/dbConnect.php';

$sql = "
    SELECT customer_name, greeting_name
    FROM (
        SELECT
            customer_name,
            CASE
                WHEN TRIM(COALESCE(contact_person, '')) <> ''
                    THEN TRIM(contact_person)
                ELSE TRIM(customer_name)
            END AS greeting_name
        FROM customer_info
        WHERE is_deleted = 'NO'
    ) AS clients
    WHERE LOWER(greeting_name) REGEXP '^(mrs|mr)([.]|[[:space:]])'
    ORDER BY
        CASE
            WHEN LOWER(greeting_name) REGEXP '^mrs([.]|[[:space:]])' THEN 0
            ELSE 1
        END,
        greeting_name
";
$stmt = $db->query($sql);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Title Review</title>
    <style>
        body {
            margin: 24px auto;
            max-width: 900px;
            padding: 0 20px;
            color: #172033;
            font: 15px/1.5 Arial, sans-serif;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 24px;
        }
        .summary {
            margin: 0 0 18px;
            color: #475569;
        }
        .toolbar {
            margin-bottom: 16px;
        }
        button {
            padding: 9px 14px;
            border: 0;
            border-radius: 5px;
            background: #0d4d8b;
            color: #fff;
            cursor: pointer;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
            overflow-wrap: anywhere;
        }
        th {
            background: #f1f5f9;
        }
        td:first-child, th:first-child {
            width: 45%;
        }
        tr {
            break-inside: avoid;
        }
        @media print {
            @page {
                margin: 12mm;
            }
            body {
                max-width: none;
                margin: 0;
                padding: 0;
                font-size: 11pt;
            }
            .toolbar {
                display: none;
            }
            th {
                background: #f1f5f9 !important;
                print-color-adjust: exact;
            }
            thead {
                display: table-header-group;
            }
        }
    </style>
</head>
<body>
    <main>
        <h1>Client Title Review</h1>
       
        <div class="toolbar">
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Customer Name</th>
                    <th>Name</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($clients === []): ?>
                    <tr>
                        <td colspan="2">No matching clients found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($clients as $client): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$client['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)$client['greeting_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
