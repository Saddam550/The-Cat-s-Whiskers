<?php
require_once __DIR__.'/_init.php';require_once __DIR__.'/_layout.php';
$pdo = db();
$rows = function (string $sql, array $args = []) use ($pdo): array { $q = $pdo->prepare($sql); $q->execute($args); return $q->fetchAll(); };
$val = function (string $sql, array $args = []) use ($pdo) { $q = $pdo->prepare($sql); $q->execute($args); return $q->fetchColumn(); };

// Day boundaries come from the database clock, the same clock that stamps created_at.
$today = (string)$val('SELECT CURDATE()');
$yesterday = date('Y-m-d', strtotime($today.' -1 day'));
$live = "order_status NOT IN ('rejected','cancelled')";

$day = function (string $d) use ($rows, $val, $live): array {
    $range = [$d, date('Y-m-d', strtotime($d.' +1 day'))];
    $o = $rows("SELECT COUNT(*) n, COALESCE(SUM(total_amount),0) r FROM orders WHERE $live AND created_at>=? AND created_at<?", $range)[0];
    return ['revenue'=>(float)$o['r'], 'orders'=>(int)$o['n'],
        'customers'=>(int)$val('SELECT COUNT(*) FROM customers WHERE created_at>=? AND created_at<?', $range),
        'bookings'=>(int)$val("SELECT COUNT(*) FROM reservations WHERE status<>'cancelled' AND reservation_date=?", [$d])];
};
$now = $day($today); $prev = $day($yesterday);
$trend = function (float $a, float $b): string {
    if ($b == 0.0) return '<small>no data yesterday</small>';
    $c = ($a - $b) / $b * 100;
    return '<small><b class="'.($c < 0 ? 'down' : 'up').'">'.($c < 0 ? '↓ ' : '↑ ').number_format(abs($c), 1).'%</b> vs yesterday</small>';
};

// Chart series: last 7 days, last 30 days, last 12 months.
$byDay = [];
foreach ($rows("SELECT DATE(created_at) k, COUNT(*) n, SUM(total_amount) r FROM orders WHERE $live AND created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY k") as $r) $byDay[$r['k']] = $r;
$byMonth = [];
foreach ($rows("SELECT DATE_FORMAT(created_at,'%Y-%m') k, COUNT(*) n, SUM(total_amount) r FROM orders WHERE $live AND created_at>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY k") as $r) $byMonth[$r['k']] = $r;
$series = ['week'=>[], 'month'=>[], 'year'=>[]];
for ($i = 29; $i >= 0; $i--) {
    $t = strtotime("$today -$i day"); $k = date('Y-m-d', $t);
    $point = [date('M j', $t), (float)($byDay[$k]['r'] ?? 0), (int)($byDay[$k]['n'] ?? 0)];
    $series['month'][] = $point; if ($i < 7) $series['week'][] = $point;
}
for ($i = 11; $i >= 0; $i--) {
    $t = strtotime(substr($today, 0, 7)."-01 -$i month"); $k = date('Y-m', $t);
    $series['year'][] = [date('M', $t), (float)($byMonth[$k]['r'] ?? 0), (int)($byMonth[$k]['n'] ?? 0)];
}

$cats = $rows("SELECT COALESCE(c.name,'Other') name, SUM(oi.quantity) n FROM order_items oi JOIN orders o ON o.id=oi.order_id LEFT JOIN menu_items m ON m.id=oi.menu_item_id LEFT JOIN menu_categories c ON c.id=m.category_id WHERE o.$live GROUP BY name ORDER BY n DESC LIMIT 5");
$catTotal = array_sum(array_column($cats, 'n'));
$colors = ['#ff5a1f','#ec4899','#6c5ce7','#10b981','#0ea5e9'];

