<?php
declare(strict_types=1);
// Presentation-only storefront enhancements. All prices, stock and actions remain server-owned.
function ep_icon(string $name): string {
    $paths = [
      'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
      'user'=>'<circle cx="12" cy="8" r="3.5"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
      'cart'=>'<path d="M3 3h2l2.5 12h11l3-8H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
      'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
      'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
      'chevron'=>'<path d="m9 18 6-6-6-6"/>','left'=>'<path d="m15 18-6-6 6-6"/>',
      'truck'=>'<path d="M2 6h12v11H2zM14 10h4l4 4v3h-8"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/>',
      'shield'=>'<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11"/><path d="m9 12 2 2 4-4"/>',
      'head'=>'<path d="M3 14v-3a9 9 0 0 1 18 0v3M3 13h4v6H3zM17 13h4v6h-4z"/>',
      'phone'=>'<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/>',
      'laptop'=>'<rect x="4" y="4" width="16" height="13" rx="2"/><path d="M2 20h20"/>',
      'watch'=>'<rect x="5" y="6" width="14" height="12" rx="3"/><path d="m8 6 1-4h6l1 4m-9 12 1 4h6l1-4"/>',
      'box'=>'<path d="m3 7 9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5m-9 5v10"/>',
      'close'=>'<path d="m6 6 12 12M18 6 6 18"/>',
      'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 9h18c0-1-3-2-3-9M10 21h4"/>',
      'eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
      'pause'=>'<path d="M9 5v14M15 5v14"/>','play'=>'<path d="m8 5 12 7-12 7Z"/>',
    ];
    return '<svg class="ep-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">'.($paths[$name]??$paths['box']).'</svg>';
}
function ep_categories(): array {
    static $cats=null;
    if ($cats===null) $cats=rows("SELECT id_danhmuc,tendanhmuc FROM tbl_danhmuc WHERE tendanhmuc NOT LIKE '[DEMO]%' ORDER BY thutu,id_danhmuc");
    return $cats;
}
function ep_category_icon(string $label): string {
    $v=mb_strtolower($label);
    foreach (['điện thoại'=>'phone','laptop'=>'laptop','tai nghe'=>'head','âm thanh'=>'head','đồng hồ'=>'watch'] as $needle=>$icon)
        if (str_contains($v,$needle)) return $icon;
    return 'box';
}
function ep_catalog(): array {
    static $products=null;
    if ($products===null) $products=rows('SELECT p.id_sanpham,p.tensanpham,p.giasp,p.hinhanh,p.soluong,p.id_danhmuc,c.tendanhmuc FROM tbl_sanpham p JOIN tbl_danhmuc c ON c.id_danhmuc=p.id_danhmuc WHERE p.tinhtrang=1 ORDER BY p.id_sanpham DESC LIMIT 160');
    return $products;
}
function ep_pick(string $category,string $preferred=''): ?array {
    $available=array_values(array_filter(ep_catalog(),static fn($p)=>ep_category_icon($p['tendanhmuc'])===$category && (int)$p['soluong']>0 && str_starts_with(safe_image($p['hinhanh']),project_url('images/')) && !str_ends_with(safe_image($p['hinhanh']),'/fallback.svg')));
    if ($preferred!=='') foreach ($available as $p) if (mb_stripos($p['tensanpham'],$preferred)!==false) return $p;
    return $available[0]??null;
}
function ep_media(array $p, bool $eager=false): string {
    $url=safe_image((string)$p['hinhanh']);
    if (str_ends_with($url,'/fallback.svg')) return '<span class="ep-media-missing">Ảnh sản phẩm đang cập nhật</span>';
    return '<img '.($eager?'loading="eager" fetchpriority="high"':'loading="lazy"').' decoding="async" data-ep-photo src="'.h($url).'" alt="'.h($p['tensanpham']).'">';
}
function ep_card(array $p): void {
    $id=(int)$p['id_sanpham'];$variant=is_phone_product($p)?'128GB':'BASE';$price=null;
    try {$price=variant_price($p,$variant);}catch(DomainException $e){}
    $stock=(int)$p['soluong'];$href=h(link_to('product',['id'=>$id]));
    echo '<article class="product-card ep-card"><a class="product-card__image" href="'.$href.'">'.ep_media($p).'<span class="ep-card-tag">'.($stock>0?'CÒN HÀNG':'HẾT HÀNG').'</span><span class="ep-quick">Xem chi tiết '.ep_icon('arrow').'</span></a>';
    echo '<p class="product-card__cat">'.h($p['tendanhmuc']).'</p><h3><a href="'.$href.'">'.h($p['tensanpham']).'</a></h3><p class="ep-stock">'.($stock>0?'Có sẵn tại cửa hàng':'Tạm hết hàng').'</p><div class="product-card__bottom"><strong>'.($price===null?'Chưa có giá':money($price)).'</strong>';
    if ($price!==null && $stock>0) {
      echo '<form action="'.h(project_url('index.php')).'" method="post">'.csrf_field().'<input type="hidden" name="action" value="add_cart"><input type="hidden" name="product_id" value="'.$id.'"><input type="hidden" name="variant" value="'.h($variant).'"><input type="hidden" name="qty" value="1"><button type="submit" class="icon-button" aria-label="Thêm '.h($p['tensanpham']).' vào giỏ hàng">'.ep_icon('cart').'</button></form>';
    }
    echo '</div></article>';
}
function ep_home(): void {
    $phone=ep_pick('phone','iPhone 17 Pro');$laptop=ep_pick('laptop','ASUS TUF');$audio=ep_pick('head','AirPods Pro 3');$watch=ep_pick('watch','Galaxy Watch8');$acc=ep_pick('box','Anker 335');
    $slides=[
      ['BỘ SƯU TẬP ĐIỆN THOẠI','Nâng tầm<br>trải nghiệm.','Khám phá công nghệ mới, chọn thiết bị theo cách của bạn.',$phone,'phone'],
      ['WORK & PLAY','Hiệu năng<br>bứt phá.','Từ học tập đến giải trí, chọn laptop phù hợp nhu cầu.',$laptop,'laptop'],
      ['SOUND ON','Âm thanh<br>chất riêng.','Tìm tai nghe phù hợp cho mỗi khoảnh khắc.',$audio,'audio']
    ];
    echo '<div class="container ep-home"><section class="ep-hero-grid"><div class="ep-hero" data-ep-carousel aria-label="Bộ sưu tập nổi bật" aria-roledescription="carousel"><div class="ep-slides">';
    foreach ($slides as $i=>$s) {
      [$label,$title,$sub,$p,$category]=$s;
      echo '<article class="ep-slide ep-slide--'.$i.'" data-ep-slide'.($i?' hidden':'').'><div class="ep-hero-copy"><span class="ep-kicker">'.h($label).'</span><h1>'.$title.'</h1><p>'.h($sub).'</p><a class="button ep-orange" href="'.h(link_to('products',['category'=>$category])).'">Mua sắm ngay '.ep_icon('arrow').'</a></div>';
      if ($p) echo '<a class="ep-hero-photo" href="'.h(link_to('product',['id'=>(int)$p['id_sanpham']])).'">'.ep_media($p,$i===0).'<span>'.h($p['tensanpham']).'</span></a>';
      echo '</article>';
    }
    echo '</div><div class="ep-carousel-footer"><div class="ep-dots">';
    foreach ($slides as $i=>$s) echo '<button type="button" data-ep-dot="'.$i.'" aria-label="Banner '.($i+1).'" aria-pressed="'.($i===0?'true':'false').'"></button>';
    echo '</div><div class="ep-controls"><button type="button" data-ep-prev aria-label="Banner trước">'.ep_icon('left').'</button><button type="button" data-ep-next aria-label="Banner tiếp theo">'.ep_icon('chevron').'</button><button type="button" data-ep-pause aria-label="Tạm dừng chuyển động" aria-pressed="false"><span data-pause-icon>'.ep_icon('pause').'</span><span data-play-icon hidden>'.ep_icon('play').'</span></button></div></div></div><div class="ep-promos">';
    foreach ([['WORK & PLAY','Laptop cho<br>mọi nhu cầu.',$laptop,'laptop','navy'],['SMART ACCESSORIES','Âm thanh<br>thật khác biệt.',$audio,'audio','peach']] as $promo) {
      [$tag,$headline,$p,$category,$tone]=$promo;
      echo '<a class="ep-promo ep-promo--'.$tone.'" href="'.h(link_to('products',['category'=>$category])).'"><div><span class="ep-kicker">'.h($tag).'</span><h2>'.$headline.'</h2><b>Khám phá '.ep_icon('arrow').'</b></div>';
      if ($p) echo '<span class="ep-promo-photo">'.ep_media($p).'</span>';
      echo '</a>';
    }
    echo '</div></section><section class="ep-benefits" aria-label="Dịch vụ">';
    foreach ([['truck','Giao hàng tận nơi','Theo dõi đơn hàng dễ dàng'],['shield','An tâm mua sắm','Thông tin minh bạch'],['head','Hỗ trợ tận tâm','Tư vấn và giải đáp'],['box','Quản lý đơn hàng','Xem trạng thái trực tuyến']] as $b) echo '<div><span class="ep-icon-box">'.ep_icon($b[0]).'</span><div><strong>'.h($b[1]).'</strong><small>'.h($b[2]).'</small></div></div>';
    echo '</section><section class="section ep-section"><div class="ep-kicker">KHÁM PHÁ</div><div class="section-heading"><h2>Bạn đang tìm gì?</h2><a class="link-blue" href="'.h(link_to('products')).'">Tất cả sản phẩm '.ep_icon('arrow').'</a></div><div class="ep-categories">';
    foreach(ep_categories() as $c)echo '<a href="'.h(link_to('products',['category_id'=>(int)$c['id_danhmuc']])).'"><span class="ep-icon-box">'.ep_icon(ep_category_icon($c['tendanhmuc'])).'</span><strong>'.h($c['tendanhmuc']).'</strong>'.ep_icon('arrow').'</a>';
    echo '</div></section><section class="ep-campaign"><div><span class="ep-kicker">BANHANG SELECTION</span><h2>Khám phá công nghệ nổi bật</h2><p>Thiết bị phù hợp cho học tập, làm việc và giải trí.</p></div><a class="button ep-orange" href="'.h(link_to('products')).'">Xem bộ sưu tập '.ep_icon('arrow').'</a></section>';
    $featured=[];$ids=[];
    foreach ([$phone,$laptop,$audio,$watch,$acc] as $p) if($p && !isset($ids[$p['id_sanpham']])){$featured[]=$p;$ids[$p['id_sanpham']]=true;}
    foreach(ep_catalog() as $p) if(!isset($ids[$p['id_sanpham']]) && (int)$p['soluong']>0 && count($featured)<12){$featured[]=$p;$ids[$p['id_sanpham']]=true;}
    echo '<section class="section ep-section"><div class="ep-kicker">TECH PICKS</div>';
    section_header('Sản phẩm nổi bật','Khám phá lựa chọn có sẵn tại cửa hàng.',link_to('products'));
    echo '<div class="ep-product-tabs" role="group" aria-label="Lọc sản phẩm nổi bật"><button type="button" class="active" data-ep-filter="all" aria-pressed="true">Tất cả</button>';
    foreach(ep_categories() as $c)echo '<button type="button" data-ep-filter="'.(int)$c['id_danhmuc'].'" aria-pressed="false">'.h($c['tendanhmuc']).'</button>';
    echo '</div><div class="products-grid ep-home-products">';
    foreach($featured as $p){echo '<div data-ep-category="'.(int)$p['id_danhmuc'].'">';ep_card($p);echo '</div>';}
    echo '</div><p class="ep-filter-empty" hidden>Chưa có sản phẩm nổi bật trong danh mục này. <a href="'.h(link_to('products')).'">Xem toàn bộ cửa hàng →</a></p></section>';
    if ($acc) echo '<section class="ep-editorial"><div><span class="ep-kicker">SMART LIVING</span><h2>Tìm chất riêng<br>trong từng kết nối.</h2><p>Phụ kiện thiết thực cho mọi nhịp sống.</p><a class="button ep-orange" href="'.h(link_to('products',['category'=>'accessories'])).'">Khám phá phụ kiện '.ep_icon('arrow').'</a></div><a class="ep-editorial-photo" href="'.h(link_to('product',['id'=>(int)$acc['id_sanpham']])).'">'.ep_media($acc).'</a></section>';
    echo '<section class="section ep-section">';section_header('Mới tại BanHang','Cập nhật thiết bị mới trong danh mục.',link_to('products'));product_grid(array_slice(ep_catalog(),0,4));echo '</section></div>';
}
function ep_auth(string $page): void {
    $register=$page==='register';$phone=ep_pick('phone','iPhone 17 Pro');$audio=ep_pick('head','AirPods Pro 3');
    echo '<div class="container ep-auth"><aside class="ep-auth-brand"><a class="brand" href="'.h(link_to('home')).'"><span class="brand__mark">b.</span><span>banhang<i>.</i></span></a><span class="ep-kicker">YOUR TECH. YOUR WAY.</span><h1>Mở khóa<br>trải nghiệm<br><em>chất tech.</em></h1><p>Một tài khoản, mọi thiết bị bạn yêu thích. Theo dõi đơn hàng và mua sắm theo cách của bạn.</p><div class="ep-auth-media">';
    if($phone)echo '<div class="ep-auth-phone">'.ep_media($phone,true).'</div>';
    if($audio)echo '<div class="ep-auth-audio">'.ep_media($audio).'</div>';
    echo '</div><div class="ep-auth-trust">'.ep_icon('shield').' Bảo mật tài khoản &nbsp; · &nbsp; Hỗ trợ tận tâm</div></aside><section class="ep-auth-form"><div class="ep-auth-inner"><div class="ep-auth-tabs"><a class="'.(!$register?'active':'').'" href="'.h(link_to('login')).'">Đăng nhập</a><a class="'.($register?'active':'').'" href="'.h(link_to('register')).'">Đăng ký</a></div><div class="ep-kicker">BANHANG MEMBERS</div><h2>'.($register?'Bắt đầu hành trình.':'Rất vui gặp lại!').'</h2><p>'.($register?'Tạo tài khoản để khám phá cửa hàng.':'Đăng nhập để tiếp tục mua sắm.').'</p><form action="'.h(project_url('index.php')).'" method="post">'.csrf_field().'<input type="hidden" name="action" value="'.$page.'">';
    if($register)input_field('name','Họ và tên','','text','required minlength="2" maxlength="160" autocomplete="name"');
    input_field('email','Email','','email','required maxlength="100" autocomplete="email"');
    if($register)input_field('phone','Số điện thoại','','tel','required maxlength="25" autocomplete="tel"');
    echo '<div class="ep-password">';input_field('password','Mật khẩu'.($register?' (12–72 ký tự)':''),'','password','required '.($register?'minlength="12" maxlength="72"':'').' autocomplete="'.($register?'new-password':'current-password').'"');echo '<button type="button" data-ep-password aria-label="Hiện mật khẩu" aria-pressed="false">'.ep_icon('eye').'</button></div>';
    echo '<button class="button full" type="submit">'.($register?'Tạo tài khoản':'Đăng nhập').' '.ep_icon('arrow').'</button></form><p class="ep-auth-bottom">'.($register?'Đã có tài khoản? <a href="'.h(link_to('login')).'">Đăng nhập</a>':'Chưa có tài khoản? <a href="'.h(link_to('register')).'">Đăng ký ngay</a>').'</p><a class="ep-back" href="'.h(link_to('home')).'">← Quay về cửa hàng</a></div></section></div>';
}
function ep_cart_drawer(): void {
    try{$items=select_cart_items();}catch(Throwable $e){error_log('[BanHang cart preview] '.$e->getMessage());return;}
    echo '<dialog class="ep-cart-dialog" id="ep-cart-dialog" aria-labelledby="ep-cart-title"><div class="ep-drawer-inner"><header><div><span class="ep-kicker">YOUR BAG</span><h2 id="ep-cart-title">Giỏ hàng của bạn</h2></div><button type="button" data-ep-close aria-label="Đóng giỏ hàng">'.ep_icon('close').'</button></header><div class="ep-drawer-items">';
    $total=0;$missing=false;
    if(!$items)echo '<div class="empty-state">'.ep_icon('cart').'<h3>Giỏ hàng đang trống</h3><p>Khám phá các sản phẩm công nghệ ngay.</p></div>';
    foreach($items as $item){
      $total+=(int)$item['cart_total'];$missing=$missing||$item['cart_price_error'];
      echo '<div class="ep-drawer-item"><a href="'.h(link_to('product',['id'=>(int)$item['id_sanpham']])).'">'.ep_media($item).'</a><div><strong>'.h($item['tensanpham']).'</strong><small>'.h($item['variant_label']).' · SL: '.(int)$item['cart_qty'].'</small><b>'.($item['cart_price_error']?'Chưa có giá':money($item['cart_total'])).'</b></div></div>';
    }
    echo '</div><footer><div><strong>Tạm tính</strong><strong>'.($missing?'Chưa thể tính':money($total)).'</strong></div><a class="button full" href="'.h(link_to('cart')).'">Xem giỏ hàng '.ep_icon('arrow').'</a>';
    if($items&&!$missing)echo '<a class="button ep-orange full" href="'.h(link_to('checkout')).'">Thanh toán</a>';
    echo '</footer></div></dialog><a class="ep-support" href="'.h(link_to('contact')).'" aria-label="Liên hệ hỗ trợ">'.ep_icon('head').'</a>';
}

