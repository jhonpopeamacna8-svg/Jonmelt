<?php require 'includes/config.php'; $err='';
if($_SERVER['REQUEST_METHOD']=='POST'&&!csrf_valid()) $err='Your session expired. Refresh the page and try again.';
elseif($_SERVER['REQUEST_METHOD']=='POST'){
  $role=$_POST['role']??'customer';
  if(!in_array($role,['customer','admin','staff'],true)) $role='customer';
  if($role==='staff'){
    $s=$db->prepare("SELECT * FROM users WHERE email=? AND role NOT IN ('customer','admin')");
    $s->bind_param('s',$_POST['email']);
  }else{
    $s=$db->prepare("SELECT * FROM users WHERE email=? AND role=?");
    $s->bind_param('ss',$_POST['email'],$role);
  }
  $s->execute();
  $u=$s->get_result()->fetch_assoc();
  if($u&&password_verify($_POST['password'],$u['password'])){
    if(!(int)$u['is_active'])$err='This account is currently disabled. Please contact JONMELT for help.';
    else{session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'full_name'=>$u['full_name'],'role'=>$u['role']];
      $destination=$u['role']==='admin'?'admin/dashboard.php':($u['role']==='customer'?'shop.php':($u['role']==='general_manager'?'admin/general_manager.php':'admin/staff_dashboard.php'));
      header('Location: '.$destination);exit;}
  }else $err='Wrong email or password.';
}
header_html('Login'); ?>
<section class="auth-wrap"><div class="auth-story"><span class="eyebrow">Welcome back</span><h1>A little joy is just a scoop away.</h1><p>Sign in to order fresh JONMELT treats and keep track of your favourites.</p><div class="auth-mark">&#127846;</div></div>
<div class="auth-card"><span class="eyebrow">JONMELT Creamery</span><h2>Sign in</h2><p>Select the account type you want to access.</p>
<?php if(isset($_GET['registered'])) echo '<p class="ok">Account created. Please log in.</p>'; if($err) echo '<p class="err">'.e($err).'</p>'; ?>
<form method="post" class="auth-form"><?php csrf_field(); ?>
<label>Account type</label>
<select name="role" required>
<option value="customer" <?=($_POST['role']??'customer')==='customer'?'selected':''?>>Customer</option>
<option value="admin" <?=($_POST['role']??'')==='admin'?'selected':''?>>System admin</option>
<option value="staff" <?=($_POST['role']??'')==='staff'?'selected':''?>>Employee / management</option>
</select>
<label>Email</label><input type="email" name="email" value="<?=e($_POST['email']??'')?>" required>
<label for="login-password">Password</label><div class="password-control"><input id="login-password" type="password" name="password" required><button type="button" class="password-toggle" data-target="login-password">Show</button></div><button class="auth-submit">Sign in</button>
</form>
<p class="auth-footnote">New to JONMELT? <a href="register.php">Create an account</a></p></div></section>
<script>document.querySelectorAll('.password-toggle').forEach(b=>b.addEventListener('click',()=>{const input=document.getElementById(b.dataset.target);input.type=input.type==='password'?'text':'password';b.textContent=input.type==='password'?'Show':'Hide';}));</script>
<?php footer_html();
