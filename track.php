<?php
require_once __DIR__.'/includes/public.php';
$order=null;$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();
    $num=strtoupper(trim($_POST['order_number']??''));$phone=preg_replace('/\D/','',$_POST['phone']??'');
    $q=db()->prepare('SELECT order_number,phone,order_type,order_status,total_amount FROM orders WHERE order_number=?');$q->execute([$num]);$found=$q->fetch();
    // Both the order number and the phone number must match.
    if($found && $phone!=='' && hash_equals(preg_replace('/\D/','',$found['phone']),$phone)) $order=$found; else $error='No order matches that number and phone.';
}
public_header('Track Your Order','track.php','Where is my food?','Track your order','Enter the order number from your confirmation and the phone number you used.');
$steps=['new'=>'Received','accepted'=>'Accepted','preparing'=>'Preparing','ready'=>'Ready','out_for_delivery'=>'Out for delivery','completed'=>'Completed'];
if($order && $order['order_type']!=='delivery') unset($steps['out_for_delivery']);
?>
<section class="section"><div class="container" style="max-width:620px"><div class="form-card">
<?php if($error):?><p class="success show" role="alert" style="background:#fdecec;color:#a43c3c;border-color:#f3c9c9;margin:0 0 16px"><?=e($error)?></p><?php endif;?>
<form method="post"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><div class="form-grid"><div class="field"><label for="on">Order number</label><input id="on" name="order_number" required placeholder="CW-000000-XXXXXX" value="<?=e($_POST['order_number']??'')?>"></div><div class="field"><label for="ph">Phone</label><input id="ph" type="tel" name="phone" required value="<?=e($_POST['phone']??'')?>"></div></div><button class="btn">Check status</button></form>
<?php if($order):?><h2 style="font-size:28px;margin:30px 0 10px"><?=e($order['order_number'])?> · <?=money($order['total_amount'])?></h2>
<?php if(!isset($steps[$order['order_status']])):?><p><strong>This order was <?=e($order['order_status'])?>.</strong> Please call us for details.</p><?php else:$passed=true;?><ol style="padding-left:20px;line-height:2.1"><?php foreach($steps as $k=>$label):$now=$k===$order['order_status'];?><li style="<?=$now?'color:var(--wine);font-weight:700':($passed?'':'color:#b5aca5')?>"><?=$passed&&!$now?'✓ ':''?><?=$label?><?=$now?' — current':''?></li><?php if($now)$passed=false;endforeach;?></ol><?php endif;endif;?>
</div></div></section>
<?php public_footer();
