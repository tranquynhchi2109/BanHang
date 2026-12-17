<?php
declare(strict_types=1);
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/chat_service.php';
require dirname(__DIR__).'/chat_shop_agent.php';
require dirname(__DIR__).'/chat_agent_tools.php';

function agent_ok(bool $ok,string $name):void {if(!$ok)throw new RuntimeException('FAILED: '.$name);echo "PASS agent ".$name."\n";}
function agent_refuses(callable $f,string $name):void {try{$f();}catch(DomainException $e){agent_ok(true,$name);return;}throw new RuntimeException('FAILED: allowed '.$name);}

if(PHP_SAPI!=='cli'||getenv('BANHANG_TEST_MODE')!=='1'||!preg_match('/_(test|testing|ci)$/',getenv('DB_NAME')?:''))throw new RuntimeException('Isolated database required.');
$tag=strtr(bin2hex(random_bytes(5)),'0123456789','ghijklmnop');$cat=0;$pid=0;$uid=0;$orderId=0;$adminId=0;$pid2=0;$original=$_SESSION;
try{
    run('INSERT INTO tbl_danhmuc(tendanhmuc,thutu) VALUES (?,999)',['Laptop Agent '.$tag]);
    $cat=(int)db()->lastInsertId();
    run('INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc) VALUES (?,?,1500000,5,?,?,?,1,?)',['Agent Laptop '.$tag,'AGENT-'.$tag,'ip15.jpg','','',$cat]);
    $pid=(int)db()->lastInsertId();
    run('INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai) VALUES (?,?,?,?,?)',['Agent Tester','agent-'.$tag.'@example.invalid','Địa chỉ kiểm thử riêng biệt',password_hash('Agent-test12345!',PASSWORD_DEFAULT),'0901111222']);
    $uid=(int)db()->lastInsertId();
    bind_customer_session($uid,row('SELECT matkhau FROM tbl_dangky WHERE id_dangky=?',[$uid])['matkhau']);$_SESSION['cart']=[];
    $p=bh_chat_principal('shop');$guest=['role'=>'guest','id'=>0];$admin=['role'=>'admin','id'=>1];$s=[];
    agent_ok($p['id']===$uid,'trusted session principal');
    agent_ok(!bh_agent_allowed($admin),'admin cannot invoke shop writes');
    agent_ok(bh_agent_command($admin,'Đặt hàng COD',[],$s)===null,'admin command not routed');
    agent_ok(!isset(bh_agent_checkout($guest,$s,'COD')['agent_confirmation']),'guest cannot order');


    // Generated wording variations: intent accuracy is distinct from E2E checks.
    $families=[
      'delegate'=>['đặt 1 đơn hàng radom','đặt một đơn random','tạo một đơn ngẫu nhiên','mua đại cái gì đó dưới 5 củ','chọn hộ tao','tự chọn đi','mua một sản phẩm bất kỳ','đặt đơn ramdom'],
      'purchase'=>['đặt hàng tất cả','đặt một đơn hàng','đặt đơn mới','tạo đơn hàng','mua ngay điện thoại','đặt hàng COD','đặt hết giỏ hàng','chốt đơn'],
      'order_read'=>['đơn hồi nãy tới đâu rồi','xem đơn hàng của tôi','tra cứu đơn mới nhất','kiểm tra đơn đang giao','đơn hàng của mình','đơn vừa đặt tới đâu rồi','theo dõi đơn hôm trước','đơn gần nhất'],
      'withdraw'=>['thôi đéo mua nữa','không muốn đặt hàng','thôi không đặt nữa','đừng mua nữa','thôi ko mua nữa','không mua đâu','bỏ qua','đổi ý rồi'],
      'order_write'=>['hủy đơn gần nhất','hủy đơn hàng của tôi','mua lại đơn cũ','đặt lại đơn hôm trước','đổi phương thức thanh toán','đổi thanh toán sang COD','báo đã chuyển khoản','hủy đơn này'],
      'howto'=>['làm sao đặt hàng','cách đặt đơn','hướng dẫn đặt hàng','đặt hàng như thế nào','làm sao hủy đơn','có thể hủy đơn không','ví dụ đặt một đơn random','nếu muốn mua lại đơn cũ']
    ];
    $prefixes=['','Ê, ','Nhờ bạn ','Mời bạn ','Shop ơi, '];
    $intentChecks=0;
    foreach($families as $expected=>$phrases)foreach($phrases as $phrase)foreach($prefixes as $prefix){
        $actual=bh_chat_intent($prefix.$phrase);
        if($actual!==$expected)throw new RuntimeException('Intent mismatch: '.$prefix.$phrase.' expected='.$expected.' got='.$actual);
        $intentChecks++;
    }
    agent_ok($intentChecks===240,'240 Vietnamese intent variations');
    $randomState=[];$beforeCart=$_SESSION['cart'];$beforeOrders=(int)row('SELECT COUNT(*) AS n FROM tbl_orders WHERE user_id=?',[$uid])['n'];
    $r=bh_agent_route_shop($p,'mời bạn đặt 1 đơn hàng radom',['allow_ai'=>false],$randomState);
    agent_ok(empty($r['agent_orders'])&&!empty($r['agent_payment_choice'])&&isset($randomState['agent_followup']['selected']),'random order selects actual product not existing orders');
    $r=bh_agent_route_shop($p,'COD',[],$randomState);
    agent_ok(isset($r['agent_checkout_draft'],$r['agent_confirmation'])&&count($r['agent_checkout_draft']['lines'])===1,'random order requires confirmation');
    agent_ok($_SESSION['cart']===$beforeCart&&(int)row('SELECT COUNT(*) AS n FROM tbl_orders WHERE user_id=?',[$uid])['n']===$beforeOrders,'random preview has no business writes');
    $r=bh_agent_route_shop($p,'thôi đéo mua nữa',[],$randomState);
    agent_ok(!isset($randomState['agent_pending'],$randomState['agent_followup'])&&!isset($r['agent_orders']),'slang withdrawal discards draft');
    $fake=[['id'=>$pid,'name'=>'Agent Laptop '.$tag,'category'=>'Laptop','price'=>1500000,'price_text'=>'1.500.000 đ','stock'=>'Còn hàng','stock_count'=>5,'variants'=>[],'specs'=>[]]];
    $r=bh_agent_delegate_purchase($p,'Mua đại laptop dưới 2 triệu COD',$randomState,$fake);
    agent_ok(isset($r['agent_checkout_draft'])&&$r['agent_checkout_draft']['total']<=2000000,'delegation respects budget');
    $r=bh_agent_delegate_purchase($p,'Mua đại laptop dưới 1 triệu COD',$randomState,$fake);
    agent_ok(!isset($r['agent_confirmation'])&&!isset($randomState['agent_pending']),'no matching budget no order');
    $r=bh_agent_route_shop($guest,'Mời bạn đặt một đơn random',[],$randomState);
    agent_ok(!isset($r['agent_confirmation'])&&empty($r['agent_payment_choice']),'guest delegated order not executed');
    $r=bh_agent_route_shop($p,'Làm sao đặt hàng COD?',[],$randomState);
    agent_ok(!isset($r['agent_confirmation'])&&!isset($r['agent_payment_choice']),'howto does not start checkout');
    $r=bh_agent_route_shop($p,'Hãy tạo đơn hàng mới',[],$randomState);
    agent_ok(empty($r['agent_orders'])&&!isset($r['agent_confirmation']),'unknown create wording never lists existing orders');

    $semanticState=[];$calls=0;
    $semanticProvider=static function($body)use($pid,&$calls){
        $calls++;
        return ['choices'=>[['message'=>['tool_calls'=>[['function'=>['name'=>'prepare_cart_batch','arguments'=>json_encode(['items'=>[['id'=>$pid,'variant'=>'BASE','qty'=>1]]])]]]]]]];
    };
    $r=bh_agent_semantic_proposal($p,'Giờ mình muốn mua Agent Laptop '.$tag,['allow_ai'=>true],$semanticState,$semanticProvider);
    agent_ok($calls===1&&isset($r['agent_confirmation'])&&$_SESSION['cart']===$beforeCart,'public semantic fallback only proposes cart');
    $r=bh_agent_semantic_proposal($p,'Mua lại đơn hàng của tôi',['allow_ai'=>true],$semanticState,$semanticProvider);
    agent_ok($r===null&&$calls===1,'private intent never forwarded to semantic provider');
    $r=bh_agent_semantic_proposal($p,'Mua Agent Laptop '.$tag,['allow_ai'=>false],$semanticState,$semanticProvider);
    agent_ok($r===null&&$calls===1,'semantic fallback requires consent');
    // Broad checkout intent must not be passed to the public model or choose a scope.
    $scope=[];
    foreach(['ê tao muốn đặt hàng tất cả','Ê, tao muốn mua toàn bộ','Mua tất cả'] as $phrase){
        $r=bh_agent_route_shop($p,$phrase,['allow_ai'=>false],$scope);
        agent_ok(isset($scope['agent_scope'])&&str_contains($r['text'],'trong giỏ hàng')&&!isset($r['agent_confirmation']),'ambiguous all purchase asks scope: '.$phrase);
    }
    $r=bh_agent_route_shop($p,'trong giỏ hàng',[],$scope);
    agent_ok(str_contains($r['text'],'đang trống')&&$_SESSION['cart']===[],'empty cart handled before payment');
    $r=bh_agent_route_shop($p,'Ê tao muốn mua tất cả sản phẩm trong cửa hàng',[],$scope);
    agent_ok(!isset($r['agent_confirmation'])&&str_contains($r['text'],'không tự chọn'),'whole catalog not auto purchased');
    $_SESSION['cart']=[cart_key($pid,'BASE')=>2];
    $r=bh_agent_route_shop($p,'ê tao muốn đặt hàng tất cả',[],$scope);
    agent_ok(!isset($r['agent_confirmation'])&&count($_SESSION['cart'])===1,'nonempty cart still asks ambiguous scope');
    $r=bh_agent_route_shop($p,'trong giỏ hàng',[],$scope);
    agent_ok(!empty($r['agent_payment_choice'])&&!isset($r['agent_confirmation']),'explicit cart scope requests payment');
    $r=bh_agent_route_shop($p,'COD',[],$scope);
    agent_ok(isset($r['agent_confirmation'])&&isset($r['agent_checkout_draft'])&&$_SESSION['cart'][cart_key($pid,'BASE')]===2,'checkout still needs separate confirmation');
    $scope=[];
    $r=bh_agent_route_shop($p,'Mua hết giỏ hàng và 2 tai nghe',[],$scope);
    agent_ok(!isset($r['agent_confirmation'])&&!isset($r['agent_payment_choice']),'compound bulk scope cannot ignore extra item');
    $r=bh_agent_route_shop($p,'Đặt hàng Agent Laptop '.$tag,[],$scope);
    agent_ok(!isset($r['agent_confirmation'])&&!isset($r['agent_payment_choice']),'named checkout never silently uses whole cart');
    $guestScope=[];
    $r=bh_agent_route_shop($guest,'Mua hết giỏ hàng COD',[],$guestScope);
    agent_ok(!isset($r['agent_confirmation'])&&str_contains($r['text'],'đăng nhập'),'guest checkout remains blocked');
    $scope=[];$_SESSION['cart']=[];
    $fixture=[];
    for($i=1;$i<=80;$i++)$fixture[]=['id'=>$i,'name'=>'Laptop fixture '.$i,'category'=>'Laptop','price'=>15000000,'price_text'=>'15 triệu','stock'=>'Còn hàng','variants'=>[],'specs'=>[]];
    $r=bh_agent_catalog_browse($guest,'Có bao nhiêu sản phẩm?',$scope,$fixture);
    agent_ok(str_contains($r['text'],'80 sản phẩm')&&empty($r['products']),'catalog count independent of AI context');
    $r=bh_agent_catalog_browse($guest,'Ê cho tao xem toàn bộ laptop',$scope,$fixture);
    agent_ok(count($r['products'])===8&&str_contains($r['text'],'80 sản phẩm')&&str_contains($r['text'],'1/10'),'catalog first page');
    $first=array_column($r['products'],'id');
    $r=bh_agent_catalog_browse($guest,'Trang tiếp',$scope,$fixture);
    agent_ok(count($r['products'])===8&&!array_intersect($first,array_column($r['products'],'id'))&&str_contains($r['text'],'2/10'),'catalog next page');
    $r=bh_agent_catalog_browse($guest,'Trang 10',$scope,$fixture);
    agent_ok(count($r['products'])===8&&str_contains($r['text'],'10/10'),'catalog last page');
    $fixture[79]['price']=25000000;
    $r=bh_agent_catalog_browse($guest,'Tìm hết laptop dưới 20 triệu',$scope,$fixture);
    agent_ok(str_contains($r['text'],'79 sản phẩm')&&max(array_column($r['products'],'price'))<=20000000,'explicit catalog budget across all matches');
    agent_ok(bh_agent_catalog_browse($guest,'Doanh thu toàn hệ thống',$scope,$fixture)===null,'no admin browsing');
    agent_ok(bh_agent_catalog_browse($guest,'Xem tất cả đơn hàng',$scope,$fixture)===null,'no private browsing');

    $r=bh_agent_prepare_cart($p,$s,'add',$pid,'BASE',2);$t=$r['agent_confirmation']['token'];
    agent_ok($_SESSION['cart']===[],'preview has no mutation');
    agent_refuses(fn()=>bh_agent_confirm($guest,$s,$t,true),'token scoped to principal');
    agent_refuses(fn()=>bh_agent_confirm($p,$s,str_repeat('a',48),true),'unrecognized token');
    $r=bh_agent_confirm($p,$s,$t,true);
    $k=cart_key($pid,'BASE');
    agent_ok($_SESSION['cart'][$k]===2,'cart added');
    bh_agent_confirm($p,$s,$t,true);
    agent_ok($_SESSION['cart'][$k]===2,'cart confirm replay idempotent');
    $r=bh_agent_command($p,'Tăng số lượng lên ba',[],$s);
    agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'× 3'),'natural number and single cart line');
    agent_ok($_SESSION['cart'][$k]===2,'natural quantity requires confirmation');
    unset($s['agent_pending']);
    agent_ok(bh_agent_quantity('lay cai thu hai')===null,'ordinal is not quantity');
    agent_ok(bh_agent_quantity('lay hai cai luon')===2,'Vietnamese word quantity');
    $s['agent_products']=[$pid];
    $s['last_product_id']=$pid;
    agent_ok(bh_agent_multi_command($p,'Lấy hai cái luôn',['allow_ai'=>true],$s)===null,'context quantity never routed to AI');
    $r=bh_agent_command($p,'Lấy hai cái luôn',[],$s);
    agent_ok(isset($r['agent_confirmation'])&&$s['agent_pending']['data']['next'][$k]===4,'two of last product preview exact quantity');
    unset($s['agent_pending'],$s['agent_products'],$s['last_product_id']);
    agent_ok(!isset(bh_agent_command($p,'Lấy hai cái luôn',[],$s)['agent_confirmation']),'no context must not guess product');

    $r=bh_agent_command($p,'Chốt con này đi',[], $s);
    agent_ok(is_array($r)&&!isset($r['agent_confirmation']),'ambiguous context does not mutate');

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
    run('INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc) VALUES (?,?,500000,5,?,?,?,1,?)',['Agent Accessory '.$tag,'AGENT2-'.$tag,'ip15.jpg','','',$cat]);
    $pid2=(int)db()->lastInsertId();
    $r=bh_agent_batch($p,$s,[['id'=>$pid,'variant'=>'BASE','qty'=>1],['id'=>$pid2,'variant'=>'BASE','qty'=>2]],'COD');
    $saved=$_SESSION['cart'];
    bh_agent_confirm($p,$s,$r['agent_confirmation']['token'],true);
    agent_ok($_SESSION['cart']===$saved,'direct multiple purchase preserves previous cart');
    $multi=row('SELECT * FROM tbl_orders WHERE user_id=? ORDER BY id DESC LIMIT 1',[$uid]);
    agent_ok((int)$multi['total_amount']===2600000,'multi-item checkout exact total');
    $s['agent_products']=[$pid,$pid2];$s['last_product_id']=$pid;
    agent_ok(!isset(bh_agent_command($p,'Lấy hai cái luôn',[],$s)['agent_confirmation']),'ambiguous latest list must not use stale single product');
    $r=bh_agent_multi_command($guest,'Lấy cả hai cái rồi đặt COD luôn',[],$s);
    agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'Bạn cần đăng nhập'),'both recent products in one confirmed guest cart preview');
    unset($s['agent_pending'],$s['agent_products'],$s['last_product_id']);

    agent_ok((int)row('SELECT COUNT(*) AS n FROM tbl_order_items WHERE order_id=?',[$multi['id']])['n']===2,'two order lines persisted');
    run('INSERT INTO tbl_admin(username,password,admin_status) VALUES (?,?,1)',['agent-'.$tag,password_hash('Admin-test12345!',PASSWORD_DEFAULT)]);
    $adminId=(int)db()->lastInsertId();
    $_SESSION['admin_id']=$adminId;unset($_SESSION['admin_credential_stamp']);
    $admin=bh_chat_principal('admin');$adminState=[];
    $stockBefore=(int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['soluong'];
    $r=bh_admin_agent_command($admin,'Nhập thêm 2 cái ID '.$pid,$adminState);$token=$r['agent_confirmation']['token'];
    agent_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['soluong']===$stockBefore,'admin stock preview no mutation');
    agent_refuses(fn()=>bh_admin_agent_confirm($admin,$adminState,$token,false),'admin acknowledgement required');
    bh_admin_agent_confirm($admin,$adminState,$token,true);bh_admin_agent_confirm($admin,$adminState,$token,true);
    agent_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['soluong']===$stockBefore+2,'admin stock adjusts once');
    agent_refuses(fn()=>bh_admin_agent_command($admin,'Giảm tồn kho ID '.$pid,$adminState),'ambiguous inventory change cannot hide product');
    $r=bh_admin_agent_command($admin,'Giảm tồn kho 2 cái ID '.$pid,$adminState);
    agent_ok($adminState['agent_pending']['type']==='admin_stock','natural stock reduction interpreted as inventory');
    bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
    agent_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['soluong']===$stockBefore,'admin stock decrease correct');

    $r=bh_admin_agent_command($admin,'Đổi giá ID '.$pid.' thành 1700000',$adminState);
    bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
    agent_ok((int)row('SELECT giasp FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['giasp']===1700000,'admin price updates');
    $r=bh_admin_agent_command($admin,'Ẩn sản phẩm ID '.$pid,$adminState);
    bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
    agent_ok((int)row('SELECT tinhtrang FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['tinhtrang']===0,'admin hide');
    $r=bh_admin_agent_command($admin,'Mở bán lại sản phẩm ID '.$pid,$adminState);
    bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
    agent_ok((int)row('SELECT tinhtrang FROM tbl_sanpham WHERE id_sanpham=?',[$pid])['tinhtrang']===1,'admin reopens product');
    $pending=bh_admin_agent_command($admin,'Xem đơn chờ xử lý',$adminState);
    agent_ok(str_contains($pending['text'],$multi['order_code']),'pending order alias finds pending fixture');

    $r=bh_admin_agent_command($admin,'Xác nhận đơn '.$multi['order_code'],$adminState);
    bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
    agent_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$multi['id']])['order_status']==='CONFIRMED','admin order confirmed');
    agent_ok(row('SELECT payment_status FROM tbl_orders WHERE id=?',[$multi['id']])['payment_status']==='UNPAID','admin order confirmation not payment confirmation');
    foreach(['Chuẩn bị đơn'=>'PREPARING','Giao đơn'=>'SHIPPING','Hoàn thành đơn'=>'COMPLETED'] as $command=>$expected){
        $r=bh_admin_agent_command($admin,$command.' '.$multi['order_code'],$adminState);
        bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
        agent_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$multi['id']])['order_status']===$expected,'admin order '.$expected);
    }
    agent_ok(row('SELECT payment_status FROM tbl_orders WHERE id=?',[$multi['id']])['payment_status']==='UNPAID','admin fulfillment does not invent payment');
    $cancelFixture=bh_agent_checkout($p,$s,'COD',[cart_key($pid2,'BASE')=>1]);
    $cancelReply=bh_agent_confirm($p,$s,$cancelFixture['agent_confirmation']['token'],true);
    $cancelOrder=row('SELECT * FROM tbl_orders WHERE user_id=? ORDER BY id DESC LIMIT 1',[$uid]);
    agent_ok(bh_admin_agent_command($admin,'Không hủy đơn '.$cancelOrder['order_code'].' lý do: Đơn mô phỏng',$adminState)===null,'negated cancel command never creates preview');
    $cancelPreview=bh_admin_agent_command($admin,'Hủy đơn '.$cancelOrder['order_code'].' lý do: Đơn QA, không giao hàng thực tế',$adminState);
    agent_ok(isset($cancelPreview['agent_confirmation'])&&str_contains($cancelPreview['text'],'không giao hàng thực tế'),'cancel reason with negation remains payload');
    bh_admin_agent_confirm($admin,$adminState,$cancelPreview['agent_confirmation']['token'],true);
    agent_ok(row('SELECT order_status FROM tbl_orders WHERE id=?',[$cancelOrder['id']])['order_status']==='CANCELLED','admin cancels when reason contains negation');

    $ticket=support_create($uid,'Agent QA support','Fixture help request');
    try{
        $r=bh_admin_agent_command($admin,'Xem yêu cầu hỗ trợ',$adminState);
        agent_ok(str_contains($r['text'],'Agent QA support'),'admin finds support ticket');
        agent_ok(bh_admin_agent_command($admin,'Không phản hồi ticket '.$ticket.': Không cần trả lời',$adminState)===null,'negated reply command never creates preview');
        $r=bh_admin_agent_command($admin,'Phản hồi ticket '.$ticket.': Đã kiểm tra, không có giao dịch thực tế.',$adminState);
        bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
        agent_ok(row('SELECT status FROM tbl_support_requests WHERE id=?',[$ticket])['status']==='ANSWERED','admin support reply');
    }finally{
        run('DELETE FROM tbl_support_requests WHERE id=?',[$ticket]);
    }

    $_SESSION['cart']=[];
    $phoneCat=(int)row("SELECT id_danhmuc FROM tbl_danhmuc WHERE tendanhmuc='Điện thoại' LIMIT 1")['id_danhmuc'];
    run('INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc) VALUES (?,?,1000000,5,?,?,?,1,?)',['Agent Phone '.$tag,'AGENTPHONE-'.$tag,'','','',$phoneCat]);
    $phoneId=(int)db()->lastInsertId();
    try{
        foreach(['128GB'=>1000000,'256GB'=>1200000] as $variant=>$price)
            run('INSERT INTO tbl_product_variants(product_id,variant_code,price,is_active) VALUES (?,?,?,1)',[$phoneId,$variant,$price]);
        $r=bh_admin_agent_command($admin,'Đổi giá ID '.$phoneId.' 256GB thành 1250000',$adminState);
        bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
        agent_ok((int)row('SELECT price FROM tbl_product_variants WHERE product_id=? AND variant_code=?',[$phoneId,'256GB'])['price']===1250000,'admin variant price update');
        $r=bh_agent_command($p,'Thêm Agent Phone '.$tag.' vào giỏ hàng',[],$s);
        agent_ok(($s['agent_followup']['type']??'')==='choose_variant'&&!isset($r['agent_confirmation']),'missing capacity asks a followup');
        $r=bh_agent_command($p,'Thôi, đổi sang bản 256GB',[],$s);
        agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'256GB'),'capacity answer understands punctuation');
        $r=bh_agent_command($p,'Đổi sang bản 128GB nhé',[],$s);
        agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'128GB')&&count($s['agent_pending']['data']['next'])===1,'variant correction replaces pending preview');
        $r=bh_agent_command($p,'Thôi không mua nữa',[],$s);
        agent_ok(!isset($s['agent_pending'])&&!isset($s['agent_followup'])&&$_SESSION['cart']===[],'natural discard changes no cart');
        $r=bh_agent_command($p,'Mua ngay Agent Phone '.$tag.' 128GB',[],$s);
        agent_ok(($s['agent_followup']['type']??'')==='checkout_method'&&!isset($r['agent_confirmation']),'buy now asks for payment method');
        $r=bh_agent_command($p,'COD',[],$s);
        agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'128GB')&&$s['agent_pending']['data']['preserve_cart'],'direct checkout preserves selected item across turns');
        $oldToken=$r['agent_confirmation']['token'];
        $nBefore=(int)row('SELECT COUNT(*) n FROM tbl_orders WHERE user_id=?',[$uid])['n'];
        $assent=bh_agent_confirmation_followup($p,'Xác nhận',$s);
        agent_ok($assent['agent_confirmation']['token']===$oldToken&&(int)row('SELECT COUNT(*) n FROM tbl_orders WHERE user_id=?',[$uid])['n']===$nBefore,'natural assent retains token but never executes');
        $sensitive=bh_agent_confirmation_followup($p,'Đổi số điện thoại 0901234567',$s);
        agent_ok($sensitive['agent_confirmation']['token']===$oldToken&&!str_contains($sensitive['text'],'0901234567'),'private shipping input redirected to form without replacing draft');
        $oldCart=$_SESSION['cart'];$draft=$r['agent_checkout_draft'];
        agent_ok($draft['ready']&&$draft['lines'][0]['variant']==='128GB','checkout draft exposes structured owned rows');
        $edits=['shipping'=>['name'=>'QA Edited','phone'=>'0901111222','address'=>'Địa chỉ QA đã chỉnh sửa','note'=>'Gọi trước khi giao','payment'=>'BANK'],'lines'=>[['key'=>$draft['lines'][0]['key'],'variant'=>'256GB','qty'=>2]]];
        agent_refuses(fn()=>bh_agent_checkout_edit($guest,$s,$oldToken,$edits),'checkout draft scoped to principal');
        agent_refuses(fn()=>bh_agent_checkout_edit($p,$s,$oldToken,['lines'=>[['key'=>'999999:BASE','variant'=>'BASE','qty'=>1]]]),'draft rejects forged row');
        agent_refuses(fn()=>bh_agent_checkout_edit($p,$s,$oldToken,['shipping'=>['expected_total'=>'1']]),'draft rejects forged total');
        agent_refuses(fn()=>bh_agent_checkout_edit($p,$s,$oldToken,['shipping'=>['phone'=>'abc']]),'draft rejects invalid shipping');
        $r=bh_agent_checkout_edit($p,$s,$oldToken,$edits);$newToken=$r['agent_confirmation']['token'];
        agent_ok($newToken!==$oldToken&&$r['agent_checkout_draft']['total']===2500000&&$r['agent_checkout_draft']['shipping']['note']==='Gọi trước khi giao'&&$r['agent_checkout_draft']['shipping']['payment']==='BANK','edit recomputes variant quantity total and shipping locally');
        agent_ok($_SESSION['cart']===$oldCart,'checkout edit does not modify cart');
        agent_refuses(fn()=>bh_agent_confirm($p,$s,$oldToken,true),'edited token invalidated');
        $r=bh_agent_checkout_followup($p,'COD nhé',$s);
        agent_ok($r['agent_checkout_draft']['shipping']['payment']==='COD'&&$r['agent_checkout_draft']['shipping']['address']==='Địa chỉ QA đã chỉnh sửa','payment followup preserves edited shipping');
        agent_refuses(fn()=>bh_agent_confirm($p,$s,$newToken,true),'payment change invalidates old token');
        $newToken=$r['agent_confirmation']['token'];
        agent_ok(!str_contains(json_encode($s['agent_events'],JSON_UNESCAPED_UNICODE),'Địa chỉ QA')&&!str_contains(json_encode($s['agent_events']),$newToken),'audit metadata contains no address or token');
        $beforeStock=(int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$phoneId])['soluong'];
        $r=bh_agent_confirm($p,$s,$newToken,true);
        $editedOrder=row('SELECT * FROM tbl_orders WHERE user_id=? ORDER BY id DESC LIMIT 1',[$uid]);
        agent_ok($editedOrder['customer_name']==='QA Edited'&&$editedOrder['delivery_address']==='Địa chỉ QA đã chỉnh sửa'&&(int)$editedOrder['total_amount']===2500000,'edited checkout persists final shipping and total');
        bh_agent_confirm($p,$s,$newToken,true);
        agent_ok((int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$phoneId])['soluong']===$beforeStock-2,'edited checkout replay deducts only once');
        $_SESSION['cart']=[cart_key($phoneId,'128GB')=>1,cart_key($pid2,'BASE')=>1];
        $r=bh_agent_cart_compound($p,'Bỏ điện thoại, giữ Agent Accessory '.$tag,$s,[]);
        agent_ok(isset($r['agent_confirmation'])&&count($_SESSION['cart'])===2&&count($s['agent_pending']['data']['next'])===1,'compound remove keep preview no mutation');
        bh_agent_confirm($p,$s,$r['agent_confirmation']['token'],true);
        agent_ok($_SESSION['cart']===[cart_key($pid2,'BASE')=>1],'compound removes exactly phone and preserves accessory');
        run('INSERT INTO tbl_danhmuc(tendanhmuc,thutu) VALUES (?,999)',['Tai nghe & Loa QA '.$tag]);
        $audioCat=(int)db()->lastInsertId();
        run('UPDATE tbl_sanpham SET id_danhmuc=? WHERE id_sanpham=?',[$audioCat,$pid2]);
        try{
            $_SESSION['cart']=[cart_key($phoneId,'128GB')=>1,cart_key($pid2,'BASE')=>1];
            $r=bh_agent_cart_compound($p,'Bỏ điện thoại, giữ tai nghe',$s,[]);
            agent_ok(isset($r['agent_confirmation'])&&$s['agent_pending']['data']['next']===[cart_key($pid2,'BASE')=>1],'category phrase matches Tai nghe & Loa');
            bh_agent_confirm($p,$s,$r['agent_confirmation']['token'],true);
        }finally{run('UPDATE tbl_sanpham SET id_danhmuc=? WHERE id_sanpham=?',[$cat,$pid2]);run('DELETE FROM tbl_danhmuc WHERE id_danhmuc=?',[$audioCat]);}

        agent_refuses(fn()=>bh_agent_cart_compound($p,'Bỏ Agent Accessory '.$tag.', giữ Agent Accessory '.$tag,$s,[]),'conflicting compound rejected');
        $_SESSION['cart']=[cart_key($phoneId,'128GB')=>1];
        $r=bh_agent_cart_compound($p,'Đổi điện thoại sang bản 256GB và tăng số lượng lên hai',$s,[]);
        agent_ok(isset($r['agent_confirmation'])&&$s['agent_pending']['data']['next']===[cart_key($phoneId,'256GB')=>2],'variant and quantity plan atomic');
        $_SESSION['cart']=[];
        run('UPDATE tbl_sanpham SET tinhtrang=0 WHERE id_sanpham=?',[$pid2]);
        $r=bh_agent_reorder($p,$s,$multi);
        agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'Không thêm được')&&count($s['agent_pending']['data']['next'])===1,'reorder skips hidden product visibly');
        run('UPDATE tbl_sanpham SET tinhtrang=1 WHERE id_sanpham=?',[$pid2]);
        $stockSaved=(int)row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=?',[$pid2])['soluong'];
        run('UPDATE tbl_sanpham SET soluong=0 WHERE id_sanpham=?',[$pid2]);
        try{$r=bh_agent_reorder($p,$s,$multi);agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'Không thêm được')&&count($s['agent_pending']['data']['next'])===1,'reorder skips out-of-stock item visibly');}
        finally{run('UPDATE tbl_sanpham SET soluong=? WHERE id_sanpham=?',[$stockSaved,$pid2]);}
        $r=bh_agent_reorder($p,$s,$multi,true);
        agent_ok(isset($r['agent_confirmation'])&&str_contains($r['text'],'đơn giá cũ cao nhất')&&count($s['agent_pending']['data']['next'])===1,'reorder excludes uniquely highest original unit price');
        $r=bh_admin_agent_natural($admin,'Xem Agent Phone '.$tag,$adminState);
        agent_ok(str_contains($r['text'],'#'.$phoneId),'admin resolves actual product by name');
        $r=bh_admin_agent_natural($admin,'Đổi giá bản 256GB của sản phẩm này thành 1.3 triệu',$adminState);
        agent_ok(isset($r['agent_confirmation'])&&$adminState['agent_pending']['data']['price']===1300000,'admin natural named context and million price');
        bh_admin_agent_confirm($admin,$adminState,$r['agent_confirmation']['token'],true);
        agent_ok((int)row('SELECT price FROM tbl_product_variants WHERE product_id=? AND variant_code=?',[$phoneId,'256GB'])['price']===1300000,'admin natural price persists');
        foreach([429,500,0] as $status)agent_ok(bh_agent_decode_upstream($status,false)===null,'provider fail closed HTTP '.$status);
        agent_ok(bh_agent_decode_upstream(200,'{bad json')===null,'provider malformed JSON fail closed');
        $payload=bh_agent_tool_plan($p,'Mua một Agent Phone '.$tag.' 256GB',['allow_ai'=>true],[],static function($body)use($phoneId){
            return ['choices'=>[['message'=>['tool_calls'=>[['function'=>['name'=>'prepare_cart_batch','arguments'=>json_encode(['items'=>[['id'=>$phoneId,'variant'=>'256GB','qty'=>1]]])]]]]]]];
        });
        agent_ok($payload!==null&&$payload[0]['variant']==='256GB','mock native function call validates capacity');
        $r=bh_agent_read_tool($p,'Thông số Agent Phone '.$tag,['allow_ai'=>true],static fn($body)=>['choices'=>[['message'=>['tool_calls'=>[['function'=>['name'=>'get_product_details','arguments'=>json_encode(['ids'=>[$phoneId]])]]]]]]]);
        agent_ok($r!==null&&$r['source']==='function_call'&&$r['products'][0]['id']===$phoneId,'mock native read tool returns catalog facts');
        $ticketPreview=bh_agent_support_preview($p,$s,'Yêu cầu QA kiểm tra chức năng xác nhận hỗ trợ.');
        agent_ok((int)row('SELECT COUNT(*) n FROM tbl_support_requests WHERE user_id=?',[$uid])['n']===0,'support preview no write');
        $token=$ticketPreview['agent_confirmation']['token'];
        agent_refuses(fn()=>bh_agent_confirm($p,$s,$token,false),'support requires explicit acknowledgment');
        $r=bh_agent_confirm($p,$s,$token,true);$tid=$r['support_ticket_id'];
        bh_agent_confirm($p,$s,$token,true);
        agent_ok((int)row('SELECT COUNT(*) n FROM tbl_support_requests WHERE user_id=?',[$uid])['n']===1,'support token replay one ticket');
        $r=bh_agent_support_preview($p,$s,'Nội dung bổ sung QA',$tid);
        bh_agent_confirm($p,$s,$r['agent_confirmation']['token'],true);
        agent_ok((int)row('SELECT COUNT(*) n FROM tbl_support_messages WHERE ticket_id=?',[$tid])['n']===1,'support followup confirmed');
        run('DELETE FROM tbl_support_requests WHERE id=?',[$tid]);
        // A bare qualified capacity clause uses the explicitly named previous product.
        $r=bh_agent_multi_command($p,'Thêm Agent Phone '.$tag.' 128GB và 256GB vào giỏ',[],$s);
        agent_ok(isset($r['agent_confirmation'])&&count($s['agent_pending']['data']['next'])===2,'multiple capacities of one named product');

    }finally{
        run('DELETE FROM tbl_inventory_movements WHERE product_id=?',[$phoneId]);
        run('DELETE FROM tbl_product_variants WHERE product_id=?',[$phoneId]);
        run('DELETE FROM tbl_sanpham WHERE id_sanpham=?',[$phoneId]);
    }
    $catalog=[['id'=>1,'name'=>'Samsung Galaxy A16'],['id'=>2,'name'=>'Samsung Galaxy A36']];
    agent_ok(bh_agent_resolve('lay cai thu hai',$catalog,['agent_products'=>[1,2]],[])[0]['id']===2,'ordinal context');
    agent_ok(count(bh_agent_resolve('them samsung galaxy a16 va samsung galaxy a36',$catalog,[],[]))===2,'ambiguous multiple models not silently selected');
}finally{
    if($uid){
        run('DELETE FROM tbl_email_outbox WHERE user_id=?',[$uid]);
        run('DELETE FROM tbl_notifications WHERE user_id=?',[$uid]);
        run('DELETE FROM tbl_inventory_movements WHERE product_id IN (?,?)',[$pid,$pid2]);
        run('DELETE FROM tbl_orders WHERE user_id=?',[$uid]);
        run('DELETE FROM tbl_dangky WHERE id_dangky=?',[$uid]);
    }
    if($pid)run('DELETE FROM tbl_sanpham WHERE id_sanpham=?',[$pid]);
    if($pid2)run('DELETE FROM tbl_sanpham WHERE id_sanpham=?',[$pid2]);
    if($adminId)run('DELETE FROM tbl_admin WHERE id_admin=?',[$adminId]);
    if($cat)run('DELETE FROM tbl_danhmuc WHERE id_danhmuc=?',[$cat]);
    $_SESSION=$original;
}
