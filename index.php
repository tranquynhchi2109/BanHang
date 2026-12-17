<?php
declare(strict_types=1);
require __DIR__ . '/app.php';
require_once __DIR__ . '/support_service.php';

migrate_legacy_session();
$legacyPage = (string)($_GET['quanly'] ?? '');
$legacyRoutes = [
    'danhmucsanpham'=>'products', 'giohang'=>'cart', 'sanpham'=>'product',
    'dangnhap'=>'login', 'dangky'=>'register', 'thanhtoan'=>'checkout',
    'tintuc'=>'news', 'baiviet'=>'article', 'thaydoimatkhau'=>'password',
    'timkiem'=>'products', 'lienhe'=>'contact', 'camon'=>'orders',
    'xulythanhtoan'=>'checkout'
];
$page = (string)($_GET['page'] ?? ($legacyRoutes[$legacyPage] ?? 'home'));
if ($legacyPage === 'danhmucsanpham' && isset($_GET['id'])) $_GET['category_id'] = (int)$_GET['id'];
if ($legacyPage === 'timkiem') $_GET['q'] = (string)($_POST['tukhoa'] ?? $_GET['q'] ?? '');
$known = ['home','products','product','cart','checkout','login','register','account','password','orders','order','notifications','news','article','recommendations','contact','legacy_order'];
if (!in_array($page,$known,true)) $page='home';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['timkiem'])) {
    redirect_to(link_to('products', ['q' => trim((string)($_POST['tukhoa'] ?? ''))]));
}
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        ensure_post();
        $action = (string)($_POST['action'] ?? '');
        switch ($action) {
            case 'support_create':
                $customer=require_customer();
                support_create((int)$customer['id_dangky'],(string)($_POST['subject']??''),(string)($_POST['message']??''));
                notice('Đã gửi yêu cầu hỗ trợ. Bạn có thể xem phản hồi tại trang Liên hệ.','success');
                redirect_to(link_to('contact'));
            case 'add_cart':
                $id=as_int($_POST['product_id'] ?? 0);
                $qty=as_int($_POST['qty'] ?? 1,1,20);
                $p=row('SELECT p.id_sanpham,p.tensanpham,p.giasp,p.soluong,c.tendanhmuc FROM tbl_sanpham p JOIN tbl_danhmuc c ON c.id_danhmuc=p.id_danhmuc WHERE p.id_sanpham=? AND p.tinhtrang=1',[$id]);
                if (!$p || (int)$p['soluong']<1) throw new DomainException('Sản phẩm đã hết hàng.');
                $variant=strtoupper(trim((string)($_POST['variant']??'BASE')));
                if (is_phone_product($p) && !in_array($variant,['128GB','256GB','512GB','1TB'],true)) {
                    throw new DomainException('Vui lòng chọn dung lượng hợp lệ.');
                }
                if (!is_phone_product($p)) $variant='BASE';
                // Enforce an approved DB price before adding a capacity to cart.
                variant_price($p,$variant);
                $key=cart_key($id,$variant);
                $cart=$_SESSION['cart']??[];
                $already=cart_product_quantity($cart,$id);
                $available=max(0,min(20,(int)$p['soluong'])-$already);
                if ($available<1) throw new DomainException('Số lượng trong giỏ đã đạt giới hạn tồn kho.');
                $cart[$key]=(int)($cart[$key]??0)+min($qty,$available);
                $_SESSION['cart']=$cart;
                notice('Đã thêm sản phẩm vào giỏ hàng.','success');
                redirect_to(link_to('cart'));
            case 'cart_update':
                $cart=$_SESSION['cart']??[];
                $cartKey=(string)($_POST['cart_key']??'');
                [$id,$variant]=parse_cart_key($cartKey);
                $qty=isset($_POST['remove_row'])?0:as_int($_POST['qty']??-1,0,20);
                if ($id<1 || !array_key_exists($cartKey,$cart)) throw new DomainException('Dòng giỏ hàng không hợp lệ.');
                if ($qty===0) unset($cart[$cartKey]);
                else {
                    $p=row('SELECT soluong FROM tbl_sanpham WHERE id_sanpham=? AND tinhtrang=1',[$id]);
                    if (!$p) throw new DomainException('Sản phẩm không còn bán.');
                    $others=cart_product_quantity($cart,$id,$cartKey);
                    $allowed=max(0,min(20,(int)$p['soluong'])-$others);
                    if ($allowed<1) unset($cart[$cartKey]);
                    else $cart[$cartKey]=min($allowed,$qty);
                }
                $_SESSION['cart']=$cart;
                redirect_to(link_to('cart'));
            case 'login':
                $email=mb_strtolower(trim((string)($_POST['email']??'')),'UTF-8');
                $password=(string)($_POST['password']??'');
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || $password==='') throw new DomainException('Vui lòng nhập email và mật khẩu hợp lệ.');
                if (!login_customer($email,$password)) throw new DomainException('Email hoặc mật khẩu không đúng.');
                notice('Đăng nhập thành công.','success');
                redirect_to(link_to(customer_login_destination()));
            case 'register':
                $name=trim((string)($_POST['name']??''));
                $email=mb_strtolower(trim((string)($_POST['email']??'')),'UTF-8');
                $phone=trim((string)($_POST['phone']??''));
                $password=(string)($_POST['password']??'');
                if (mb_strlen($name)<2 || mb_strlen($name)>160 || !filter_var($email,FILTER_VALIDATE_EMAIL) ||
                    !preg_match('/^[0-9+().\-\s]{9,25}$/',$phone) || strlen($password)<12 || strlen($password)>72) {
                    throw new DomainException('Hãy nhập họ tên, email, số điện thoại hợp lệ và mật khẩu từ 12–72 ký tự.');
                }
                if (row('SELECT id_dangky FROM tbl_dangky WHERE email=?',[$email])) throw new DomainException('Email này đã được đăng ký.');
                $hash=password_hash($password,PASSWORD_DEFAULT);
                run('INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai) VALUES (?,?,?,?,?)',
                    [$name,$email,'',$hash,$phone]);
                session_regenerate_id(true);
                bind_customer_session((int)db()->lastInsertId(),$hash);
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                notice('Tạo tài khoản thành công!','success');
                redirect_to(link_to(customer_login_destination()));
            case 'logout':
                sign_out('customer');
                unset($_SESSION['checkout_after_login']);
                notice('Bạn đã đăng xuất.','success');
                redirect_to(link_to('home'));
            case 'profile':
                $user=require_customer();
                $name=trim((string)($_POST['name']??''));
                $phone=trim((string)($_POST['phone']??''));
                $address=trim((string)($_POST['address']??''));
                if (mb_strlen($name)<2 || mb_strlen($name)>160 ||
                    !preg_match('/^[0-9+().\-\s]{9,25}$/',$phone) || mb_strlen($address)>200) {
                    throw new DomainException('Thông tin cá nhân không hợp lệ.');
                }
                run('UPDATE tbl_dangky SET tenkhachhang=?,dienthoai=?,diachi=? WHERE id_dangky=?',
                    [$name,$phone,$address,$user['id_dangky']]);
                notice('Đã lưu thông tin tài khoản.','success');
                redirect_to(link_to('account'));
            case 'password':
                $user=require_customer();
                $old=(string)($_POST['old_password']??'');
                $new=(string)($_POST['new_password']??'');
                $confirm=(string)($_POST['confirm_password']??'');
                if (strlen($new)<12 || strlen($new)>72 || $new!==$confirm) throw new DomainException('Mật khẩu mới phải dài 12–72 ký tự và nhập lại trùng khớp.');
                $record=row('SELECT matkhau FROM tbl_dangky WHERE id_dangky=?',[$user['id_dangky']]);
                if (!$record || !verify_legacy_password($old,$record['matkhau'])) throw new DomainException('Mật khẩu hiện tại không đúng.');
                $hash=password_hash($new,PASSWORD_DEFAULT);
                if (run('UPDATE tbl_dangky SET matkhau=? WHERE id_dangky=? AND matkhau=?',[$hash,$user['id_dangky'],$record['matkhau']])!==1) {
                    throw new DomainException('Thông tin đăng nhập vừa thay đổi. Vui lòng đăng nhập lại.');
                }
                session_regenerate_id(true);
                bind_customer_session((int)$user['id_dangky'],$hash);
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                notice('Đổi mật khẩu thành công.','success');
                redirect_to(link_to('account'));
            case 'mark_notif_read':
                $user=require_customer();
                $nid=as_int($_POST['id']??0,1,2147483647);
                mark_notification_read((int)$user['id_dangky'],$nid);
                redirect_to(link_to('notifications'));
            case 'mark_all_notif_read':
                $user=require_customer();
                mark_all_notifications_read((int)$user['id_dangky']);
                notice('Đã đánh dấu tất cả thông báo là đã đọc.','success');
                redirect_to(link_to('notifications'));
            case 'report_bank_transfer':
                $user=require_customer();
                $code=trim((string)($_POST['order_code']??''));
                if ($code==='') throw new DomainException('Thiếu mã đơn hàng.');
                report_bank_transfer($code,(int)$user['id_dangky'],(string)($_POST['transfer_note']??''));
                notice('Đã nhận thông báo. Cửa hàng sẽ kiểm tra giao dịch MB Bank; đơn vẫn CHƯA được xác nhận thanh toán.','success');
                redirect_to(link_to('order',['code'=>$code]));
            case 'customer_cancel_order':
                $user=require_customer();
                $code=trim((string)($_POST['order_code']??''));
                customer_cancel_order($code,(int)$user['id_dangky'],(string)($_POST['cancel_reason']??''));
                notice('Đơn hàng đã hủy thành công, tồn kho đã được hoàn lại.','success');
                redirect_to(link_to('order',['code'=>$code]));
            case 'customer_change_payment':
                $user=require_customer();
                $code=trim((string)($_POST['order_code']??''));
                $method=(string)($_POST['payment_method']??'');
                if ((string)($_POST['not_transferred']??'')!=='1') {
                    throw new DomainException('Vui lòng xác nhận bạn chưa chuyển khoản cho đơn hàng này.');
                }
                customer_change_payment_method($code,(int)$user['id_dangky'],$method);
                notice('Đã đổi phương thức thanh toán. Vui lòng kiểm tra lại thông tin đơn hàng.','success');
                redirect_to(link_to('order',['code'=>$code]));
            case 'checkout':
                $user=require_customer();
                $checkoutToken=trim((string)($_POST['checkout_token']??''));
                $completedTokens=$_SESSION['completed_checkout_tokens']??[];
                if ($checkoutToken!=='' && is_array($completedTokens) && isset($completedTokens[$checkoutToken])) {
                    $existingCode=(string)$completedTokens[$checkoutToken];
                    $existingOrder=row('SELECT order_code FROM tbl_orders WHERE order_code=? AND user_id=? LIMIT 1',[$existingCode,(int)$user['id_dangky']]);
                    if ($existingOrder) {
                        notice('Đơn hàng này đã được ghi nhận trước đó (tránh tạo trùng đơn).','info');
                        redirect_to(link_to('order',['code'=>$existingOrder['order_code']]));
                    }
                }
                $cart=$_SESSION['cart']??[];
                $createdOrder=create_order_from_cart($user,$cart,$_POST);
                unset($_SESSION['cart'],$_SESSION['checkout_token']);
                if ($checkoutToken!=='') {
                    if (!is_array($completedTokens)) $completedTokens=[];
                    $completedTokens[$checkoutToken]=(string)$createdOrder['order_code'];
                    if (count($completedTokens)>10) $completedTokens=array_slice($completedTokens,-10,null,true);
                    $_SESSION['completed_checkout_tokens']=$completedTokens;
                }
                notice('Đơn hàng đã được ghi nhận.','success');
                redirect_to(link_to('order',['code'=>$createdOrder['order_code']]));
            default:
                http_response_code(400);
                throw new DomainException('Yêu cầu không được hỗ trợ.');
        }
    }
} catch (DomainException $e) {
    notice($e->getMessage(),'danger');
    if ((string)($_POST['action']??'')==='report_bank_transfer') {
        redirect_to(link_to('order',['code'=>trim((string)($_POST['order_code']??''))]));
    }
    if (in_array((string)($_POST['action']??''),['customer_cancel_order','customer_change_payment'],true)) {
        redirect_to(link_to('order',['code'=>trim((string)($_POST['order_code']??''))]));
    }
    $target=match ((string)($_POST['action']??'')) {
        'support_create'=>'contact','login'=>'login','register'=>'register','profile'=>'account','password'=>'password','checkout'=>'checkout',
        default=>'cart'
    };
    redirect_to(link_to($target));
} catch (Throwable $e) {
    error_log('[BanHang customer] '.$e->getMessage());
    http_response_code(500);
    $dbSchemaError = $e instanceof PDOException && in_array((string)$e->getCode(), ['42S02', '42S22'], true);
    $title = $dbSchemaError ? 'Cơ sở dữ liệu chưa đồng bộ' : 'Không thể xử lý yêu cầu';
    $explanation = $dbSchemaError
        ? 'Máy chủ đang thiếu bảng hoặc cột cần thiết để xử lý đơn hàng. Quản trị viên cần sao lưu dữ liệu và chạy banhang.sql trong phpMyAdmin, không nhập lại bản SQL mẫu.'
        : 'Có lỗi khi xử lý yêu cầu. Vui lòng kiểm tra nhật ký PHP/Apache trên máy chủ.';
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<link rel="icon" type="image/svg+xml" sizes="any" href="' . h(asset_url('images/banhang-icon.svg')) . '">';
    echo '<title>' . h($title) . ' | BanHang</title><link rel="stylesheet" href="' . h(asset_url('css/style.css')) . '"></head><body>';
    echo '<main class="container section"><div class="surface" style="max-width:690px;margin:70px auto">';
    echo '<h1>' . h($title) . '</h1><p>' . h($explanation) . '</p>';
    echo '<p>Nếu bạn vừa bấm đặt hàng, vui lòng kiểm tra mục <strong>Đơn hàng của tôi</strong> trước khi đặt lại để tránh tạo trùng đơn. Giỏ hàng vẫn được giữ nếu đơn hàng chưa được tạo.</p>';
    echo '<div style="display:flex;gap:10px;flex-wrap:wrap"><a class="button" href="' . h(link_to('orders')) . '">Kiểm tra đơn hàng của tôi</a><a class="button button--light" href="' . h(link_to('cart')) . '">Quay lại giỏ hàng</a></div></div></main></body></html>';
    exit;
}

