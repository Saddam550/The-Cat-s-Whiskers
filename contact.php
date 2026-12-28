<?php
require_once __DIR__.'/includes/public.php';
$error=''; $subjects=['General question','Private dining / event','Feedback','Careers'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        form_guard('contact');
        $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$msg=trim($_POST['message']??'');
        $subject=in_array($_POST['subject']??'',$subjects,true)?$_POST['subject']:$subjects[0];
        if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($msg)<5) throw new RuntimeException('Please enter your name, a valid email and a message.');
        db()->prepare('INSERT INTO contact_messages(name,email,phone,subject,message) VALUES(?,?,?,?,?)')->execute([mb_substr($name,0,120),mb_substr($email,0,190),mb_substr($phone,0,40),$subject,mb_substr($msg,0,3000)]);
        $_SESSION['_last_contact']=time(); $_SESSION['_sent']=$name; redirect('contact.php');
    }catch(PDOException $e){error_log($e->getMessage());$error='We could not send your message. Please call us.';}
    catch(RuntimeException $e){$error=$e->getMessage();}
}
$sent=$_SESSION['_sent']??null; unset($_SESSION['_sent']);
public_header('Contact & Location','contact.php','Come say hello','Find us','Your neighborhood dinner destination in San Francisco’s Outer Richmond.');
$v=fn($k)=>e(is_string($_POST[$k]??null)?$_POST[$k]:'');
?>
<section class="section"><div class="container form-layout"><div class="form-card"><span class="eyebrow">Send a message</span><h2 style="font-size:34px;margin:12px 0 22px">How can we help?</h2>
<?php if($sent):?><p class="success show" role="status">Thank you, <?=e($sent)?>. Your message was sent.</p><?php endif;?><?php if($error):?><p class="success show" role="alert" style="background:#fdecec;color:#a43c3c;border-color:#f3c9c9"><?=e($error)?></p><?php endif;?>
<form method="post"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px"><div class="form-grid">
<div class="field"><label for="name">Name *</label><input id="name" name="name" required maxlength="120" value="<?=$v('name')?>"></div>
<div class="field"><label for="email">Email *</label><input id="email" type="email" name="email" required maxlength="190" value="<?=$v('email')?>"></div>
<div class="field"><label for="phone">Phone</label><input id="phone" type="tel" name="phone" maxlength="40" value="<?=$v('phone')?>"></div>
<div class="field"><label for="subject">Subject</label><select id="subject" name="subject"><?php foreach($subjects as $s):?><option <?=($_POST['subject']??'')===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></div>
<div class="field full"><label for="message">Message *</label><textarea id="message" name="message" required minlength="5" maxlength="3000"><?=$v('message')?></textarea></div></div><button class="btn" type="submit">Send message</button></form></div>
<aside><div class="info-card"><h3>Address</h3><p>3532 Balboa St<br>San Francisco, CA 94121</p><a class="text-link" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=3532+Balboa+St+San+Francisco+CA+94121">Get directions →</a></div><div class="info-card"><h3>Phone</h3><p><a href="tel:+14154156456">415-415-6456</a></p></div><div class="info-card"><h3>Opening hours</h3><p>Daily · 5:00 PM – 9:00 PM<br>Hours may change on holidays.</p></div></aside></div></section>
<?php public_footer();
