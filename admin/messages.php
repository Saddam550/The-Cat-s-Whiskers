<?php
require_once __DIR__.'/_init.php';require_once __DIR__.'/_layout.php';$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$id=(int)($_POST['id']??0);
 if(($_POST['action']??'')==='delete'){$pdo->prepare('DELETE FROM contact_messages WHERE id=?')->execute([$id]);flash('success','Message deleted.');}
 else $pdo->prepare('UPDATE contact_messages SET is_read=1-is_read WHERE id=?')->execute([$id]);
 redirect('messages.php');}
$rows=$pdo->query('SELECT * FROM contact_messages ORDER BY is_read, created_at DESC LIMIT 300')->fetchAll();
admin_header('Messages','messages');?><div class="page-title"><div><h1>Messages</h1><p>Sent from the website contact form.</p></div></div>
<div class="panel table-wrap"><table><thead><tr><th>From</th><th>Message</th><th>Received</th><th>Actions</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="4" class="empty">No messages yet.</td></tr><?php endif;foreach($rows as $r):?><tr><td><b><?=e($r['name'])?></b><?php if(!$r['is_read']):?> <span class="status status-new">New</span><?php endif;?><br><a href="mailto:<?=e($r['email'])?>"><?=e($r['email'])?></a><br><small><?=e($r['phone'])?></small></td><td><b><?=e($r['subject'])?></b><br><?=nl2br(e($r['message']))?></td><td><?=e(date('M j, g:i A',strtotime($r['created_at'])))?></td><td><div class="actions"><form method="post"><?=hidden_fields('read',(int)$r['id'])?><button class="btn mini secondary"><?=$r['is_read']?'Mark unread':'Mark read'?></button></form><?=delete_button((int)$r['id'],'Delete this message?')?></div></td></tr><?php endforeach;?></tbody></table></div><?php admin_footer();
