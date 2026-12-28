<?php
/** Shared commerce helpers. All money totals are recalculated on the server. */
function create_order(array $data): int {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $customerId = null;
        if (!empty($data['email'])) {
            $find = $pdo->prepare('SELECT id FROM customers WHERE email=? LIMIT 1');
            $find->execute([$data['email']]);
            $customerId = $find->fetchColumn() ?: null;
            if ($customerId) {
                $pdo->prepare('UPDATE customers SET name=?, phone=? WHERE id=?')->execute([$data['customer_name'],$data['phone'],$customerId]);
            } else {
                $pdo->prepare('INSERT INTO customers(name,email,phone) VALUES(?,?,?)')->execute([$data['customer_name'],$data['email'],$data['phone']]);
                $customerId = (int)$pdo->lastInsertId();
            }
        }
        $ids = array_map('intval', array_keys($data['items']));
        if (!$ids) throw new RuntimeException('Please add at least one menu item.');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $q = $pdo->prepare("SELECT id,name,price,is_available FROM menu_items WHERE id IN ($marks)");
        $q->execute($ids); $menu = [];
        foreach ($q->fetchAll() as $item) $menu[(int)$item['id']] = $item;
        $subtotal = 0; $lines = [];
        foreach ($data['items'] as $id => $qty) {
            $id=(int)$id; $qty=max(0,min(30,(int)$qty));
            if (!$qty) continue;
            if (!isset($menu[$id]) || !(int)$menu[$id]['is_available']) throw new RuntimeException('One selected menu item is no longer available.');
            $price=(float)$menu[$id]['price']; $line=$price*$qty; $subtotal += $line;
            $lines[]=['id'=>$id,'name'=>$menu[$id]['name'],'price'=>$price,'qty'=>$qty,'total'=>$line];
        }
        if (!$lines) throw new RuntimeException('Please select at least one available item.');
        $discount=0; $couponId=null;
        if (!empty($data['coupon'])) {
            $c=$pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) AND (usage_limit IS NULL OR used_count<usage_limit) LIMIT 1");
            $c->execute([strtoupper(trim($data['coupon']))]); $coupon=$c->fetch();
            if ($coupon && $subtotal >= (float)$coupon['min_order']) {
                $discount = $coupon['discount_type']==='percent' ? $subtotal*(float)$coupon['discount_value']/100 : (float)$coupon['discount_value'];
                $discount=min($subtotal,$discount); $couponId=(int)$coupon['id'];
            }
        }
        $taxRate=max(0,min(20,(float)setting('tax_rate','0'))); $tax=($subtotal-$discount)*$taxRate/100; $total=max(0,$subtotal-$discount+$tax);
        $tipRate=in_array((int)($data['tip_percent']??0),[10,15,18,20],true)?(int)$data['tip_percent']:0;
        $tip=round(($subtotal-$discount)*$tipRate/100,2);
        $type=in_array($data['order_type'],['delivery','pickup','dine_in'],true)?$data['order_type']:'pickup';
        $fee=$type==='delivery'?max(0,(float)setting('delivery_fee','0')):0; $total=round($total+$tip+$fee,2);
        $method=in_array($data['payment_method'],['pay_at_restaurant','cash_on_delivery','stripe','paypal','square'],true)?$data['payment_method']:'pay_at_restaurant';
        $number='CW-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $st=$pdo->prepare("INSERT INTO orders(order_number,customer_id,customer_name,email,phone,order_type,delivery_address,requested_at,special_instructions,subtotal,tax_amount,discount_amount,total_amount,payment_method,payment_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $st->execute([$number,$customerId,$data['customer_name'],$data['email']?:null,$data['phone'],$type,$type==='delivery'?$data['delivery_address']:null,($data['requested_at']??'')!=='' ? $data['requested_at'] : null,$data['special_instructions']?:null,$subtotal,$tax,$discount,$total,$method, in_array($method,['stripe','paypal','square'],true)?'pending':'unpaid']);
        $orderId=(int)$pdo->lastInsertId();
        $ins=$pdo->prepare('INSERT INTO order_items(order_id,menu_item_id,item_name,unit_price,quantity,line_total) VALUES(?,?,?,?,?,?)');
        foreach($lines as $line) $ins->execute([$orderId,$line['id'],$line['name'],$line['price'],$line['qty'],$line['total']]);
        if($couponId) $pdo->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=?')->execute([$couponId]);
        $pdo->prepare('INSERT INTO activity_logs(actor,action,details,ip_address) VALUES(?,?,?,?)')->execute([$data['customer_name'],'order_created',$number,$_SERVER['REMOTE_ADDR']??null]);
        $pdo->prepare('UPDATE orders SET tip_amount=?, delivery_fee=? WHERE id=?')->execute([$tip,$fee,$orderId]);
        $pdo->commit(); return $orderId;
    } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function order_statuses(): array { return ['new','accepted','preparing','ready','out_for_delivery','completed','rejected','cancelled']; }
