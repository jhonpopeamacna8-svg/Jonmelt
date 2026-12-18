<?php
require 'includes/config.php';
$id=(int)($_GET['id']??0);
$query=$db->prepare("SELECT p.*,COALESCE((SELECT SUM(stock_qty) FROM branch_inventory WHERE product_id=p.id),p.stock_qty) stock_qty FROM products p WHERE p.id=? AND p.available=1");
$query->bind_param('i',$id);$query->execute();$product=$query->get_result()->fetch_assoc();
if(!$product){http_response_code(404);header_html('Product not found');echo '<div class="card"><h1>Product not found</h1><p>This item is no longer available.</p><a class="btn" href="shop.php">Back to shop</a></div>';footer_html();exit;}
$flavours=$db->query("SELECT name FROM flavours WHERE available=1 ORDER BY name");$flavourOptions=$flavours->fetch_all(MYSQLI_ASSOC);
$reviews=$db->prepare("SELECT r.rating,r.review,r.created_at,u.full_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? AND r.approved=1 ORDER BY r.created_at DESC");
$reviews->bind_param('i',$id);$reviews->execute();$reviewRows=$reviews->get_result();
$ratingQuery=$db->prepare("SELECT AVG(rating) average,COUNT(*) review_count FROM reviews WHERE product_id=? AND approved=1");
$ratingQuery->bind_param('i',$id);$ratingQuery->execute();$rating=$ratingQuery->get_result()->fetch_assoc();
$averageRating=(float)($rating['average']??0);
$relatedQuery=$db->prepare("SELECT id,name,category,price FROM products WHERE category=? AND available=1 AND id<>? ORDER BY created_at DESC LIMIT 4");
$relatedQuery->bind_param('si',$product['category'],$id);$relatedQuery->execute();$relatedProducts=$relatedQuery->get_result();
header_html($product['name']);
?>
<section class="product-detail">
  <div class="product-detail-visual"><?=scoops(['#F9A8C0','#FFF1D0'])?><span class="tag"><?=e($product['category'])?></span></div>
  <div class="product-detail-copy"><span class="eyebrow">JONMELT Creamery</span><h1><?=e($product['name'])?></h1>
    <p class="product-detail-price">&#8369;<?=number_format($product['price'],2)?></p>
    <p><?=e($product['description']?:'Made fresh in small batches with ingredients from Negros.')?></p>
    <?php if((int)$product['delivery_required']===1): ?><p class="party-booking-note"><strong>Book online for event delivery.</strong> Choose your two flavours in the booking page, then enter your event date and venue at checkout. No store pickup or in-person purchase is required.</p><?php endif; ?>
    <p><strong><?=$product['stock_qty']>0?(int)$product['stock_qty'].' in stock':'Currently sold out'?></strong></p>
    <p class="review-summary"><?=number_format($averageRating,1)?> / 5 <span aria-label="stars"><?=str_repeat('★',(int)round($averageRating))?></span> (<?=$rating['review_count']?> reviews)</p>
    <?php if((int)$product['delivery_required']!==1): ?>
    <div class="detail-flavours"><?php for($n=1;$n<=(int)$product['flavours'];$n++): ?>
      <label for="detail-flavour-<?=$n?>">Choose flavour<?=$product['flavours']>1?' '.$n:''?></label><select id="detail-flavour-<?=$n?>"><option value="">Select a flavour</option><?php foreach($flavourOptions as $flavour): ?><option><?=e($flavour['name'])?></option><?php endforeach; ?></select>
    <?php endfor; ?></div>
    <button id="detail-add" type="button" <?=$product['stock_qty']<1?'disabled':''?>>Add to cart</button>
    <?php else: ?><a class="btn" href="shop.php?cat=Party&amp;search=Party%20cart#productSearch">Choose flavours and book online</a><?php endif; ?>
    <a class="btn alt" href="shop.php">Continue shopping</a>
    <?php if(!empty($_SESSION['user'])&&$_SESSION['user']['role']==='customer'): ?><form method="post" action="<?=BASE?>/customer/wishlist.php" class="wishlist-inline"><?php csrf_field(); ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="product_id" value="<?=$product['id']?>"><button type="submit" class="wishlist-btn">♡ Save to wishlist</button></form><?php endif; ?>
    <p id="cart-message" class="ok hide" role="status">Added to your cart. <a href="shop.php">View cart and check out</a>.</p>
  </div>
</section>
<?php if($relatedProducts->num_rows): ?><section class="product-reviews"><h2>You may also like</h2><div class="tiles"><?php while($related=$relatedProducts->fetch_assoc()): ?><a class="tile" href="product.php?id=<?=$related['id']?>"><b><?=e($related['name'])?></b><p><?=e($related['category'])?></p><span>₱<?=number_format((float)$related['price'],2)?></span></a><?php endwhile; ?></div></section><?php endif; ?>
<section class="product-reviews">
  <h2>Customer reviews</h2>
  <?php if($reviewRows->num_rows): while($review=$reviewRows->fetch_assoc()): ?>
    <article class="review-card"><div><strong><?=e($review['full_name'])?></strong><span class="review-stars" aria-label="<?=$review['rating']?> out of 5 stars"><?=str_repeat('★',(int)$review['rating'])?></span></div><small><?=e(substr($review['created_at'],0,10))?></small><p><?=nl2br(e($review['review']))?></p></article>
  <?php endwhile; else: ?><p>No reviews yet. Customers can review this item after a completed order.</p><?php endif; ?>
</section>
<?php
$productJs='';
if((int)$product['delivery_required']!==1){
  $flavourCount=(int)$product['flavours'];$productId=(int)$product['id'];$jsonFlags=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT;$productName=json_encode($product['name'],$jsonFlags);$category=json_encode($product['category'],$jsonFlags);$price=json_encode((float)$product['price'],$jsonFlags);$stock=(int)$product['stock_qty'];
  $productJs='<script>const itemInfo={id:'.$productId.',name:'.$productName.',cat:'.$category.',price:'.$price.',stock:'.$stock.',flavours:'.$flavourCount.'};document.getElementById("detail-add").addEventListener("click",()=>{const choices=[...document.querySelectorAll(".detail-flavours select")].map(s=>s.value);if(choices.some(v=>!v)){alert("Please choose your flavour.");return;}const cart=JSON.parse(localStorage.getItem("jonmelt_cart")||"[]"),flav=choices.join(" + "),existing=cart.find(x=>x.id===itemInfo.id&&x.flav===flav);if(existing){if(existing.qty>=itemInfo.stock){alert("There is not enough stock for another item.");return;}existing.qty++;}else cart.push({id:itemInfo.id,name:itemInfo.name,cat:itemInfo.cat,price:itemInfo.price,stock:itemInfo.stock,flav,qty:1});localStorage.setItem("jonmelt_cart",JSON.stringify(cart));document.getElementById("cart-message").classList.remove("hide");});</script>';
}
footer_html($productJs);
?>
