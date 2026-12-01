<?php
declare(strict_types=1);

/**
 * Customer order actions - isolated integration checks.
 * Requires BANHANG_TEST_MODE=1, CLI and a *_test/_testing/_ci database.
 */
require dirname(__DIR__) . '/app.php';

function action_ok(bool $test, string $message): void
{
    if (!$test) throw new RuntimeException('FAILED: '.$message);
    echo "OK: {$message}\n";
}
function action_refuses(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (DomainException $e) {
        echo "OK: refused {$message}\n";
        return;
    }
    throw new RuntimeException('FAILED: permitted '.$message);
}

$runId = strtoupper(bin2hex(random_bytes(4)));
$orderIds = [];
$userIds = [];
$categoryId = null;
$productId = null;

try {
    run('INSERT INTO tbl_danhmuc(tendanhmuc,thutu) VALUES (?,999)',["Action Test {$runId}"]);
    $categoryId = (int)db()->lastInsertId();
    run("INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc)
         VALUES (?,?,1250000,10,'ip15.jpg','','',1,?)",
         ["Action Product {$runId}","ACTION-{$runId}",$categoryId]);
    $productId=(int)db()->lastInsertId();

    foreach (['owner','other'] as $role) {
        run('INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai) VALUES (?,?,?,?,?)',
            ["{$role} {$runId}","{$role}_{$runId}@example.com",'CI address',
            password_hash('Password123456!',PASSWORD_DEFAULT),'0901111222']);
        $userIds[$role]=(int)db()->lastInsertId();
    }
    $ownerId=$userIds['owner'];
    $otherId=$userIds['other'];

    $makeOrder=static function(string $suffix, string $payment='COD', string $status='PENDING') use
        ($runId,$ownerId,$productId,&$orderIds): array {
        $code="CA{$runId}{$suffix}";
        run('INSERT INTO tbl_orders(order_code,user_id,customer_name,phone,delivery_address,total_amount,payment_method,order_status)
             VALUES (?,?,?,?,?,?,?,?)',
            [$code,$ownerId,'CI Owner','0901111222','CI address',1250000,$payment,$status]);
        $id=(int)db()->lastInsertId();
        $orderIds[]=$id;
        run("INSERT INTO tbl_order_items(order_id,product_id,product_name,variant_label,unit_price,quantity)
             VALUES (?,?,'Action Product','BASE',1250000,1)",[$id,$productId]);
        run('UPDATE tbl_sanpham SET soluong=soluong-1 WHERE id_sanpham=?',[$productId]);
        return ['id'=>$id,'code'=>$code];
    };

    // 1: customer-owned COD order cancels exactly once, with inventory ledger.
    $cod=$makeOrder('COD');
    $before=(int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$productId])['soluong'];
    action_refuses(fn()=>customer_cancel_order($cod['code'],$otherId,'Đặt nhầm đơn hàng'),'other user cancels order');
    $result=customer_cancel_order($cod['code'],$ownerId,'Đặt nhầm đơn hàng');
    action_ok($result==='CANCELLED','COD PENDING order cancelled by owner');
    action_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$productId])['soluong']===$before+1,'stock restored exactly once');
    action_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$cod['id']])['order_status']==='CANCELLED','order stored as CANCELLED');
    action_refuses(fn()=>customer_cancel_order($cod['code'],$ownerId,'Đặt nhầm đơn hàng'),'second customer cancellation');
    action_ok((int)row("SELECT COUNT(*) AS n FROM tbl_inventory_movements WHERE order_id=? AND movement_type='ORDER_CANCEL_RESTORE'",[$cod['id']])['n']===1,'one restore ledger entry');
    action_refuses(fn()=>customer_change_payment_method($cod['code'],$ownerId,'BANK'),'change payment after cancellation');

    // All PENDING orders cancel immediately, including bank transfer reports and paid orders.
    $unpaidBank=$makeOrder('BNK','BANK');
    action_ok(customer_cancel_order($unpaidBank['code'],$ownerId,'Đặt nhầm đơn hàng')==='CANCELLED','unpaid BANK cancels immediately without extra checkbox');

    // Payment switch stays restricted, and reported funds remain preserved after cancellation.
    $switch=$makeOrder('SW');
    action_refuses(fn()=>customer_change_payment_method($switch['code'],$otherId,'BANK'),'other user changes payment');
    customer_change_payment_method($switch['code'],$ownerId,'BANK');
    $snap=order_payment_snapshot($switch['id']);
    customer_change_payment_method($switch['code'],$ownerId,'COD');
    customer_change_payment_method($switch['code'],$ownerId,'BANK');
    action_ok(order_payment_snapshot($switch['id'])===$snap,'BANK details remain immutable on repeated switch');
    report_bank_transfer($switch['code'],$ownerId,'Đã chuyển tiền rồi');
    action_refuses(fn()=>customer_change_payment_method($switch['code'],$ownerId,'COD'),'cannot switch after customer bank report');
    action_ok(customer_cancel_order($switch['code'],$ownerId,'Muốn hủy sau khi chuyển khoản')==='CANCELLED','reported BANK cancels immediately');
    $after=row('SELECT * FROM tbl_orders WHERE id=?',[$switch['id']]);
    action_ok($after['order_status']==='CANCELLED'&&$after['payment_review_status']==='REPORTED'&&$after['payment_status']==='UNPAID','payment report preserved for manual reconciliation');
    action_ok((int)row('SELECT COUNT(*) AS n FROM tbl_order_cancel_requests WHERE order_id=?',[$switch['id']])['n']===0,'no new approval request');
    action_refuses(fn()=>report_bank_transfer($switch['code'],$ownerId,'Báo lại'),'bank reporting blocked after cancellation');
    action_refuses(fn()=>update_order_status($switch['id'],1,'CONFIRMED'),'Admin cannot confirm cancelled order');
    action_refuses(fn()=>customer_cancel_order($switch['code'],$ownerId,'Hủy lần hai'),'repeat cancellation blocked');

    // Once Admin confirms, customer cannot cancel, submit a request or restore stock.
    foreach(['CONFIRMED','PREPARING','SHIPPING','COMPLETED'] as $status) {
        $locked=$makeOrder(substr($status,0,4),'COD',$status);
        $before=(int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$productId])['soluong'];
        $opts=customer_order_action_options(row('SELECT * FROM tbl_orders WHERE id=?',[$locked['id']]));
        action_ok(!$opts['can_cancel']&&!$opts['can_request_cancel']&&!$opts['can_change_payment'],'no customer actions for '.$status);
        action_refuses(fn()=>customer_cancel_order($locked['code'],$ownerId,'Không còn nhu cầu mua'),'customer cancellation after '.$status);
        action_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$productId])['soluong']===$before,'rejected cancellation leaves stock unchanged');
        action_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$locked['id']])['order_status']===$status,'status unchanged');
    }
    $confirmed=$makeOrder('ADV','COD');
    update_order_status($confirmed['id'],1,'CONFIRMED');
    action_refuses(fn()=>customer_cancel_order($confirmed['code'],$ownerId,'Đổi ý sau xác nhận'),'stale customer page cannot cancel confirmed order');
    update_order_status($confirmed['id'],1,'PREPARING');
    action_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$confirmed['id']])['order_status']==='PREPARING','admin can continue fulfillment');

    $paid=$makeOrder('PAID','BANK');
    run("UPDATE tbl_orders SET payment_status='PAID',payment_review_status='VERIFIED',payment_verified_at=NOW() WHERE id=?",[$paid['id']]);
    $beforeRevenue=revenue_report_data()['totals']['paid_total'];
    action_ok(customer_cancel_order($paid['code'],$ownerId,'Đã thanh toán nhưng muốn hủy')==='CANCELLED','paid pending order cancels immediately');
    $after=row('SELECT * FROM tbl_orders WHERE id=?',[$paid['id']]);
    action_ok($after['order_status']==='CANCELLED'&&$after['payment_status']==='PAID'&&$after['payment_review_status']==='VERIFIED','payment receipt remains recorded, no fake refund');
    action_ok(revenue_report_data()['totals']['paid_total']===$beforeRevenue-1250000,'cancelled paid order excluded from sales revenue');
    action_ok(payment_state_summary($after)['tone']==='warning','cancelled paid order has refund review warning, not payment success');

    // Historical pending requests are resolved by immediate cancellation.
    $legacy=$makeOrder('LEG','COD');
    run('INSERT INTO tbl_order_cancel_requests(order_id,user_id,reason) VALUES (?,?,?)',[$legacy['id'],$ownerId,'Yêu cầu cũ']);
    action_ok(customer_cancel_order($legacy['code'],$ownerId,'Hủy đơn theo quy trình mới')==='CANCELLED','legacy pending request no longer delays cancellation');
    action_ok(row('SELECT status FROM tbl_order_cancel_requests WHERE order_id=?',[$legacy['id']])['status']==='APPROVED','legacy request resolved without duplicate stock restore');

    // 6: missing cancellation-request table still degrades gracefully.
    // 6: missing tbl_order_cancel_requests table degrades gracefully instead of crashing order detail / Admin.
    $fallbackOrder=$makeOrder('FBK','COD','CONFIRMED');
    $tmpTable='tbl_order_cancel_requests_bak_'.bin2hex(random_bytes(4));
    db()->exec("RENAME TABLE tbl_order_cancel_requests TO `{$tmpTable}`");
    try {
        $missing=false;
        action_ok(find_order_cancel_request($fallbackOrder['id'],$missing)===null && $missing===true,'missing table returns null safely');
        $missingCount=false;
        action_ok(pending_cancel_requests_count($missingCount)===0 && $missingCount===true,'missing table count returns 0 safely');
        $missingMap=false;
        action_ok(pending_cancel_request_order_ids([$fallbackOrder['id']],$missingMap)===[] && $missingMap===true,'missing table map returns empty safely');
        action_refuses(fn()=>customer_cancel_order($fallbackOrder['code'],$ownerId,'Không còn nhu cầu mua'),'missing table returns DomainException on cancel request');
        action_refuses(fn()=>admin_decline_cancel_request($fallbackOrder['id'],1,'Chưa thể hủy lúc này'),'missing table returns DomainException on admin decline');
        update_order_status($fallbackOrder['id'],1,'PREPARING');
        action_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$fallbackOrder['id']])['order_status']==='PREPARING','order status update works without cancel table');
    } finally {
        db()->exec("RENAME TABLE `{$tmpTable}` TO tbl_order_cancel_requests");
    }

    echo "Customer order action tests PASSED\n";
} finally {
    foreach ($orderIds as $id) {
        run('DELETE FROM tbl_order_cancel_requests WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_inventory_movements WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_order_payment_details WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_email_outbox WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_notifications WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_order_status_history WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_payment_events WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_order_items WHERE order_id=?',[$id]);
        run('DELETE FROM tbl_orders WHERE id=?',[$id]);
    }
    foreach ($userIds as $id) {
        run('DELETE FROM tbl_email_outbox WHERE user_id=?',[$id]);
        run('DELETE FROM tbl_notifications WHERE user_id=?',[$id]);
        run('DELETE FROM tbl_dangky WHERE id_dangky=?',[$id]);
    }
    if ($productId!==null) {
        run('DELETE FROM tbl_inventory_movements WHERE product_id=?',[$productId]);
        run('DELETE FROM tbl_product_variants WHERE product_id=?',[$productId]);
        run('DELETE FROM tbl_sanpham WHERE id_sanpham=?',[$productId]);
    }
    if ($categoryId!==null) run('DELETE FROM tbl_danhmuc WHERE id_danhmuc=?',[$categoryId]);
}
