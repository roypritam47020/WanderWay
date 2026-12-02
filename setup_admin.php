<?php
require_once __DIR__.'/../config/app.php';
$exists=(int)$db->query("SELECT COUNT(*) FROM users WHERE role_id=1")->fetchColumn()>0;
$error='';$done=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$password=$_POST['password']??'';
 if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8)$error='Enter name, valid email and password with at least 8 characters.';
 else{
  $hash=password_hash($password,PASSWORD_DEFAULT);
  $check=$db->prepare("SELECT id FROM users WHERE email=?");$check->execute([$email]);$id=$check->fetchColumn();
  if($id){$s=$db->prepare("UPDATE users SET role_id=1,name=?,password=? WHERE id=?");$s->execute([$name,$hash,$id]);}
  else{$s=$db->prepare("INSERT INTO users(role_id,name,email,password) VALUES(1,?,?,?)");$s->execute([$name,$email,$hash]);}
  $done=true;$exists=true;
 }
}
include __DIR__.'/../app/header.php';?><div class="form-wrap"><h1>One-time Admin Setup</h1><p>Use this page to create an Admin account or promote the supplied email to Admin. Password is securely hashed.</p><?php if($error):?><p class="flash error"><?=e($error)?></p><?php endif;?><?php if($done):?><p class="flash">Admin account saved. Now login, then delete or rename setup_admin.php.</p><?php else:?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><div class="field"><label>Admin name</label><input name="name" required></div><div class="field"><label>Admin email</label><input type="email" name="email" required></div><div class="field"><label>New password (minimum 8 characters)</label><input type="password" name="password" minlength="8" required></div><button class="btn">Create / Reset Admin</button></form><?php endif;?></div><?php include __DIR__.'/../app/footer.php';?>