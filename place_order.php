<?php
require 'includes/config.php';
header('Content-Type: application/json');

function order_error($message,$status=400){
  http_response_code($status);
  echo json_encode(['error'=>$message]);
  exit;
}

$userId=(int)($_SESSION['user']['id']??0);
if(empty($_SESSION['user'])||$_SESSION['user']['role']!=='customer'){echo json_encode(['login'=>true]);exit;}
$account=$db->prepare("SELECT is_active FROM users WHERE id=? AND role='customer'");
$account->bind_param('i',$userId);$account->execute();
if((int)($account->get_result()->fetch_assoc()['is_active']??0)!==1)order_error('This customer account is disabled.',403);
$d=json_decode(file_get_contents('php://input'),true);
if(!is_array($d)||!isset($d['csrf_token'],$_SESSION['csrf_token'])||!is_string($d['csrf_token'])||!hash_equals($_SESSION['csrf_token'],$d['csrf_token']))order_error('Your session expired. Refresh the page and try again.',403);
if(empty($d['items'])||!is_array($d['items'])||!in_array($d['fulfillment']??'',['Pick-up','Delivery'],true)||!in_array($d['payment']??'',['Cash','GCash','Maya'],true))order_error('Invalid order.');

$branchId=(int)($d['branch_id']??0);
$phone=is_string($d['contact_phone']??null)?trim($d['contact_phone']):'';
$address=is_string($d['address']??null)?trim($d['address']):'';
$lat=is_scalar($d['delivery_lat']??null)?filter_var($d['delivery_lat'],FILTER_VALIDATE_FLOAT):false;
$lng=is_scalar($d['delivery_lng']??null)?filter_var($d['delivery_lng'],FILTER_VALIDATE_FLOAT):false;
$scheduleInput=is_string($d['scheduled_at']??null)?$d['scheduled_at']:'';
$schedule=DateTime::createFromFormat('Y-m-d\TH:i',$scheduleInput);
if(!$schedule)$schedule=DateTime::createFromFormat('Y-m-d\TH:i:s',$scheduleInput);
if($branchId<1||$phone===''||strlen($phone)>30)order_error('Select a branch and enter a valid contact number.');
if(!$schedule||$schedule<=new DateTime())order_error('Select a valid future pickup or delivery time.');
if(strlen($address)>255)order_error('Please shorten your delivery address.');
if($d['fulfillment']==='Delivery'&&(strlen($address)<5||$lat===false||$lng===false||$lat < -90||$lat > 90||$lng < -180||$lng > 180))order_error('Please enter a delivery address and pin your exact location.');