$recent = $rows("SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(quantity,'× ',item_name) SEPARATOR ', ') FROM order_items WHERE order_id=o.id) items FROM orders o ORDER BY created_at DESC, id DESC LIMIT 6");
$activity = $rows("(SELECT created_at at, CONCAT('Order ',order_number) title, CONCAT(customer_name,' · $',total_amount) info, 'green' tone FROM orders ORDER BY created_at DESC LIMIT 6)
 UNION ALL (SELECT created_at, 'Reservation request', CONCAT(customer_name,' · ',guests,' guests · ',reservation_date), 'orange' FROM reservations ORDER BY created_at DESC LIMIT 6)
 ORDER BY at DESC LIMIT 6");
$dbNow = strtotime((string)$val('SELECT NOW()'));
$ago = function (string $at) use ($dbNow): string {
    $s = max(0, $dbNow - strtotime($at));
    return $s < 60 ? 'Just now' : ($s < 3600 ? floor($s/60).' min ago' : ($s < 86400 ? floor($s/3600).' h ago' : floor($s/86400).' d ago'));
};
$best = $rows("SELECT item_name, SUM(quantity) sold, SUM(line_total) amount FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.$live AND o.created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY item_name ORDER BY sold DESC LIMIT 5");
$spot = $rows('SELECT name,price,image_url,is_featured FROM menu_items WHERE is_available=1 ORDER BY is_featured DESC, created_at DESC LIMIT 4');
$upcoming = $rows("SELECT r.*, t.table_name FROM reservations r LEFT JOIN dining_tables t ON t.id=r.table_id WHERE r.reservation_date>=? AND r.status IN ('pending','confirmed') ORDER BY r.reservation_date, r.reservation_time LIMIT 6", [$today]);

$pct = fn($a, $b): int => $b ? (int)round($a / $b * 100) : 0;
$allOrders = (int)$val('SELECT COUNT(*) FROM orders');
$allRes = (int)$val('SELECT COUNT(*) FROM reservations');
$allCust = (int)$val('SELECT COUNT(*) FROM customers');
$snapshot = [
    ['Orders completed', $pct((int)$val("SELECT COUNT(*) FROM orders WHERE order_status='completed'"), $allOrders), '#10b981'],
    ['Orders paid', $pct((int)$val("SELECT COUNT(*) FROM orders WHERE payment_status='paid'"), $allOrders), '#ff5a1f'],
    ['Reservations confirmed', $pct((int)$val("SELECT COUNT(*) FROM reservations WHERE status IN ('confirmed','completed')"), $allRes), '#f59e0b'],
    ['Repeat customers', $pct((int)$val('SELECT COUNT(*) FROM (SELECT customer_id FROM orders WHERE customer_id IS NOT NULL GROUP BY customer_id HAVING COUNT(*)>1) x'), $allCust), '#0ea5e9'],
];
$tiles = [
    ['grad', 'flame', (int)$val("SELECT COUNT(*) FROM orders WHERE order_status IN ('new','accepted','preparing')"), 'Orders in the kitchen queue', 'kitchen.php', 'Open kitchen'],
    ['mint', 'calendar', (int)$val("SELECT COUNT(*) FROM reservations WHERE status='pending'"), 'Reservations waiting for approval', 'reservations.php?status=pending', 'Review'],
    ['lilac', 'table', (int)$val('SELECT COUNT(*) FROM dining_tables WHERE is_active=1'), 'Active tables', 'tables.php', 'Manage'],
    ['sky', 'box', (int)$val('SELECT COUNT(*) FROM inventory_items WHERE quantity<=low_stock_threshold'), 'Low-stock items', 'inventory.php', 'View stock'],
];
$quick = [['pos.php','bag','#ff5a1f','New order','POS / manual'], ['menu.php','book','#10b981','Add dish','Menu item'], ['coupons.php','ticket','#ec4899','Launch promo','New coupon'], ['kitchen.php','pos','#0ea5e9','Kitchen','Live queue'], ['reservation-edit.php','calendar','#8b5cf6','Booking','Add reservation'], ['reports.php','chart','#f59e0b','Reports','Sales & more']];

admin_header('Dashboard', 'dashboard');
?>
<div class="page-title"><div><h1>Welcome back, <?=e($_SESSION['admin_name'] ?? 'Admin')?> 👋</h1><p class="accent">Main overview · <?=e(date('D, M j, Y'))?></p></div>
  <div class="actions"><a class="btn secondary" href="reports.php?export=csv">Export</a><a class="btn" href="pos.php"><?=admin_icon('plus')?> New order</a></div></div>

<h2 class="sec">Quick actions</h2>
<div class="quick"><?php foreach ($quick as [$href,$icon,$c,$t,$s]): ?><a href="<?=$href?>" style="--c:<?=$c?>"><i><?=admin_icon($icon)?></i><b><?=$t?></b><small><?=$s?></small></a><?php endforeach; ?></div>

<div class="panel"><div class="head"><div><h2>Menu spotlight</h2><p>Featured and newest available dishes</p></div><a class="btn secondary mini" href="menu.php">Full menu</a></div>
  <div class="spot"><?php foreach ($spot as $m): ?><article>
    <div class="shot"><?php if ($m['image_url']): ?><img src="<?=e($m['image_url'])?>" alt="<?=e($m['name'])?>" loading="lazy"><?php else: ?><span><?=admin_icon('book')?></span><?php endif; ?><?php if ($m['is_featured']): ?><em>Featured</em><?php endif; ?></div>
    <b><?=e($m['name'])?></b><strong><?=money($m['price'])?></strong></article><?php endforeach; ?>
    <?php if (!$spot): ?><p class="empty">Add dishes with photos in the Menu manager to see them here.</p><?php endif; ?></div></div>

<div class="stats">
  <div class="stat hot"><i><?=admin_icon('dollar')?></i><small>Today’s revenue</small><strong><?=money($now['revenue'])?></strong><?=$trend($now['revenue'],$prev['revenue'])?></div>
  <div class="stat" style="--c:#10b981"><i><?=admin_icon('bag')?></i><small>Orders today</small><strong><?=$now['orders']?></strong><?=$trend($now['orders'],$prev['orders'])?></div>
  <div class="stat" style="--c:#0ea5e9"><i><?=admin_icon('users')?></i><small>New customers</small><strong><?=$now['customers']?></strong><?=$trend($now['customers'],$prev['customers'])?></div>
  <div class="stat" style="--c:#f59e0b"><i><?=admin_icon('calendar')?></i><small>Reservations today</small><strong><?=$now['bookings']?></strong><?=$trend($now['bookings'],$prev['bookings'])?></div>
</div>

<div class="row r2">
  <div class="panel"><div class="head"><div><h2>Revenue &amp; orders</h2><p id="chartSub"></p></div>
      <div class="actions"><div class="seg" data-metric><button type="button" class="on" data-v="1">Revenue</button><button type="button" data-v="2">Orders</button></div><div class="seg" data-range><button type="button" data-v="week">Week</button><button type="button" data-v="month">Month</button><button type="button" class="on" data-v="year">Year</button></div></div></div>
    <div id="chart" data-series="<?=e(json_encode($series))?>"></div></div>
  <div class="panel"><div class="head"><h2>Top categories</h2></div>
    <?php if ($catTotal): $at = 0; $stops = []; foreach ($cats as $i=>$c) { $to = $at + $c['n']/$catTotal*100; $stops[] = "{$colors[$i]} {$at}% {$to}%"; $at = $to; } ?>
      <div class="donut" style="background:conic-gradient(<?=implode(',', $stops)?>)"><div><span>Items sold</span><b><?=number_format((float)$catTotal)?></b></div></div>
      <ul class="legend"><?php foreach ($cats as $i=>$c): ?><li><i style="background:<?=$colors[$i]?>"></i><?=e($c['name'])?> · <?=(int)$c['n']?></li><?php endforeach; ?></ul>
    <?php else: ?><p class="empty">No sales yet.</p><?php endif; ?></div>
</div>

<div class="row r2">
  <div class="panel"><div class="head"><div><h2>Recent orders</h2><p>Latest 6 across all channels</p></div><a class="btn secondary mini" href="orders.php">View all</a></div>
    <div class="table-wrap"><table data-search><thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td><b><?=e($o['order_number'])?></b><br><small><?=e($ago($o['created_at']))?></small></td><td><?=e($o['customer_name'])?><br><small><?=e($o['phone'])?></small></td><td><?=e($o['items'])?></td><td><b><?=money($o['total_amount'])?></b></td><td><span class="<?=status_class($o['order_status'])?>"><?=e(str_replace('_',' ',$o['order_status']))?></span></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="empty">No orders yet.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="panel"><div class="head"><h2>Live activity</h2></div>
    <ul class="feed"><?php foreach ($activity as $a): ?><li class="<?=e($a['tone'])?>"><small><?=e($ago($a['at']))?></small><b><?=e($a['title'])?></b><span><?=e($a['info'])?></span></li><?php endforeach; ?></ul>
    <?php if (!$activity): ?><p class="empty">Nothing yet.</p><?php endif; ?></div>
</div>

<div class="row r3">
  <div class="panel"><div class="head"><div><h2>Best sellers</h2><p>Last 30 days</p></div></div>
    <ul class="list"><?php foreach ($best as $i=>$b): ?><li><i style="--c:<?=$colors[$i]?>"><?=$i+1?></i><span><b><?=e($b['item_name'])?></b><small><?=(int)$b['sold']?> sold</small></span><strong><?=money($b['amount'])?></strong></li><?php endforeach; ?></ul>
    <?php if (!$best): ?><p class="empty">No sales yet.</p><?php endif; ?></div>
  <div class="panel"><div class="head"><h2>Upcoming reservations</h2></div>
    <ul class="list"><?php foreach ($upcoming as $i=>$r): ?><li><i style="--c:<?=$colors[$i%5]?>"><?=e(strtoupper(substr($r['customer_name'],0,1)))?></i><span><b><a href="reservation-edit.php?id=<?=(int)$r['id']?>"><?=e($r['customer_name'])?></a></b><small><?=e(date('M j, g:i A', strtotime($r['reservation_date'].' '.$r['reservation_time'])))?> · <?=(int)$r['guests']?> guests · <?=e($r['table_name'] ?? 'No table')?></small></span><span class="<?=status_class($r['status'])?>"><?=e($r['status'])?></span></li><?php endforeach; ?></ul>
    <?php if (!$upcoming): ?><p class="empty">No upcoming reservations.</p><?php endif; ?></div>
  <div class="panel"><div class="head"><h2>Performance snapshot</h2></div>
    <?php foreach ($snapshot as [$label,$p,$c]): ?><div class="meter" style="--c:<?=$c?>"><span><?=$label?></span><b><?=$p?>%</b><div><i style="width:<?=$p?>%"></i></div></div><?php endforeach; ?></div>
</div>

<div class="tiles"><?php foreach ($tiles as [$tone,$icon,$n,$label,$href,$cta]): ?><a class="tile <?=$tone?>" href="<?=$href?>"><i><?=admin_icon($icon)?></i><strong><?=$n?></strong><span><?=$label?></span><b><?=$cta?> →</b></a><?php endforeach; ?></div>

<div class="banner"><div><h2>Fill more tables tonight</h2><p>Create a coupon and share it with your regular guests.</p><a href="coupons.php">Create coupon →</a></div></div>
<?php admin_footer(); ?>
