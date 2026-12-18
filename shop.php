<?php require 'includes/config.php'; header_html('Shop');
$fl=[];
$q=$db->query("SELECT name,image FROM flavours WHERE available=1 ORDER BY id");
while($r=$q->fetch_assoc())$fl[]=$r;
$requestedFlavour=$_GET['flavour']??'';
if(!in_array($requestedFlavour,array_column($fl,'name'),true))$requestedFlavour='';
$searchTerm=trim((string)($_GET['search']??''));
if(strlen($searchTerm)>120)$searchTerm=substr($searchTerm,0,120);
$branchRows=$db->query("SELECT * FROM branches WHERE available=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$branchId=(int)($_GET['branch']??($branchRows[0]['id']??0));
if(!in_array($branchId,array_column($branchRows,'id'),false))$branchId=(int)($branchRows[0]['id']??0);
$zoneRows=$db->query("SELECT * FROM delivery_zones WHERE available=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$sizeRows=$db->query("SELECT ps.product_id,ps.name,ps.price_adjustment FROM product_sizes ps JOIN products p ON p.id=ps.product_id WHERE ps.available=1 AND p.available=1 ORDER BY ps.product_id,ps.id")->fetch_all(MYSQLI_ASSOC);
$addonRows=$db->query("SELECT id,name,fee FROM ice_cream_addons WHERE available=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$inventoryRows=$db->query("SELECT bi.branch_id,bi.product_id,GREATEST(bi.stock_qty-COALESCE(SUM(CASE WHEN o.status='Pending' THEN ir.qty ELSE 0 END),0),0) available_stock FROM branch_inventory bi LEFT JOIN inventory_reservations ir ON ir.branch_id=bi.branch_id AND ir.product_id=bi.product_id LEFT JOIN orders o ON o.id=ir.order_id GROUP BY bi.id")->fetch_all(MYSQLI_ASSOC);
$inventory=[];
foreach($inventoryRows as $row)$inventory[$row['branch_id']][$row['product_id']]=(int)$row['available_stock'];
$customerPhone='';$savedAddresses=[];$loyaltyPoints=0;$wishlistIds=[];
if(!empty($_SESSION['user'])&&$_SESSION['user']['role']==='customer'){
  $customerId=(int)$_SESSION['user']['id'];$customer=$db->prepare("SELECT phone FROM users WHERE id=?");$customer->bind_param('i',$customerId);$customer->execute();$customerPhone=(string)($customer->get_result()->fetch_assoc()['phone']??'');
  $addresses=$db->prepare("SELECT id,label,address FROM saved_addresses WHERE user_id=? ORDER BY is_default DESC,id DESC");$addresses->bind_param('i',$customerId);$addresses->execute();$savedAddresses=$addresses->get_result()->fetch_all(MYSQLI_ASSOC);
  $points=$db->prepare("SELECT points FROM loyalty_accounts WHERE user_id=?");$points->bind_param('i',$customerId);$points->execute();$loyaltyPoints=(int)($points->get_result()->fetch_assoc()['points']??0);
  $wishlists=$db->prepare("SELECT product_id FROM wishlists WHERE user_id=?");$wishlists->bind_param('i',$customerId);$wishlists->execute();$wishlistRows=$wishlists->get_result();while($wishlist=$wishlistRows->fetch_assoc())$wishlistIds[]=(int)$wishlist['product_id'];
}
$r=$db->query("SELECT p.*,COALESCE((SELECT SUM(stock_qty) FROM branch_inventory WHERE product_id=p.id),p.stock_qty) stock_qty FROM products p WHERE p.available=1 ORDER BY FIELD(p.category,'Budget','Scoops','Take-home','Party'),p.price"); ?>
<div class="page-h shop-heading"><span class="eyebrow">Small-batch, locally made</span><h1>Find your new favourite.</h1><p>Choose a treat, pick your flavours, and we’ll make it fresh for you.</p></div><div class="layout"><div>
<label class="sr-only" for="productSearch">Search products</label><input id="productSearch" class="product-search" type="search" placeholder="Search products or categories..." value="<?=e($searchTerm)?>">
<div class="tabs"><button class="on" onclick="filterCat('All',this)">All</button>
<?php foreach(['Budget','Scoops','Take-home','Party'] as $c) echo '<button onclick="filterCat(\''.$c.'\',this)">'.$c.'</button>'; ?></div>
<div class="products"><?php while($p=$r->fetch_assoc()): ?>
<div class="prod" data-id="<?=$p['id']?>" data-name="<?=e($p['name'])?>" data-cat="<?=e($p['category'])?>" data-price="<?=$p['price']?>" data-stock="<?=($inventory[$branchId][$p['id']]??0)?>" data-all-stock="<?=$p['stock_qty']?>" data-requires-delivery="<?=$p['delivery_required']?1:0?>" data-image="<?=e(!empty($p['image'])?BASE.'/'.$p['image']:'')?>">
<div class="prod-media"><img class="prod-photo" alt="" hidden><span class="prod-photo-hint">Choose a flavour to preview</span><span class="prod-category"><?=e($p['category'])?></span></div>
<div class="prod-title"><b><a href="<?=BASE?>/product.php?id=<?=$p['id']?>"><?=e($p['name'])?></a></b><span class="pr">&#8369;<?=number_format($p['price'],2)?></span></div>
<p class="product-summary"><?=e($p['description']?:$p['category'].' made fresh in small batches.')?></p><small class="stock-note" data-stock-label="<?=$p['id']?>"><?=($inventory[$branchId][$p['id']]??0)>0?(int)$inventory[$branchId][$p['id']].' in stock':'Currently sold out'?></small>
<?php for($i=1;$i<=$p['flavours'];$i++){ echo '<select aria-label="Choose flavour '.($i).' for '.e($p['name']).'"><option value="">Flavour '.($p['flavours']>1?$i:'').'...</option>'; foreach($fl as $f){$imageUrl=!empty($f['image'])?BASE.'/'.e($f['image']):'';$selected=$f['name']===$requestedFlavour?' selected':'';echo '<option value="'.e($f['name']).'" data-image="'.$imageUrl.'"'.$selected.'>'.e($f['name']).'</option>';} echo '</select>'; } ?>
<label class="product-option-label">Size</label><select class="product-size" aria-label="Choose size for <?=e($p['name'])?>">
<?php foreach($sizeRows as $size){if((int)$size['product_id']===(int)$p['id']): ?><option value="<?=e($size['name'])?>" data-adjustment="<?=$size['price_adjustment']?>"><?=e($size['name'])?><?=((float)$size['price_adjustment']>0?' (+&#8369;'.number_format((float)$size['price_adjustment'],2).')':'')?></option><?php endif;} ?>
</select>
<fieldset class="product-toppings"><legend>Toppings &amp; add-ons</legend>
<?php foreach($addonRows as $addon): ?><label><input type="checkbox" class="product-addon" value="<?=e($addon['name'])?>" data-fee="<?=$addon['fee']?>"><span><?=e($addon['name'])?> (+&#8369;<?=number_format((float)$addon['fee'],2)?>)</span></label><?php endforeach; ?>
</fieldset>
<label class="product-option-label" for="instructions-<?=$p['id']?>">Special instructions</label><textarea id="instructions-<?=$p['id']?>" class="product-instructions" maxlength="500" rows="2" placeholder="Less sweet, allergy request, etc."></textarea>
<button class="addbtn sm" <?=($inventory[$branchId][$p['id']]??0)<1?'disabled':''?>><?=$p['delivery_required']?'Book online':'Add to order'?></button>
<?php if(!empty($_SESSION['user'])&&$_SESSION['user']['role']==='customer'): ?><form method="post" action="<?=BASE?>/customer/wishlist.php" class="wishlist-inline"><?php csrf_field(); ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="product_id" value="<?=$p['id']?>"><button type="submit" class="wishlist-btn"><?=$wishlistIds&&in_array((int)$p['id'],$wishlistIds,true)?'♥ Saved':'♡ Save'?></button></form><?php endif; ?>
</div><?php endwhile; ?></div></div>
<div class="card cart"><div class="cart-title"><span class="eyebrow">Your selection</span><h3>Your Selection <span id="cartCount" class="cart-count">0</span></h3></div><div id="items" class="cart-items"></div><div class="total"><span>Subtotal</span><strong>&#8369;<span id="subtotal">0.00</span></strong></div>
<label for="branch">Fulfillment location</label><select id="branch" required><?php foreach($branchRows as $branch): ?><option value="<?=$branch['id']?>" <?=$branchId===(int)$branch['id']?'selected':''?>><?=e($branch['name'])?></option><?php endforeach; ?></select><small>The location prepares your online order. It does not mean you need to visit the store.</small>
<label for="contactPhone">Contact number</label><input id="contactPhone" type="tel" maxlength="30" value="<?=e($customerPhone)?>" placeholder="09xx xxx xxxx" required>
<label for="ful">Pick-up or delivery</label><select id="ful"><option value="Pick-up">Pick-up</option><option value="Delivery">Delivery</option></select><small id="fulfillmentNote" class="hide">Party carts are delivered to your event venue. You can book and pay online; no store pickup is needed.</small>
<div id="addrbox" class="hide delivery-location">
<h4>Complete delivery / event venue address</h4>
<?php if($savedAddresses): ?><label for="savedAddress">Use a saved address</label><select id="savedAddress"><option value="">Enter a new address</option><?php foreach($savedAddresses as $address): ?><option value="<?=e($address['address'])?>" data-address="<?=e($address['address'])?>"><?=e($address['label'])?> — <?=e($address['address'])?></option><?php endforeach; ?></select><?php endif; ?>
<label>House / building / street</label><input id="addrStreet" placeholder="Example: 123 Rizal Street">
<label>Barangay</label><input id="addrBarangay" placeholder="Barangay">
<label>City / municipality</label><input id="addrCity" placeholder="Escalante City">
<label>Province</label><input id="addrProvince" value="Negros Occidental">
<label>Landmark or directions <small>(optional)</small></label><textarea id="addrLandmark" rows="2" placeholder="Near the school, blue gate, etc."></textarea>
<label for="deliveryZone">Delivery area</label><select id="deliveryZone" required><option value="">Choose your delivery area</option><?php foreach($zoneRows as $zone): ?><option value="<?=$zone['id']?>" data-branch="<?=$zone['branch_id']?>" data-fee="<?=$zone['fee']?>" data-minimum="<?=$zone['minimum_order']?>" data-free="<?=$zone['free_over']?>"><?=e($zone['name'])?> — <?=e($zone['area_name'])?> (&#8369;<?=number_format($zone['fee'],2)?> delivery)</option><?php endforeach; ?></select>
<label>Pin delivery location</label>
<div class="map-actions"><button type="button" class="sm g" id="useLocation">Use my location</button><button type="button" class="sm" id="searchLocation">Find address</button></div>
<small>Search by street, barangay, or landmark. Choose the closest match, then adjust the pin on the map.</small>
<div id="addressResults" class="address-results hide" aria-label="Address search results"></div>
<div id="deliveryMap" aria-label="Map for selecting delivery location"></div>
<small id="pinStatus">No location pinned yet.</small>
</div>
<div id="eventbox" class="hide"><label for="evd">Event date (party orders)</label><input type="date" id="evd" min="<?=date('Y-m-d')?>"></div>
<label for="schedule">Delivery or pickup date and time</label><input type="datetime-local" id="schedule" min="<?=date('Y-m-d\TH:i')?>" required>
<label>Payment</label><select id="pay"><option>Cash</option><option>GCash</option><option>Maya</option></select>
<div id="refbox" class="hide"><label>Payment reference number (optional)</label><input id="ref" maxlength="60"><small>GCash/Maya orders stay Unpaid until you upload your receipt from My Orders.</small></div>
<label for="promoCode">Promo code</label><div class="promo-entry"><input id="promoCode" maxlength="40" placeholder="Enter code"><button type="button" class="sm g" id="applyPromo">Apply</button></div><small id="promoMessage" role="status"></small>
<?php if(!empty($_SESSION['user'])&&$_SESSION['user']['role']==='customer'&&$loyaltyPoints>0): ?><label for="redeemPoints">Redeem loyalty points (balance: <?=$loyaltyPoints?>)</label><input type="number" id="redeemPoints" min="0" max="<?=$loyaltyPoints?>" value="0"><?php endif; ?>
<div class="checkout-summary"><h4>Your Order</h4><div>Delivery fee: <strong>&#8369;<span id="deliveryFee">0.00</span></strong></div><div>Discount: <strong>- &#8369;<span id="discount">0.00</span></strong></div><div class="grand-total">Total: &#8369;<span id="grandTotal">0.00</span></div></div>
<button onclick="checkout()" style="width:100%">Place Order</button>
<?php if(empty($_SESSION['user'])) echo '<p><small>You will be asked to log in before placing the order.</small></p>'; ?></div></div>
<?php
$jsonFlags=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT;
$startCategory=is_string($_GET['cat']??null)?$_GET['cat']:'All';
footer_html('<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script>const BASE="'.BASE.'";const CSRF="'.e(csrf_token()).'";const START='.json_encode($startCategory,$jsonFlags).';const SEARCH='.json_encode($searchTerm,$jsonFlags).';const INVENTORY='.json_encode($inventory,$jsonFlags).';const ZONES='.json_encode($zoneRows,$jsonFlags).';const SIZES='.json_encode($sizeRows,$jsonFlags).';const ADDONS='.json_encode($addonRows,$jsonFlags).';const LOYALTY_POINT_VALUE='.json_encode((float)setting_value($db,'loyalty_value_per_point','1')).';const LOYALTY_MIN_REDEEM='.json_encode((int)setting_value($db,'loyalty_min_redeem','10')).';</script><script src="'.BASE.'/assets/app.js?v='.filemtime(__DIR__.'/assets/app.js').'"></script><script>document.querySelectorAll(".tabs button").forEach(b=>{if(b.textContent===START)b.click()});</script>');