// Only allow a server-owned checkout continuation; never accept a redirect URL from the client.
function customer_login_destination(): string
{
    $resume = !empty($_SESSION['checkout_after_login']);
    unset($_SESSION['checkout_after_login']);
    return $resume && !empty($_SESSION['cart']) ? 'checkout' : 'account';
}

function select_cart_items(): array
{
    $cart=$_SESSION['cart']??[];
    if (!$cart) return [];
    $entries=[];$ids=[];
    foreach ($cart as $key=>$quantity) {
        [$id,$variant]=parse_cart_key((string)$key);
        if ($id<1 || (int)$quantity<1) continue;
        $entries[]=['key'=>(string)$key,'id'=>$id,'variant'=>$variant,'qty'=>(int)$quantity];
        $ids[$id]=$id;
    }
    if (!$entries) return [];
    $idList=array_values($ids);
    $placeholders=implode(',',array_fill(0,count($idList),'?'));
    $products=rows('SELECT p.id_sanpham,p.tensanpham,p.giasp,p.hinhanh,p.soluong,c.tendanhmuc
                    FROM tbl_sanpham p JOIN tbl_danhmuc c ON c.id_danhmuc=p.id_danhmuc
                    WHERE p.id_sanpham IN ('.$placeholders.')',$idList);
    $map=[];foreach ($products as $product) $map[(int)$product['id_sanpham']]=$product;
    $items=[];
    foreach ($entries as $entry) {
        if (!isset($map[$entry['id']])) continue;
        $item=$map[$entry['id']];
        $variant=$entry['variant'];
        if (is_phone_product($item) && $variant==='BASE') $variant=array_key_first(available_variants($entry['id']))??'BASE';
        if (!is_phone_product($item)) $variant='BASE';
        $item['cart_key']=$entry['key'];
        $item['variant']=$variant;
        $item['variant_label']=$variant==='BASE'?'':$variant;
        $item['cart_qty']=$entry['qty'];
        $item['cart_price_error']=false;
        try {
            $item['cart_unit_price']=variant_price($item,$variant);
            $item['cart_total']=$item['cart_qty']*$item['cart_unit_price'];
        } catch (DomainException $e) {
            $item['cart_price_error']=true;
            $item['cart_unit_price']=null;
            $item['cart_total']=0;
        }
        $items[]=$item;
    }
    return $items;
}
function product_grid(array $products): void
{
    if (!$products) { echo '<div class="empty-state"><h3>Chưa có sản phẩm phù hợp</h3><p>Hãy thử từ khóa hoặc bộ lọc khác.</p></div>'; return; }
    echo '<div class="products-grid">';
    foreach ($products as $p) ep_card($p);
    echo '</div>';
}
function section_header(string $title,string $subtitle='',string $link=''): void
{
    echo '<div class="section-heading"><div><h2>'.h($title).'</h2><p>'.h($subtitle).'</p></div>';
    if ($link!=='') echo '<a class="link-blue" href="'.h($link).'">Xem tất cả ↗</a>';
    echo '</div>';
}
function input_field(string $name,string $label,string $value='',string $type='text',string $extra=''): void
{
    echo '<label class="field-group"><span>'.h($label).'</span><input class="field" type="'.h($type).'" name="'.h($name).'" value="'.h($value).'" '. $extra . '></label>';
}
function page_title(string $title,string $desc=''): void
{
    echo '<section class="page-title"><div class="container"><p class="eyebrow">BANHANG TECH STORE</p><h1>'.h($title).'</h1>';
    if ($desc!=='') echo '<p>'.h($desc).'</p>';
    echo '</div></section>';
}


try {
    // Resolve all authentication and checkout redirects before emitting HTML.
    // The render layer must never redirect after the storefront header is sent.
    if ($page === 'checkout' && empty($_SESSION['cart'])) {
        unset($_SESSION['checkout_after_login']);
        redirect_to(link_to('cart'));
    }
    if (in_array($page, ['checkout','account','password','notifications','orders','order','legacy_order'], true)) {
        $user = current_user();
        if (!$user) {
            if ($page === 'checkout') {
                $_SESSION['checkout_after_login'] = true;
                notice('Vui lòng đăng nhập hoặc đăng ký để tiếp tục thanh toán. Giỏ hàng của bạn vẫn được giữ.','info');
            }
            redirect_to(link_to('login'));
        }
    }
    if ($page === 'checkout') {
        $checkoutItems = select_cart_items();
        if (!$checkoutItems) redirect_to(link_to('cart'));
        foreach ($checkoutItems as $item) {
            if ($item['cart_price_error']) {
                notice('Một số dung lượng trong giỏ chưa có giá bán. Vui lòng xóa sản phẩm chưa có giá rồi chọn lại.','danger');
                redirect_to(link_to('cart'));
            }
        }
    }
    // Auto-mark order notifications read BEFORE header renders bell badge (skip brand-new ORDER_CREATED within 5s of checkout)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $page === 'order') {
        $activeUser = current_user();
        $viewCode = trim((string)($_GET['code'] ?? ''));
        if ($activeUser && $viewCode !== '') {
            $owned = row('SELECT id FROM tbl_orders WHERE order_code=? AND user_id=? LIMIT 1', [$viewCode, (int)$activeUser['id_dangky']]);
            if ($owned) {
                run(
                    "UPDATE tbl_notifications
                     SET is_read=1, read_at=COALESCE(read_at, NOW())
                     WHERE user_id=? AND order_id=? AND is_read=0
                       AND NOT (notification_type='ORDER_CREATED' AND created_at >= NOW() - INTERVAL 5 SECOND)",
                    [(int)$activeUser['id_dangky'], (int)$owned['id']]
                );
            }
        }
    }
    include __DIR__ . '/pages/header.php';
    include __DIR__ . '/pages/main.php';
    include __DIR__ . '/pages/footer.php';
} catch (Throwable $e) {
    error_log('[BanHang storefront shell] ' . $e->getMessage());
    http_response_code(500);
    echo '<main class="container section"><div class="surface"><h1>Không thể tải website.</h1><p>Vui lòng kiểm tra cấu hình máy chủ và cơ sở dữ liệu.</p></div></main>';
}
