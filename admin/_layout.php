<?php
function admin_icon(string $n): string {
    static $p = [
        'home'=>'<circle cx="12" cy="12" r="9"/><path d="M12 12l4-4"/>',
        'bag'=>'<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8a3 3 0 016 0"/>',
        'flame'=>'<path d="M12 3c1 4 6 5.500 6 11a6 6 0 01-12 0c0-3 2-4 2.500-6 2 1 2.500 2.500 2.500 3.500 1.500-1.500 1.500-5.500 1-8.500z"/>',
        'pos'=>'<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'table'=>'<path d="M3 9h18M5 9l-1 11M19 9l1 11M4 9l2-4h12l2 4"/>',
        'book'=>'<path d="M5 4h11a3 3 0 013 3v13H8a3 3 0 01-3-3V4z"/><path d="M9 8h6M9 12h6"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users'=>'<circle cx="9" cy="8" r="3.500"/><path d="M3 20c0-3.500 2.500-6 6-6s6 2.500 6 6M16 5a3.500 3.500 0 010 6.500M18 14.500c2 1 3 3 3 5.500"/>',
        'ticket'=>'<path d="M3 7h18v3a2 2 0 000 4v3H3v-3a2 2 0 000-4V7z"/><path d="M10 9v6"/>',
        'box'=>'<path d="M12 3l8 4v10l-8 4-8-4V7l8-4z"/><path d="M4 7l8 4 8-4M12 11v10"/>',
        'truck'=>'<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.800"/><circle cx="17" cy="18" r="1.800"/>',
        'chart'=>'<path d="M4 20V4M4 20h16M7 15l4-4 3 3 5-7"/>',
        'gear'=>'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
        'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="M16 16l5 5"/>',
        'bell'=>'<path d="M6 16V11a6 6 0 0112 0v5l2 2H4l2-2zM10 21h4"/>',
        'menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'dollar'=>'<path d="M12 3v18M16 7c-1-1-2-1.500-4-1.500-2.500 0-4 1.200-4 3s1.500 2.700 4 3.200 4 1.400 4 3.300-1.500 3-4 3c-2 0-3.500-.700-4.500-1.800"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">'.($p[$n] ?? $p['home']).'</svg>';
}
function admin_header(string $title, string $active): void {
    $flash = get_flash();
    $newOrders = 0;
    try { $newOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE order_status='new'")->fetchColumn(); } catch (Throwable $t) {}
    $name = $_SESSION['admin_name'] ?? 'Admin';
    $groups = [
        'Dashboard' => ['home', ['dashboard'=>['index.php','Main overview'], 'reports'=>['reports.php','Sales / Analytics']]],
        'Orders' => ['bag', ['orders'=>['orders.php','Order list'], 'pos'=>['pos.php','Create / POS order'], 'kitchen'=>['kitchen.php','Kitchen display']]],
        'Menu Management' => ['book', ['menu'=>['menu.php','Menu manager']]],
        'Tables & Reservations' => ['calendar', ['reservations'=>['reservations.php','Reservations'], 'tables'=>['tables.php','Tables'], 'hours'=>['hours.php','Opening hours']]],
        'Customers' => ['users', ['customers'=>['customers.php','Customer list'], 'messages'=>['messages.php','Messages'], 'reviews'=>['reviews.php','Reviews']]],
        'Promotions' => ['ticket', ['coupons'=>['coupons.php','Coupons & offers']]],
        'Inventory' => ['box', ['inventory'=>['inventory.php','Stock'], 'suppliers'=>['suppliers.php','Suppliers']]],
        'Account' => ['gear', ['staff'=>['staff.php','Staff & roles'], 'settings'=>['settings.php','Settings']]],
    ];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($title)?> | The Cat’s Whiskers Admin</title>
<link rel="stylesheet" href="../assets/admin-pro.css">
<script src="../assets/admin.js" defer></script>
</head>
<body>
<div class="shell">
<aside class="side" id="side">
  <a class="logo" href="index.php"><i>C</i><span>Cat’s <b>Whiskers</b></span></a>
  <a class="side-site" href="../index.html" target="_blank" rel="noopener"><?=admin_icon('globe')?> Customer site</a>
  <nav>
  <?php foreach ($groups as $label => [$icon, $links]): $on = isset($links[$active]); ?>
    <details class="grp<?=$on?' on':''?>">
      <summary><?=admin_icon($icon)?><span><?=e($label)?></span><?php if($label==='Orders'):?><em data-new-count <?=$newOrders?'':'hidden'?>><?=$newOrders?></em><?php endif;?></summary>
      <?php foreach ($links as $key => [$href, $text]): ?><a class="<?=$key===$active?'active':''?>" href="<?=$href?>"><?=e($text)?></a><?php endforeach; ?>
    </details>
  <?php endforeach; ?>
  </nav>
</aside>
<div class="scrim" data-side></div>
<section class="main">
  <header class="top">
    <button class="icon-btn" type="button" data-side aria-label="Toggle sidebar"><?=admin_icon('menu')?></button>
    <label class="search"><?=admin_icon('search')?><input type="search" id="q" placeholder="Search this page..."></label>
    <div class="top-actions">
      <a class="icon-btn" href="pos.php" title="New order"><?=admin_icon('plus')?></a>
      <a class="icon-btn" href="orders.php" title="<?=$newOrders?> new orders"><?=admin_icon('bell')?><i class="dot" <?=$newOrders?'':'hidden'?>></i></a>
      <div class="user"><i><?=e(strtoupper(substr($name,0,1)))?></i><span><b><?=e($name)?></b><a href="logout.php">Log out</a></span></div>
    </div>
  </header>
  <div class="content"><?php if($flash): ?><div class="alert <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif;
}
function admin_footer(): void { ?>
    <footer class="foot">© <?=date('Y')?> <b>The Cat’s Whiskers</b> — Restaurant admin</footer>
  </div>
</section>
</div>
</body>
</html><?php }
