<?php
require_once __DIR__.'/includes/public.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        form_guard('review');
        $name=trim($_POST['name']??'');$rating=(int)($_POST['rating']??0);$comment=trim($_POST['comment']??'');
        if(strlen($name)<2||$rating<1||$rating>5||strlen($comment)<5) throw new RuntimeException('Please enter your name, a rating and a short comment.');
        db()->prepare('INSERT INTO reviews(customer_name,rating,comment) VALUES(?,?,?)')->execute([mb_substr($name,0,120),$rating,mb_substr($comment,0,1000)]);
        $_SESSION['_last_review']=time(); $_SESSION['_reviewed']=1; redirect('reviews.php');
    }catch(PDOException $e){error_log($e->getMessage());$error='We could not save your review. Please try again.';}
    catch(RuntimeException $e){$error=$e->getMessage();}
}
$sent=!empty($_SESSION['_reviewed']); unset($_SESSION['_reviewed']);
$rows=db()->query('SELECT customer_name,rating,comment,created_at FROM reviews WHERE is_approved=1 ORDER BY created_at DESC LIMIT 60')->fetchAll();
public_header('Guest Reviews','reviews.php','From our guests','Reviews','Tell us about your evening. Reviews appear after our team checks them.');
?>
<section class="section"><div class="container form-layout"><div>
<?php if(!$rows):?><p class="menu-note">No reviews yet. Be the first to share one.</p><?php endif;foreach($rows as $r):?><div class="info-card"><h3><?=e($r['customer_name'])?></h3><p style="color:var(--gold);font-size:18px" aria-label="<?=(int)$r['rating']?> out of 5 stars"><?=str_repeat('★',(int)$r['rating']).str_repeat('☆',5-(int)$r['rating'])?></p><p><?=nl2br(e($r['comment']))?></p></div><?php endforeach;?></div>
<div class="form-card"><h2 style="font-size:30px">Write a review</h2><?php if($sent):?><p class="success show" role="status">Thank you! Your review is waiting for approval.</p><?php endif;?><?php if($error):?><p class="success show" role="alert" style="background:#fdecec;color:#a43c3c;border-color:#f3c9c9"><?=e($error)?></p><?php endif;?>
<form method="post"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px"><div class="field"><label for="name">Name *</label><input id="name" name="name" required maxlength="120"></div><div class="field"><label for="rating">Rating *</label><select id="rating" name="rating" required><option value="">Choose</option><?php for($i=5;$i>=1;$i--):?><option value="<?=$i?>"><?=$i?> star<?=$i>1?'s':''?></option><?php endfor;?></select></div><div class="field"><label for="comment">Your review *</label><textarea id="comment" name="comment" required minlength="5" maxlength="1000"></textarea></div><button class="btn" type="submit">Submit review</button></form></div></div></section>
<?php public_footer();
