<?php require 'includes/config.php'; $err='';
if($_SERVER['REQUEST_METHOD']=='POST'&&!csrf_valid()) $err='Your session expired. Refresh the page and try again.';
elseif($_SERVER['REQUEST_METHOD']=='POST'){
  $n=trim($_POST['full_name']);$m=trim($_POST['email']);$p=trim($_POST['phone']);$pw=$_POST['password'];$confirm=$_POST['password_confirm']??'';
  if(!$n||!filter_var($m,FILTER_VALIDATE_EMAIL)||strlen($pw)<6) $err='Enter your name, a valid email, and a password of at least 6 characters.';
  elseif($pw!==$confirm) $err='Your password confirmation does not match.';
  else{$c=$db->prepare("SELECT id FROM users WHERE email=?");$c->bind_param('s',$m);$c->execute();
    if($c->get_result()->num_rows) $err='That email is already registered.';
    else{$h=password_hash($pw,PASSWORD_DEFAULT);$i=$db->prepare("INSERT INTO users(full_name,email,phone,password,role) VALUES(?,?,?,?,'customer')");
      $i->bind_param('ssss',$n,$m,$p,$h);$i->execute();header('Location: login.php?registered=1');exit;}}
}
header_html('Register'); ?>
<section class="auth-wrap"><div class="auth-story"><span class="eyebrow">Join the JONMELT family</span><h1>Make room for something wonderful.</h1><p>Create an account to order online and follow your orders from our creamery to your door.</p><div class="auth-mark">&#127846;</div></div>
<div class="auth-card"><span class="eyebrow">Get started</span><h2>Create your account</h2><?php if($err) echo '<p class="err">'.e($err).'</p>'; ?>
<form method="post" class="auth-form"><?php csrf_field(); ?><label>Full name</label><input name="full_name" value="<?=e($_POST['full_name']??'')?>" autocomplete="name" required><label>Email</label><input type="email" name="email" value="<?=e($_POST['email']??'')?>" autocomplete="email" required>
<label>Phone</label><input type="tel" name="phone" value="<?=e($_POST['phone']??'')?>" autocomplete="tel"><label for="register-password">Password</label><div class="password-control"><input id="register-password" type="password" name="password" minlength="6" autocomplete="new-password" required><button type="button" class="password-toggle" data-target="register-password">Show</button></div>
<label for="register-confirm">Confirm password</label><input id="register-confirm" type="password" name="password_confirm" minlength="6" autocomplete="new-password" required><button class="auth-submit">Create account</button></form>
<p class="auth-footnote">Already have an account? <a href="login.php">Sign in</a></p><p><small>Your details are used only for orders and promos (Data Privacy Act of 2012).</small></p></div></section>
<script>document.querySelectorAll('.password-toggle').forEach(b=>b.addEventListener('click',()=>{const input=document.getElementById(b.dataset.target);input.type=input.type==='password'?'text':'password';b.textContent=input.type==='password'?'Show':'Hide';}));</script>
<?php footer_html();
