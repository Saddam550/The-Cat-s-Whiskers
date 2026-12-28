<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
if (!empty($_SESSION['admin_id'])) redirect('index.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=trim($_POST['email']??'');$password=(string)($_POST['password']??'');
    try{$s=db()->prepare('SELECT * FROM admins WHERE email=? LIMIT 1');$s->execute([$email]);$a=$s->fetch();
    if($a && password_verify($password,$a['password_hash'])){session_regenerate_id(true);$_SESSION['admin_id']=$a['id'];$_SESSION['admin_name']=$a['name'];redirect('index.php');}
    $error='Invalid email or password.';
    }catch(Throwable $t){$error='Database is not ready. Please run setup.php first.';}
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="../assets/admin-pro.css"></head><body class="login-body"><div class="login-card"><div class="logo"><i>C</i><span>Cat’s <b>Whiskers</b></span></div><h1>Welcome back</h1><p>Sign in to manage restaurant operations.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post"><div class="field"><label>Email address</label><input type="email" name="email" required autocomplete="username"></div><div class="field" style="margin-top:15px"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div><button class="btn" style="width:100%;margin-top:20px">Sign in</button></form><p style="margin-top:20px;font-size:11px"><a href="../index.html">← Back to website</a></p></div></body></html>
