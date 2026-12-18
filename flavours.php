<?php require 'includes/config.php'; header_html('Flavours',true);
$r=$db->query("SELECT * FROM flavours ORDER BY id")->fetch_all(MYSQLI_ASSOC); ?>
<?php $scoopPrice=$db->query("SELECT MIN(price) FROM products WHERE category='Scoops' AND available=1")->fetch_row()[0]; ?>
<div class="page-h"><span class="eyebrow">A world of flavour, made in Negros</span><h1>Meet your next favourite.</h1><p>Classic Collection: familiar and timeless flavours. Signature Collection: unique and special flavours. Premium Collection: high-quality, international-inspired flavours.</p><span class="flavour-price">Single scoops from &#8369;<?=number_format((float)$scoopPrice,2)?></span></div>
<section class="in"><div class="chips"><button class="on" data-t="All">All</button><button data-t="Classic Collection">Classic Collection</button><button data-t="Signature Collection">Signature Collection</button><button data-t="Premium Collection">Premium Collection</button></div>
<input id="q" placeholder="Search a flavour or ingredient..." style="max-width:360px;margin-bottom:18px">
<div class="fgrid" id="fg"><?php foreach($r as $f):
    $category=strtolower(str_replace(' ','-',$f['type']));
?><div class="fl <?=e($category)?>" data-t="<?=e($f['type'])?>" data-s="<?=e(strtolower($f['name'].' '.$f['description']))?>">
<span class="flavour-icon" aria-hidden="true"><?= $category==='premium-collection'?'&#127758;':($category==='signature-collection'?'&#10022;':'&#127846;') ?></span>
<?php if(!empty($f['image'])&&is_file(__DIR__.'/'.$f['image'])): ?>
<img class="flavour-image" src="<?=BASE.'/'.e($f['image'])?>" alt="<?=e($f['name'])?> ice cream cone" loading="lazy">
<?php else: ?>
<?=scoops([$f['color']])?>
<?php endif; ?>
<h4><?=e($f['name'])?></h4><small><?=e($f['description'])?></small><br>
<span class="tag"><?=e($f['type'])?></span> <?php if(!$f['available']) echo '<span class="tag out">Sold out</span>'; ?><a class="flavour-order-link" href="shop.php?flavour=<?=urlencode($f['name'])?>">Order this flavour</a></div><?php endforeach; ?></div>
<p style="text-align:center"><a class="btn" href="where.php">Order now</a></p></section>
<script>
let t='All';const q=document.getElementById('q');
function f(){document.querySelectorAll('#fg .fl').forEach(x=>x.classList.toggle('hide',!((t==='All'||x.dataset.t===t)&&x.dataset.s.includes(q.value.toLowerCase()))));}
document.querySelectorAll('.chips button').forEach(b=>b.onclick=()=>{t=b.dataset.t;document.querySelectorAll('.chips button').forEach(x=>x.classList.remove('on'));b.classList.add('on');f();});
q.oninput=f;
</script>
<?php footer_html();
