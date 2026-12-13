<?php
declare(strict_types=1);
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/chat_service.php';
require dirname(__DIR__).'/chat_shop_agent.php';
require dirname(__DIR__).'/chat_agent_tools.php';

function agent_ok(bool $ok,string $name):void {if(!$ok)throw new RuntimeException('FAILED: '.$name);echo "PASS agent ".$name."\n";}
function agent_refuses(callable $f,string $name):void {try{$f();}catch(DomainException $e){agent_ok(true,$name);return;}throw new RuntimeException('FAILED: allowed '.$name);}

if(PHP_SAPI!=='cli'||getenv('BANHANG_TEST_MODE')!=='1'||!preg_match('/_(test|testing|ci)$/',getenv('DB_NAME')?:''))throw new RuntimeException('Isolated database required.');
$tag=bin2hex(random_bytes(5));$cat=0;$pid=0;$uid=0;$orderId=0;$original=$_SESSION;
try{
    run('INSERT INTO tbl_danhmuc(tendanhmuc,thutu) VALUES (?,999)',['Laptop Agent '.$tag]);
    $cat=(int)db()->lastInsertId();
    run('INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc) VALUES (?,?,1500000,5,?,?,?,1,?)',['Agent Laptop '.$tag,'AGENT-'.$tag,'ip15.jpg','','',$cat]);
    $pid=(int)db()->lastInsertId();
    run('INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai) VALUES (?,?,?,?,?)',['Agent Tester','agent-'.$tag.'@example.invalid','Địa chỉ kiểm thử riêng biệt',password_hash('Agent-test12345!',PASSWORD_DEFAULT),'0901111222']);
    $uid=(int)db()->lastInsertId();
    $_SESSION['customer_id']=$uid;$_SESSION['cart']=[];
    $p=bh_chat_principal('shop');$guest=['role'=>'guest','id'=>0];$admin=['role'=>'admin','id'=>1];$s=[];
    agent_ok($p['id']===$uid,'trusted session principal');
    agent_ok(!bh_agent_allowed($admin),'admin cannot invoke shop writes');
    agent_ok(bh_agent_command($admin,'Đặt hàng COD',[],$s)===null,'admin command not routed');
    agent_ok(!isset(bh_agent_checkout($guest,$s,'COD')['agent_confirmation']),'guest cannot order');
    $r=bh_agent_prepare_cart($p,$s,'add',$pid,'BASE',2);$t=$r['agent_confirmation']['token'];
    agent_ok($_SESSION['cart']===[],'preview has no mutation');
    agent_refuses(fn()=>bh_agent_confirm($guest,$s,$t,true),'token scoped to principal');
    agent_refuses(fn()=>bh_agent_confirm($p,$s,str_repeat('a',48),true),'unrecognized token');
    $r=bh_agent_confirm($p,$s,$t,true);
    $k=cart_key($pid,'BASE');
    agent_ok($_SESSION['cart'][$k]===2,'cart added');
    bh_agent_confirm($p,$s,$t,true);
    agent_ok($_SESSION['cart'][$k]===2,'cart confirm replay idempotent');
    agent_refuses(fn()=>bh_agent_prepare_cart($p,$s,'add',$pid,'BASE',4),'aggregate quantity exceeds stock');
    $r=bh_agent_prepare_cart($p,$s,'set',$pid,'BASE',3);$t=$r['agent_confirmation']['token'];
    run('UPDATE tbl_sanpham SET giasp=1600000 WHERE id_sanpham=?',[$pid]);
    agent_refuses(fn()=>bh_agent_confirm($p,$s,$t,true),'changed price invalidates preview');
    agent_ok($_SESSION['cart'][$k]===2,'stale preview leaves cart unchanged');
    $r=bh_agent_checkout($p,$s,'COD');$t=$r['agent_confirmation']['token'];
    agent_refuses(fn()=>bh_agent_confirm($p,$s,$t,false),'checkout requires explicit acknowledgment');
    agent_ok((int)row('SELECT COUNT(*) AS n FROM tbl_orders WHERE user_id=?',[$uid])['n']===0,'no order before confirm');
    $r=bh_agent_confirm($p,$s,$t,true);
    $o=row('SELECT * FROM tbl_orders WHERE user_id=?',[$uid]);$orderId=(int)$o['id'];$code=$o['order_code'];
    agent_ok($o['payment_status']==='UNPAID'&&(int)$o['total_amount']===3200000,'COD order and exact price');
    agent_ok(empty($_SESSION['cart']),'cart cleared after checkout');
    agent_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['soluong']===3,'stock deducted');
    bh_agent_confirm($p,$s,$t,true);
    agent_ok((int)row('SELECT COUNT(*) AS n FROM tbl_orders WHERE user_id=?',[$uid])['n']===1,'checkout replay has one order');
    agent_refuses(fn()=>bh_agent_order(['role'=>'customer','id'=>$uid+100000],$code,false),'ownership enforced');
    $r=bh_agent_prepare_order($p,$s,'cancel',$o,'Đặt nhầm sản phẩm');$t=$r['agent_confirmation']['token'];
    agent_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$orderId])['order_status']==='PENDING','cancel preview does not mutate');
    bh_agent_confirm($p,$s,$t,true);bh_agent_confirm($p,$s,$t,true);
    agent_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['soluong']===5,'cancel restores stock once');
    agent_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$orderId])['order_status']==='CANCELLED','order cancelled');
    $r=bh_agent_reorder($p,$s,row('SELECT * FROM tbl_orders WHERE id=?',[$orderId]));$t=$r['agent_confirmation']['token'];
    agent_ok(empty($_SESSION['cart']),'reorder preview does not mutate');
    bh_agent_confirm($p,$s,$t,true);
    agent_ok($_SESSION['cart'][$k]===2,'reorder uses previous quantity');
    $view=bh_agent_cart_view($p);
    agent_ok(count($view['agent_cart_lines'])===1,'cart controls use exact row');
    $r=bh_agent_prepare_line($p,$s,$k,1,$view['agent_cart_signature']);$t=$r['agent_confirmation']['token'];
    bh_agent_confirm($p,$s,$t,true);
    agent_ok($_SESSION['cart'][$k]===1,'exact row quantity update');
    agent_refuses(fn()=>bh_agent_prepare_line($p,$s,$k,0,$view['agent_cart_signature']),'stale row signature rejected');
    run('UPDATE tbl_sanpham SET tinhtrang=0 WHERE id_sanpham=?',[$pid]);
    $view=bh_agent_cart_view($p);
    agent_ok($view['agent_cart_lines'][0]['error']!==''&&!$view['agent_payment_choice'],'withdrawn row visible but checkout disabled');
    $r=bh_agent_prepare_line($p,$s,$k,0,$view['agent_cart_signature']);
    bh_agent_confirm($p,$s,$r['agent_confirmation']['token'],true);
    agent_ok(empty($_SESSION['cart']),'withdrawn row removable');
    run('UPDATE tbl_sanpham SET tinhtrang=1 WHERE id_sanpham=?',[$pid]);
    $_SESSION['cart']=[$k=>1];
    bh_agent_checkout($p,$s,'');
    $r=bh_agent_command($p,'COD',[],$s);
    agent_ok(isset($r['agent_confirmation']),'payment method followup builds preview');
    $r=bh_agent_batch($p,$s,[['id'=>$pid,'variant'=>'BASE','qty'=>1],['id'=>$pid,'variant'=>'BASE','qty'=>1]]);
    agent_ok($_SESSION['cart'][$k]===1,'batch preview no mutation');
    bh_agent_confirm($p,$s,$r['agent_confirmation']['token'],true);
    agent_ok($_SESSION['cart'][$k]===3,'batch adds both lines atomically');
    agent_refuses(fn()=>bh_agent_batch($p,$s,[['id'=>$pid,'variant'=>'BASE','qty'=>4]]),'batch stock validated');
    $tool=['choices'=>[['message'=>['tool_calls'=>[['function'=>['name'=>'prepare_cart_batch','arguments'=>json_encode(['items'=>[['id'=>$pid,'variant'=>'BASE','qty'=>1]]])]]]]]]];
    agent_ok(bh_agent_parse_tool($tool,[$pid])[0]['id']===$pid,'native tool args validated');
    agent_ok(bh_agent_parse_tool($tool,[$pid+1])===null,'tool hallucinated ID rejected');
    agent_ok(bh_agent_public_phrase('Mua điện thoại giao về địa chỉ của tôi')===null,'private request excluded from AI');
    agent_refuses(fn()=>bh_admin_agent_authorize($p),'customer cannot authorize admin agent');
    $catalog=[['id'=>1,'name'=>'Samsung Galaxy A16'],['id'=>2,'name'=>'Samsung Galaxy A36']];
    agent_ok(bh_agent_resolve('lay cai thu hai',$catalog,['agent_products'=>[1,2]],[])[0]['id']===2,'ordinal context');
    agent_ok(count(bh_agent_resolve('them samsung galaxy a16 va samsung galaxy a36',$catalog,[],[]))===2,'ambiguous multiple models not silently selected');
}finally{
    if($uid){
        run('DELETE FROM tbl_email_outbox WHERE user_id=?',[$uid]);
        run('DELETE FROM tbl_notifications WHERE user_id=?',[$uid]);
        run('DELETE FROM tbl_inventory_movements WHERE product_id=?',[$pid]);
        run('DELETE FROM tbl_orders WHERE user_id=?',[$uid]);
        run('DELETE FROM tbl_dangky WHERE id_dangky=?',[$uid]);
    }
    if($pid)run('DELETE FROM tbl_sanpham WHERE id_sanpham=?',[$pid]);
    if($cat)run('DELETE FROM tbl_danhmuc WHERE id_danhmuc=?',[$cat]);
    $_SESSION=$original;
}
