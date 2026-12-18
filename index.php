<?php require 'includes/config.php';
$newsletterError='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['newsletter_email'])){
  $email=trim($_POST['newsletter_email']);
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $newsletterError='Enter a valid email address.';
  else{$s=$db->prepare("INSERT IGNORE INTO newsletter_subscribers(email) VALUES(?)");$s->bind_param('s',$email);$s->execute();header('Location: '.BASE.'/index.php?newsletter=joined');exit;}
}
$classicCollection=$db->query("SELECT * FROM flavours WHERE type='Classic Collection' AND available=1 LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$cats=$db->query("SELECT category,MIN(price) p,COUNT(*) n FROM products WHERE available=1 GROUP BY category")->fetch_all(MYSQLI_ASSOC);
$best=$db->query("SELECT oi.product_id,oi.name,oi.flavour,oi.price,p.category,SUM(oi.qty) sold FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id WHERE o.status='Completed' GROUP BY oi.product_id,oi.name,oi.flavour,oi.price,p.category ORDER BY sold DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$newArrivals=$db->query("SELECT id,name,category,price,description,created_at FROM products WHERE available=1 ORDER BY created_at DESC,id DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);
$activePromotions=$db->query("SELECT code,description,discount_type,discount_value,minimum_order FROM promotions WHERE available=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) ORDER BY created_at DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
$flavourImages=[];$imageRows=$db->query("SELECT name,image FROM flavours WHERE available=1");while($imageRow=$imageRows->fetch_assoc())$flavourImages[$imageRow['name']]=$imageRow['image'];
$info=['Budget'=>['Student and Budget','Packs, cones and cups for everyday treats'],'Scoops'=>['Scoops','Single and double scoops, cone or cup'],'Take-home'=>['Pints and Tubs','Half-pint to 1.5-litre tubs for the family'],'Party'=>['Party Orders','Party tubs and party carts with a server']]; header_html('Home', true); ?>
<section class="hero home-hero"><div class="in"><div><h1>Creamy. Melty.<br><span>Happy Ka Gyud!</span></h1>
<p>Small-batch ice cream made fresh every day in Escalante City, with carabao milk, coconut and fruit from Negros farms.</p>
<a class="btn" href="where.php">Order now</a> <a class="btn alt" href="flavours.php">See our 24 flavours</a></div>
<div class="home-hero-cone" aria-label="Three scoops: Carabao Milk Vanilla, Strawberry, and Buko Pandan">
<div class="hero-scoop-stack">
<?php foreach(array_reverse($classicCollection) as $f): ?>
<?php if(!empty($f['image'])&&is_file(__DIR__.'/'.$f['image'])): ?>
<span class="hero-scoop-photo"><img src="<?=BASE.'/'.e($f['image'])?>" alt="<?=e($f['name'])?>" loading="eager"></span>
<?php else: ?>
<span class="hero-scoop-color" style="background:<?=e($f['color'])?>"></span>
<?php endif; ?>
<?php endforeach; ?>
<span class="hero-waffle-cone" aria-hidden="true"></span>
</div></div></div></section>
<section class="in home-featured">
<div class="section-heading"><span class="eyebrow">From our little creamery</span><h2><?=$best?'Best-selling favourites':'A taste of JONMELT'?></h2><p><?=$best?'Loved by our customers, made fresh in Escalante.':'Discover small-batch flavours made with ingredients from Negros.'?></p></div>
<div class="featured-grid">
<?php if($best): foreach($best as $item): $firstFlavour=explode(' + ',$item['flavour'])[0];$image=$flavourImages[$firstFlavour]??''; ?>
<article class="featured-card">
<div class="featured-image"><?php if($image&&is_file(__DIR__.'/'.$image)): ?><img src="<?=BASE.'/'.e($image)?>" alt="<?=e($firstFlavour)?> ice cream" loading="lazy"><?php else: ?><?=scoops(['#F9A8C0'])?><?php endif; ?></div>
<div class="featured-copy"><span class="eyebrow"><?=e($item['category'])?></span><h3><?=e($item['name'])?></h3><p><?=e($item['flavour'])?></p><div class="featured-meta"><strong>&#8369;<?=number_format($item['price'],2)?></strong><span><?=number_format($item['sold'])?> sold</span></div></div>
</article>
<?php endforeach; else: foreach($classicCollection as $f): ?>
<article class="featured-card">
<div class="featured-image"><?php if(!empty($f['image'])&&is_file(__DIR__.'/'.$f['image'])): ?><img src="<?=BASE.'/'.e($f['image'])?>" alt="<?=e($f['name'])?> ice cream" loading="lazy"><?php else: ?><?=scoops([$f['color']])?><?php endif; ?></div>
<div class="featured-copy"><span class="eyebrow">Classic Collection</span><h3><?=e($f['name'])?></h3><p><?=e($f['description'])?></p><div class="featured-meta"><a href="flavours.php">Discover flavour</a><a href="where.php">Order now</a></div></div>
</article>
<?php endforeach; endif; ?>
</div>
<p class="section-link"><a class="btn alt" href="shop.php">Explore the shop</a></p>
</section>
<?php if($activePromotions): ?><section class="in promotion-strip"><div class="section-heading"><span class="eyebrow">A little something extra</span><h2>Current offers</h2><p>Enter a code at checkout. Terms and minimum orders apply.</p></div><div class="featured-grid">
<?php foreach($activePromotions as $promotion): $offer='Special offer';if($promotion['discount_type']==='percent')$offer=number_format((float)$promotion['discount_value'],0).'% off';elseif($promotion['discount_type']==='fixed')$offer='₱'.number_format((float)$promotion['discount_value'],2).' off';elseif($promotion['discount_type']==='bogo')$offer='Buy one, get one';elseif($promotion['discount_type']==='free_delivery')$offer='Free delivery'; ?>
<article class="card promotion-card"><span class="eyebrow"><?=e($offer)?></span><h3><?=e($promotion['code'])?></h3><p><?=e($promotion['description']?:'Use this code on your next order.')?></p><?php if((float)$promotion['minimum_order']>0): ?><small>Minimum order ₱<?=number_format((float)$promotion['minimum_order'],2)?></small><?php endif; ?></article>
<?php endforeach; ?></div><p class="section-link"><a class="btn" href="shop.php">Shop current offers</a></p></section><?php endif; ?>
<section class="in"><div class="section-heading"><span class="eyebrow">Fresh from the creamery</span><h2>New arrivals</h2><p>Explore the latest treats added to our catalog.</p></div><div class="tiles">
<?php foreach($newArrivals as $arrival): ?><a class="tile" href="product.php?id=<?=$arrival['id']?>"><b><?=e($arrival['name'])?></b><p><?=e($arrival['description']?:$arrival['category'])?></p><span>₱<?=number_format((float)$arrival['price'],2)?></span></a><?php endforeach; ?>
</div></section>
<section class="in"><h2 style="text-align:center">Why Negrenses love JONMELT</h2><div class="feat">
<div class="f"><div class="ic">&#129371;</div><h3>Real carabao milk</h3><p>No imported milk powder. We use fresh carabao milk and young coconut from local farms.</p></div>
<div class="f"><div class="ic">&#129377;</div><h3>Made fresh daily</h3><p>Every batch is churned each morning from 6:00 to 9:00 am, then hardened and served.</p></div>
<div class="f"><div class="ic">&#128176;</div><h3>Pocket-friendly</h3><p>Treats start at just &#8369;10, so students and families can enjoy ice cream every day.</p></div>
<div class="f"><div class="ic">&#127881;</div><h3>Party carts</h3><p>Birthdays, fiestas and weddings: a cart with a server and two flavours of your choice.</p></div></div></section>
<section class="in"><h2 style="text-align:center">Shop by category</h2><div class="tiles">
<?php foreach($cats as $c){ $i=$info[$c['category']]; echo '<a class="tile" href="shop.php?cat='.e($c['category']).'"><b>'.e($i[0]).'</b><p>'.e($i[1]).'</p><span>from &#8369;'.number_format($c['p'],0).'</span></a>'; } ?></div></section>
<section class="band"><div class="in"><h2 style="text-align:center">Our Classic Collection</h2><div class="fgrid core-flavours-grid">
<?php foreach($classicCollection as $f){ echo '<div class="fl classic-collection core-feature-card">'; if(!empty($f['image'])&&is_file(__DIR__.'/'.$f['image'])) echo '<img class="core-feature-image" src="'.BASE.'/'.e($f['image']).'" alt="'.e($f['name']).' ice cream cone" loading="lazy">'; else echo scoops([$f['color']]); echo '<h4>'.e($f['name']).'</h4><small>'.e($f['description']).'</small></div>'; } ?></div>
<p style="text-align:center"><a class="btn" href="flavours.php">Explore all flavours</a></p></div></section>
<section class="in"><div class="two"><div class="card"><h3>Planning a celebration?</h3><p>Order a party cart or a mid-size party tub for your birthday, fiesta or wedding. Tell us the date and we will have it ready.</p><a class="btn" href="shop.php?cat=Party">Order party items</a></div>
<div class="card"><h3>From Escalante, with love</h3><p>JONMELT brings together carabao milk, young coconut, and fruit from Negros farms in small batches made fresh every day.</p><a class="btn alt" href="about.php">Our story</a></div></div></section>
<section class="newsletter"><div class="newsletter-inner"><div><span class="eyebrow">A little sweetness in your inbox</span><h2>Get the latest scoop.</h2><p>Hear about new flavours, seasonal treats, and party specials from JONMELT.</p></div>
<form method="post" class="newsletter-form"><label class="sr-only" for="newsletter-email">Email address</label><input id="newsletter-email" type="email" name="newsletter_email" placeholder="Your email address" required><button type="submit">Subscribe</button>
<?php if($newsletterError): ?><small class="newsletter-message"><?=e($newsletterError)?></small><?php elseif(isset($_GET['newsletter'])): ?><small class="newsletter-message">Thanks for subscribing to JONMELT updates.</small><?php endif; ?>
</form></div></section>
<?php footer_html();
