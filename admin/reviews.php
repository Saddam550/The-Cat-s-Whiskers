<?php
require_once __DIR__.'/_init.php';require_once __DIR__.'/_layout.php';$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$id=(int)($_POST['id']??0);
 if(($_POST['action']??'')==='delete'){$pdo->prepare('DELETE FROM reviews WHERE id=?')->execute([$id]);flash('success','Review deleted.');}
 else $pdo->prepare('UPDATE reviews SET is_approved=1-is_approved WHERE id=?')->execute([$id]);
 redirect('reviews.php');}
$rows=$pdo->query('SELECT * FROM reviews ORDER BY is_approved, created_at DESC LIMIT 300')->fetchAll();
admin_header('Reviews','reviews');?><div class="page-title"><div><h1>Reviews</h1><p>Only approved reviews are shown on the website.</p></div></div>
<div class="panel table-wrap"><table><thead><tr><th>Guest</th><th>Rating</th><th>Review</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="5" class="empty">No reviews yet.</td></tr><?php endif;foreach($rows as $r):?><tr><td><?=e($r['customer_name'])?></td><td><?=str_repeat('★',(int)$r['rating'])?></td><td><?=nl2br(e($r['comment']))?></td><td><span class="status <?=$r['is_approved']?'status-completed':'status-pending'?>"><?=$r['is_approved']?'Published':'Waiting'?></span></td><td><div class="actions"><form method="post"><?=hidden_fields('toggle',(int)$r['id'])?><button class="btn mini secondary"><?=$r['is_approved']?'Hide':'Approve'?></button></form><?=delete_button((int)$r['id'],'Delete this review?')?></div></td></tr><?php endforeach;?></tbody></table></div><?php admin_footer();
