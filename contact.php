<?php require 'includes/config.php'; $ok=false;$err='';
$topics=['General','Party order','Reseller inquiry','Feedback'];
if($_SERVER['REQUEST_METHOD']=='POST'){
  $n=trim($_POST['name']);$m=trim($_POST['email']);$t=$_POST['topic'];$g=trim($_POST['message']);
  if(!$n||!filter_var($m,FILTER_VALIDATE_EMAIL)||!$g||!in_array($t,$topics))$err='Please complete all fields with a valid email.';
  else{$s=$db->prepare("INSERT INTO contact_messages(name,email,topic,message) VALUES(?,?,?,?)");$s->bind_param('ssss',$n,$m,$t,$g);$s->execute();$ok=true;}
}
$sel=$_GET['topic']??$_POST['topic']??'General';header_html('Contact',true); ?>
<div class="page-h"><span class="eyebrow">We'd love to hear from you</span><h1>Let's talk ice cream.</h1><p>Questions, party orders, reseller inquiries or feedback? Send us a message.</p></div>
<section class="in contact-layout"><aside class="contact-aside"><span class="eyebrow">Get in touch</span><h2>We’re here to help.</h2><p>Our team in Escalante City will get back to you as soon as possible.</p>
<div class="contact-detail"><span class="contact-icon">&#128205;</span><div><b>Visit the creamery</b><span>Escalante City poblacion,<br>Negros Occidental</span></div></div>
<div class="contact-detail"><span class="contact-icon">&#128336;</span><div><b>Opening hours</b><span>Daily, 10:00 am–9:00 pm</span></div></div>
<div class="contact-detail"><span class="contact-icon">&#128179;</span><div><b>Payment methods</b><span>Cash, GCash and Maya</span></div></div>
<a class="text-link" href="where.php">See where to find us</a></aside><div class="card contact-form-card">
<?php if($ok) echo '<p class="ok">Thank you! We received your message and will reply soon.</p>'; if($err) echo '<p class="err">'.e($err).'</p>'; ?>
<h2>Send us a message</h2><form method="post"><label>Your name</label><input name="name" value="<?=e($_SESSION['user']['full_name']??'')?>" required><label>Email</label><input type="email" name="email" required>
<label>Topic</label><select name="topic"><?php foreach($topics as $t) echo '<option'.($t==$sel?' selected':'').'>'.$t.'</option>'; ?></select>
<label>Message</label><textarea name="message" rows="5" required></textarea><button>Send message</button></form>
<p><small>Your details are used only to reply to you (Data Privacy Act of 2012).</small></p></div></section>
<?php footer_html();
