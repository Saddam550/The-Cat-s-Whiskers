<?php
require_once __DIR__.'/config/bootstrap.php';
$error=''; $old=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();
    $old=array_map(fn($v)=>is_string($v)?trim($v):$v,$_POST);
    try{
        if(setting('online_ordering','1')!=='1') throw new RuntimeException('Online ordering is paused right now. Please call us.');
        $text=fn(string $k,string $d=''):string=>is_string($old[$k]??null)?$old[$k]:$d;
        $name=$text('customer_name'); $email=$text('email'); $phone=$text('phone');
        $type=$text('order_type','pickup'); $address=$text('delivery_address');
        if(strlen($name)<2 || strlen($phone)<7 || ($email && !filter_var($email,FILTER_VALIDATE_EMAIL))) throw new RuntimeException('Please enter a valid name, phone number and email.');
        if($type==='delivery' && strlen($address)<8) throw new RuntimeException('Please enter your full delivery address.');
        $wanted=$text('requested_at'); $day=date('Y-m-d',($wanted!==''?strtotime($wanted):false)?:time());
        if(($why=closed_reason($day))!==null) throw new RuntimeException('We are closed on '.date('M j',strtotime($day)).' ('.$why.').');
        $items=[]; foreach((array)($_POST['qty']??[]) as $id=>$qty) if((int)$qty>0) $items[(int)$id]=(int)$qty;
        $id=create_order(['customer_name'=>$name,'email'=>$email,'phone'=>$phone,'order_type'=>$type,'delivery_address'=>$address,'requested_at'=>$text('requested_at'),'special_instructions'=>$text('special_instructions'),'payment_method'=>$text('payment_method','pay_at_restaurant'),'coupon'=>$text('coupon'),'tip_percent'=>(int)$text('tip_percent'),'items'=>$items]);
        $q=db()->prepare('SELECT order_number,customer_name,total_amount,discount_amount,order_type FROM orders WHERE id=?');$q->execute([$id]);
        $_SESSION['_placed']=$q->fetch()+['coupon_tried'=>$text('coupon')!==''];
        // Redirect so that refreshing the page cannot place the same order twice.
        redirect('order.php');
    }catch(PDOException $e){ error_log($e->getMessage()); $error='We could not save your order. Please try again or call us.'; }
    catch(RuntimeException $e){ $error=$e->getMessage(); }
}
$placed=$_SESSION['_placed']??null; unset($_SESSION['_placed']);
$items=db()->query('SELECT i.id,i.name,i.description,i.price,i.image_url,i.is_featured,i.dietary_tags,c.name category FROM menu_items i JOIN menu_categories c ON c.id=i.category_id WHERE i.is_available=1 AND c.is_active=1 ORDER BY c.sort_order,c.name,i.sort_order,i.name')->fetchAll();
$cats=array_values(array_unique(array_column($items,'category')));
$taxRate=max(0,min(20,(float)setting('tax_rate','0')));
$val=fn(string $k):string=>e(is_string($old[$k]??null)?$old[$k]:'');
$sel=fn(string $k,string $v):string=>($old[$k]??'')===$v?'selected':'';
$type=$old['order_type']??'pickup';
$open=setting('online_ordering','1')==='1';
$fee=max(0,(float)setting('delivery_fee','0'));
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Order online from The Cat’s Whiskers: pickup, delivery or dine-in.">
<title>Order Online | The Cat’s Whiskers</title>
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="assets/order.css">
</head>
<body>
<div class="topbar">DINNER, LITTLE PLATES &amp; LASTING MOMENTS · DAILY 5–9 PM · <a href="tel:+14154156456">415-415-6456</a></div>
<header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.html"><span class="brand-mark">猫</span><span class="brand-name">The Cat’s Whiskers<span class="brand-sub">San Francisco · Outer Richmond</span></span></a><button class="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button><nav class="nav-links"><a href="index.html">Home</a><a href="about.html">Our Story</a><a href="menu.php">Menu</a><a href="gallery.html">Gallery</a><a href="reservations.php">Reservations</a><a class="active" href="order.php">Order Online</a><a href="contact.php">Contact</a><a href="faq.html">FAQ</a></nav></div></header>

<section class="order-hero"><div class="container"><span class="eyebrow">Fresh from our kitchen</span><h1>Order online</h1><p>Pick your plates, choose pickup, delivery or dine-in, and we will take it from there.</p></div></section>

