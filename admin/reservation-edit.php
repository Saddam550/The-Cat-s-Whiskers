<?php
require_once __DIR__.'/_init.php';require_once __DIR__.'/_layout.php';
$id=(int)($_GET['id']??0);$row=['customer_name'=>'','phone'=>'','email'=>'','reservation_date'=>date('Y-m-d'),'reservation_time'=>'17:00','guests'=>2,'duration_minutes'=>120,'table_id'=>'','status'=>'pending','notes'=>''];
if($id){$s=db()->prepare('SELECT * FROM reservations WHERE id=?');$s->execute([$id]);$found=$s->fetch();if(!$found){flash('error','Reservation not found.');redirect('reservations.php');}$row=$found;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$data=[trim($_POST['customer_name']??''),trim($_POST['phone']??''),trim($_POST['email']??''),$_POST['reservation_date']??'',$_POST['reservation_time']??'',max(1,(int)($_POST['guests']??2)),max(30,(int)($_POST['duration_minutes']??120)),($_POST['table_id']??'')!==''?(int)$_POST['table_id']:null,$_POST['status']??'pending',trim($_POST['notes']??'')];
 if(!$data[0]||!$data[1]||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$data[3])){flash('error','Name, phone and a valid date are required.');redirect('reservation-edit.php'.($id?'?id='.$id:''));}
 if(!in_array($data[8],['pending','confirmed','cancelled','completed','no_show'],true))$data[8]='pending';
 if($id){$data[]=$id;$q=db()->prepare('UPDATE reservations SET customer_name=?,phone=?,email=?,reservation_date=?,reservation_time=?,guests=?,duration_minutes=?,table_id=?,status=?,notes=? WHERE id=?');$q->execute($data);}
 else{$q=db()->prepare('INSERT INTO reservations(customer_name,phone,email,reservation_date,reservation_time,guests,duration_minutes,table_id,status,notes,source) VALUES(?,?,?,?,?,?,?,?,?,?,?)');$q->execute([...$data,'admin']);}
 flash('success','Reservation saved.');redirect('reservations.php');
}
$tables=db()->query('SELECT id,table_name,capacity FROM dining_tables WHERE is_active=1 ORDER BY table_name')->fetchAll();
admin_header($id?'Edit reservation':'Add reservation','reservations');
?><div class="page-title"><div><h1><?=$id?'Edit reservation':'Add reservation'?></h1><p>Enter guest details and assign an available table.</p></div><a class="btn secondary" href="reservations.php">← Back</a></div><div class="panel"><form method="post"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><div class="form-grid">
<div class="field"><label>Guest name *</label><input name="customer_name" required value="<?=e($row['customer_name'])?>"></div><div class="field"><label>Phone *</label><input name="phone" required value="<?=e($row['phone'])?>"></div>
<div class="field"><label>Email</label><input type="email" name="email" value="<?=e($row['email'])?>"></div><div class="field"><label>Guests</label><input type="number" min="1" max="30" name="guests" value="<?=e($row['guests'])?>"></div>
<div class="field"><label>Date</label><input type="date" name="reservation_date" required value="<?=e($row['reservation_date'])?>"></div><div class="field"><label>Time</label><input type="time" name="reservation_time" required value="<?=e(substr((string)$row['reservation_time'],0,5))?>"></div>
<div class="field"><label>Duration (minutes)</label><input type="number" min="30" max="360" name="duration_minutes" value="<?=e($row['duration_minutes'])?>"></div><div class="field"><label>Assign table</label><select name="table_id"><option value="">Unassigned</option><?php foreach($tables as $t):?><option value="<?=$t['id']?>" <?=((string)$row['table_id']===(string)$t['id'])?'selected':''?>><?=e($t['table_name'])?> · <?=$t['capacity']?> seats</option><?php endforeach;?></select></div>
<div class="field"><label>Status</label><select name="status"><?php foreach(['pending','confirmed','cancelled','completed','no_show'] as $s):?><option value="<?=$s?>" <?=$row['status']===$s?'selected':''?>><?=ucwords(str_replace('_',' ',$s))?></option><?php endforeach;?></select></div>
<div class="field full"><label>Notes</label><textarea name="notes"><?=e($row['notes'])?></textarea></div></div><div class="form-actions"><button class="btn">Save reservation</button><a class="btn secondary" href="reservations.php">Cancel</a></div></form></div><?php admin_footer(); ?>