$zoneId=null;$deliveryFee=0.0;$minimumOrder=0.0;$freeOver=null;
$db->begin_transaction();
try{
  $branchQuery=$db->prepare("SELECT id FROM branches WHERE id=? AND available=1 FOR UPDATE");
  $branchQuery->bind_param('i',$branchId);$branchQuery->execute();
  if(!$branchQuery->get_result()->num_rows)order_error('The selected branch is unavailable.');
  if($d['fulfillment']==='Delivery'){
    $zoneId=(int)($d['delivery_zone_id']??0);
    $zoneQuery=$db->prepare("SELECT fee,minimum_order,free_over FROM delivery_zones WHERE id=? AND available=1");
    $zoneQuery->bind_param('i',$zoneId);$zoneQuery->execute();$zone=$zoneQuery->get_result()->fetch_assoc();
    if(!$zone)order_error('Choose an available delivery area.');
    $deliveryFee=(float)$zone['fee'];$minimumOrder=(float)$zone['minimum_order'];$freeOver=$zone['free_over']===null?null:(float)$zone['free_over'];
  }else{
    $zoneId=null;$address='';$lat=null;$lng=null;
  }

  $lines=[];$total=0.0;$party=false;$qtyByProduct=[];
  $productQuery=$db->prepare("SELECT * FROM products WHERE id=? AND available=1");
  $inventoryQuery=$db->prepare("SELECT stock_qty FROM branch_inventory WHERE branch_id=? AND product_id=? FOR UPDATE");
  $reservedQuery=$db->prepare("SELECT COALESCE(SUM(ir.qty),0) reserved FROM inventory_reservations ir JOIN orders o ON o.id=ir.order_id WHERE ir.branch_id=? AND ir.product_id=? AND o.status='Pending'");
  $flavourQuery=$db->prepare("SELECT id FROM flavours WHERE name=? AND available=1");
  $sizeQuery=$db->prepare("SELECT price_adjustment FROM product_sizes WHERE product_id=? AND name=? AND available=1");
  $addonQuery=$db->prepare("SELECT fee FROM ice_cream_addons WHERE name=? AND available=1");
  foreach($d['items'] as $item){
    if(!is_array($item))order_error('Invalid item in cart.');
    $productId=(int)($item['id']??0);$qty=(int)($item['qty']??0);$flavour=is_string($item['flav']??null)?$item['flav']:'';
    $size=is_string($item['size']??null)?trim($item['size']):'Regular';
    $instructions=is_string($item['instructions']??null)?trim($item['instructions']):'';
    $addons=is_array($item['addons']??null)?$item['addons']:[];
    if(strlen($size)>80||strlen($instructions)>500)order_error('Invalid size or special instructions.');
    if($productId<1||$qty<1||$qty>50||strlen($flavour)>200)order_error('Invalid item or quantity.');
    $productQuery->bind_param('i',$productId);$productQuery->execute();$product=$productQuery->get_result()->fetch_assoc();
    if(!$product)order_error('An item is no longer available.');
    if((int)$product['delivery_required']===1&&$d['fulfillment']!=='Delivery')order_error('Party carts must be ordered online for delivery to the event venue.');
    $inventoryQuery->bind_param('ii',$branchId,$productId);$inventoryQuery->execute();$inventory=$inventoryQuery->get_result()->fetch_assoc();
    if(!$inventory)order_error($product['name'].' is not stocked at the selected branch.');
    $reservedQuery->bind_param('ii',$branchId,$productId);$reservedQuery->execute();$reserved=(int)$reservedQuery->get_result()->fetch_assoc()['reserved'];
    $available=(int)$inventory['stock_qty']-$reserved-($qtyByProduct[$productId]??0);
    if($qty>$available)order_error('There is not enough stock for '.$product['name'].' at this branch.');
    $flavours=explode(' + ',$flavour);
    if(count($flavours)!=(int)$product['flavours'])order_error('Choose the flavour for '.$product['name'].'.');
    foreach($flavours as $flavourName){
      $flavourQuery->bind_param('s',$flavourName);$flavourQuery->execute();
      if(!$flavourQuery->get_result()->num_rows)order_error($flavourName.' is not available right now.');
    }
    if($product['category']==='Party')$party=true;
    $sizeQuery->bind_param('is',$productId,$size);$sizeQuery->execute();
    $sizeRow=$sizeQuery->get_result()->fetch_assoc();
    if(!$sizeRow)order_error('Choose a valid size for '.$product['name'].'.');
    $validatedAddons=[];
    $addonTotal=0.0;
    foreach($addons as $addonName){
      if(!is_string($addonName)||strlen($addonName)>80)order_error('Invalid topping or add-on.');
      if(in_array($addonName,$validatedAddons,true))continue;
      $addonQuery->bind_param('s',$addonName);$addonQuery->execute();
      $addonRow=$addonQuery->get_result()->fetch_assoc();
      if(!$addonRow)order_error($addonName.' is no longer available.');
      $validatedAddons[]=$addonName;$addonTotal+=(float)$addonRow['fee'];
    }
    $addonText=implode(', ',array_slice($validatedAddons,0,10));
    $price=(float)$product['price']+(float)$sizeRow['price_adjustment']+$addonTotal;
    $lines[]=[$product,implode(' + ',$flavours),$qty,$size,$addonText,$instructions,$price];
    $total+=$price*$qty;$qtyByProduct[$productId]=($qtyByProduct[$productId]??0)+$qty;
  }
  if($total>99999999.99)order_error('The order total is above the checkout limit. Please reduce the cart quantity.');
  if($total<$minimumOrder)order_error('Your order does not meet the minimum for this delivery area.');
  if($freeOver!==null&&$total>=$freeOver)$deliveryFee=0.0;
  $eventDate=null;
  if($party){
    $eventDate=is_string($d['event_date']??null)?$d['event_date']:'';
    $parsedDate=DateTime::createFromFormat('!Y-m-d',$eventDate);
    if(!$parsedDate||$parsedDate->format('Y-m-d')!==$eventDate||$eventDate<date('Y-m-d'))order_error('Please choose a valid event date for your party order.');
  }
  $promoCode=is_string($d['promo_code']??null)?strtoupper(trim($d['promo_code'])):'';
  if(strlen($promoCode)>40)order_error('Invalid promo code.');
  $promotion=calculate_promotion($db,$promoCode,$total,$deliveryFee,array_map(static function($line){return ['price'=>(float)$line[6],'qty'=>$line[2]];},$lines),true);
  if($promotion['error'])order_error($promotion['error']);

  $pointsRedeemed=(int)($d['points_redeemed']??0);$pointsDiscount=0.0;
  if($pointsRedeemed<0)order_error('Invalid loyalty points amount.');
  if($pointsRedeemed>0){
    $accountPoints=$db->prepare("SELECT points FROM loyalty_accounts WHERE user_id=? FOR UPDATE");$accountPoints->bind_param('i',$userId);$accountPoints->execute();
    $balance=(int)($accountPoints->get_result()->fetch_assoc()['points']??0);
    $minimumRedeem=(int)setting_value($db,'loyalty_min_redeem','10');$valuePerPoint=(float)setting_value($db,'loyalty_value_per_point','1');
    if($pointsRedeemed<$minimumRedeem||$pointsRedeemed>$balance||$valuePerPoint<=0)order_error('The selected loyalty points cannot be redeemed.');
    $maxRedeem=(int)floor(max(0,$total+$deliveryFee-$promotion['discount'])/$valuePerPoint);
    if($pointsRedeemed>$maxRedeem)order_error('Redeem fewer points so the discount does not exceed your order balance.');
    $pointsDiscount=round($pointsRedeemed*$valuePerPoint,2);
    if($pointsDiscount<=0)order_error('No balance is available to discount with points.');
  }
  $discount=round($promotion['discount']+$pointsDiscount,2);
  $grandTotal=round($total+$deliveryFee-$discount,2);
  if($grandTotal<0||$grandTotal>99999999.99)order_error('The calculated order total is invalid.');

  $orderNo='JM-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
  $scheduledAt=$schedule->format('Y-m-d H:i:s');$paymentRef=substr(is_string($d['pay_ref']??null)?trim($d['pay_ref']):'',0,60);
  $paymentStatus='Unpaid';$promoCodeForOrder=$promotion['id']?$promotion['code']:null;
  $insert=$db->prepare("INSERT INTO orders(order_no,user_id,branch_id,delivery_zone_id,customer_phone,fulfillment,address,delivery_lat,delivery_lng,event_date,scheduled_at,payment,pay_ref,payment_status,delivery_fee,discount_amount,promo_code,points_redeemed,subtotal,total) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  $insert->bind_param('siiisssddsssssddsidd',$orderNo,$userId,$branchId,$zoneId,$phone,$d['fulfillment'],$address,$lat,$lng,$eventDate,$scheduledAt,$d['payment'],$paymentRef,$paymentStatus,$deliveryFee,$discount,$promoCodeForOrder,$pointsRedeemed,$total,$grandTotal);
  $insert->execute();$orderId=$db->insert_id;
  $itemInsert=$db->prepare("INSERT INTO order_items(order_id,product_id,name,flavour,size_name,addons,instructions,price,qty) VALUES(?,?,?,?,?,?,?,?,?)");
  $reservationInsert=$db->prepare("INSERT INTO inventory_reservations(order_id,branch_id,product_id,qty) VALUES(?,?,?,?)");
  foreach($lines as [$product,$flavour,$qty,$size,$addonText,$instructions,$price]){
    $productId=(int)$product['id'];$name=$product['name'];
    $itemInsert->bind_param('iisssssdi',$orderId,$productId,$name,$flavour,$size,$addonText,$instructions,$price,$qty);$itemInsert->execute();
  }
  foreach($qtyByProduct as $productId=>$qty){$reservationInsert->bind_param('iiii',$orderId,$branchId,$productId,$qty);$reservationInsert->execute();}
  if($pointsRedeemed>0){
    $deduct=$db->prepare("UPDATE loyalty_accounts SET points=points-? WHERE user_id=? AND points>=?");$deduct->bind_param('iii',$pointsRedeemed,$userId,$pointsRedeemed);$deduct->execute();
    if($deduct->affected_rows!==1)throw new RuntimeException('Loyalty balance changed during checkout.');
    $ledger=$db->prepare("INSERT INTO loyalty_transactions(user_id,order_id,kind,points,note) VALUES(?,?,'redeemed',?,?)");
    $negativePoints=-$pointsRedeemed;$note='Points redeemed for order '.$orderNo;$ledger->bind_param('iiis',$userId,$orderId,$negativePoints,$note);$ledger->execute();
  }
  if($promotion['id']){
    $use=$db->prepare("INSERT INTO promotion_uses(promotion_id,order_id,user_id,discount) VALUES(?,?,?,?)");
    $use->bind_param('iiid',$promotion['id'],$orderId,$userId,$promotion['discount']);$use->execute();
  }
  $payment=$db->prepare("INSERT INTO payment_transactions(order_id,method,reference_no,amount,status) VALUES(?,?,?,?,?)");
  $payment->bind_param('issds',$orderId,$d['payment'],$paymentRef,$grandTotal,$paymentStatus);$payment->execute();
  notify_customer($db,$userId,'Order placed','Your order '.$orderNo.' was placed and is awaiting confirmation.',$orderId);
  $db->commit();
  echo json_encode(['ok'=>true,'order_no'=>$orderNo,'total'=>$grandTotal]);
}catch(Throwable $error){
  $db->rollback();
  if($error instanceof RuntimeException){error_log('JONMELT order placement failed: '.$error->getMessage());order_error('Checkout changed while processing. Please review your cart and try again.',409);}
  error_log('JONMELT order placement failed: '.$error->getMessage());
  order_error('We could not place your order right now. Please try again later.',500);
}
