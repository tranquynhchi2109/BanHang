<?php
$renderObLevel = ob_get_level();
ob_start();
try {
echo '<main>';
echo '<div class="container flash">'.(notices_html()??'').'</div>';

if ($page==='home') {
    ep_home();
}
elseif ($page==='products' || $page==='recommendations') {
    $q=trim((string)($_GET['q']??''));
    $category=(string)($_GET['category']??'');
    $categoryId=filter_var($_GET['category_id']??null,FILTER_VALIDATE_INT);
    $brand=(string)($_GET['brand']??'');$budget=(string)($_GET['budget']??'');
    $brands=['Apple','Samsung','ASUS','Dell','OPPO','Lenovo','realme','Anker','vivo','Huawei','Sony','Beats'];
    if(!in_array($brand,$brands,true))$brand='';
    $budgets=['under3'=>[0,3000000],'3to10'=>[3000000,10000000],'10to20'=>[10000000,20000000],'over20'=>[20000000,2147483647]];
    if(!isset($budgets[$budget]))$budget='';
    $sort=(string)($_GET['sort']??($q!==''?'relevance':'latest'));
    $sortSql=match($sort){
        'price_asc'=>BH_LIST_PRICE.' ASC, p.id_sanpham DESC',
        'price_desc'=>BH_LIST_PRICE.' DESC, p.id_sanpham DESC',
        'name'=>'p.tensanpham ASC, p.id_sanpham DESC',
        default=>'p.id_sanpham DESC'
    };
    $currentPage=max(1,min(999,(int)($_GET['p']??1)));
    $limit=20;$offset=($currentPage-1)*$limit;
    $where=[catalog_visibility($q)];$params=[];$rankParams=[];
    $rank=catalog_search($q,$where,$params,$rankParams);
    if ($sort==='relevance') $sortSql=$rank.$sortSql;
    else $rankParams=[];
    if ($categoryId) {$where[]='p.id_danhmuc=?';$params[]=$categoryId;}
    elseif ($category!=='') {
        $patterns=['phone'=>'%điện thoại%','laptop'=>'%laptop%','audio'=>'%tai nghe%','watch'=>'%đồng hồ%','accessories'=>'%phụ kiện%'];
        if (isset($patterns[$category])) {$where[]='LOWER(c.tendanhmuc) LIKE ?';$params[]=$patterns[$category];}
    }
    if($brand!==''){
        if($brand==='Apple'){$where[]='(p.tensanpham LIKE ? OR p.tensanpham LIKE ? OR p.tensanpham LIKE ? OR p.tensanpham LIKE ? OR p.tensanpham LIKE ? OR p.tensanpham LIKE ?)';array_push($params,'%Apple%','%iPhone%','%MacBook%','%AirPods%','%iPad%','%HomePod%');}
        else{$where[]='p.tensanpham LIKE ?';$params[]='%'.$brand.'%';}
    }
    if($budget!==''){$where[]=BH_LIST_PRICE.' >= ? AND '.BH_LIST_PRICE.' < ?';array_push($params,...$budgets[$budget]);}
    $clause=implode(' AND ',$where);
    $from=catalog_from().' WHERE '.$clause;
    $totalRow=row('SELECT COUNT(*) AS n'.$from,$params);
    $products=rows('SELECT '.BH_LIST_FIELDS.$from.' ORDER BY '.$sortSql.' LIMIT '.$limit.' OFFSET '.$offset,array_merge($params,$rankParams));
    page_title($page==='recommendations'?'Gợi ý cho bạn':'Khám phá sản phẩm','Chọn theo thương hiệu, giá cả và nhu cầu của bạn.');
    echo '<div class="container section"><div class="catalog-layout ret-catalog"><aside class="sidebar-filter"><h3>Danh mục sản phẩm</h3><div class="ret-category-links"><a href="'.h(link_to('products')).'">Tất cả sản phẩm</a>';
    foreach (rows("SELECT id_danhmuc,tendanhmuc FROM tbl_danhmuc WHERE tendanhmuc NOT LIKE '[DEMO]%' ORDER BY thutu,id_danhmuc") as $cat) {
        echo '<a href="'.link_to('products',['category_id'=>(int)$cat['id_danhmuc']]).'">'.h($cat['tendanhmuc']).'</a>';
    }
    echo '</div></aside><section class="catalog-main"><div class="catalog-toolbar"><span><strong>'.(int)($totalRow['n']??0).'</strong> sản phẩm</span><form method="get"><input type="hidden" name="page" value="products"><input type="hidden" name="q" value="'.h($q).'">';
    if ($categoryId) echo '<input type="hidden" name="category_id" value="'.(int)$categoryId.'">';
    elseif ($category!=='') echo '<input type="hidden" name="category" value="'.h($category).'">';
    echo '<select class="field" aria-label="Thương hiệu" name="brand" data-auto-submit><option value="">Tất cả thương hiệu</option>';
    foreach($brands as$b)echo '<option value="'.h($b).'"'.selected($brand,$b).'>'.h($b).'</option>';
    echo '</select><select class="field" aria-label="Khoảng giá" name="budget" data-auto-submit><option value="">Mọi mức giá</option>';
    foreach(['under3'=>'Dưới 3 triệu','3to10'=>'3–10 triệu','10to20'=>'10–20 triệu','over20'=>'Từ 20 triệu']as$k=>$label)echo '<option value="'.$k.'"'.selected($budget,$k).'>'.$label.'</option>';
    echo '</select><button type="submit" class="button button--light">Lọc</button><select class="field" name="sort" aria-label="Sắp xếp" data-auto-submit>'.($q!==''?'<option value="relevance"'.selected($sort,'relevance').'>Phù hợp nhất</option>':'').'<option value="latest"'.selected($sort,'latest').'>Mới nhất</option><option value="price_asc"'.selected($sort,'price_asc').'>Giá tăng dần</option><option value="price_desc"'.selected($sort,'price_desc').'>Giá giảm dần</option><option value="name"'.selected($sort,'name').'>Tên A–Z</option></select></form></div>';
    product_grid($products);
    $pages=(int)ceil((int)($totalRow['n']??0)/$limit);
    echo '<nav class="pagination">';
    for ($p=1;$p<=min($pages,20);$p++) {
        echo '<a class="'.($p===$currentPage?'active':'').'" href="'.link_to('products',array_filter(['q'=>$q,'category'=>$category,'category_id'=>$categoryId,'sort'=>$sort,'brand'=>$brand,'budget'=>$budget,'p'=>$p],static fn($x)=>$x!==''&&$x!==false&&$x!==null)).'">'.$p.'</a>';
    }
    echo '</nav></section></div></div>';
}
elseif ($page==='product') {
    $id=as_int($_GET['id']??0);
    $product=row('SELECT p.*,c.tendanhmuc FROM tbl_sanpham p JOIN tbl_danhmuc c ON p.id_danhmuc=c.id_danhmuc WHERE p.id_sanpham=? AND p.tinhtrang=1',[$id]);
    if (!$product) {http_response_code(404);page_title('Không tìm thấy sản phẩm');}
    else {
        $isPhone=is_phone_product($product);
        $prices=$isPhone?available_variants($id):[];
        $requested=$isPhone?strtoupper(trim((string)($_GET['variant']??''))):'';
        $variant=$isPhone?($requested!==''?$requested:(array_key_first($prices)??'')):'BASE';
        $displayPrice=$isPhone?($prices[$variant]??null):(int)$product['giasp'];
        echo '<div class="container section"><p class="breadcrumb"><a href="'.h(project_url('index.php')).'">Trang chủ</a> / '.h($product['tendanhmuc']).' / '.h($product['tensanpham']).'</p>';
        echo '<div class="product-detail"><div class="product-detail__photo">'.ep_media($product,true).'</div><div class="product-detail__info"><span class="badge">THIẾT BỊ CÔNG NGHỆ</span>';
        echo '<h1>'.h($product['tensanpham']).'</h1><p class="ep-stock">Giá và tồn kho được cập nhật từ cửa hàng</p>';
        echo '<p class="detail-price">'.($displayPrice===null?'Dung lượng chưa có giá bán':money($displayPrice)).'</p>';
        if ($isPhone) {
            $offers=catalog_model_offers();
            if(in_array($id,array_map('intval',array_column($offers,'id_sanpham')),true)){
                echo '<div class="model-offers"><strong>Mã hàng</strong>';
                foreach($offers as $offer){
                    $oid=(int)$offer['id_sanpham'];
                    $label=h($offer['masp']).' · '.(int)$offer['soluong'].' máy';
                    if($oid===$id) echo '<span aria-current="true">'.$label.'</span>';
                    else echo '<a href="'.h(product_variant_link($oid,$variant)).'">'.$label.'</a>';
                }
                echo '</div>';
            }
            if ($requested!=='' && !isset($prices[$requested])) echo '<p role="status">Phiên bản này không còn mở bán. Vui lòng chọn lại dung lượng.</p>';
            echo '<div class="variant-picker"><strong>Chọn dung lượng</strong><div class="variant-options">';
            foreach (phone_capacities($product['tensanpham']) as $option) {
                if (isset($prices[$option])) {
                    echo '<a class="variant-option'.($variant===$option?' active':'').'" href="'.link_to('product',['id'=>$id,'variant'=>$option]).'">'.h($option).'<small>'.money($prices[$option]).'</small></a>';
                } else {
                    echo '<span class="variant-option disabled" title="Chưa có giá được cửa hàng xác nhận">'.h($option).'<small>Chưa mở bán</small></span>';
                }
            }
            echo '</div></div>';
        }
        $specs=catalog_display_specs((string)$product['tomtat']);
        $highlights=[];foreach(['CPU','Chip','CPU (dòng máy)','Chip (dòng máy)','Màn hình','Màn hình (dòng máy)','RAM','RAM (dòng máy)','SSD','SSD (dòng máy)','GPU','Pin','Công suất tối đa','Kiểu máy','Kết nối','Tương thích'] as $key)if(isset($specs[$key])&&count($highlights)<4)$highlights[$key]=$specs[$key];
        if($highlights){echo '<dl class="ret-spec-highlights">';foreach($highlights as $key=>$value)echo '<dt>'.h($key).'</dt><dd>'.h($value).'</dd>';echo '</dl><a class="link-blue" href="#product-specifications">Xem toàn bộ thông số kỹ thuật ↓</a>';}
        echo '<p><strong>Tình trạng:</strong> '.((int)$product['soluong']>0?'Còn '.(int)$product['soluong'].' sản phẩm':'Tạm hết hàng').'</p>';
        if ((int)$product['soluong']>0 && $displayPrice!==null && $displayPrice>0) {
            echo '<form action="'.h(project_url('index.php')).'" method="post" class="purchase-form">'.csrf_field().'<input type="hidden" name="action" value="add_cart"><input type="hidden" name="product_id" value="'.$id.'"><input type="hidden" name="variant" value="'.h($variant).'">';
            echo '<label>Số lượng <input class="field qty" name="qty" type="number" min="1" max="'.min((int)$product['soluong'],20).'" value="1" required></label><button class="button">＋ Thêm vào giỏ hàng</button></form>';
        } else if ($displayPrice===null) {
            echo '<p class="hint">Cửa hàng chưa xác nhận giá dung lượng này. Vui lòng chọn phiên bản có giá hoặc liên hệ cửa hàng.</p>';
        }
        echo '<div class="product-services">✓ Thanh toán bảo mật &nbsp; ✓ Có theo dõi đơn &nbsp; ✓ Tư vấn hỗ trợ</div></div></div>';
        $listed=[];$family=[];foreach($specs as$key=>$value){if(str_ends_with($key,' (dòng máy)'))$family[substr($key,0,-strlen(' (dòng máy)'))]=$value;else $listed[$key]=$value;}
        echo '<section class="section" id="product-specifications"><h2>Thông số kỹ thuật</h2>';
        foreach([['Thông số sản phẩm',$listed],['Các cấu hình của dòng máy',$family]] as [$label,$group])if($group){
            echo '<div class="surface product-specs"><h3 class="ret-spec-heading">'.h($label).'</h3><dl class="ret-spec-table">';foreach($group as$key=>$value)echo '<dt>'.h($key).'</dt><dd>'.h($value).'</dd>';echo '</dl></div>';
        }
        if($family)echo '<p class="hint ret-spec-scope">Các cấu hình theo tài liệu sản phẩm, không phải danh sách phiên bản đang bán.</p>';
        if(!$specs)echo '<div class="surface"><p>Thông số kỹ thuật chưa được công bố trên trang này.</p></div>';
        echo '</section><section class="section"><h2>Mô tả sản phẩm</h2><div class="surface prose">'.nl2br(h(strip_tags((string)$product['noidung']))).'</div></section>';
        $recommended=rows('SELECT '.BH_LIST_FIELDS.catalog_from().' WHERE p.id_danhmuc=? AND p.id_sanpham<>? AND p.tensanpham<>? AND '.catalog_visibility().' ORDER BY p.id_sanpham DESC LIMIT 4',[$product['id_danhmuc'],$id,$product['tensanpham']]);
        section_header('Sản phẩm liên quan','Bạn có thể quan tâm');product_grid($recommended);
        echo '</div>';
    }
}
elseif ($page==='cart' || $page==='checkout') {
    $items=$page==='checkout'?$checkoutItems:select_cart_items();$total=array_sum(array_column($items,'cart_total'));
    $hasMissingPrice=false;
    foreach ($items as $item) {if ($item['cart_price_error']) $hasMissingPrice=true;}
    page_title($page==='cart'?'Giỏ hàng của bạn':'Thanh toán đơn hàng','Kiểm tra sản phẩm và thông tin nhận hàng trước khi đặt hàng.');
    echo '<div class="container section"><div class="checkout-layout"><section class="surface cart-items">';
    if (!$items) echo '<div class="empty-state"><h2>Giỏ hàng trống</h2><p>Thêm sản phẩm yêu thích và quay lại nhé.</p><a class="button" href="'.link_to('products').'">Xem sản phẩm</a></div>';
    elseif ($page==='cart') {
        echo '<h2>Sản phẩm đã chọn</h2>';
        foreach ($items as $item) {
            $id=(int)$item['id_sanpham'];
            $lineUrl=h(product_variant_link($id,$item['variant']));
            echo '<div class="cart-item"><a href="'.$lineUrl.'">'.ep_media($item).'</a><div><strong><a href="'.$lineUrl.'">'.h($item['tensanpham']).'</a></strong>';
            if ($item['variant_label']!=='') echo '<small class="cart-variant">'.h($item['variant_label']).'</small>';
            echo '<p>'.($item['cart_price_error']?'Dung lượng chưa có giá · vui lòng xóa khỏi giỏ':money((int)$item['cart_unit_price'])).'</p></div>';
            echo '<form method="post">'.csrf_field().'<input type="hidden" name="action" value="cart_update"><input type="hidden" name="product_id" value="'.$id.'"><input type="hidden" name="cart_key" value="'.h($item['cart_key']).'"><input class="field qty" aria-label="Số lượng '.h(trim($item['tensanpham'].' '.$item['variant_label'])).'" name="qty" type="number" min="0" max="20" required value="'.(int)$item['cart_qty'].'"><button class="button button--light">Cập nhật</button><button class="cart-remove" type="submit" name="remove_row" value="1" formnovalidate aria-label="Xóa '.h(trim($item['tensanpham'].' '.$item['variant_label'])).' khỏi giỏ">Xóa</button></form></div>';
        }
    } else {
        if (empty($_SESSION['checkout_token']) || !is_string($_SESSION['checkout_token'])) {
            $_SESSION['checkout_token']=bin2hex(random_bytes(16));
        }
        echo '<h2>Thông tin giao hàng</h2><form action="index.php" method="post" id="checkout-form">'.csrf_field().'<input type="hidden" name="action" value="checkout"><input type="hidden" name="expected_total" value="'.(int)$total.'"><input type="hidden" name="checkout_token" value="'.h($_SESSION['checkout_token']).'">';
        input_field('name','Họ và tên',$user['tenkhachhang'],'text','required maxlength="160"');
        input_field('phone','Số điện thoại',$user['dienthoai'],'tel','required maxlength="25"');
        echo '<label class="field-group"><span>Địa chỉ nhận hàng</span><textarea class="field" name="address" minlength="10" maxlength="500" required>'.h($user['diachi']).'</textarea></label>';
        echo '<label class="field-group"><span>Ghi chú giao hàng (không bắt buộc)</span><textarea class="field" maxlength="500" name="note"></textarea></label>';
        echo '<h3>Phương thức thanh toán</h3><label class="radio-option"><input type="radio" name="payment" value="COD" checked> Thanh toán khi nhận hàng (COD)</label>';
        echo '<label class="radio-option"><input type="radio" name="payment" value="BANK"> Chuyển khoản ngân hàng / VietQR</label>';
        echo '<p class="hint">VietQR hiển thị thông tin chuyển khoản, không tự xác nhận tiền đã nhận.</p>';
        echo '<a class="link-blue" href="'.link_to('cart').'">← Quay lại giỏ hàng nếu bạn chưa muốn đặt</a></form>';
    }
    echo '</section><aside class="surface order-summary"><h2>Tóm tắt đơn hàng</h2>';
    foreach ($items as $item) echo '<div class="summary-line"><span>'.h($item['tensanpham']).($item['variant_label']!==''?' · '.h($item['variant_label']):'').' × '.(int)$item['cart_qty'].'</span><strong>'.($item['cart_price_error']?'Chưa có giá':money((int)$item['cart_total'])).'</strong></div>';
    echo '<hr><div class="summary-total"><span>Tổng tiền</span><strong>'.($hasMissingPrice?'Chưa thể tính':money((int)$total)).'</strong></div>';
    if ($hasMissingPrice) echo '<p class="hint">Có sản phẩm chưa được định giá. Xóa dòng đó khỏi giỏ trước khi thanh toán.</p>';
    if ($items && !$hasMissingPrice) {
        if ($page==='checkout') echo '<button form="checkout-form" class="button full" data-confirm="Tạo đơn hàng và tạm giữ tồn kho? Bạn chỉ có thể hủy khi đơn còn chờ xác nhận.">Xác nhận đặt hàng →</button>';
        else echo '<a class="button full" href="'.link_to('checkout').'">Tiến hành thanh toán →</a>';
    }
    echo '</aside></div></div>';
}
elseif ($page==='login' || $page==='register') {
    ep_auth($page);
}
elseif ($page==='account' || $page==='password') {
    page_title('Tài khoản của tôi','Quản lý thông tin giao hàng và bảo mật.');
    echo '<div class="container section account-layout"><aside class="surface account-side"><h2>'.h($user['tenkhachhang']).'</h2><p>'.h($user['email']).'</p><a href="'.link_to('account').'">Thông tin cá nhân</a><a href="'.link_to('orders').'">Đơn hàng của tôi</a><a href="'.link_to('notifications').'">Thông báo của tôi</a><a href="'.link_to('password').'">Đổi mật khẩu</a>';
    echo '<form method="post">'.csrf_field().'<input type="hidden" name="action" value="logout"><button class="button button--light" type="submit">Đăng xuất</button></form></aside>';
    echo '<section class="surface"><h2>'.($page==='password'?'Đổi mật khẩu':'Thông tin cá nhân').'</h2><form method="post">'.csrf_field().'<input type="hidden" name="action" value="'.($page==='password'?'password':'profile').'">';
    if ($page==='password') {
        input_field('old_password','Mật khẩu hiện tại','','password','required');
        input_field('new_password','Mật khẩu mới (12–72 ký tự)','','password','minlength="12" maxlength="72" required');
        input_field('confirm_password','Xác nhận mật khẩu mới','','password','minlength="12" maxlength="72" required');
    } else {
        input_field('name','Họ và tên',$user['tenkhachhang'],'text','maxlength="160" required');
        input_field('email','Email',$user['email'],'email','disabled');
        input_field('phone','Số điện thoại',$user['dienthoai'],'tel','maxlength="25" required');
        echo '<label class="field-group"><span>Địa chỉ</span><textarea class="field" maxlength="200" name="address">'.h($user['diachi']).'</textarea></label>';
    }
    echo '<button class="button">Lưu thay đổi</button></form></section></div>';
}
elseif ($page==='notifications') {
    $uid=(int)$user['id_dangky'];
    $filter=(string)($_GET['filter']??'all');
    $unreadOnly=$filter==='unread';
    $curPage=max(1,min(200,(int)($_GET['p']??1)));
    $perPage=15;
    $offset=($curPage-1)*$perPage;
    $totalRow=row('SELECT COUNT(*) AS n FROM tbl_notifications WHERE user_id=?'.($unreadOnly?' AND is_read=0':''),[$uid]);
    $totalCount=(int)($totalRow['n']??0);
    $unreadCount=unread_notification_count($uid);
    $notifs=user_notifications($uid,$perPage,$offset,$unreadOnly);
    page_title('Trung tâm thông báo','Cập nhật trạng thái thanh toán và giao hàng cho đơn hàng của bạn.');
    echo '<div class="container section"><div class="surface notif-page">';
    echo '<div class="notif-page__head"><div class="filter-tabs">';
    echo '<a class="'.(!$unreadOnly?'active':'').'" href="'.link_to('notifications').'">Tất cả</a>';
    echo '<a class="'.($unreadOnly?'active':'').'" href="'.link_to('notifications',['filter'=>'unread']).'">Chưa đọc ('.$unreadCount.')</a>';
    echo '</div>';
    if ($unreadCount>0) {
        echo '<form method="post" action="'.h(project_url('index.php')).'">'.csrf_field().'<input type="hidden" name="action" value="mark_all_notif_read"><button type="submit" class="button button--light">Đánh dấu tất cả đã đọc</button></form>';
    }
    echo '</div>';
    if (!$notifs) {
        echo '<div class="empty-state"><h3>'.($unreadOnly?'Không có thông báo chưa đọc':'Chưa có thông báo nào').'</h3><p>Khi đơn hàng có cập nhật thanh toán hoặc vận chuyển, thông báo sẽ hiển thị tại đây.</p><a class="button" href="'.link_to('orders').'">Xem đơn hàng của tôi</a></div>';
    } else {
        echo '<div class="notif-list">';
        foreach ($notifs as $n) {
            $isUnread=(int)$n['is_read']===0;
            $href=trim((string)$n['link_url'])!==''?(string)$n['link_url']:link_to('orders');
            echo '<article class="notif-card'.($isUnread?' is-unread':'').'">';
            echo '<div class="notif-card__body"><div class="notif-card__top">';
            echo '<span class="status-pill status-pill--'.($n['notification_type']==='PAYMENT_CONFIRMED' || $n['notification_type']==='ORDER_COMPLETED'?'success':($n['notification_type']==='ORDER_CANCELLED'?'danger':($n['notification_type']==='PAYMENT_REJECTED'?'warning':'info'))).'">'.($isUnread?'Mới':'Đã đọc').'</span>';
            echo '<small>'.h($n['created_at']).'</small></div>';
            echo '<h3>'.h($n['title']).'</h3><p>'.h($n['message']).'</p></div>';
            echo '<div class="notif-card__actions">';
            echo '<a class="button button--light" href="'.h($href).'" data-notif-id="'.(int)$n['id'].'">Xem chi tiết đơn hàng →</a>';
            if ($isUnread) {
                echo '<form method="post" action="'.h(project_url('index.php')).'">'.csrf_field().'<input type="hidden" name="action" value="mark_notif_read"><input type="hidden" name="id" value="'.(int)$n['id'].'"><button type="submit" class="button button--ghost">Đánh dấu đã đọc</button></form>';
            }
            echo '</div></article>';
        }
        echo '</div>';
        $totalPages=(int)ceil($totalCount/$perPage);
        if ($totalPages>1) {
            echo '<nav class="pagination">';
            for ($p=1;$p<=min($totalPages,20);$p++) {
                echo '<a class="'.($p===$curPage?'active':'').'" href="'.link_to('notifications',array_filter(['filter'=>$unreadOnly?'unread':'','p'=>$p])).'">'.$p.'</a>';
            }
            echo '</nav>';
        }
    }
    echo '</div></div>';
}
elseif ($page==='orders' || $page==='order') {
    page_title($page==='orders'?'Đơn hàng của tôi':'Theo dõi đơn hàng','Xem tiến độ thanh toán, đóng gói và giao hàng trực tiếp từ hệ thống.');
    echo '<div class="container section">';
    if ($page==='orders') {
        $curPage=max(1,min(200,(int)($_GET['p']??1)));
        $perPage=15;$offset=($curPage-1)*$perPage;
        $totalOrders=(int)(row('SELECT COUNT(*) AS n FROM tbl_orders WHERE user_id=?',[$user['id_dangky']])['n']??0);
        $orders=rows('SELECT id,order_code,total_amount,order_status,payment_method,payment_status,payment_review_status,created_at,updated_at FROM tbl_orders WHERE user_id=? ORDER BY id DESC LIMIT '.$perPage.' OFFSET '.$offset,[$user['id_dangky']]);
        echo '<div class="surface"><h2>Lịch sử đặt hàng</h2>';
        if ($orders) {
            echo '<div class="table-scroll"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái đơn</th><th>Thao tác</th></tr></thead><tbody>';
            foreach ($orders as $o) {
                $payState=payment_state_summary($o);
                echo '<tr><td><a class="link-blue" href="'.link_to('order',['code'=>$o['order_code']]).'">'.h($o['order_code']).'</a></td>';
                echo '<td>'.h($o['created_at']).'</td>';
                echo '<td><strong>'.money((int)$o['total_amount']).'</strong></td>';
                echo '<td><span class="status-pill status-pill--'.h($payState['tone']).'">'.h($payState['label']).'</span></td>';
                echo '<td><span class="status-pill status-pill--'.h(order_status_tone((string)$o['order_status'])).'">'.h(order_status_label((string)$o['order_status'])).'</span></td>';
                echo '<td><a class="link-blue" href="'.link_to('order',['code'=>$o['order_code']]).'">Theo dõi →</a></td></tr>';
            }
            echo '</tbody></table></div>';
            $totalPages=(int)ceil($totalOrders/$perPage);
            if ($totalPages>1) {
                echo '<nav class="pagination">';
                for ($p=1;$p<=min($totalPages,20);$p++) echo '<a class="'.($p===$curPage?'active':'').'" href="'.link_to('orders',['p'=>$p]).'">'.$p.'</a>';
                echo '</nav>';
            }
        } else {
            echo '<p class="hint">Bạn chưa có đơn hàng mới nào.</p>';
        }
        $legacyOrders=rows('SELECT id_cart,code_cart,cart_date,cart_payment,tongtien,cart_status FROM tbl_cart WHERE id_khachhang=? ORDER BY id_cart DESC LIMIT 50',[$user['id_dangky']]);
        echo '</div>';
        if ($legacyOrders) {
            echo '<div class="surface legacy-orders"><h2>Lịch sử đơn hàng trước đây</h2><div class="table-scroll"><table><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Số tiền</th><th>Thanh toán</th><th>Trạng thái</th></tr></thead><tbody>';
            foreach ($legacyOrders as $old) echo '<tr><td><a class="link-blue" href="'.link_to('legacy_order',['id'=>$old['id_cart']]).'">'.h($old['code_cart']).'</a></td><td>'.h($old['cart_date']).'</td><td>'.money((int)$old['tongtien']).'</td><td>'.h($old['cart_payment']).'</td><td>'.((int)$old['cart_status']===1?'Đang chờ cửa hàng xem':'Đã được xem').'</td></tr>';
            echo '</tbody></table></div></div>';
        }
    } else {
        $code=trim((string)($_GET['code']??''));
        $order=row('SELECT * FROM tbl_orders WHERE order_code=? AND user_id=?',[$code,$user['id_dangky']]);
        if (!$order) { http_response_code(404);echo '<div class="surface">Không tìm thấy đơn hàng của bạn.</div>'; }
        else {
            $payState=payment_state_summary($order);
            $history=rows('SELECT from_status,to_status,actor_type,note,created_at FROM tbl_order_status_history WHERE order_id=? AND is_public=1 ORDER BY id ASC',[(int)$order['id']]);
            $timeline=build_order_timeline($order,$history);
            $curStatus=(string)$order['order_status'];
            $cancelSchemaMissing=false;
            $cancelRequest=find_order_cancel_request((int)$order['id'],$cancelSchemaMissing);
            $sig=implode('|',[
                $curStatus,
                (string)$order['payment_status'],
                (string)$order['payment_review_status'],
                (string)($order['shipping_carrier']??''),
                (string)($order['tracking_code']??''),
                (string)($order['customer_note']??''),
                (string)($cancelRequest['status']??''),
                (string)$order['updated_at'],
                (string)count($history),
            ]);
            $isFinal=($curStatus==='CANCELLED') || ($curStatus==='COMPLETED' && $order['payment_status']==='PAID');

            echo '<div class="order-watch-banner" id="order-live-banner" hidden></div>';
            echo '<div class="checkout-layout" data-order-watch="'.h($order['order_code']).'" data-order-signature="'.h($sig).'" data-order-final="'.($isFinal?'1':'0').'">';
            echo '<section class="surface">';
            echo '<div class="order-header-row"><div><span class="status-pill status-pill--'.h(order_status_tone($curStatus)).'" data-order-status-pill>'.h(order_status_label($curStatus)).'</span>';
            echo '<h2>Đơn hàng '.h($order['order_code']).'</h2><p class="hint">Đặt lúc '.h($order['created_at']).' · Cập nhật gần nhất: <span data-order-updated-at>'.h($order['updated_at']).'</span></p></div>';
            echo '<a class="button button--light" href="'.link_to('orders').'">← Tất cả đơn hàng</a></div>';

            echo '<div data-order-banner-slot>';
            if ($curStatus==='COMPLETED') {
                echo '<div class="order-banner order-banner--success"><strong>Giao hàng thành công!</strong><p>Đơn hàng '.h($order['order_code']).' đã được giao thành công'.(!empty($order['delivered_at'])?' lúc '.h($order['delivered_at']):'').'. Cảm ơn bạn đã tin tưởng BanHang!</p></div>';
            } elseif ($curStatus==='CANCELLED') {
                echo '<div class="order-banner order-banner--danger"><strong>Đơn hàng đã bị hủy</strong><p>Lý do: '.h($order['cancel_reason']!==''?$order['cancel_reason']:'Đơn hàng đã bị hủy theo quy trình xử lý.').'</p><p>Tình trạng thanh toán: '.h($payState['label']).'.</p></div>';
            }
            echo '</div>';

            // Accurate visual timeline showing ONLY reached/current/upcoming steps (shared with api.php)
            echo '<div class="order-timeline" data-order-timeline>';
            foreach ($timeline as $step) {
                echo '<div class="timeline-step is-'.h($step['state']).'"><span class="timeline-dot"></span><strong>'.h($step['label']).'</strong><small>'.h($step['time']).'</small></div>';
            }
            echo '</div>';

            // Customer order actions. Every POST handler rechecks eligibility under FOR UPDATE.
            $actions = customer_order_action_options($order);
            if ($curStatus !== 'COMPLETED' && $curStatus !== 'CANCELLED') {
                echo '<section class="order-action-panel"><h3>Thay đổi hoặc hủy đơn hàng</h3>';
                if ($actions['can_cancel']) {
                    echo '<p class="hint">Đơn đang chờ xác nhận. Bạn có thể hủy ngay, không cần Admin duyệt. Hủy đơn sẽ hoàn tồn kho.</p>';
                    if ($order['payment_method']==='BANK') echo '<p class="payment-alert">Sau khi hủy, không chuyển khoản thêm. Nếu đã chuyển tiền, liên hệ cửa hàng để đối soát và xử lý hoàn tiền thủ công.</p>';
                    echo '<form method="post" action="'.h(project_url('index.php')).'" class="order-action-form">'.csrf_field();
                    echo '<input type="hidden" name="action" value="customer_cancel_order"><input type="hidden" name="order_code" value="'.h($code).'">';
                    echo '<label class="field-group"><span>Lý do hủy đơn</span><select class="field" name="cancel_reason" required><option value="">-- Chọn lý do --</option>';
                    foreach (['Đặt nhầm đơn hàng','Muốn thay đổi sản phẩm','Muốn thay đổi phương thức thanh toán','Không còn nhu cầu mua','Lý do khác - vui lòng liên hệ CSKH'] as $reason) echo '<option value="'.h($reason).'">'.h($reason).'</option>';
                    echo '</select></label><button type="submit" class="button button--danger" data-confirm="Bạn chắc chắn muốn hủy đơn ngay? Đơn sẽ bị hủy và hoàn lại tồn kho, không cần Admin duyệt.">Hủy đơn hàng</button></form>';
                } else {
                    echo '<p class="hint"><strong>Đơn đã được xác nhận.</strong> Bạn không thể tự hủy hoặc gửi yêu cầu hủy trực tuyến nữa. <a class="link-blue" href="'.h(link_to('contact')).'">Liên hệ CSKH nếu cần hỗ trợ.</a></p>';
                }
                if ($actions['can_change_payment'] && (!$cancelRequest || $cancelRequest['status']!=='PENDING')) {
                    $nextMethod = $order['payment_method']==='BANK'?'COD':'BANK';
                    echo '<div class="order-action-divider"></div><h3>Đổi phương thức thanh toán</h3>';
                    echo '<p class="hint">Chỉ đổi khi đơn chưa được xử lý hoặc báo chuyển khoản. Nếu đã chuyển tiền theo QR trước đó, không sử dụng chức năng này — hãy liên hệ cửa hàng để đối soát.</p>';
                    echo '<form method="post" action="'.h(project_url('index.php')).'" class="order-action-form">'.csrf_field();
                    echo '<input type="hidden" name="action" value="customer_change_payment"><input type="hidden" name="order_code" value="'.h($code).'">';
                    echo '<input type="hidden" name="payment_method" value="'.h($nextMethod).'">';
                    echo '<label class="payment-check"><input type="checkbox" name="not_transferred" value="1" required> Tôi xác nhận chưa chuyển khoản cho đơn này.</label>';
                    echo '<button type="submit" class="button button--light" data-confirm="Đổi sang '.h(payment_method_label($nextMethod)).'? Hãy đảm bảo chưa có tiền chuyển qua phương thức cũ.">Đổi sang '.h(payment_method_label($nextMethod)).'</button></form>';
                }
                if ($curStatus==='SHIPPING') echo '<p class="hint">Đơn đã bàn giao vận chuyển. Nếu muốn ngừng nhận hoặc hoàn trả, vui lòng liên hệ CSKH.</p>';
                echo '</section>';
            }

            // Shipping / tracking block (real data only)
            echo '<div data-order-shipping-slot>';
            if (trim((string)($order['shipping_carrier']??''))!=='' || trim((string)($order['tracking_code']??''))!=='' || !empty($order['shipped_at'])) {
                echo '<div class="shipping-box"><h3>Thông tin vận chuyển</h3>';
                if (trim((string)$order['shipping_carrier'])!=='') echo '<p>Đơn vị vận chuyển: <strong>'.h($order['shipping_carrier']).'</strong></p>';
                if (trim((string)$order['tracking_code'])!=='') echo '<p>Mã vận đơn: <code>'.h($order['tracking_code']).'</code></p>';
                if (!empty($order['shipped_at'])) echo '<p>Thời gian bàn giao vận chuyển: '.h($order['shipped_at']).'</p>';
                if (!empty($order['delivered_at'])) echo '<p>Thời gian giao thành công: '.h($order['delivered_at']).'</p>';
                echo '</div>';
            }
            echo '</div>';
            echo '<div data-order-customer-note-slot>';
            if (trim((string)($order['customer_note']??''))!=='') {
                echo '<div class="payment-status-note"><strong>Ghi chú từ cửa hàng</strong><p>'.nl2br(h($order['customer_note'])).'</p></div>';
            }
            echo '</div>';

            echo '<h3>Sản phẩm trong đơn</h3>';
            foreach (rows('SELECT product_name,variant_label,quantity,unit_price FROM tbl_order_items WHERE order_id=?',[$order['id']]) as $item) {
                echo '<div class="summary-line"><span>'.h($item['product_name']).($item['variant_label']!=='BASE'?' · '.h($item['variant_label']):'').' × '.(int)$item['quantity'].'</span><strong>'.money((int)$item['unit_price']*(int)$item['quantity']).'</strong></div>';
            }
            echo '<hr><h3>Thông tin nhận hàng</h3><p><strong>'.h($order['customer_name']).'</strong> · '.h($order['phone']).'</p><p>'.h($order['delivery_address']).'</p>';
            if (trim((string)$order['note'])!=='') echo '<p class="hint">Ghi chú của bạn: '.h($order['note']).'</p>';

            echo '<hr><h3>Lịch sử cập nhật đơn hàng</h3>';
            echo '<div class="history-list" data-order-history-list>';
            if (!$history) {
                echo '<p class="hint">Đơn hàng đã được ghi nhận lúc '.h($order['created_at']).'.</p>';
            } else {
                foreach (array_reverse($history) as $ev) {
                    echo '<div class="history-item"><div><strong>'.h(order_status_label((string)$ev['to_status'])).'</strong><span>'.h($ev['created_at']).'</span></div>';
                    if (trim((string)$ev['note'])!=='') echo '<p>'.h($ev['note']).'</p>';
                    echo '</div>';
                }
            }
            echo '</div>';
            echo '</section>';

            // Right summary: payment & reconciliation card
            echo '<aside class="surface order-summary"><h2>Thông tin thanh toán</h2>';
            echo '<p>Phương thức: <strong>'.h(payment_method_label((string)$order['payment_method'])).'</strong></p>';
            echo '<p>Trạng thái thanh toán: <span class="status-pill status-pill--'.h($payState['tone']).'" data-order-payment-pill>'.h($payState['label']).'</span></p>';
            if ($order['payment_method']==='BANK') {
                echo '<p>Trạng thái đối soát: <strong data-order-payment-review>'.h(payment_review_label((string)$order['payment_review_status'])).'</strong></p>';
            }
            echo '<p class="detail-price">'.money((int)$order['total_amount']).'</p>';
            echo '<div data-order-payment-body>';

            if ($curStatus==='CANCELLED') {
                if ($order['payment_method']==='BANK') echo '<div class="payment-alert"><strong>Không chuyển khoản cho đơn đã hủy.</strong><p>Nếu đã chuyển tiền, liên hệ cửa hàng để đối soát và xử lý hoàn tiền thủ công. Hủy đơn không đồng nghĩa đã hoàn tiền.</p></div>';
            } elseif ($order['payment_method']==='BANK' && $order['payment_status']==='PAID') {
                echo '<div class="order-banner order-banner--success"><strong>Thanh toán thành công!</strong>';
                echo '<p>BanHang đã đối soát sao kê MB Bank và xác nhận nhận đủ <strong>'.money((int)$order['total_amount']).'</strong> cho đơn hàng '.h($order['order_code']).'.</p>';
                if (!empty($order['payment_verified_at'])) echo '<small>Xác nhận lúc: '.h($order['payment_verified_at']).'</small>';
                echo '</div>';
            } elseif ($order['payment_method']==='COD' && $order['payment_status']==='PAID') {
                echo '<div class="order-banner order-banner--success"><strong>Đã xác nhận thu tiền COD</strong>';
                echo '<p>Cửa hàng đã xác nhận nhận đủ tiền thanh toán cho đơn hàng này.</p>';
                if (!empty($order['cod_paid_at'])) echo '<small>Xác nhận lúc: '.h($order['cod_paid_at']).'</small>';
                echo '</div>';
            } elseif ($order['payment_method']==='BANK' && $order['payment_status']==='UNPAID' && $curStatus!=='CANCELLED' && $cancelRequest && $cancelRequest['status']==='PENDING') {
                echo '<div class="payment-alert"><strong>Yêu cầu hủy đang chờ Admin duyệt</strong><p>Vui lòng không chuyển khoản thêm trong thời gian chờ. Nếu đã chuyển tiền, hãy liên hệ cửa hàng để đối soát và xử lý.</p></div>';
            } elseif ($order['payment_method']==='BANK' && $order['payment_status']==='UNPAID' && $curStatus!=='CANCELLED') {
                $snapshot = order_payment_snapshot((int)$order['id']);
                $qr = $snapshot ? qr_link($order, $snapshot) : null;
                if ($snapshot && $qr) {
                    $bankLabel = bank_display_label((string)$snapshot['bank_id']);
                    echo '<img class="payment-qr" src="'.h($qr).'" alt="Mã QR chuyển khoản cố định theo đơn hàng">';
                    echo '<p>Ngân hàng: <strong>'.h($bankLabel).'</strong></p>';
                    echo '<p>Số tài khoản: <strong>'.h($snapshot['bank_account']).'</strong></p>';
                    if (trim((string)$snapshot['bank_account_name']) !== '') echo '<p>Chủ tài khoản: <strong>'.h($snapshot['bank_account_name']).'</strong></p>';
                    echo '<p>Số tiền cần chuyển: <strong>'.money((int)$snapshot['expected_amount']).'</strong></p>';
                    echo '<p>Nội dung chuyển khoản: <code>'.h($snapshot['transfer_content']).'</code></p>';
                    echo '<p class="hint">Thông tin tài khoản được lưu cố định theo đơn hàng này tại thời điểm đặt. Hãy kiểm tra đúng tên người nhận trong ứng dụng ngân hàng trước khi chuyển. Cửa hàng đối soát thủ công; quét QR không đồng nghĩa đơn đã thanh toán.</p>';
                } else {
                    echo '<div class="payment-alert"><strong>Đơn hàng cũ chưa có snapshot tài khoản nhận tiền</strong>';
                    echo '<p>Đơn hàng này được tạo trước khi hệ thống cố định tài khoản VietQR theo từng đơn. Để tránh sai lệch tài khoản nhận, hệ thống không tự gán tài khoản cài đặt hiện tại. Vui lòng <a class="link-blue" href="'.link_to('contact').'">liên hệ bộ phận CSKH</a> để xác nhận thông tin chuyển khoản chính xác.</p></div>';
                }
                if ($order['payment_review_status']==='REPORTED') {
                    echo '<div class="payment-status-note"><strong>Đã báo chuyển khoản – đang chờ đối soát</strong>';
                    echo '<p>Đây chưa phải xác nhận thanh toán thành công. Cửa hàng đang kiểm tra giao dịch thực tế trên MB Bank và sẽ gửi thông báo ngay khi xác nhận.</p>';
                    if ($order['payment_reported_at']) echo '<small>Đã báo lúc '.h($order['payment_reported_at']).'</small>';
                    echo '</div>';
                } else {
                    if ($order['payment_review_status']==='REJECTED')
                        echo '<p class="payment-alert">Cửa hàng chưa tìm thấy giao dịch khớp trên sao kê MB Bank. Vui lòng kiểm tra lại và gửi báo cáo lần nữa nếu bạn đã chuyển khoản.</p>';
                    echo '<form method="post" action="'.h(project_url('index.php')).'" class="payment-report-form">'.csrf_field();
                    echo '<input type="hidden" name="action" value="report_bank_transfer"><input type="hidden" name="order_code" value="'.h($order['order_code']).'">';
                    echo '<label class="field-group">Ghi chú chuyển khoản (không bắt buộc)<input class="field" name="transfer_note" maxlength="200" placeholder="Ví dụ: 4 số cuối mã giao dịch"></label>';
                    echo '<button type="submit" class="button full" data-confirm="Chỉ báo sau khi bạn thực sự đã chuyển khoản. Tiếp tục?">Tôi đã chuyển khoản – gửi kiểm tra</button>';
                    echo '<p class="hint">Nút này chỉ gửi yêu cầu đối soát, KHÔNG tự xác nhận đã nhận tiền. Không nhập mật khẩu, OTP hoặc mã PIN ngân hàng.</p></form>';
                }
            } elseif ($order['payment_method']==='COD' && $curStatus!=='CANCELLED') {
                echo '<p class="hint">Bạn sẽ thanh toán bằng tiền mặt hoặc theo hướng dẫn khi nhân viên giao hàng giao sản phẩm.</p>';
            }

            echo '</div><hr><p class="hint">Cần hỗ trợ về đơn hàng này? <a class="link-blue" href="'.link_to('contact').'">Liên hệ bộ phận CSKH →</a></p>';
            echo '</aside></div>';
        }
    }
    echo '</div>';
}
elseif ($page==='legacy_order') {
    $legacyId=as_int($_GET['id']??0);
    $order=row('SELECT * FROM tbl_cart WHERE id_cart=? AND id_khachhang=?',[$legacyId,$user['id_dangky']]);
    page_title('Đơn hàng cũ','Thông tin đơn hàng được lưu từ hệ thống trước.');
    if (!$order) {
        http_response_code(404);
        echo '<div class="container section"><div class="surface">Không tìm thấy đơn hàng của bạn.</div></div>';
    } else {
        echo '<div class="container section"><div class="checkout-layout"><section class="surface"><span class="badge">'.((int)$order['cart_status']===1?'Chưa xem':'Đã xem').'</span><h2>Đơn hàng '.h($order['code_cart']).'</h2><p>Ngày đặt: '.h($order['cart_date']).'</p><h3>Sản phẩm</h3>';
        foreach (rows('SELECT d.soluongmua,d.dungluong,p.tensanpham FROM tbl_cart_details d LEFT JOIN tbl_sanpham p ON p.id_sanpham=d.id_sanpham WHERE d.code_cart=? ORDER BY d.id_cart_details',[$order['code_cart']]) as $item) {
            echo '<div class="summary-line"><span>'.h($item['tensanpham']??'Sản phẩm không còn trong danh mục').($item['dungluong']!==''?' · '.h($item['dungluong']):'').' × '.(int)$item['soluongmua'].'</span></div>';
        }
        echo '</section><aside class="surface order-summary"><h2>Thông tin thanh toán</h2><p>Phương thức: '.h($order['cart_payment']).'</p><p class="detail-price">'.money((int)$order['tongtien']).'</p><p class="hint">Đơn hàng này được tạo bằng phiên bản cũ; trạng thái thanh toán và giao hàng chi tiết chưa được lưu trong bảng gốc.</p><a class="button button--light" href="'.link_to('orders').'">Quay lại lịch sử đơn</a></aside></div></div>';
    }
}
elseif ($page==='news' || $page==='article') {
    if ($page==='news') {
        page_title('Tin công nghệ','Bài viết, đánh giá, hướng dẫn sử dụng sản phẩm.');
        $posts=rows('SELECT id_baiviet,tenbaiviet,tomtat,hinhanh,ngaydang FROM tbl_tintuc WHERE trangthai=1 ORDER BY ngaydang DESC LIMIT 24');
        echo '<div class="container section article-grid">';
    if (!$posts) echo '<div class="surface empty-state"><h2>Tin công nghệ đang được cập nhật</h2><p>Khám phá các thiết bị mới trong cửa hàng trong lúc chờ bài viết.</p><a class="button" href="'.h(link_to('products')).'">Xem sản phẩm</a></div>';
        foreach ($posts as $post) echo '<a class="article-card surface" href="'.link_to('article',['id'=>$post['id_baiviet']]).'"><img loading="lazy" src="'.h(safe_image($post['hinhanh'],'news')).'" alt=""><span>'.h($post['ngaydang']).'</span><h3>'.h($post['tenbaiviet']).'</h3><p>'.h(strip_tags($post['tomtat'])).'</p></a>';
        echo '</div>';
    } else {
        $id=as_int($_GET['id']??0);
        $post=row('SELECT * FROM tbl_tintuc WHERE id_baiviet=? AND trangthai=1',[$id]);
        if (!$post) {http_response_code(404);page_title('Không tìm thấy bài viết');}
        else {
            page_title($post['tenbaiviet'],(string)$post['ngaydang']);
            echo '<div class="container section"><article class="surface prose article-detail"><img src="'.h(safe_image($post['hinhanh'],'news')).'" alt=""><p>'.nl2br(h(strip_tags($post['noidung']))).'</p></article></div>';
        }
    }
}

elseif ($page==='contact') {
    page_title('Liên hệ','Kết nối với BanHang để được tư vấn và hỗ trợ.');
    $contact = row('SELECT thongtinlienhe FROM tbl_lienhe WHERE id=1');
    $customer=current_user();
    echo '<div class="container section ep-contact"><aside class="surface ep-contact-intro"><span class="ep-kicker">BANHANG SUPPORT</span><h2>Chúng tôi luôn lắng nghe.</h2><p>'.nl2br(h(strip_tags((string)($contact['thongtinlienhe'] ?? 'Gửi yêu cầu ngay tại website. Quản trị viên sẽ tiếp nhận và phản hồi trong mục Liên hệ.')))).'</p><p>Không gửi OTP, mật khẩu, thông tin thẻ hoặc ảnh giao dịch qua biểu mẫu này.</p><a class="button ep-orange" href="'.h(link_to('orders')).'">Xem đơn hàng</a></aside><section class="surface"><h2>Gửi yêu cầu hỗ trợ</h2>';
    if(!$customer)echo '<p>Đăng nhập để gửi yêu cầu và theo dõi phản hồi của bạn.</p><a class="button" href="'.h(link_to('login')).'">Đăng nhập</a>';
    else{
        echo '<form method="post" action="'.h(project_url('index.php')).'">'.csrf_field().'<input type="hidden" name="action" value="support_create">';
        input_field('subject','Tiêu đề','','text','required minlength="3" maxlength="150"');
        echo '<label class="field-group">Nội dung<textarea class="field" name="message" required minlength="10" maxlength="2000" rows="5" placeholder="Mô tả yêu cầu của bạn"></textarea></label><button class="button" type="submit">Gửi yêu cầu</button></form>';
        echo '<hr><h2>Yêu cầu của tôi</h2>';
        $tickets=support_for_user((int)$customer['id_dangky']);
        if(!$tickets)echo '<p class="hint">Bạn chưa gửi yêu cầu nào.</p>';
        foreach($tickets as $ticket){
            echo '<article class="ep-ticket"><small>#'.(int)$ticket['id'].' · '.h($ticket['created_at']).'</small><h3>'.h($ticket['subject']).'</h3><span class="badge">'.h(support_status_label($ticket['status'])).'</span><p>'.nl2br(h($ticket['message'])).'</p>';
            if($ticket['rating']!==null)echo '<p class="hint">Đánh giá của bạn: '.(int)$ticket['rating'].'/5 sao.</p>';
            echo '<p><button type="button" class="button button--light" data-support-open="'.(int)$ticket['id'].'">Mở hội thoại, gửi thêm hoặc đánh giá</button></p>';
            foreach(array_slice(support_thread($ticket),1)as $msg)echo '<div class="payment-status-note"><strong>'.($msg['actor']==='ADMIN'?'Phản hồi từ BanHang':'Bạn').'</strong><p>'.nl2br(h($msg['body'])).'</p><small>'.h($msg['created_at']).'</small></div>';
            echo '</article>';
        }
    }
    echo '</section></div>';
}
echo '</main>';
ob_end_flush();
} catch (Throwable $e) {
    while (ob_get_level() > $renderObLevel) {
        ob_end_clean();
    }
    error_log('[BanHang rendering] '.$e->getMessage());
    http_response_code(500);
    echo '<main><section class="container section"><div class="surface" style="max-width:690px;margin:24px auto"><h1>Không thể hiển thị trang lúc này.</h1><p>Hệ thống đang gặp sự cố khi tải dữ liệu. Nếu bạn vừa xác nhận đặt hàng, vui lòng kiểm tra mục <strong>Đơn hàng của tôi</strong> trước khi đặt lại để tránh tạo trùng đơn.</p><div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px"><a class="button" href="'.h(link_to('orders')).'">Xem đơn hàng của tôi</a><a class="button button--light" href="'.h(link_to('home')).'">Về trang chủ</a></div></div></section></main>';
}