function ep_page_head(string $title): void
{
    $full = h($title . ' | ' . setting('store_name', 'BanHang Tech Store'));
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . $full . '</title><meta name="description" content="BanHang — công nghệ cho cuộc sống hiện đại.">';
    echo '<meta name="csrf-token" content="' . h(csrf_token()) . '">';
    echo '<meta name="api-url" content="' . h(project_url('api.php')) . '">';
    echo '<link rel="stylesheet" href="' . h(asset_url('css/style.css')) . '"><script src="' . h(asset_url('js/app.js')) . '" defer></script><link rel="stylesheet" href="' . h(asset_url('css/electro.css')) . '"><script src="' . h(asset_url('js/electro.js')) . '" defer></script></head><body class="ep">';
    $user = current_user();
    $count = array_sum(array_map('intval', $_SESSION['cart'] ?? []));
    $unreadCount = 0;
    $recentNotifs = [];
    if ($user) {
        try {
            $unreadCount = unread_notification_count((int)$user['id_dangky']);
            $recentNotifs = user_notifications((int)$user['id_dangky'], 6, 0);
        } catch (Throwable $e) {
            error_log('[BanHang notif header] ' . $e->getMessage());
        }
    }
    echo '<div class="utility"><div class="container utility__inner"><span>BANHANG • CÔNG NGHỆ CHO MỌI PHONG CÁCH</span></div></div>';
    echo '<header class="header" data-logged-in="' . ($user ? '1' : '0') . '"><div class="container header__main"><a class="brand" href="index.php"><span class="brand__mark">b.</span><span>banhang<i>.</i></span></a>';
    echo '<form class="search" method="get" action="index.php"><input type="hidden" name="page" value="products"><input name="q" aria-label="Tìm sản phẩm" maxlength="120" placeholder="Bạn đang tìm sản phẩm gì?" value="' . h($_GET['q'] ?? '') . '"><button type="submit" aria-label="Tìm kiếm">' . ep_icon('search') . '</button></form>';
    echo '<div class="header__links">';
    if ($user) {
        echo '<div class="notif-wrap" data-notif-wrap>';
        echo '<button type="button" class="notif-bell" aria-label="Thông báo" aria-expanded="false" data-notif-toggle>';
        echo '<span class="notif-bell__icon">' . ep_icon('bell') . '</span>';
        echo '<span class="notif-badge' . ($unreadCount > 0 ? '' : ' is-hidden') . '" data-notif-badge>' . ($unreadCount > 99 ? '99+' : $unreadCount) . '</span>';
        echo '</button>';
        echo '<div class="notif-dropdown" id="notif-dropdown" hidden>';
        echo '<div class="notif-dropdown__head"><strong>Thông báo</strong>';
        echo '<button type="button" class="link-blue notif-mark-all" data-notif-mark-all>Đánh dấu đã đọc</button></div>';
        echo '<div class="notif-dropdown__list" data-notif-list>';
        if (!$recentNotifs) {
            echo '<p class="notif-empty">Chưa có thông báo nào.</p>';
        } else {
            foreach ($recentNotifs as $n) {
                $href = trim((string)$n['link_url']) !== '' ? (string)$n['link_url'] : link_to('notifications');
                echo '<a class="notif-item' . ((int)$n['is_read'] === 0 ? ' is-unread' : '') . '" href="' . h($href) . '" data-notif-id="' . (int)$n['id'] . '">';
                echo '<strong>' . h($n['title']) . '</strong>';
                echo '<p>' . h($n['message']) . '</p>';
                echo '<small>' . h($n['created_at']) . '</small></a>';
            }
        }
        echo '</div><div class="notif-dropdown__foot"><a href="' . link_to('notifications') . '">Xem tất cả thông báo →</a></div></div></div>';
    }
    echo '<a class="ep-header-account" aria-label="Tài khoản" href="' . link_to($user ? 'account' : 'login') . '">' . ep_icon('user') . '<span>Tài khoản</span></a>';
    echo '<a href="' . link_to('cart') . '" data-ep-cart aria-label="Giỏ hàng: ' . $count . ' sản phẩm">' . ep_icon('cart') . '<span>Giỏ hàng</span><b class="ep-count">' . $count . '</b></a>';
    echo '<button class="mobile-toggle" type="button" aria-label="Mở menu" data-menu-toggle>☰</button></div></div>';
    echo '<div class="ep-nav-band"><nav class="nav container" id="mobile-nav" aria-label="Điều hướng chính"><details class="ep-mega"><summary>' . ep_icon('menu') . ' Tất cả danh mục <span>⌄</span></summary><div class="ep-mega-list">';
    foreach (ep_categories() as $cat) echo '<a href="' . h(link_to('products',['category_id'=>(int)$cat['id_danhmuc']])) . '">' . ep_icon(ep_category_icon($cat['tendanhmuc'])) . '<span>' . h($cat['tendanhmuc']) . '</span>' . ep_icon('chevron') . '</a>';
    echo '</div></details><a href="' . h(link_to('home')) . '">Trang chủ</a><a href="' . h(link_to('products')) . '">Sản phẩm</a><a href="' . h(link_to('products',['category'=>'laptop'])) . '">Laptop</a><a href="' . h(link_to('products',['category'=>'phone'])) . '">Điện thoại</a><a href="' . h(link_to('news')) . '">Tin công nghệ</a><a href="' . h(link_to('contact')) . '">Liên hệ</a><a class="ep-nav-help" href="' . h(link_to('orders')) . '">' . ep_icon('box') . ' Đơn hàng</a></nav></div></header>';
}
