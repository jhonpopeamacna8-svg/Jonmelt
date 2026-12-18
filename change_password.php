<?php
require 'includes/config.php';
$user=authenticated_user();
if(!$user){header('Location: '.BASE.'/login.php');exit;}
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_valid())$error='Your session expired. Refresh the page and try again.';
  else{
    $current=(string)($_POST['current_password']??'');
    $new=(string)($_POST['new_password']??'');
    $confirm=(string)($_POST['password_confirm']??'');
    $lookup=$db->prepare("SELECT password FROM users WHERE id=? LIMIT 1");
    $lookup->bind_param('i',$user['id']);$lookup->execute();$account=$lookup->get_result()->fetch_assoc();
    if(!$account||!password_verify($current,$account['password']))$error='The current password is incorrect.';
    elseif(strlen($new)<12||strlen($new)>72)$error='Use a password between 12 and 72 bytes.';
    elseif($new!==$confirm)$error='Your new password confirmation does not match.';
    else{
      $hash=password_hash($new,PASSWORD_DEFAULT);
      $update=$db->prepare("UPDATE users SET password=? WHERE id=?");
      $update->bind_param('si',$hash,$user['id']);$update->execute();
      session_regenerate_id(true);audit_log('account.password_changed','user',$user['id']);
      $message='Your password has been changed.';
    }
  }
}
header_html('Change Password');
?>
<section class="admin-page"><div class="admin-page-heading"><div><p>Account security</p><h2>Change password</h2></div></div>
<?php if($message): ?><p class="ok"><?=e($message)?></p><?php endif; ?><?php if($error): ?><p class="err"><?=e($error)?></p><?php endif; ?>
<div class="admin-form-card password-settings-card"><p>Use a unique password that is 12 to 72 bytes long.</p>
<form method="post"><?php csrf_field(); ?>
  <label for="current-password">Current password</label><input id="current-password" type="password" name="current_password" autocomplete="current-password" required>
  <label for="new-password">New password</label><input id="new-password" type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password" required>
  <label for="password-confirm">Confirm new password</label><input id="password-confirm" type="password" name="password_confirm" minlength="12" maxlength="72" autocomplete="new-password" required>
  <button type="submit">Update password</button>
</form></div></section>
<?php footer_html(); ?>
