<?php
declare(strict_types=1);

require __DIR__ . '/app.php';
require_once __DIR__ . '/support_service.php';
require_once __DIR__ . '/chat_service.php';
require_once __DIR__ . '/chat_shop_agent.php';
require_once __DIR__ . '/chat_agent_tools.php';
migrate_legacy_session();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function json_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Per-session lightweight rate limiting (prevents abusive polling)
$now = time();
$bucket = $_SESSION['api_rate'] ?? ['window' => $now, 'count' => 0];
if (!is_array($bucket) || ($now - (int)($bucket['window'] ?? 0)) >= 60) {
    $bucket = ['window' => $now, 'count' => 0];
}
$bucket['count'] = (int)$bucket['count'] + 1;
$_SESSION['api_rate'] = $bucket;
if ($bucket['count'] > 45) {
    json_out(['ok' => false, 'error' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau ít phút.'], 429);
}

$action = (string)($_GET['action'] ?? $_POST['action'] ?? '');

try {
    if ($action==='bh_chat' && $_SERVER['REQUEST_METHOD']==='POST') {
        $token=$_POST['_csrf']??'';
        if(!is_string($token)||!hash_equals(csrf_token(),$token))json_out(['ok'=>false,'error'=>'Phiên không hợp lệ. Tải lại trang.'],403);
        try {
            $surface=$_POST['surface']??'';$op=$_POST['op']??'';
            if(!is_string($surface)||!is_string($op))throw new DomainException('Yêu cầu không hợp lệ.');
            $p=bh_chat_principal($surface);$key=$surface.':'.$p['role'].':'.$p['id'];
            bh_chat_rate_request($p);
            $state=$_SESSION['bh_chat'][$key]??['history'=>[],'requests'=>[]];
            $contextRaw=$_POST['context']??'{}';$ctx=is_string($contextRaw)&&strlen($contextRaw)<=500?json_decode($contextRaw,true):[];
            if(!is_array($ctx))$ctx=[];
            if($op==='history'){
                $state['history']=array_values(array_filter($state['history'],static fn($turn)=>($turn['reply']['source']??'')!=='local'&&(!(($turn['reply']['products']??[]))||in_array($turn['reply']['source']??'',['ai','catalog','shopping_agent'],true))));
                foreach($state['history'] as &$turn)if(is_array($turn['reply']??null))$turn['reply']=bh_chat_refresh_reply_copy($turn['reply']);
                unset($turn);
                $pending=$state['agent_pending']??null;$draft=null;
                if(is_array($pending)&&($pending['principal']??null)===$p&&($pending['expires']??0)>=time()&&is_string($pending['text']??null)){
                    $draft=bh_agent_reply($pending['text'],['agent_confirmation'=>[
                        'token'=>$pending['token'],'label'=>$p['role']==='admin'?'Xác nhận quản trị':'Xác nhận',
                        'ack'=>$pending['ack'],'expires_in'=>max(0,$pending['expires']-time())]]);
                }
                json_out(['ok'=>true,'history'=>$state['history'],'pending'=>$draft]);
            }
            if($op==='reset'){unset($_SESSION['bh_chat'][$key]);json_out(['ok'=>true]);}
            if(in_array($op,['agent_prepare','agent_confirm','agent_discard'],true)){
                if(!bh_agent_allowed($p)&&$p['role']!=='admin')json_out(['ok'=>false,'error'=>'Không hỗ trợ.'],403);
                try {
                    if($op==='agent_discard'){
                        $t=$_POST['token']??'';
                        if(is_string($t)&&isset($state['agent_pending']['token'])&&hash_equals($state['agent_pending']['token'],$t))unset($state['agent_pending'],$state['agent_followup']);
                        $reply=bh_agent_reply('Đã bỏ bản xác nhận. Không thực hiện thay đổi.');
                    }elseif($op==='agent_confirm'){
                        $t=$_POST['token']??'';
                        if(!is_string($t))throw new DomainException('Xác nhận không hợp lệ.');
                        $reply=$p['role']==='admin'?bh_admin_agent_confirm($p,$state,$t,($_POST['ack']??'')==='1'):bh_agent_confirm($p,$state,$t,($_POST['ack']??'')==='1');
                    }else{
                        if(!bh_agent_allowed($p))throw new DomainException('Không hỗ trợ mua hàng ở khu vực quản trị.');
                        unset($state['agent_pending']);
                        $kind=$_POST['kind']??'';
                        unset($state['agent_followup']);
                        if($kind==='cart_view'){
                            $reply=bh_agent_cart_view($p);
                        }elseif($kind==='cart_line'){
                            $k=$_POST['cart_key']??'';$sig=$_POST['cart_signature']??'';
                            $qty=filter_var($_POST['qty']??null,FILTER_VALIDATE_INT);
                            if(!is_string($k)||strlen($k)>50||!is_string($sig)||$qty===false)throw new DomainException('Dữ liệu giỏ không hợp lệ.');
                            $reply=bh_agent_prepare_line($p,$state,$k,$qty,$sig);
                        }elseif($kind==='add'){
                            $id=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT);
                            $qty=filter_var($_POST['qty']??null,FILTER_VALIDATE_INT);
                            $v=$_POST['variant']??'';
                            if(!$id||$qty===false||!is_string($v))throw new DomainException('Dữ liệu sản phẩm không hợp lệ.');
                            $reply=bh_agent_prepare_cart($p,$state,'add',$id,$v,$qty);
                        }elseif($kind==='checkout'){
                            $method=$_POST['method']??'';
                            if(!is_string($method))throw new DomainException('Phương thức không hợp lệ.');
                            $reply=bh_agent_checkout($p,$state,$method);
                        }else throw new DomainException('Thao tác không được hỗ trợ.');
                    }
                } finally {$_SESSION['bh_chat'][$key]=$state;}
                if(!empty($reply['agent_cart_changed']))$reply['agent_cart_count']=array_sum(array_map('intval',$_SESSION['cart']??[]));
                json_out(['ok'=>true,'reply'=>$reply]);
            }
            if($op==='ask'){
                $q=$_POST['question']??'';if(!is_string($q))throw new DomainException('Câu hỏi không hợp lệ.');
                $ctx['allow_ai']=($_POST['allow_ai']??'')==='1';
                // Carry only a single validated public product reference into the next turn.
                $ctx['last_product_id']=(int)($state['last_product_id']??0);
                $ctx['history']=$state['history'];
                unset($state['agent_pending']);
                try{
                    $reply=$p['role']==='admin'?(bh_admin_agent_command($p,$q,$state)??bh_chat_answer($p,$q,$ctx)):(bh_agent_multi_command($p,$q,$ctx,$state)??bh_agent_command($p,$q,$ctx,$state)??bh_chat_answer($p,$q,$ctx));
                }catch(DomainException $e){$reply=bh_agent_reply($e->getMessage());}
                if(!empty($reply['products']))$state['agent_products']=array_map('intval',array_column($reply['products'],'id'));
                // Proposals can include delivery details and single-use tokens; never persist them in chat history.
                if(isset($reply['agent_confirmation'])||isset($reply['agent_cart_lines'])){
                    $_SESSION['bh_chat'][$key]=$state;
                    json_out(['ok'=>true,'reply'=>$reply]);
                }
                if(in_array($reply['source']??'',['ai','catalog','shopping_agent'],true)&&count($reply['products']??[])===1)$state['last_product_id']=(int)$reply['products'][0]['id'];
                $safeQ=bh_chat_sensitive($q)||bh_chat_guard($q)?'[Nội dung không được lưu]':mb_substr($q,0,1000);
                $state['history'][]=['q'=>$safeQ,'reply'=>$reply];
                $state['history']=array_slice($state['history'],-12);
                $_SESSION['bh_chat'][$key]=$state;
                json_out(['ok'=>true,'reply'=>$reply]);
            }
            if($p['role']!=='customer')json_out(['ok'=>false,'error'=>'Chỉ khách đã đăng nhập được xem/gửi yêu cầu riêng.'],403);
            $uid=$p['id'];
            if($op==='tickets')json_out(['ok'=>true,'tickets'=>array_map(fn($t)=>['id'=>(int)$t['id'],'subject'=>$t['subject'],'status'=>$t['status']],support_for_user($uid))]);
            $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT);
            if($op==='thread'){
                $t=row('SELECT * FROM tbl_support_requests WHERE id=? AND user_id=?',[$id,$uid]);
                if(!$t)json_out(['ok'=>false,'error'=>'Không tìm thấy yêu cầu.'],404);
                json_out(['ok'=>true,'messages'=>support_thread($t)]);
            }
            if(in_array($op,['handoff','followup'],true)){
                $q=$_POST['question']??'';$rid=$_POST['request_id']??'';
                if(!is_string($q)||mb_strlen(trim($q))<3||mb_strlen($q)>1000||bh_chat_sensitive($q)||!is_string($rid)||!preg_match('/^[a-f0-9-]{36}$/D',$rid))throw new DomainException('Nội dung không hợp lệ hoặc có dữ liệu nhạy cảm.');
                if(isset($state['requests'][$rid]))json_out(['ok'=>true,'id'=>$state['requests'][$rid]]);
                if($op==='handoff'){
                    $n=bh_chat_norm($q);$topic=preg_match('/lua dao|mat tai khoan|chiem quyen/',$n)?'[KHẨN] An toàn tài khoản':(preg_match('/chuyen khoan|hoan tien|thanh toan|chuyen nham/',$n)?'[ƯU TIÊN] Thanh toán':(preg_match('/giao nham|bi loi|bao hanh|huy don/',$n)?'[ƯU TIÊN] Đơn hàng / sản phẩm':'Tư vấn / hỗ trợ'));
                    $id=support_create($uid,$topic,mb_strlen(trim($q))<10?'Yêu cầu: '.trim($q):trim($q));
                }
                else support_followup($uid,(int)$id,$q);
                $state['requests'][$rid]=(int)$id;$state['requests']=array_slice($state['requests'],-20,null,true);$_SESSION['bh_chat'][$key]=$state;
                json_out(['ok'=>true,'id'=>(int)$id]);
            }
            json_out(['ok'=>false,'error'=>'Thao tác không hỗ trợ.'],400);
        }catch(DomainException $e){json_out(['ok'=>false,'error'=>$e->getMessage()],400);}
    }
    if ($action === 'notifications' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = current_user();
        if (!$user) json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
        $limit = max(1, min(20, (int)($_GET['limit'] ?? 8)));
        $uid = (int)$user['id_dangky'];
        $unread = unread_notification_count($uid);
        $items = user_notifications($uid, $limit, 0);
        $formatted = array_map(static fn(array $n): array => [
            'id' => (int)$n['id'],
            'order_id' => $n['order_id'] !== null ? (int)$n['order_id'] : null,
            'type' => (string)$n['notification_type'],
            'title' => (string)$n['title'],
            'message' => (string)$n['message'],
            'link_url' => (string)$n['link_url'],
            'is_read' => (int)$n['is_read'] === 1,
            'created_at' => (string)$n['created_at'],
        ], $items);
        json_out([
            'ok' => true,
            'unread_count' => $unread,
            'notifications' => $formatted,
            'server_time' => date('Y-m-d H:i:s'),
        ]);
    }

    if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = current_user();
        if (!$user) json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
        $sentCsrf = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!hash_equals(csrf_token(), $sentCsrf)) {
            json_out(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }
        $uid = (int)$user['id_dangky'];
        if ((string)($_POST['all'] ?? '') === '1') {
            mark_all_notifications_read($uid);
        } else {
            $nid = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
            if ($nid && $nid > 0) {
                mark_notification_read($uid, (int)$nid);
            }
        }
        json_out(['ok' => true, 'unread_count' => unread_notification_count($uid)]);
    }

    if ($action === 'order_status' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = current_user();
        if (!$user) json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
        $code = trim((string)($_GET['code'] ?? ''));
        if ($code === '' || strlen($code) > 24) {
            json_out(['ok' => false, 'error' => 'Mã đơn hàng không hợp lệ'], 400);
        }
        $order = row(
            'SELECT id,order_code,total_amount,payment_method,payment_status,payment_review_status,order_status,
                    shipping_carrier,tracking_code,shipped_at,delivered_at,cancel_reason,customer_note,
                    created_at,updated_at,payment_verified_at,cod_paid_at
             FROM tbl_orders WHERE order_code=? AND user_id=? LIMIT 1',
            [$code, (int)$user['id_dangky']]
        );
        if (!$order) json_out(['ok' => false, 'error' => 'Không tìm thấy đơn hàng'], 404);
        $payState = payment_state_summary($order);
        $snapshot = $order['payment_method'] === 'BANK' ? order_payment_snapshot((int)$order['id']) : null;
        $publicHistory = rows(
            'SELECT from_status,to_status,note,created_at FROM tbl_order_status_history WHERE order_id=? AND is_public=1 ORDER BY id ASC',
            [(int)$order['id']]
        );
        $timeline = build_order_timeline($order, $publicHistory);
        $historyItems = array_map(static fn(array $ev): array => [
            'label' => order_status_label((string)$ev['to_status']),
            'note' => (string)($ev['note'] ?? ''),
            'created_at' => (string)$ev['created_at'],
        ], array_slice(array_reverse($publicHistory), 0, 20));
        $histCount = count($publicHistory);
        $cancelSchemaMissing = false;
        $cancelReq = find_order_cancel_request((int)$order['id'], $cancelSchemaMissing);
        $cancelReqStatus = (string)($cancelReq['status'] ?? '');
        $signature = implode('|', [
            (string)$order['order_status'],
            (string)$order['payment_status'],
            (string)$order['payment_review_status'],
            (string)($order['shipping_carrier'] ?? ''),
            (string)($order['tracking_code'] ?? ''),
            (string)($order['customer_note'] ?? ''),
            $cancelReqStatus,
            (string)$order['updated_at'],
            (string)$histCount,
        ]);
        $isFinal = ($order['order_status'] === 'CANCELLED')
            || ($order['order_status'] === 'COMPLETED' && $order['payment_status'] === 'PAID');
        json_out([
            'ok' => true,
            'order_code' => (string)$order['order_code'],
            'total_amount' => (int)$order['total_amount'],
            'total_amount_formatted' => money((int)$order['total_amount']),
            'order_status' => (string)$order['order_status'],
            'order_status_label' => order_status_label((string)$order['order_status']),
            'order_status_tone' => order_status_tone((string)$order['order_status']),
            'payment_method' => (string)$order['payment_method'],
            'payment_method_label' => payment_method_label((string)$order['payment_method']),
            'payment_status' => (string)$order['payment_status'],
            'payment_review_status' => (string)$order['payment_review_status'],
            'payment_review_label' => payment_review_label((string)$order['payment_review_status']),
            'payment_label' => $payState['label'],
            'payment_tone' => $payState['tone'],
            'payment_snapshot' => $snapshot ? [
                'has_snapshot' => true,
                'bank_id' => (string)$snapshot['bank_id'],
                'bank_label' => bank_display_label((string)$snapshot['bank_id']),
                'bank_account' => (string)$snapshot['bank_account'],
                'bank_account_name' => (string)$snapshot['bank_account_name'],
                'expected_amount' => (int)$snapshot['expected_amount'],
                'transfer_content' => (string)$snapshot['transfer_content'],
            ] : ['has_snapshot' => false],
            'shipping_carrier' => (string)($order['shipping_carrier'] ?? ''),
            'tracking_code' => (string)($order['tracking_code'] ?? ''),
            'shipped_at' => (string)($order['shipped_at'] ?? ''),
            'delivered_at' => (string)($order['delivered_at'] ?? ''),
            'cancel_reason' => (string)($order['cancel_reason'] ?? ''),
            'cancel_request_status' => $cancelReqStatus,
            'customer_note' => (string)($order['customer_note'] ?? ''),
            'payment_verified_at' => (string)($order['payment_verified_at'] ?? ''),
            'cod_paid_at' => (string)($order['cod_paid_at'] ?? ''),
            'updated_at' => (string)$order['updated_at'],
            'history_count' => $histCount,
            'timeline' => $timeline,
            'history' => $historyItems,
            'signature' => $signature,
            'is_final' => $isFinal,
        ]);
    }

    if ($action === 'admin_summary' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $admin = current_admin();
        if (!$admin) json_out(['ok' => false, 'error' => 'Unauthorized'], 401);
        $pendingRec = admin_pending_reconciliation_count();
        $pendingOrders = (int)(row("SELECT COUNT(*) AS n FROM tbl_orders WHERE order_status='PENDING'")['n'] ?? 0);
        $cancelSchemaMissing = false;
        $pendingCancel = pending_cancel_requests_count($cancelSchemaMissing);
        json_out([
            'ok' => true,
            'pending_reconciliation' => $pendingRec,
            'pending_orders' => $pendingOrders,
            'pending_cancel_requests' => $pendingCancel,
            'server_time' => date('Y-m-d H:i:s'),
        ]);
    }

    json_out(['ok' => false, 'error' => 'Unsupported action'], 400);
} catch (Throwable $e) {
    error_log('[BanHang api] ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Lỗi hệ thống'], 500);
}
