<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
function fail_json(string $m,int $code=400): never {http_response_code($code);echo json_encode(['ok'=>false,'message'=>$m]);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')fail_json('Method not allowed.',405);
if(!hash_equals($_SESSION['_booking_csrf']??'',$_POST['_token']??''))fail_json('Your form session expired. Refresh the page and try again.',419);
$name=trim($_POST['name']??'');$phone=trim($_POST['phone']??'');$email=trim($_POST['email']??'');$date=$_POST['date']??'';$time=$_POST['time']??'';$guests=(int)($_POST['guests']??0);$notes=trim($_POST['notes']??'');
if(!$name||!$phone||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||!preg_match('/^\d{2}:\d{2}$/',$time)||$guests<1)fail_json('Please complete all required reservation details.');
if($email&&!filter_var($email,FILTER_VALIDATE_EMAIL))fail_json('Please enter a valid email address.');
if($date<date('Y-m-d') || ($date===date('Y-m-d') && strtotime($date.' '.$time)<time()+((int)setting('booking_lead_hours','2')*3600)))fail_json('Please choose a future time with enough advance notice.');
if($guests>(int)setting('max_party_size','8'))fail_json('For this party size, please call the restaurant directly.');
try {
  $pdo=db();$dow=(int)date('w',strtotime($date));$oh=$pdo->prepare('SELECT * FROM opening_hours WHERE day_of_week=?');$oh->execute([$dow]);$hours=$oh->fetch();
  if(closed_reason($date)!==null)fail_json('The restaurant is closed on that date. Please choose another day.');
  if(!$hours||$hours['is_closed'])fail_json('The restaurant is closed on the selected day.');
  $start=strtotime($date.' '.$time);$open=strtotime($date.' '.$hours['open_time']);$close=strtotime($date.' '.$hours['close_time']);
  if($start<$open||$start>=$close)fail_json('Please choose a time during restaurant opening hours.');
  $duration=(int)setting('reservation_duration','120');$end=$start+$duration*60;
  if($end>$close+60)fail_json('Please select an earlier reservation time.');
  $pdo->beginTransaction();
  $tables=$pdo->query('SELECT * FROM dining_tables WHERE is_active=1 AND capacity>='.$guests.' ORDER BY capacity ASC,id ASC FOR UPDATE')->fetchAll();
  $chosen=null;
  foreach($tables as $t){
    $q=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE table_id=? AND reservation_date=? AND status IN ('pending','confirmed') AND (TIME_TO_SEC(reservation_time) < ? AND (TIME_TO_SEC(reservation_time)+duration_minutes*60) > ?)");
    $q->execute([$t['id'],$date,date('H:i:s',$end),date('H:i:s',$start)]);
    if((int)$q->fetchColumn()===0){$chosen=$t['id'];break;}
  }
  if(!$chosen){$pdo->rollBack();fail_json('We are fully booked for that time. Please choose another time or call us.');}
  $ins=$pdo->prepare("INSERT INTO reservations(customer_name,phone,email,reservation_date,reservation_time,guests,duration_minutes,table_id,status,notes,source) VALUES(?,?,?,?,?,?,?,?, 'pending',?,'website')");
  $ins->execute([$name,$phone,$email?:null,$date,$time.':00',$guests,$duration,$chosen,$notes]);
  $id=(int)$pdo->lastInsertId();$pdo->commit();
  send_reservation_email(['customer_name'=>$name,'phone'=>$phone,'email'=>$email,'reservation_date'=>$date,'reservation_time'=>$time,'guests'=>$guests,'notes'=>$notes]);
  echo json_encode(['ok'=>true,'message'=>'Your reservation request has been received. It is pending until the restaurant confirms it.','reference'=>$id]);
} catch(Throwable $t){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();fail_json('We could not process your request right now. Please call the restaurant.',500);}
