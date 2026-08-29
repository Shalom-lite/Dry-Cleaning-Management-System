<?php
require_once '../../config/database.php';
requireLogin();

$startDate = sanitize($_GET['start'] ?? date('Y-m-01'));
$endDate = sanitize($_GET['end'] ?? date('Y-m-d'));

$orders = $conn->query("
    SELECT o.*, COALESCE(c.name, u.name) as customer_name, st.name as staff_name
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id 
    LEFT JOIN users u ON o.customer_user_id = u.id 
    LEFT JOIN users st ON o.user_id = st.id 
    WHERE DATE(o.created_at) BETWEEN '$startDate' AND '$endDate'
    ORDER BY o.created_at DESC
");

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="dryclean_report_' . $startDate . '_' . $endDate . '.csv"');

$output = fopen('php://output', 'w');

fputcsv($output, ['Order ID', 'Customer', 'Total Amount', 'Status', 'Created By', 'Date', 'Due Date']);

while ($order = $orders->fetch_assoc()) {
    fputcsv($output, [
        $order['id'],
        $order['customer_name'],
        $order['total_price'],
        $order['status'],
        $order['staff_name'],
        $order['created_at'],
        $order['due_date']
    ]);
}

fclose($output);
exit();
