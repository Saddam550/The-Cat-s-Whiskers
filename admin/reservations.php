<?php
require_once __DIR__.'/_init.php';require_once __DIR__.'/_layout.php';
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();db()->prepare('DELETE FROM reservations WHERE id=?')->execute([(int)$_POST['id']]);flash('success','Reservation deleted.');redirect('reservations.php');}
$filter=$_GET['status']??'';$date=$_GET['date']??'';
$sql="SELECT r.*,t.table_name FROM reservations r LEFT JOIN dining_tables t ON t.id=r.table_id WHERE 1=1";$args=[];
if(in_array($filter,['pending','confirmed','cancelled','completed','no_show'],true)){$sql.=" AND r.status=?";$args[]=$filter;}
if($date && preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)){$sql.=" AND r.reservation_date=?";$args[]=$date;}
$sql.=" ORDER BY r.reservation_date DESC,r.reservation_time DESC LIMIT 300";$q=db()->prepare($sql);$q->execute($args);$rows=$q->fetchAll();
admin_header('Reservations','reservations');
?><div class="page-title"><div><h1>Reservations</h1><p>Review guest requests, assign tables, and update booking status.</p></div><a class="btn" href="reservation-edit.php">+ Add reservation</a></div>
<form class="filters"><select name="status"><option value="">All statuses</option><?php foreach(['pending','confirmed','cancelled','completed','no_show'] as $s):?><option value="<?=$s?>" <?=$filter===$s?'selected':''?>><?=ucwords(str_replace('_',' ',$s))?></option><?php endforeach;?></select><input type="date" name="date" value="<?=e($date)?>"><button class="btn">Filter</button><a class="btn secondary" href="reservations.php">Reset</a></form>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Guest</th><th>Date & time</th><th>Guests</th><th>Table</th><th>Status</th><th>Received</th><th>Actions</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="7" class="empty">No reservations found.</td></tr><?php endif;foreach($rows as $r):?><tr><td><strong><?=e($r['customer_name'])?></strong><br><?=e($r['phone'])?><br><?=e($r['email'])?></td><td><?=e($r['reservation_date'])?><br><?=e(date('g:i A',strtotime($r['reservation_time'])))?></td><td><?= (int)$r['guests']?></td><td><?=e($r['table_name']??'Unassigned')?></td><td><span class="<?=status_class($r['status'])?>"><?=e($r['status'])?></span></td><td><?=e(date('M j',strtotime($r['created_at'])))?></td><td><div class="actions"><a class="btn mini secondary" href="reservation-edit.php?id=<?=$r['id']?>">Edit</a><?=delete_button((int)$r['id'],'Delete this reservation?')?></div></td></tr><?php endforeach;?></tbody></table></div></div>
<?php admin_footer(); ?>
