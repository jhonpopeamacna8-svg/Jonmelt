<?php
require 'includes/config.php';
header('Content-Type: application/json');
function promo_response($data,$status=200){http_response_code($status);echo json_encode($data);exit;}
$request=json_decode(file_get_contents('php://input'),true);
if(!is_array($request)||!isset($request['csrf_token'],$_SESSION['csrf_token'])||!is_string($request['csrf_token'])||!hash_equals($_SESSION['csrf_token'],$request['csrf_token']))promo_response(['error'=>'Session expired. Refresh the page and try again.'],403);
$code=strtoupper(trim((string)($request['code']??'')));
$branchId=(int)($request['branch_id']??0);
if($code===''||strlen($code)>40||!is_array($request['items']??null))promo_response(['error'=>'Enter a valid promo code and cart.'],400);
$branch=$db->prepare("SELECT id FROM branches WHERE id=? AND available=1");$branch->bind_param('i',$branchId);$branch->execute();
if(!$branch->get_result()->num_rows)promo_response(['error'=>'Select an available branch.'],400);
$subtotal=0;$lines=[];
foreach($request['items'] as $item){
  if(!is_array($item))promo_response(['error'=>'Invalid cart item.'],400);
  $id=(int)($item['id']??0);$qty=(int)($item['qty']??0);
  $size=is_string($item['size']??null)?trim((string)$item['size']):'Regular';
  $addons=is_array($item['addons']??null)?$item['addons']:[];
  if($id<1||$qty<1||$qty>50)promo_response(['error'=>'Invalid cart quantity.'],400);
  $product=$db->prepare("SELECT price FROM products WHERE id=? AND available=1");$product->bind_param('i',$id);$product->execute();$row=$product->get_result()->fetch_assoc();
  if(!$row)promo_response(['error'=>'A cart product is no longer available.'],400);
  $sizeRowQuery=$db->prepare("SELECT price_adjustment FROM product_sizes WHERE product_id=? AND name=? AND available=1");
  $sizeRowQuery->bind_param('is',$id,$size);$sizeRowQuery->execute();$sizeRow=$sizeRowQuery->get_result()->fetch_assoc();
  if(!$sizeRow)promo_response(['error'=>'Choose a valid size.'],400);
  $addonTotal=0;
  foreach($addons as $addonName){
    if(!is_string($addonName)||strlen($addonName)>80)promo_response(['error'=>'Invalid topping or add-on.'],400);
    $addon=$db->prepare("SELECT fee FROM ice_cream_addons WHERE name=? AND available=1");$addon->bind_param('s',$addonName);$addon->execute();$addonRow=$addon->get_result()->fetch_assoc();
    if(!$addonRow)promo_response(['error'=>'A topping or add-on is no longer available.'],400);
    $addonTotal+=(float)$addonRow['fee'];
  }
  $line=['price'=>(float)$row['price']+(float)$sizeRow['price_adjustment']+$addonTotal,'qty'=>$qty];$lines[]=$line;$subtotal+=$line['price']*$qty;
}
$deliveryFee=0;
if(($request['fulfillment']??'')==='Delivery'){
  $zoneId=(int)($request['zone_id']??0);$zone=$db->prepare("SELECT fee,minimum_order,free_over FROM delivery_zones WHERE id=? AND available=1");
  $zone->bind_param('i',$zoneId);$zone->execute();$deliveryZone=$zone->get_result()->fetch_assoc();
  if(!$deliveryZone)promo_response(['error'=>'Choose an available delivery area.'],400);
  if($subtotal<(float)$deliveryZone['minimum_order'])promo_response(['error'=>'Your order does not meet the minimum for this delivery area.'],400);
  $deliveryFee=(float)$deliveryZone['fee'];
  if($deliveryZone['free_over']!==null&&$subtotal>=(float)$deliveryZone['free_over'])$deliveryFee=0;
}
$result=calculate_promotion($db,$code,$subtotal,$deliveryFee,$lines);
if($result['error'])promo_response(['error'=>$result['error']],400);
promo_response(['ok'=>true,'code'=>$result['code'],'discount'=>$result['discount'],'subtotal'=>round($subtotal,2),'delivery_fee'=>round($deliveryFee,2)]);
