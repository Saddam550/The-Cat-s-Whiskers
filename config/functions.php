<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $cfgFile = __DIR__ . '/database.php';
    if (!is_file($cfgFile)) { http_response_code(503); exit('Please run setup.php first.'); }
    $c = require $cfgFile;
    if (empty($c['database']) || empty($c['username'])) { http_response_code(503); exit('Database is not configured. Run setup.php.'); }
    $dsn = "mysql:host={$c['host']};dbname={$c['database']};charset={$c['charset']}";
    $pdo = new PDO($dsn, $c['username'], $c['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    require_once __DIR__ . '/upgrade.php';
    ensure_schema($pdo);
    return $pdo;
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_check(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!$token || !hash_equals($_SESSION['_csrf'] ?? '', $token)) { http_response_code(419); exit('Your session expired. Please go back and try again.'); }
}
function redirect(string $url): never { header('Location: '.$url); exit; }
function flash(string $type, string $message): void { $_SESSION['_flash'] = ['type'=>$type,'message'=>$message]; }
function get_flash(): ?array { $f=$_SESSION['_flash']??null; unset($_SESSION['_flash']); return $f; }
function admin_required(): void { if (empty($_SESSION['admin_id'])) redirect('login.php'); }
function setting(string $key, string $default=''): string {
    try { $s=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?'); $s->execute([$key]); $v=$s->fetchColumn(); return $v===false?$default:(string)$v; }
    catch(Throwable $t) { return $default; }
}
function money($amount): string { return '$'.number_format((float)$amount, 2); }
const DIETARY_TAGS = ['Vegetarian','Vegan','Gluten-free','Spicy','Contains nuts','Contains dairy','Contains shellfish'];
function closed_reason(string $date): ?string {
    $q = db()->prepare('SELECT reason FROM closures WHERE closed_date=?'); $q->execute([$date]); $r = $q->fetchColumn();
    return $r === false ? null : ((string)$r ?: 'Closed');
}
function status_class(string $s): string { return 'status status-'.strtolower(preg_replace('/[^a-z]+/i','-',$s)); }
function send_reservation_email(array $r): void {
    $to = setting('notification_email');
    if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $subject = "New reservation request - ".$r['customer_name'];
    $body = "A new reservation request was received.\n\nName: {$r['customer_name']}\nPhone: {$r['phone']}\nEmail: {$r['email']}\nDate: {$r['reservation_date']}\nTime: {$r['reservation_time']}\nGuests: {$r['guests']}\nNotes: {$r['notes']}\n";
    $headers = "From: ".setting('from_email', $to)."\r\nContent-Type: text/plain; charset=UTF-8";
    @mail($to, $subject, $body, $headers);
}