<main class="container order-wrap">
<?php if(!$open):?><div class="order-error" role="alert">Online ordering is paused right now. Please call 415-415-6456.</div><?php endif;?>
<?php if($error):?><div class="order-error" role="alert"><?=e($error)?></div><?php endif;?>
<form method="post" id="order-form">
<input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
<div class="order-grid">
  <section class="order-card">
    <div class="card-head"><h2>Our menu</h2><input type="search" id="find" placeholder="Search dishes…" aria-label="Search dishes"></div>
    <?php if(count($cats)>1):?><div class="chips"><button type="button" class="on" data-cat="">All</button><?php foreach($cats as $c):?><button type="button" data-cat="<?=e($c)?>"><?=e($c)?></button><?php endforeach;?></div><?php endif;?>
    <?php if(!$items):?><p class="none">Our online menu is being prepared. Please call us to order.</p><?php endif;?>
    <div class="products">
    <?php foreach($items as $it): $qty=max(0,min(30,(int)($old['qty'][$it['id']]??0)));?>
      <article class="product<?=$qty?' picked':''?>" data-cat="<?=e($it['category'])?>" data-name="<?=e($it['name'])?>" data-price="<?=e($it['price'])?>">
        <div class="pic"><span aria-hidden="true"><?=e(preg_match('/./u',$it['name'],$first)?$first[0]:'?')?></span><?php if($it['image_url']):?><img src="<?=e($it['image_url'])?>" alt="<?=e($it['name'])?>" loading="lazy" onerror="this.remove()"><?php endif;?><?php if($it['is_featured']):?><em>Chef’s pick</em><?php endif;?></div>
        <div class="info"><small><?=e($it['category'])?></small><h3><?=e($it['name'])?></h3><p><?=e($it['description'])?></p><?php if($it['dietary_tags']):?><ul class="tags"><?php foreach(explode(',',$it['dietary_tags']) as $tag):?><li><?=e($tag)?></li><?php endforeach;?></ul><?php endif;?>
          <div class="buy"><b><?=money($it['price'])?></b>
            <div class="stepper"><button type="button" data-step="-1" aria-label="Remove one <?=e($it['name'])?>">−</button><input type="number" name="qty[<?=(int)$it['id']?>]" min="0" max="30" value="<?=$qty?>" aria-label="Quantity of <?=e($it['name'])?>"><button type="button" data-step="1" aria-label="Add one <?=e($it['name'])?>">+</button></div>
          </div>
        </div>
      </article>
    <?php endforeach;?>
    </div>
    <p class="none" id="no-match" hidden>No dish matches your search.</p>
  </section>

  <section class="order-card" id="checkout">
    <h2>Your order</h2>
    <ul id="cart"></ul>
    <p class="none" id="cart-empty">Add a dish to get started.</p>
    <dl class="totals"><dt>Subtotal</dt><dd id="subtotal">$0.00</dd><?php if($taxRate>0):?><dt>Tax (<?=e($taxRate)?>%)</dt><dd id="tax">$0.00</dd><?php endif;?><dt data-row="tip" hidden>Tip</dt><dd id="tip" data-row="tip" hidden></dd><dt data-row="fee" hidden>Delivery fee</dt><dd id="fee" data-row="fee" hidden></dd><dt class="grand">Total</dt><dd class="grand" id="total">$0.00</dd></dl>

    <h2>Your details</h2>
    <div class="types"><?php foreach(['pickup'=>'Pickup','delivery'=>'Delivery','dine_in'=>'Dine-in'] as $v=>$l):?><label><input type="radio" name="order_type" value="<?=$v?>" <?=$type===$v?'checked':''?>><span><?=$l?></span></label><?php endforeach;?></div>
    <label>Full name *<input name="customer_name" required minlength="2" maxlength="150" autocomplete="name" value="<?=$val('customer_name')?>"></label>
    <label>Phone *<input name="phone" type="tel" required minlength="7" maxlength="40" autocomplete="tel" value="<?=$val('phone')?>"></label>
    <label>Email<input name="email" type="email" maxlength="190" autocomplete="email" value="<?=$val('email')?>"></label>
    <label id="address" <?=$type==='delivery'?'':'hidden'?>>Delivery address *<textarea name="delivery_address" rows="3" minlength="8" autocomplete="street-address" <?=$type==='delivery'?'required':''?>><?=$val('delivery_address')?></textarea></label>
    <label>Requested date &amp; time<input type="datetime-local" name="requested_at" value="<?=$val('requested_at')?>"></label>
    <label>Coupon code<input name="coupon" maxlength="40" placeholder="Optional · applied when you order" value="<?=$val('coupon')?>"></label>
    <label>Payment<select name="payment_method"><option value="pay_at_restaurant">Pay at restaurant</option><option value="cash_on_delivery" <?=$sel('payment_method','cash_on_delivery')?>>Cash on delivery</option></select></label>
    <label>Tip for the team<select name="tip_percent"><option value="0">No tip</option><?php foreach([10,15,18,20] as $t):?><option value="<?=$t?>" <?=$sel('tip_percent',(string)$t)?>><?=$t?>%</option><?php endforeach;?></select></label>
    <label>Special instructions<textarea name="special_instructions" rows="3" maxlength="1000"><?=$val('special_instructions')?></textarea></label>
    <button class="btn place" type="submit" <?=$open?'':'disabled'?>>Place order</button>
    <p class="fine">Final prices, tax and discounts are confirmed by the restaurant system. Please tell us about any food allergy before ordering.</p><p class="fine"><a href="track.php">Track an order</a></p>
  </section>
</div>
</form>
</main>

<a class="cart-bar" href="#checkout" hidden><span id="bar-count"></span><b id="bar-total"></b><em>Checkout →</em></a>
<div class="toast" id="toast" role="status" hidden></div>

<?php if($placed):?>
<div class="done" id="done" role="dialog" aria-modal="true" aria-labelledby="done-title"><div>
  <span class="tick">✓</span>
  <h2 id="done-title">Thank you, <?=e($placed['customer_name'])?>!</h2>
  <p>Your <?=e(str_replace('_','-',$placed['order_type']))?> order has been received.</p>
  <dl><dt>Order number</dt><dd><?=e($placed['order_number'])?></dd><?php if($placed['discount_amount']>0):?><dt>Discount</dt><dd>−<?=money($placed['discount_amount'])?></dd><?php endif;?><dt>Total</dt><dd><?=money($placed['total_amount'])?></dd></dl>
  <?php if($placed['coupon_tried'] && $placed['discount_amount']<=0):?><p class="fine">The coupon code did not apply to this order.</p><?php endif;?>
  <p class="fine">The restaurant will contact you to confirm.</p>
  <button type="button" class="btn" id="done-close">Order more</button>
</div></div>
<?php endif;?>

<script src="assets/script.js"></script>
<script>window.ORDER={taxRate:<?=json_encode($taxRate)?>,fee:<?=json_encode($fee)?>,open:<?=json_encode($open)?>};</script>
<script src="assets/order.js"></script>
</body>
</html>
