<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
if (empty($_SESSION['admin_id'])) { http_response_code(401); exit('{"error":"login required"}'); }
session_write_close();
$after = max(0, (int)($_GET['after'] ?? 0));
$q = db()->prepare("SELECT id,order_number,customer_name,order_type,total_amount FROM orders WHERE id>? AND order_status='new' ORDER BY id DESC LIMIT 5");
$q->execute([$after]);
echo json_encode([
    'latest' => (int)db()->query('SELECT COALESCE(MAX(id),0) FROM orders')->fetchColumn(),
    'count'  => (int)db()->query("SELECT COUNT(*) FROM orders WHERE order_status='new'")->fetchColumn(),
    'orders' => array_reverse($q->fetchAll()),
], JSON_INVALID_UTF8_SUBSTITUTE);
