<?php
declare(strict_types=1);

/**
 * Shopping commands are interpreted locally. The public AI never receives
 * checkout details, order IDs, or authority to execute a mutation.
 * Every write is proposed first and executed only by a separate confirmation.
 */
function bh_agent_allowed(array $principal): bool {
    return in_array($principal['role'] ?? '', ['guest','customer'], true);
}

function bh_agent_cart_signature(array $cart): string {
    ksort($cart, SORT_STRING);
    return hash('sha256', json_encode($cart, JSON_THROW_ON_ERROR));
}

function bh_agent_reply(string $text, array $extra=[]): array {
    return bh_chat_reply($text, $extra + ['source'=>'shopping_agent']);
}

function bh_agent_product(int $id): array {
    $p=row('SELECT p.*,c.tendanhmuc FROM tbl_sanpham p JOIN tbl_danhmuc c ON c.id_danhmuc=p.id_danhmuc WHERE p.id_sanpham=? AND p.tinhtrang=1',[$id]);
    if (!$p) throw new DomainException('Sản phẩm không còn mở bán.');
    return $p;
}

function bh_agent_variant(array $p, string $variant): string {
    if (!is_phone_product($p)) {
        if ($variant!=='' && $variant!=='BASE') throw new DomainException('Sản phẩm này không bán theo dung lượng điện thoại.');
        return 'BASE';
    }
    $variants=available_variants((int)$p['id_sanpham']);
    if ($variant==='' || $variant==='BASE') {
        if (count($variants)!==1) throw new DomainException('Bạn chọn dung lượng cụ thể trên thẻ sản phẩm trước nhé.');
        $variant=(string)array_key_first($variants);
    }
    if (!in_array($variant,['128GB','256GB','512GB','1TB'],true) || !isset($variants[$variant])) throw new DomainException('Dung lượng này không có giá bán hợp lệ.');
    return $variant;
}

function bh_agent_cart_lines(array $cart): array {
    if (count($cart)>50) throw new DomainException('Giỏ hàng quá nhiều dòng; vui lòng kiểm tra tại trang giỏ.');
    $lines=[];$total=0;$requested=[];
    foreach ($cart as $key=>$qty) {
        [$id,$variant]=parse_cart_key((string)$key);
        if ($id<1 || !is_int($qty) || $qty<1 || $qty>20) throw new DomainException('Giỏ hàng có số lượng không hợp lệ.');
        $p=bh_agent_product($id);
        $variant=bh_agent_variant($p,$variant==='BASE' && is_phone_product($p)?(array_key_first(available_variants($id))??''):$variant);
        $requested[$id]=($requested[$id]??0)+$qty;
        if ($requested[$id]>min(20,(int)$p['soluong'])) throw new DomainException('Tồn kho không đủ cho '.$p['tensanpham'].'.');
        $price=variant_price($p,$variant);
        $total+=$price*$qty;
        if ($total>1000000000000) throw new DomainException('Tổng tiền vượt giới hạn.');
        $lines[]=['id'=>$id,'key'=>(string)$key,'variant'=>$variant,'name'=>$p['tensanpham'],'qty'=>$qty,'price'=>$price];
    }
    return ['lines'=>$lines,'total'=>$total];
}

function bh_agent_cart_text(array $preview): string {
    $lines=[];
    foreach ($preview['lines'] as $l) $lines[]=$l['name'].($l['variant']==='BASE'?'':' · '.$l['variant']).' × '.$l['qty'].' — '.money($l['price']*$l['qty']).' (đơn giá '.money($l['price']).')';
    return ($lines?implode("\n",$lines):'Giỏ hàng trống.')."\nTạm tính: ".money($preview['total']);
}

/** Bounded, principal-scoped audit metadata; never store content, PII or tokens here. */
function bh_agent_event(array &$state,array $pending,string $status): void {
    $id=$pending['action_id']??null;
    if(!is_string($id))return;
    $event=$state['agent_events'][$id]??['id'=>$id,'type'=>$pending['type'],'created_at'=>time()];
    $event['status']=$status;$event['updated_at']=time();
    $event['transitions']=array_slice(array_merge($event['transitions']??[],[['status'=>$status,'at'=>time()]]),-12);
    $state['agent_events'][$id]=$event;
    $state['agent_events']=array_slice($state['agent_events'],-30,null,true);
}
function bh_agent_abandon(array &$state,string $status='discarded'): void {
    if(is_array($state['agent_pending']??null))bh_agent_event($state,$state['agent_pending'],$status);
    unset($state['agent_pending']);
}
function bh_agent_pending(array $p,array &$state,string $token,string $type=''): array {
    $pending=$state['agent_pending']??null;
    if(!is_array($pending)||$pending['principal']!==$p||!hash_equals($pending['token'],$token)||($type!==''&&$pending['type']!==$type))throw new DomainException('Bản xác nhận đã bị thay thế. Mở lại bản nháp.');
    if($pending['expires']<time()){bh_agent_abandon($state,'expired');throw new DomainException('Bản xác nhận đã hết hạn. Tạo lại yêu cầu.');}
    return $pending;
}
function bh_agent_pending_reply(array $p,array $pending): array {
    $extra=['agent_confirmation'=>['token'=>$pending['token'],'label'=>$p['role']==='admin'?'Xác nhận quản trị':'Xác nhận','ack'=>$pending['ack'],'expires_in'=>max(0,$pending['expires']-time())]];
    if($pending['type']==='checkout'){
        $d=$pending['data'];$shipping=array_intersect_key($d['shipping'],array_flip(['name','phone','address','note','payment']));
        $extra['agent_checkout_draft']=['shipping'=>$shipping,'lines'=>$d['preview']['lines'],'total'=>$d['preview']['total'],'ready'=>bh_agent_shipping_valid($shipping),'preserve_cart'=>$d['preserve_cart']];
        foreach($extra['agent_checkout_draft']['lines'] as &$l){
            $l['variants']=$l['variant']==='BASE'?['BASE']:array_values(array_unique(array_merge([$l['variant']],array_keys(available_variants($l['id'])))));
        }unset($l);
    }
    return bh_agent_reply($pending['text'],$extra);
}
function bh_agent_preview(array $p,array &$state,string $type,array $data,string $text,string $ack=''): array {
    if (!bh_agent_allowed($p)) throw new DomainException('Không hỗ trợ thao tác mua hàng trong khu vực quản trị.');
    bh_agent_abandon($state,'replaced');
    $token=bin2hex(random_bytes(24));
    $pending=['token'=>$token,'action_id'=>bin2hex(random_bytes(12)),'principal'=>$p,'type'=>$type,'data'=>$data,'expires'=>time()+300,'ack'=>$ack,'text'=>$text];
    // Build the response before persisting, so an unavailable variant cannot leave an invisible pending action.
    $reply=bh_agent_pending_reply($p,$pending);
    $state['agent_pending']=$pending;bh_agent_event($state,$pending,'preparing');bh_agent_event($state,$pending,'pending');
    return $reply;
}

function bh_agent_prepare_cart(array $p,array &$state,string $mode,int $id,string $variant,int $qty): array {
    if (!bh_agent_allowed($p) || !in_array($mode,['add','set','remove'],true)) throw new DomainException('Thao tác không được hỗ trợ.');
    if ($qty<0 || $qty>20 || ($mode!=='remove' && $qty<1)) throw new DomainException('Số lượng phải từ 1 đến 20.');
    $cart=$_SESSION['cart']??[];
    $product=bh_agent_product($id);
    if ($mode==='add') {
        $variant=bh_agent_variant($product,$variant);
        $key=cart_key($id,$variant);
        $qty+=(int)($cart[$key]??0);
    } else {
        $keys=[];
        foreach ($cart as $k=>$v) {
            [$pid,$pv]=parse_cart_key((string)$k);
            if ($pid===$id && ($variant==='' || $variant===$pv)) $keys[]=(string)$k;
        }
        if (count($keys)!==1) throw new DomainException('Bạn cần chọn đúng một dòng sản phẩm và dung lượng trong giỏ.');
        $key=$keys[0];[, $variant]=parse_cart_key($key);
    }
    $next=$cart;
    if ($mode==='remove') unset($next[$key]);
    else $next[$key]=$qty;
    $preview=bh_agent_cart_lines($next);
    $action=$mode==='add'?'Thêm vào giỏ':($mode==='remove'?'Xóa khỏi giỏ':'Cập nhật số lượng');
    return bh_agent_preview($p,$state,'cart',['before'=>bh_agent_cart_signature($cart),'next'=>$next,'preview'=>$preview],
        $action.': '.$product['tensanpham']."\nGiỏ hàng sau khi xác nhận:\n".bh_agent_cart_text($preview));
}

/** Return even invalid/withdrawn cart rows so they can be removed. */
function bh_agent_cart_view(array $p): array {
    if(!bh_agent_allowed($p))throw new DomainException('Không hỗ trợ trong khu vực quản trị.');
    $cart=$_SESSION['cart']??[];$lines=[];$total=0;$valid=true;
    foreach(array_slice($cart,0,50,true) as $key=>$qty){
        [$id,$variant]=parse_cart_key((string)$key);
        $name='Sản phẩm #'.$id;$price=null;$error='';
        try{
            $product=bh_agent_product($id);$name=$product['tensanpham'];
            $v=bh_agent_variant($product,$variant==='BASE'&&is_phone_product($product)?(array_key_first(available_variants($id))??''):$variant);
            $variant=$v;
            $price=variant_price($product,$v);
            if((int)$qty<1||cart_product_quantity($cart,$id)>min(20,(int)$product['soluong']))throw new DomainException('Số lượng vượt tồn kho.');
            $total+=$price*(int)$qty;
        }catch(DomainException $e){$error=$e->getMessage();$valid=false;}
        $lines[]=['key'=>(string)$key,'id'=>$id,'variant'=>$variant,'name'=>$name,'qty'=>(int)$qty,'price'=>$price,'error'=>$error,'url'=>product_variant_link($id,$variant)];
    }
    if(count($cart)>50)$valid=false;
    return bh_agent_reply($cart?($valid?'Giỏ hàng hiện tại · Tạm tính: '.money($total):'Giỏ hàng có dòng cần điều chỉnh trước khi đặt.'):'Giỏ hàng đang trống.',[
        'agent_cart_lines'=>$lines,'agent_cart_signature'=>bh_agent_cart_signature($cart),'agent_payment_choice'=>$valid&&!!$cart,
        'links'=>[['label'=>'Xem giỏ hàng','url'=>link_to('cart')]]]);
}

/** Exact cart key, never a model-selected ambiguous product. */
function bh_agent_prepare_line(array $p,array &$state,string $key,int $qty,string $signature): array {
    if(!bh_agent_allowed($p)||$qty<0||$qty>20)throw new DomainException('Thao tác không hợp lệ.');
    $cart=$_SESSION['cart']??[];
    if(!hash_equals(bh_agent_cart_signature($cart),$signature)||!array_key_exists($key,$cart))throw new DomainException('Giỏ hàng đã thay đổi. Hãy mở lại giỏ.');
    [$id,$variant]=parse_cart_key($key);
    $next=$cart;
    if($qty===0)unset($next[$key]);
    else {
        $product=bh_agent_product($id);
        variant_price($product,$variant);
        if(cart_product_quantity($cart,$id,$key)+$qty>min(20,(int)$product['soluong']))throw new DomainException('Số lượng vượt tồn kho.');
        $next[$key]=$qty;
    }
    // Removing one bad line must work even if another bad line remains.
    return bh_agent_preview($p,$state,'cart_line',['before'=>$signature,'key'=>$key,'qty'=>$qty,'next'=>$next],
        ($qty===0?'Xóa dòng':'Đặt số lượng thành '.$qty).' · Sản phẩm #'.$id.' · '.$variant."\nThay đổi chỉ được áp dụng sau khi xác nhận.");
}

function bh_agent_reorder(array $p,array &$state,array $order,bool $omitHighest=false): array {
    if(($p['role']??'')!=='customer'||(int)$order['user_id']!==$p['id'])throw new DomainException('Không tìm thấy đơn thuộc tài khoản của bạn.');
    $cart=$_SESSION['cart']??[];$next=$cart;$added=[];$skipped=[];
    $items=rows('SELECT product_id,product_name,variant_label,quantity,unit_price FROM tbl_order_items WHERE order_id=? ORDER BY id LIMIT 51',[(int)$order['id']]);
    if(count($items)>50)throw new DomainException('Đơn quá nhiều dòng. Vui lòng chọn lại từng sản phẩm.');
    if($omitHighest&&$items){
        $highest=max(array_column($items,'unit_price'));$matches=array_keys(array_filter($items,static fn($i)=>(int)$i['unit_price']===(int)$highest));
        if(count($matches)!==1)throw new DomainException('Có nhiều dòng đồng giá cao nhất; hãy chọn rõ sản phẩm cần bỏ.');
        $skipped[]=$items[$matches[0]]['product_name'].' — bỏ theo yêu cầu (đơn giá cũ cao nhất).';unset($items[$matches[0]]);
    }
    foreach($items as $item){
        try{
            $id=(int)$item['product_id'];$qty=(int)$item['quantity'];
            $product=bh_agent_product($id);$variant=bh_agent_variant($product,(string)$item['variant_label']);
            $key=cart_key($id,$variant);variant_price($product,$variant);
            if($qty<1||cart_product_quantity($next,$id)+$qty>min(20,(int)$product['soluong']))throw new DomainException('Không đủ tồn kho hoặc vượt giới hạn số lượng.');
            $next[$key]=(int)($next[$key]??0)+$qty;
            $added[]=$product['tensanpham'].' · '.$variant.' × '.$qty;
        }catch(DomainException $e){$skipped[]=$item['product_name'].' — '.$e->getMessage();}
    }
    $detail=$skipped?"\nKhông thêm được:\n".implode("\n",$skipped):'';
    if(!$added)return bh_agent_reply('Không có sản phẩm nào trong đơn cũ có thể thêm lại.'.$detail);
    $preview=bh_agent_cart_lines($next);
    return bh_agent_preview($p,$state,'cart',['before'=>bh_agent_cart_signature($cart),'next'=>$next,'preview'=>$preview],
        'Mua lại đơn '.$order['order_code']." theo giá hiện tại (chưa đặt đơn mới):\n".implode("\n",$added).$detail."\nGiỏ hàng sau khi xác nhận:\n".bh_agent_cart_text($preview));
}

function bh_agent_shipping_valid(array $v): bool {
    return mb_strlen($v['name'])>=2&&mb_strlen($v['name'])<=160
        &&preg_match('/^[0-9+().\-\s]{9,25}$/D',$v['phone'])
        &&mb_strlen($v['address'])>=10&&mb_strlen($v['address'])<=500
        &&mb_strlen($v['note'])<=500&&in_array($v['payment'],['COD','BANK'],true);
}
function bh_agent_checkout_preview(array $p,array &$state,array $cart,array $shipping,string $signature,bool $preserve): array {
    if($p['role']!=='customer'||(int)(current_user()['id_dangky']??0)!==$p['id'])throw new DomainException('Vui lòng đăng nhập lại.');
    if(!$cart)throw new DomainException('Bản nháp không có sản phẩm. Bỏ qua để hủy bản nháp.');
    if($shipping['payment']==='BANK'&&(setting('bank_id')===''||setting('bank_account')===''))throw new DomainException('Cửa hàng chưa cấu hình nhận chuyển khoản. Bạn chọn COD nhé.');
    $preview=bh_agent_cart_lines($cart);$shipping['expected_total']=$preview['total'];
    $text=($preserve?"Đơn riêng; giữ nguyên giỏ hiện tại.\n":"Kiểm tra đơn trước khi đặt:\n").bh_agent_cart_text($preview);
    $text.="\nNgười nhận: ".$shipping['name']."\nĐiện thoại: ".$shipping['phone']."\nĐịa chỉ: ".$shipping['address']."\nGhi chú: ".$shipping['note']."\nThanh toán: ".payment_method_label($shipping['payment']);
    if(!bh_agent_shipping_valid($shipping))$text.="\nThông tin chưa đủ. Chỉnh sửa bản nháp trước khi xác nhận.";
    return bh_agent_preview($p,$state,'checkout',['before'=>$signature,'cart'=>$cart,'preview'=>$preview,'shipping'=>$shipping,'preserve_cart'=>$preserve],$text."\nChỉ tạo đơn sau xác nhận.",'Tôi đồng ý đặt đơn theo thông tin và tổng tiền trên.');
}
function bh_agent_checkout(array $p,array &$state,string $method,?array $selected=null): array {
    if($p['role']!=='customer')return bh_agent_reply('Bạn đăng nhập trước khi đặt hàng nhé. Giỏ hàng vẫn được giữ trong phiên.',['links'=>[['label'=>'Đăng nhập','url'=>link_to('login')]]]);
    if(!($selected??($_SESSION['cart']??[])))return bh_agent_reply('Giỏ hàng của bạn đang trống. Chọn sản phẩm trước khi đặt nhé.');
    if(!in_array($method,['COD','BANK'],true)){ $state['agent_followup']=['type'=>'checkout_method','selected'=>$selected,'expires'=>time()+300];return bh_agent_reply('Bạn muốn thanh toán khi nhận hàng hay chuyển khoản VietQR?',['agent_payment_choice'=>true]); }
    unset($state['agent_followup']);$user=current_user();
    if(!$user||(int)$user['id_dangky']!==$p['id'])throw new DomainException('Vui lòng đăng nhập lại.');
    $original=$_SESSION['cart']??[];
    $shipping=['name'=>trim((string)$user['tenkhachhang']),'phone'=>trim((string)$user['dienthoai']),'address'=>trim((string)$user['diachi']),'note'=>'','payment'=>$method];
    return bh_agent_checkout_preview($p,$state,$selected??$original,$shipping,bh_agent_cart_signature($original),$selected!==null);
}
/** Edits must refer to an active server draft. Ignore no fields, trust no prices or product IDs from client. */
function bh_agent_checkout_edit(array $p,array &$state,string $token,array $edit): array {
    $pending=bh_agent_pending($p,$state,$token,'checkout');$d=$pending['data'];
    if($p['role']!=='customer'||(int)(current_user()['id_dangky']??0)!==$p['id'])throw new DomainException('Vui lòng đăng nhập lại.');
    if(bh_agent_cart_signature($_SESSION['cart']??[])!==$d['before'])throw new DomainException('Giỏ hàng đã thay đổi. Hãy tạo lại đơn.');
    if(array_diff(array_keys($edit),['shipping','lines']))throw new DomainException('Trường chỉnh sửa không hợp lệ.');
    $shipping=$d['shipping'];unset($shipping['expected_total']);
    if(isset($edit['shipping'])){
        if(!is_array($edit['shipping'])||array_diff(array_keys($edit['shipping']),array_keys($shipping)))throw new DomainException('Trường giao hàng không hợp lệ.');
        foreach($edit['shipping'] as $k=>$v){if(!is_string($v)||mb_strlen($v)>500)throw new DomainException('Thông tin giao hàng không hợp lệ.');$shipping[$k]=trim($v);}
    }
    if(!bh_agent_shipping_valid($shipping))throw new DomainException('Kiểm tra tên, số điện thoại, địa chỉ, ghi chú và phương thức thanh toán.');
    $cart=$d['cart'];
    if(isset($edit['lines'])){
        if(!is_array($edit['lines'])||!array_is_list($edit['lines'])||count($edit['lines'])>count($cart))throw new DomainException('Dòng sản phẩm không hợp lệ.');
        $next=[];$seen=[];
        foreach($edit['lines'] as $l){
            if(!is_array($l)||count($l)!==3||!is_string($l['key']??null)||!array_key_exists($l['key'],$cart)||isset($seen[$l['key']])||!is_int($l['qty']??null)||$l['qty']<0||$l['qty']>20||!is_string($l['variant']??null))throw new DomainException('Dòng sản phẩm không hợp lệ.');
            $seen[$l['key']]=true;
            if(!$l['qty'])continue;
            [$id]=parse_cart_key($l['key']);$variant=bh_agent_variant(bh_agent_product($id),$l['variant']);$new=cart_key($id,$variant);
            $next[$new]=($next[$new]??0)+$l['qty'];
        }
        $cart=$next;
    }
    // A changed item selection is a standalone order; never silently delete unrelated cart lines.
    return bh_agent_checkout_preview($p,$state,$cart,$shipping,$d['before'],$d['preserve_cart']||$cart!==$d['cart']);
}
/** Natural assent does not execute writes. Keep the authoritative pending card visible. */
function bh_agent_confirmation_followup(array $p,string $q,array &$state): ?array {
    $pending=$state['agent_pending']??null;
    if(!is_array($pending)||($pending['principal']??null)!==$p||bh_chat_guard($q))return null;
    $n=bh_chat_norm($q);
    if($pending['type']==='checkout'&&bh_chat_sensitive($q)){
        $pending=bh_agent_pending($p,$state,$pending['token'],'checkout');
        $reply=bh_agent_pending_reply($p,$pending);$reply['text']="Để bảo vệ thông tin giao hàng, hãy dùng nút Chỉnh sửa bản nháp, không nhập số điện thoại/địa chỉ vào hội thoại.\n".$reply['text'];return $reply;
    }
    if(!preg_match('/^(?:xac nhan|dong y|ok|oke|yes|chot)(?: nhe| nha| luon)?$/',$n))return null;
    $pending=bh_agent_pending($p,$state,$pending['token']);
    $reply=bh_agent_pending_reply($p,$pending);$reply['text']="Bấm nút xác nhận bên dưới (và tích đồng ý nếu có) để thực hiện. Chưa thực hiện thao tác.\n".$reply['text'];return $reply;
}

function bh_agent_checkout_followup(array $p,string $q,array &$state): ?array {
    $pending=$state['agent_pending']??null;
    if(($pending['type']??'')!=='checkout'||($pending['principal']??null)!==$p||bh_chat_sensitive($q)||bh_chat_guard($q))return null;
    $n=bh_chat_norm($q);$method=bh_agent_method($n);
    if(preg_match('/^(?:thoi )?(?:huy ban nhap|bo qua|khong mua nua|khong dat nua|thoi)$/',$n)){bh_agent_abandon($state);unset($state['agent_followup']);return bh_agent_reply('Đã bỏ bản nháp. Không tạo đơn.');}
    if($method!==''&&preg_match('/^(?:(?:doi|chuyen)(?: phuong thuc thanh toan)? sang |chon )?(?:cod|vietqr|chuyen khoan|bank|tien mat)(?: nhe| nha| luon)?$/',$n))return bh_agent_checkout_edit($p,$state,$pending['token'],['shipping'=>['payment'=>$method]]);
    $variant=preg_match('/^(?:thoi,? )?(?:doi sang|chon|lay) (?:ban )?(128gb|256gb|512gb|1tb)(?: nhe| nha| luon)?$/',$n,$m)?strtoupper($m[1]):'';
    $qty=preg_match('/^(?:(?:lay|them|doi so luong thanh|tang so luong len) )?(?:[0-9]+|mot|hai|ba|bon|nam) (?:cai|chiec)(?: luon| nhe| nha)?$/',$n)?bh_agent_quantity($n):null;
    if($variant||$qty!==null){
        $lines=$pending['data']['preview']['lines'];
        if(count($lines)!==1){
            $reply=bh_agent_pending_reply($p,$pending);$reply['text']='Có nhiều dòng. Chọn chỉnh sửa bản nháp để chỉ rõ dòng cần đổi.\n'.$reply['text'];return $reply;
        }
        $l=$lines[0];return bh_agent_checkout_edit($p,$state,$pending['token'],['lines'=>[['key'=>$l['key'],'variant'=>$variant?:$l['variant'],'qty'=>$qty??$l['qty']]]]);
    }
    if(preg_match('/^(?:doi|sua|cap nhat|them) (?:dia chi|so dien thoai|nguoi nhan|ghi chu|thong tin giao hang)/',$n))return bh_agent_pending_reply($p,$pending);
    return null;
}

function bh_agent_order(array $p,string $code,bool $latest): array {
    if (($p['role']??'')!=='customer') throw new DomainException('Bạn cần đăng nhập để thao tác đơn hàng.');
    if ($code==='') {
        if (!$latest) throw new DomainException('Bạn ghi mã đơn cụ thể hoặc nói rõ đơn gần nhất nhé.');
        $order=row('SELECT * FROM tbl_orders WHERE user_id=? ORDER BY id DESC LIMIT 1',[$p['id']]);
    } else {
        if (!preg_match('/^BH[A-Z0-9]{8,22}$/D',$code)) throw new DomainException('Mã đơn không hợp lệ.');
        $order=row('SELECT * FROM tbl_orders WHERE user_id=? AND order_code=?',[$p['id'],$code]);
    }
    if (!$order) throw new DomainException('Không tìm thấy đơn thuộc tài khoản của bạn.');
    return $order;
}

function bh_agent_order_signature(array $order): string {
    return hash('sha256',json_encode(array_intersect_key($order,array_flip(['id','order_status','payment_method','payment_status','payment_review_status','payment_reported_at','total_amount','updated_at'])), JSON_THROW_ON_ERROR));
}

function bh_agent_prepare_order(array $p,array &$state,string $type,array $order,string $arg=''): array {
    $code=(string)$order['order_code'];$options=customer_order_action_options($order);
    $data=['code'=>$code,'signature'=>bh_agent_order_signature($order),'arg'=>$arg];
    $summary="\nĐơn ".$code.' · '.money((int)$order['total_amount']).' · '.order_status_label($order['order_status']);
    if ($type==='cancel') {
        if (!$options['can_cancel']) throw new DomainException('Đơn không còn đủ điều kiện tự hủy.');
        if (mb_strlen($arg)<5 || mb_strlen($arg)>300 || bh_chat_sensitive($arg)) throw new DomainException('Ghi lý do hủy từ 5–300 ký tự, không kèm thông tin nhạy cảm.');
        return bh_agent_preview($p,$state,$type,$data,'Hủy đơn hàng'.$summary."\nLý do: ".$arg."\nHàng sẽ được hoàn kho; nếu đã chuyển tiền, liên hệ cửa hàng để đối soát và hoàn tiền thủ công.",'Tôi đồng ý hủy đơn này.');
    }
    if ($type==='change') {
        if (!$options['can_change_payment'] || !in_array($arg,['COD','BANK'],true)) throw new DomainException('Đơn không đủ điều kiện đổi phương thức thanh toán.');
        return bh_agent_preview($p,$state,$type,$data,'Đổi phương thức thanh toán'.$summary."\nTừ ".payment_method_label($order['payment_method']).' sang '.payment_method_label($arg),'Tôi chưa chuyển khoản cho đơn này và đồng ý đổi phương thức.');
    }
    if ($type==='report') {
        if ($order['payment_method']!=='BANK' || $order['payment_status']!=='UNPAID' || $order['order_status']==='CANCELLED' || in_array($order['payment_review_status'],['REPORTED','VERIFIED'],true)) throw new DomainException('Đơn không còn đủ điều kiện báo chuyển khoản.');
        return bh_agent_preview($p,$state,$type,$data,'Báo đã chuyển khoản'.$summary."\nChỉ gửi khi bạn thực sự đã chuyển đúng thông tin trong đơn. Cửa hàng sẽ đối soát thủ công; thao tác này không xác nhận đã nhận tiền.",'Tôi đã chuyển khoản đúng thông tin đơn hàng.'); 
    }
    throw new DomainException('Thao tác không được hỗ trợ.');
}

/** Resolve only an exact catalog name, explicit ID or an unambiguous reference. */
function bh_agent_resolve(string $n,array $catalog,array $state,array $ctx): array {
    $byId=[];foreach ($catalog as $c) $byId[(int)$c['id']]=$c;
    if (preg_match('/\b(?:id|ma san pham)\s*(\d+)\b/',$n,$m)) return isset($byId[(int)$m[1]])?[$byId[(int)$m[1]]]:[];
    if (preg_match('/\b(?:cai|mau|san pham|may|con)\s+(?:thu|so)\s*(\d+|nhat|hai|ba|tu|nam)\b/',$n,$m)) {
        $index=['nhat'=>1,'hai'=>2,'ba'=>3,'tu'=>4,'nam'=>5][$m[1]]??(int)$m[1];
        $id=(int)($state['agent_products'][$index-1]??0);
        return isset($byId[$id])?[$byId[$id]]:[];
    }
    if($exact=bh_chat_named_products($n,$catalog))return $exact;
    if (preg_match('/\b(?:san pham nay|cai nay|may nay|mau nay|con nay|vua gioi thieu|vua goi y|vua tu van|luc nay)\b/',$n)) {
        $ids=($ctx['page']??'')==='product'?[(int)($ctx['product_id']??0)]:($state['agent_products']??[]);
        $cards=[];foreach ($ids as $id) if(isset($byId[(int)$id]))$cards[]=$byId[(int)$id];
        return $cards;
    }
    return [];
}

function bh_agent_quantity(string $n): ?int {
    $number='(\d+|mot|hai|ba|bon|tu|nam|sau|bay|tam|chin|muoi)';
    if(!preg_match('/\b(?:so luong(?: la)?|len|xuong|thanh)\s*'.$number.'\b/',$n,$m)
        &&!preg_match('/\b'.$number.'\s*(?:cai|chiec|san pham|may)\b/',$n,$m)
        &&!preg_match('/\b(?:them|lay|mua ngay)\s+'.$number.'\b/',$n,$m))return null;
    return ['mot'=>1,'hai'=>2,'ba'=>3,'bon'=>4,'tu'=>4,'nam'=>5,'sau'=>6,'bay'=>7,'tam'=>8,'chin'=>9,'muoi'=>10][$m[1]]??(int)$m[1];
}

function bh_agent_quantity_reference(string $n): bool {
    return (bool)preg_match('/^(?:lay|them)(?: cho (?:toi|minh|tao))?\s+(?:\d+|mot|hai|ba|bon|nam|sau|bay|tam|chin|muoi)\s+(?:cai|chiec)(?:\s+(?:luon|nhe|nha))?$/',$n);
}

function bh_agent_method(string $n): string {
    $cod=(bool)preg_match('/\b(?:cod|khi nhan hang|tien mat)\b/',$n);
    $bank=(bool)preg_match('/\b(?:vietqr|chuyen khoan|bank)\b/',$n);
    return $cod===$bank?'':($cod?'COD':'BANK');
}


/** Strip conversational greetings for intent routing only; keep the original
 * message for privacy checks and preserve product names, reasons and accents. */
function bh_agent_command_text(string $q): string {
    return trim(preg_replace('/^\s*(?:(?:ê|e|hey|alo|nè|ne|ơi|oi|bạn ơi|ban oi|mày ơi|may oi|ad ơi|shop ơi|shop oi|xin chào|xin chao|chào|chao|mời bạn|moi ban|nhờ bạn|nho ban|nhờ mày|nho may|nhờ shop|nho shop)\b[\s,!.:;-]*)+/iu','',$q)??$q);
}

/** Broad purchase requests are resolved locally, never by the public AI.
 * Scope is an explicit choice, not an authorization to create an order. */
function bh_agent_purchase_scope(array $p,string $q,array &$state): ?array {
    if(!bh_agent_allowed($p)||bh_chat_guard($q)||bh_chat_sensitive($q))return null;
    $n=trim(preg_replace('/[,.!?]+/',' ',bh_chat_norm(bh_agent_command_text($q))));
    $n=preg_replace('/\s+/',' ',$n);
    $follow=$state['agent_scope']??null;
    unset($state['agent_scope']);
    $active=is_array($follow)&&($follow['expires']??0)>=time();
    $buy=(bool)preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon|can|toi can|minh can)\s+)*(?:dat hang|dat don|dat mua|mua|chot|dat|thanh toan)\b/',$n);
    $all=(bool)preg_match('/\b(?:tat ca|toan bo|het|ca gio|tron gio)\b/',$n);
    $cart=(bool)preg_match('/\b(?:gio hang|gio cua|gio)\b/',$n);
    $catalog=(bool)preg_match('/\b(?:cua hang|danh muc|shop|website|tren web)\b/',$n);
    $recent=(bool)preg_match('/\b(?:vua gioi thieu|vua xem|vua goi y|danh sach|cac mau tren)\b/',$n);
    $choice=$active&&preg_match('/^(?:(?:tat ca|toan bo|het|trong|ca|san pham|cac san pham|nhung san pham)\s+)*(?:gio(?: hang)?|cua hang|danh muc|shop|danh sach|cac mau vua gioi thieu|san pham vua gioi thieu)(?:\s+(?:cua toi|cua minh|cua tao|nhe|nha|luon|cod|vietqr|chuyen khoan))*$/',$n);
    if(!$choice&&!($buy&&$all))return null;
    // Reject requests that combine an uncertain scope with another mutation.
    if(preg_match('/\b(?:khong|dung|chua|neu|vi du|gia su|tru|ngoai|xoa|bo|them|doi|tang|giam|huy|va|kem|cung voi)\b/',preg_replace('/\btoan bo\b/','tat ca',$n)))
        return bh_agent_reply('Mình chưa xác định được đầy đủ yêu cầu. Bạn chọn rõ sản phẩm hoặc giỏ hàng muốn đặt nhé. Chưa thay đổi gì.');
    if((int)$cart+(int)$catalog+(int)$recent>1)
        return bh_agent_reply('Bạn muốn đặt toàn bộ giỏ hàng hay chọn các sản phẩm từ danh mục? Chưa thay đổi gì.');
    if($cart){
        unset($state['agent_followup']);
        if(empty($_SESSION['cart']))return bh_agent_reply('Giỏ hàng của bạn đang trống. Bạn chọn sản phẩm trước nhé.',['links'=>[['label'=>'Xem giỏ hàng','url'=>link_to('cart')]]]);
        return bh_agent_checkout($p,$state,bh_agent_method($n)?:($active?(string)($follow['method']??''):''));
    }
    if($catalog||$recent){
        unset($state['agent_followup']);
        return bh_agent_reply($catalog?'Để tránh đặt nhầm, mình không tự chọn toàn bộ sản phẩm trong cửa hàng. Bạn chọn danh mục, sản phẩm, phiên bản và số lượng cần mua nhé. Chưa tạo đơn.':'Bạn muốn lấy những mẫu nào trong danh sách vừa xem? Hãy chọn sản phẩm, phiên bản và số lượng cụ thể. Chưa tạo đơn.');
    }
    unset($state['agent_followup']);
    $state['agent_scope']=['expires'=>time()+300,'method'=>bh_agent_method($n)];
    return bh_agent_reply('Bạn muốn đặt tất cả sản phẩm trong giỏ hàng, tất cả mẫu vừa được giới thiệu, hay chọn sản phẩm từ toàn bộ danh mục cửa hàng? Bạn có thể trả lời “trong giỏ hàng” hoặc “toàn bộ cửa hàng”. Mình chưa thay đổi giỏ hay tạo đơn.');
}

/** Explicit browsing and counts query the entire published catalog locally.
 * Only one bounded page of cards is returned; the cursor lives in the session. */
function bh_agent_catalog_browse(array $p,string $q,array &$state,?array $catalog=null): ?array {
    if(!bh_agent_allowed($p)||!bh_chat_can_send_public($q)||mb_strlen($q)>400)return null;
    $n=bh_chat_norm(bh_agent_command_text($q));
    $n=trim(preg_replace('/\s+/',' ',preg_replace('/[,.]+/',' ',$n)));
    $previous=$state['agent_catalog_browse']??null;
    $page=1;$countOnly=false;$filter='';
    $next=preg_match('/^(?:xem |cho (?:toi|minh|tao) xem )?(?:trang (?:tiep|sau|truoc)|xem them|tiep theo|xem tiep|tiep|trang \d+)(?: nhe| nha| di)?$/',$n);
    if($next){
        if(!is_array($previous)||($previous['expires']??0)<time())return bh_agent_reply('Bạn muốn xem danh mục nào? Ví dụ: “Xem tất cả điện thoại”.');
        $filter=(string)$previous['filter'];$page=(int)$previous['page'];
        if(preg_match('/\btrang (\d+)\b/',$n,$m))$page=max(1,min(100000,(int)$m[1]));
        else $page=max(1,$page+(str_contains($n,'truoc')?-1:1));
    }else{
        unset($state['agent_catalog_browse']);
        // Only explicit list/count requests; ordinary advice and purchases keep their own routes.
        if(preg_match('/\b(?:mua|dat|chot|them vao|xoa|huy|doi|don hang|gio hang|thanh toan|doanh thu|admin|quan tri)\b/',$n))return null;
        if(preg_match('/^(?:(?:toi|minh|tao|cho toi|cho minh|cho tao|giup toi|giup minh|giup tao|hay|muon|shop|cua hang)\s+)*(?:co bao nhieu|bao nhieu|dem|tong so)\s+(.+)$/',$n,$m)&&preg_match('/\b(?:san pham|mat hang|dien thoai|laptop|may tinh bang|tai nghe|dong ho|phu kien|samsung|apple|asus|dell|lenovo|iphone|ipad)\b/',$m[1])){
            $countOnly=true;$filter=$m[1];
        }elseif(preg_match('/^(?:(?:toi|minh|tao|cho toi|cho minh|cho tao|giup toi|giup minh|giup tao|hay|muon)\s+)*(?:(?:xem|tim|liet ke|hien thi|cho xem|cho biet)\s+)?(?:tat ca|toan bo|het|danh sach(?: tat ca)?)\s+(.+)$/',$n,$m)){
            $filter=$m[1];
        }else return null;
        $filter=trim(preg_replace('/^(?:cac|nhung|san pham|mat hang)\s+/','',$filter));
        $filter=trim(preg_replace('/\s+(?:trong|cua|tren|tai|o)\s+(?:cua hang|shop|website|web|banhang)(?:\s+(?:nhe|nha|di|vay))?$/','',$filter));
        $filter=trim(preg_replace('/\s+(?:nhe|nha|di|vay|ha)$/','',$filter));
        if(in_array($filter,['san pham','mat hang','danh muc','cua hang','shop','website','banhang',''],true))$filter='';
        if(preg_match('/^(?:trong|cua|tren|tai|o)\s+(?:cua hang|shop|website|web|banhang)$/',$filter))$filter='';
        if($filter!==''&&!preg_match('/\b(?:dien thoai|laptop|lap top|may tinh bang|tablet|ipad|tai nghe|loa|dong ho|phu kien|samsung|apple|asus|dell|lenovo|oppo|realme|vivo|huawei|sony|beats|anker|xiaomi|acer|hp|msi|logitech|iphone|macbook|airpods|duoi|tren|ram|ssd|gia)\b/',$filter))
            return bh_agent_reply('Bạn muốn xem tất cả sản phẩm hay một danh mục cụ thể, chẳng hạn điện thoại hoặc laptop?');
    }
    $catalog=$catalog??bh_chat_catalog(true);
    $matches=$filter===''?$catalog:bh_chat_products($filter,0,$catalog,count($catalog));
    $total=count($matches);
    if(!$total){unset($state['agent_catalog_browse']);return bh_agent_reply('Không tìm thấy sản phẩm phù hợp với bộ lọc này.',['source'=>'catalog']);}
    if($countOnly)return bh_agent_reply('Có '.$total.' sản phẩm đang mở bán'.($filter===''?' trong danh mục':' phù hợp với bộ lọc của bạn').'.',['source'=>'catalog']);
    $size=8;$pages=(int)ceil($total/$size);$page=min($pages,max(1,$page));
    $cards=array_slice($matches,($page-1)*$size,$size);
    $state['agent_catalog_browse']=['filter'=>$filter,'page'=>$page,'expires'=>time()+300];
    $text='Tìm thấy '.$total.' sản phẩm đang mở bán'.($filter===''?'':' phù hợp với bộ lọc của bạn').'. Trang '.$page.'/'.$pages.' ('.(($page-1)*$size+1).'–'.min($page*$size,$total).').';
    if($page<$pages)$text.=' Nhắn “Trang tiếp” để xem thêm.';
    if($page>1)$text.=' Nhắn “Trang trước” để quay lại.';
    return bh_agent_reply($text,['source'=>'catalog','products'=>$cards]);
}

/** One shared route for browser requests and regression tests. Unknown write
 * intents fail closed instead of being answered by the public advice model. */

/** An explicitly delegated choice uses the live catalog, not a hallucinated
 * product or an old order. At most one item; optional hard budget. */
function bh_agent_delegate_purchase(array $p,string $q,array &$state,?array $catalog=null): array {
    $n=bh_chat_intent_text($q);
    unset($state['agent_followup'],$state['agent_scope']);
    bh_agent_abandon($state,'replaced');
    if(preg_match('/\b(?:va|kem|cung voi|tru|ngoai|tat ca|toan bo|het|xoa|huy|doi|tang|giam|khong|dung|chua)\b/',preg_replace('/\bkhong day\b/','',$n)))
        return bh_agent_reply('Bạn muốn mình chọn một sản phẩm hay nhiều sản phẩm theo tiêu chí cụ thể? Mình chưa tạo đơn.');
    if(preg_match('/\b(?:\d+|hai|ba|bon|nam|sau|bay|tam|chin|muoi)\s+(?:don|cai|chiec|san pham)\b/',$n,$quantity)&&!preg_match('/^1\s/',$quantity[0]))
        return bh_agent_reply('Bạn muốn chọn nhiều sản phẩm hay nhiều đơn riêng? Hãy cho mình biết số lượng và ngân sách. Chưa tạo đơn.');
    if(preg_match('/\b(?:tren|tu|hon|it nhat|toi thieu)\s*\d/',$n))
        return bh_agent_reply('Bạn cho mình mức ngân sách tối đa và loại sản phẩm muốn mua nhé. Chưa tạo đơn.');
    $original=bh_chat_norm($q);$budget=bh_chat_budget($original);
    if($budget===null&&preg_match('/\b\d+(?:[.,]\d+)?\s*(?:trieu|cu|tr|k|nghin|ngan)\b/',$n))
        return bh_agent_reply('Bạn muốn giới hạn tối đa bao nhiêu tiền? Mình chưa chọn sản phẩm hay tạo đơn.');
    // Keep decimal budgets intact; use the original normalized utterance.
    $catalog=$catalog??bh_chat_catalog(true);
    $selector=preg_replace('/\b(?:radom|ramdom|randmon|random|ngau nhien|bat ky|bat ki|mua dai|chon dai|tu chon|chon ho|chon giup|chon thay|chon dum|gi cung duoc)\b/',' ',$original);
    $hasFilter=(bool)preg_match('/\b(?:dien thoai|laptop|lap top|may tinh bang|tablet|ipad|tai nghe|loa|dong ho|phu kien|samsung|apple|asus|dell|lenovo|oppo|realme|vivo|huawei|sony|beats|anker|xiaomi|acer|hp|msi|logitech|iphone|macbook|airpods|ram|ssd|i[3579])\b/',$selector);
    $exact=bh_chat_named_products($selector,$catalog);
    if($exact)$catalog=$exact;
    elseif($hasFilter){
        // Reuse the existing grounded filters; do not pass conversational words
        // through as ranking tokens that would drop otherwise eligible products.
        $filter=preg_replace('/\b(?:moi|nho|ban|tao|minh|toi|muon|can|dat|don|hang|mua|chon|ho|giup|dai|cai|gi|do|mot|san|pham|nhe|nha|di|luon|cod|vietqr|chuyen|khoan|bank|tien|mat|e|hey|alo|shop|cho|co|tu)\b/',' ',$selector);
        $catalog=bh_chat_products($filter,0,$catalog,count($catalog));
    }
    $wantVariant=preg_match('/\b(128gb|256gb|512gb|1tb)\b/',$original,$m)?strtoupper($m[1]):'';
    $eligible=[];
    foreach($catalog as $card){
        if(($card['stock']??'')!=='Còn hàng'||(int)($card['stock_count']??1)<1)continue;
        $variants=$card['variants']??[];
        if($variants){
            foreach($variants as $variant=>$price){
                if(!in_array($variant,['128GB','256GB','512GB','1TB'],true)||($wantVariant!==''&&$wantVariant!==$variant))continue;
                if($price>0&&($budget===null||$price<=$budget))$eligible[]=['card'=>$card,'variant'=>$variant,'price'=>(int)$price];
            }
        }elseif($wantVariant===''&&(int)($card['price']??0)>0&&($budget===null||(int)$card['price']<=$budget))
            $eligible[]=['card'=>$card,'variant'=>'BASE','price'=>(int)$card['price']];
    }
    if(!$eligible)return bh_agent_reply('Mình chưa tìm thấy sản phẩm còn hàng phù hợp với tiêu chí và ngân sách này. Bạn muốn đổi tiêu chí không? Chưa tạo đơn.');
    // Without a stated budget, present a suggestion instead of commencing checkout.
    if($budget===null&&!preg_match('/\b(?:random|bat ky|bat ki|mua dai|chon dai|gi cung duoc)\b/',$n))
        return bh_agent_reply('Bạn có ngân sách khoảng bao nhiêu và muốn mua loại sản phẩm nào? Mình sẽ chọn giúp bạn. Chưa tạo đơn.');
    $pick=$eligible[random_int(0,count($eligible)-1)];
    $card=$pick['card'];$id=(int)$card['id'];$variant=$pick['variant'];
    $text='Mình chọn cho bạn: '.$card['name'].($variant==='BASE'?'':' · '.$variant).' × 1 — '.money($pick['price']).'. Chưa tạo đơn, chưa thay đổi giỏ hàng.';
    if($p['role']!=='customer')return bh_agent_reply($text.' Bạn đăng nhập để tiếp tục đặt hàng nhé.',['products'=>[$card],'links'=>[['label'=>'Đăng nhập','url'=>link_to('login')]]]);
    // No implicit order or cart mutation. A separate preview/confirm is always required.
    $r=bh_agent_checkout($p,$state,bh_agent_method($original),[cart_key($id,$variant)=>1]);
    $r['text']=$text."\n".$r['text'];
    // Payment followup is bound to the chosen product; the card remains informational.
    if(empty($r['agent_confirmation']))$r['products']=[$card];
    return $r;
}


/** For unhandled public shopping requests only, let the native model resolve
 * explicit product references. Private orders and authorization stay local.
 * No model response can bypass the independent preview/confirmation. */
function bh_agent_semantic_proposal(array $p,string $q,array $ctx,array &$state,?callable $provider=null): ?array {
    if(!bh_agent_allowed($p)||empty($ctx['allow_ai'])||!bh_chat_can_send_public($q)||bh_agent_public_phrase($q)===null)return null;
    $n=bh_chat_intent_text($q);
    if(!preg_match('/\b(?:mua|them|lay|dat mua)\b/',$n)||preg_match('/\b(?:nao|gi|nen|co the|duoc khong|lam sao|cach|neu|vi du|gia su|khong|dung|chua|tu van|so sanh)\b/',$n))return null;
    $items=bh_agent_tool_plan($p,$q,$ctx,$state,$provider);
    if(!$items)return bh_agent_reply('Mình chưa xác định đủ sản phẩm, số lượng và phiên bản bạn muốn. Bạn chọn cụ thể giúp mình nhé. Chưa thay đổi giỏ hàng.');
    try{return array_replace(bh_agent_batch($p,$state,$items),['source'=>'function_call']);}
    catch(DomainException $e){return bh_agent_reply($e->getMessage().' Chưa thay đổi giỏ hàng.');}
}

function bh_agent_route_shop(array $p,string $q,array $ctx,array &$state): array {
    if(mb_strlen(trim($q))<2||mb_strlen($q)>1000||bh_chat_sensitive($q)||bh_chat_guard($q))
        return bh_chat_answer($p,$q,$ctx);
    $command=bh_agent_command_text($q);
    $intent=bh_chat_intent($q);
    $pendingCompare=$state['compare_category']??null;
    unset($state['compare_category']);
    if($intent==='withdraw'){
        bh_agent_abandon($state);
        unset($state['agent_followup'],$state['agent_scope']);
        return bh_agent_reply('Mình đã bỏ yêu cầu đang chuẩn bị. Giỏ hàng và các đơn đã đặt không thay đổi.');
    }
    // Only a read-only category answer can resume a comparison. Never reuse a purchase command.
    if(bh_agent_allowed($p)&&bh_chat_can_send_public($command)){
        $n=bh_chat_norm($command);
        if(($pendingCompare['expires']??0)>time()&&preg_match('/^(?:laptop|may tinh bang|tablet|dien thoai|tai nghe|phu kien|ipad|macbook)(?:[ ,]+(?:duoi|tam|khoang|toi da) \d+(?:[.,]\d+)?\s*(?:trieu|cu|tr))?[ .]*$/',$n)){
            $command=$pendingCompare['query'].' '.$command;
            $n=bh_chat_norm($command);
        }
        if(str_contains($n,'so sanh')&&!preg_match('/\b(?:mua|lay|them|dat hang|chot|xoa|huy)\b/',$n)){
            $answer=bh_chat_catalog_answer($command,$ctx);
            if(!empty($answer['clarify_category']))$state['compare_category']=['query'=>mb_substr($command,0,300),'expires'=>time()+300];
            if($answer!==null)return $answer;
        }
    }
    if($intent==='howto')return bh_chat_answer($p,$q,$ctx);
    if($intent==='delegate')return bh_agent_delegate_purchase($p,$q,$state);
    if($intent==='clarify')return bh_agent_reply('Bạn muốn đặt đơn mới, tra cứu hay thay đổi một đơn đã đặt? Mình chưa thực hiện thao tác nào.');
    if($r=bh_agent_purchase_scope($p,$command,$state))return $r;
    if($r=bh_agent_catalog_browse($p,$command,$state))return $r;
    if($intent==='order_read')return bh_chat_answer($p,$q,$ctx);
    // The plain checkout verb must not silently discard a named product or
    // other unparsed qualifier and place a different cart order.
    $n=bh_chat_norm($command);
    if(preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon|can)\s+)*(?:dat hang|dat don)\s+(.+)$/',$n,$m)
        &&!preg_match('/^(?:(?:gio hang|gio|cod|vietqr|chuyen khoan|bank|tien mat|khi nhan hang|luon|nhe|nha|di|bang|thanh toan)\s*)+$/',$m[1]))
        return bh_agent_reply('Bạn muốn mua sản phẩm cụ thể hay đặt giỏ hàng hiện tại? Nếu mua sản phẩm, hãy ghi “Mua ngay” kèm tên, phiên bản và số lượng. Chưa tạo đơn.');
    $r=bh_agent_cart_compound($p,$command,$state,$ctx)??bh_agent_multi_command($p,$command,$ctx,$state)??bh_agent_command($p,$command,$ctx,$state);
    if($r!==null)return $r;
    if(in_array($intent,['other','purchase'],true)&&($r=bh_agent_semantic_proposal($p,$q,$ctx,$state)))return $r;
    if(in_array($intent,['purchase','order_write'],true))
        return bh_agent_reply($intent==='purchase'?'Bạn muốn mua sản phẩm nào, hay đặt toàn bộ giỏ hàng? Mình chưa tạo đơn.':'Bạn chọn đúng mã đơn và thao tác muốn thực hiện nhé. Mình chưa thay đổi đơn.');
    $n=bh_chat_norm($command);
    if(preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon|can)\s+)*(?:dat hang|dat don|dat mua|mua ngay|huy don|thanh toan gio hang|chot)\b/',$n))
        return bh_agent_reply('Mình chưa xác định rõ thao tác hoặc sản phẩm bạn muốn đặt. Bạn có thể chọn sản phẩm, phiên bản, số lượng hoặc nói “Đặt hết giỏ hàng”. Chưa tạo đơn hay thay đổi giỏ.');
    return bh_chat_catalog_answer($command,$ctx)??bh_agent_read_tool($p,$command,$ctx)??(bh_chat_spec_constraints(bh_chat_norm($command))?bh_chat_catalog_answer($command,array_replace($ctx,['allow_ai'=>false])):null)??bh_chat_answer($p,$q,$ctx);
}

function bh_agent_command(array $p,string $q,array $ctx,array &$state): ?array {
    if (!bh_agent_allowed($p) || bh_chat_sensitive($q) || bh_chat_guard($q) || mb_strlen($q)>1000) return null;
    $n=bh_chat_norm($q);
    $followText=trim(preg_replace('/\s+/',' ',str_replace([',','.'],' ',$n)));
    $follow=$state['agent_followup']??null;
    unset($state['agent_followup']);
    if(preg_match('/^(?:thoi )?(?:khong mua nua|khong dat nua|huy ban nhap|bo qua|thoi)$/',$followText)){
        unset($state['agent_pending']);
        return bh_agent_reply('Mình đã bỏ bản nháp. Giỏ và đơn hàng chưa thay đổi.');
    }
    if(is_array($follow)&&($follow['expires']??0)>=time()){
        if($follow['type']==='choose_variant'&&preg_match('/^(?:(?:lay|chon|doi sang|thoi doi sang) )?(?:ban )?(128gb|256gb|512gb|1tb)(?: (?:nhe|nha|luon))?$/',$followText,$v)){
            $variant=strtoupper($v[1]);
            if(!empty($follow['buy_now'])&&$p['role']==='customer'){
                $product=bh_agent_product($follow['id']);
                $variant=bh_agent_variant($product,$variant);
                return bh_agent_checkout($p,$state,$follow['method'],[cart_key($follow['id'],$variant)=>$follow['qty']]);
            }
            $reply=bh_agent_prepare_cart($p,$state,'add',$follow['id'],$variant,$follow['qty']);
            // A further capacity correction replaces this preview, never adds twice.
            $follow['variant']=$variant;$follow['expires']=time()+300;$state['agent_followup']=$follow;
            return $reply;
        }
        if($follow['type']==='choose_variant'&&preg_match('/^(?:(?:lay|them) )?(?:[0-9]+|mot|hai|ba|bon|nam) (?:cai|chiec)(?: luon| nhe| nha)?$/',$followText)){
            $qty=bh_agent_quantity($followText);if($qty===null||$qty<1||$qty>20)throw new DomainException('Số lượng từ 1 đến 20.');
            $follow['qty']=$qty;$follow['expires']=time()+300;$state['agent_followup']=$follow;
            if(!empty($follow['variant']))return bh_agent_prepare_cart($p,$state,'add',$follow['id'],$follow['variant'],$qty);
            return bh_agent_reply('Đã chọn '.$qty.' sản phẩm. Bạn muốn dung lượng nào?');
        }
        if($follow['type']==='choose_variant'&&!empty($follow['variant'])&&$p['role']==='customer'&&bh_agent_method($n)!==''&&preg_match('/^(?:cod|vietqr|chuyen khoan|bank)(?: nhe| nha| luon)?$/',$n))
            return bh_agent_checkout($p,$state,bh_agent_method($n),[cart_key($follow['id'],$follow['variant'])=>$follow['qty']]);
        if($follow['type']==='checkout_method'&&preg_match('/^(?:cod|vietqr|chuyen khoan|bank|tien mat|khi nhan hang)(?: nhe| nha| luon)?$/',$n))return bh_agent_checkout($p,$state,bh_agent_method($n),$follow['selected']??null);
        if($follow['type']==='cancel_reason'&&preg_match('/^(?:ly do|vi)\b/',$n)){
            $reason=trim(preg_replace('/^(?:lý do|ly do|vì|vi)\s*[:：]?\s*/iu','',$q));
            return bh_agent_prepare_order($p,$state,'cancel',bh_agent_order($p,$follow['code'],false),$reason);
        }
    }
    if(preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon)\s+)*(?:mua lai|dat lai)\s+don\b/',$n)){
        $code='';if(preg_match('/\bBH[A-Z0-9]{8,22}\b/i',$q,$m))$code=strtoupper($m[0]);
        elseif(preg_match('/\bdon (?:nay|do)\b/',$n))$code=(string)(($ctx['page']??'')==='order'?($ctx['code']??''):($state['last_order_code']??''));
        $omitHighest=(bool)preg_match('/\b(?:bo|xoa)(?: san pham)? dat nhat$/',$n);
        if(preg_match('/\b(?:nhung|bo|xoa|them|doi|tang|giam)\b/',$n)&&!$omitHighest)return bh_agent_reply('Mình chưa xác định được phần chỉnh sửa đơn cũ. Chưa thay đổi giỏ.');
        return bh_agent_reorder($p,$state,bh_agent_order($p,$code,(bool)preg_match('/\b(?:gan nhat|moi nhat|vua dat)\b/',$n)),$omitHighest);
    }
    // New input invalidates old previews; never treat free-form "yes" as confirmation.
    if (preg_match('/\b(?:khong muon|dung (?:them|mua|dat|huy|doi)|chua muon|khong can|khong them|khong dat|khong huy)\b/',$n)) return null;
    $method=bh_agent_method($n);
    if(preg_match('/\b(?:sang|thanh)\s+(cod|tien mat|khi nhan hang|vietqr|chuyen khoan|bank)\b/',$n,$destination))$method=bh_agent_method($destination[1]);
    $orderOp=preg_match('/^(?:(?:toi|minh|cho minh|giup minh|hay)\s+)*(?:huy don|doi (?:don|thanh toan|phuong thuc)|(?:toi |minh )?da chuyen khoan|bao da chuyen khoan)\b/',$n);
    if ($orderOp) {
        if ($p['role']!=='customer') return bh_agent_reply('Vui lòng đăng nhập để quản lý đơn.',['links'=>[['label'=>'Đăng nhập','url'=>link_to('login')]]]);
        if (preg_match('/\b(?:chuyen nham|hai lan|lua dao|hoan tien)\b/',$n)) return null;
        $code='';if(preg_match('/\bBH[A-Z0-9]{8,22}\b/i',$q,$m))$code=strtoupper($m[0]);
        elseif(preg_match('/\bdon (?:nay|do)\b/',$n))$code=(string)(($ctx['page']??'')==='order'?($ctx['code']??''):($state['last_order_code']??''));
        $o=bh_agent_order($p,$code,(bool)preg_match('/\b(?:gan nhat|moi nhat|vua dat)\b/',$n));
        if (str_contains($n,'huy don')) {
            if(!preg_match('/\b(?:lý do|ly do|vì|vi)\s*[:：]?\s*(.+)$/iu',$q,$reason)) { $state['agent_followup']=['type'=>'cancel_reason','code'=>$o['order_code'],'expires'=>time()+300]; return bh_agent_reply('Bạn nhập lý do hủy nhé, ví dụ: Lý do: Đặt nhầm sản phẩm.'); }
            return bh_agent_prepare_order($p,$state,'cancel',$o,trim($reason[1]));
        }
        if (preg_match('/\bdoi\b/',$n)) return bh_agent_prepare_order($p,$state,'change',$o,$method);
        return bh_agent_prepare_order($p,$state,'report',$o);
    }
    if (preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon)\s+)*(?:dat hang|dat het gio hang|thanh toan gio hang|dat don)\b/',$n)) {
        if (preg_match('/\b(?:them|bo|xoa|tang|giam)\b/',$n)) return bh_agent_reply('Mình xử lý từng bước nhé: cập nhật giỏ trước, sau đó đặt hàng.');
        return bh_agent_checkout($p,$state,$method);
    }
    if(preg_match('/^(?:xoa|lam trong|bo) (?:het |toan bo )?gio hang$/',$n)){
        $cart=$_SESSION['cart']??[];
        return bh_agent_preview($p,$state,'cart',['before'=>bh_agent_cart_signature($cart),'next'=>[],'preview'=>bh_agent_cart_lines([])],'Xóa toàn bộ giỏ hàng. Chỉ áp dụng sau xác nhận.','Tôi đồng ý xóa toàn bộ giỏ.');
    }
    $mode='';
    if (preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon)\s+)*(?:them|lay|mua(?: them| ngay)?|chot)\b/',$n) && preg_match('/\b(?:gio|lay|mua|chot)\b/',$n)) $mode='add';
    elseif(preg_match('/^(?:(?:toi|minh|cho minh|giup minh|hay)\s+)*(?:xoa|bo)\b/',$n) && (str_contains($n,'gio')||preg_match('/\bra\b/',$n))) $mode='remove';
    elseif(preg_match('/^(?:(?:toi|minh|cho minh|giup minh|hay)\s+)*(?:cap nhat|doi|tang|giam|sua)\b/',$n) && preg_match('/\b(?:so luong|gio hang|len|xuong)\b/',$n)) $mode='set';
    if ($mode==='') {
        if (preg_match('/^(?:xem|kiem tra|tinh tong|tong tien)(?:.{0,25})gio hang\b/',$n)
            || (preg_match('/\bgio hang\b/',$n)&&preg_match('/\b(?:co gi|gom gi|tong|bao nhieu|nhung gi)\b/',$n)
                && !preg_match('/\b(?:dat|mua|them|xoa|doi|huy|thanh toan|sua|tang|giam)\b/',$n))) return bh_agent_cart_view($p);
        return null;
    }
    if (preg_match('/\b(?:dat hang|dat don|huy don)\b/',$n)) return bh_agent_reply('Mình làm từng bước để tránh đặt nhầm. Hãy thêm sản phẩm vào giỏ trước, rồi yêu cầu đặt hàng.');
    $catalog=bh_chat_catalog();
    if ($mode==='remove' || $mode==='set') {
        $ids=[];foreach (array_keys($_SESSION['cart']??[]) as $key) {[$id]=parse_cart_key($key);$ids[$id]=true;}
        $catalog=array_values(array_filter($catalog,static fn($c)=>isset($ids[(int)$c['id']])));
    }
    $cards=bh_agent_resolve($n,$catalog,$state,$ctx);
    $variant='';if(preg_match('/\b(128gb|256gb|512gb|1tb)\b/',$n,$m))$variant=strtoupper($m[1]);
    $qty=bh_agent_quantity($n)??($mode==='add'?1:0);
    if ($mode==='set' && $qty===0) throw new DomainException('Bạn ghi số lượng mới từ 1–20 nhé.');
    if(!$cards && $mode==='set' && count($_SESSION['cart']??[])===1 && preg_match('/^(?:tang|giam|cap nhat|sua)\s+(?:so luong\s+)?(?:len|xuong|thanh)?/',$n))$cards=$catalog;
    if(!$cards&&$mode==='add'&&bh_agent_quantity_reference($n)){
        $recent=$state['agent_products']??[];
        $id=($ctx['page']??'')==='product'?(int)($ctx['product_id']??0):(count($recent)===1?(int)$recent[0]:0);
        $cards=array_values(array_filter($catalog,static fn($c)=>(int)$c['id']===$id));
    }
    if (count($cards)!==1) {
        if ($mode!=='add') return bh_agent_reply('Bạn ghi đúng tên sản phẩm và dung lượng trong giỏ nhé.',['links'=>[['label'=>'Xem giỏ hàng','url'=>link_to('cart')]]]);
        $cards=$cards?:bh_chat_products($q,0,$catalog,5);
        return bh_agent_reply($cards?'Mình chưa xác định chắc chắn sản phẩm. Bạn chọn đúng mẫu, dung lượng và số lượng trên thẻ nhé.':'Bạn ghi rõ tên sản phẩm muốn mua nhé.',['products'=>array_slice($cards,0,5)]);
    }
    if($mode==='add'&&$variant===''&&count($cards[0]['variants']??[])>1){
        $state['agent_followup']=['type'=>'choose_variant','id'=>(int)$cards[0]['id'],'qty'=>$qty,'buy_now'=>str_contains($n,'mua ngay'),'method'=>$method,'expires'=>time()+300];
        return bh_agent_reply('Bạn muốn dung lượng nào cho '.$cards[0]['name'].'?',['products'=>$cards]);
    }
    if($mode==='add'&&str_contains($n,'mua ngay')&&$p['role']==='customer'){
        $id=(int)$cards[0]['id'];$variant=bh_agent_variant(bh_agent_product($id),$variant);
        return bh_agent_checkout($p,$state,$method,[cart_key($id,$variant)=>$qty]);
    }
    try {return bh_agent_prepare_cart($p,$state,$mode,(int)$cards[0]['id'],$variant,$qty);}
    catch (DomainException $e) {return bh_agent_reply($e->getMessage(),$mode==='add'?['products'=>$cards]:['links'=>[['label'=>'Giỏ hàng','url'=>link_to('cart')]]]);}
}

function bh_agent_support_preview(array $p,array &$state,string $message,int $ticket=0): array {
    if($p['role']!=='customer'||(int)(current_user()['id_dangky']??0)!==$p['id'])throw new DomainException('Chỉ khách hàng đã đăng nhập.');
    $message=trim($message);
    if(mb_strlen($message)<3||mb_strlen($message)>1000||bh_chat_sensitive($message)||bh_chat_guard($message))throw new DomainException('Nội dung không hợp lệ hoặc có thông tin riêng tư.');
    if($ticket){
        $support=row('SELECT status FROM tbl_support_requests WHERE id=? AND user_id=?',[$ticket,$p['id']]);
        if(!$support)throw new DomainException('Không tìm thấy yêu cầu hỗ trợ.');
        if($support['status']==='CLOSED')throw new DomainException('Yêu cầu đã đóng. Mở lại trước khi gửi thêm tin nhắn.');
        return bh_agent_preview($p,$state,'support_followup',['id'=>$ticket,'message'=>$message],"Gửi phản hồi yêu cầu #".$ticket.":\n".$message,'Tôi đồng ý gửi nội dung này đến CSKH.');
    }
    return bh_agent_preview($p,$state,'support_create',['message'=>mb_strlen($message)<10?'Yêu cầu: '.$message:$message],"Tạo yêu cầu hỗ trợ:\n".$message,'Tôi đồng ý gửi nội dung này đến CSKH.');
}

function bh_agent_confirm(array $p,array &$state,string $token,bool $ack): array {
    if (!bh_agent_allowed($p) || !preg_match('/^[a-f0-9]{48}$/D',$token)) throw new DomainException('Xác nhận không hợp lệ.');
    if (isset($state['agent_done'][$token])) {
        $done=$state['agent_done'][$token];
        if ($done['principal']!==$p) throw new DomainException('Phiên xác nhận không hợp lệ.');
        return $done['reply'];
    }
    $pending=$state['agent_pending']??null;
    if (!$pending || $pending['principal']!==$p || !hash_equals($pending['token'],$token) || $pending['expires']<time()) throw new DomainException('Bản xác nhận đã hết hạn hoặc bị thay thế. Bạn tạo lại yêu cầu nhé.');
    if ($pending['ack']!=='' && !$ack) throw new DomainException('Bạn cần tích vào ô xác nhận trước.');
    $d=$pending['data'];$type=$pending['type'];
    if($type==='checkout'&&!bh_agent_shipping_valid($d['shipping']))throw new DomainException('Hãy hoàn thiện thông tin giao hàng trong bản nháp.');
    unset($state['agent_pending'],$state['agent_followup']);
    if ($type==='cart_line') {
        $cart=$_SESSION['cart']??[];
        if(bh_agent_cart_signature($cart)!==$d['before']||!array_key_exists($d['key'],$cart))throw new DomainException('Giỏ hàng đã thay đổi. Vui lòng tạo lại yêu cầu.');
        if($d['qty']>0){
            [$id,$variant]=parse_cart_key($d['key']);$product=bh_agent_product($id);
            variant_price($product,$variant);
            if(cart_product_quantity($cart,$id,$d['key'])+$d['qty']>min(20,(int)$product['soluong']))throw new DomainException('Tồn kho đã thay đổi.');
        }
        $_SESSION['cart']=$d['next'];
        $reply=bh_agent_cart_view($p);$reply['agent_cart_changed']=true;
    } elseif ($type==='cart') {
        if (bh_agent_cart_signature($_SESSION['cart']??[])!==$d['before'] || bh_agent_cart_lines($d['next'])!==$d['preview']) throw new DomainException('Giỏ hàng, giá hoặc tồn kho đã thay đổi. Vui lòng tạo lại yêu cầu.');
        $_SESSION['cart']=$d['next'];
        $reply=bh_agent_cart_view($p);$reply['text']="Đã cập nhật giỏ hàng.\n".$reply['text'];$reply['agent_cart_changed']=true;
    } elseif ($type==='checkout') {
        $u=current_user();
        if ($p['role']!=='customer'||!$u||(int)$u['id_dangky']!==$p['id']) throw new DomainException('Vui lòng đăng nhập lại.');
        // A server-derived code is unique in tbl_orders. Retries cannot create a second order.
        $code='BH'.strtoupper(substr(hash('sha256','chat-checkout:'.$p['id'].':'.$token),0,20));
        $order=row('SELECT * FROM tbl_orders WHERE order_code=? AND user_id=?',[$code,$p['id']]);
        if (!$order) {
            if (bh_agent_cart_signature($_SESSION['cart']??[])!==$d['before'] || bh_agent_cart_lines($d['cart'])!==$d['preview']) throw new DomainException('Giỏ hàng, giá hoặc tồn kho đã thay đổi. Vui lòng kiểm tra lại đơn.');
            $prices=array_map(static fn($l)=>['id'=>$l['id'],'variant'=>$l['variant'],'price'=>$l['price'],'qty'=>$l['qty']],$d['preview']['lines']);
            try {$order=create_order_from_cart($u,$d['cart'],$d['shipping'],$code,$prices);}
            catch (Throwable $e) {
                $order=row('SELECT * FROM tbl_orders WHERE order_code=? AND user_id=?',[$code,$p['id']]);
                if (!$order) throw $e;
            }
        }
        if(empty($d['preserve_cart'])&&bh_agent_cart_signature($_SESSION['cart']??[])===$d['before'])unset($_SESSION['cart'],$_SESSION['checkout_token']);
        $reply=bh_agent_reply('Đặt hàng thành công! Mã đơn '.$order['order_code'].' · '.money((int)$order['total_amount']).'. '.($order['payment_method']==='BANK'?'Mở đơn để xem VietQR chính thức. Cửa hàng xác nhận tiền sau đối soát.':'Cửa hàng sẽ xác nhận và chuẩn bị hàng.'),['links'=>[['label'=>'Xem đơn / thanh toán','url'=>link_to('order',['code'=>$order['order_code']])]],'agent_cart_changed'=>true]);
    } elseif($type==='support_create'||$type==='support_followup'){
        if($p['role']!=='customer'||(int)(current_user()['id_dangky']??0)!==$p['id'])throw new DomainException('Vui lòng đăng nhập lại.');
        if($type==='support_create')$ticket=support_create($p['id'],'Tư vấn / hỗ trợ qua chatbot',$d['message']);
        else{$ticket=$d['id'];support_followup($p['id'],$ticket,$d['message']);}
        $reply=bh_agent_reply('Đã gửi yêu cầu hỗ trợ #'.$ticket.'.',['support_ticket_id'=>$ticket,'tickets'=>true]);
    } else {
        $order=bh_agent_order($p,$d['code'],false);
        if (bh_agent_order_signature($order)!==$d['signature']) throw new DomainException('Đơn đã thay đổi. Bạn kiểm tra và tạo lại yêu cầu nhé.');
        if($type==='cancel'){customer_cancel_order($d['code'],$p['id'],$d['arg']);$message='Đã hủy đơn. Tồn kho được hoàn lại. Nếu đã chuyển tiền, liên hệ cửa hàng để đối soát.';}
        elseif($type==='change'){customer_change_payment_method($d['code'],$p['id'],$d['arg']);$message='Đã đổi phương thức thanh toán.';}
        elseif($type==='report'){report_bank_transfer($d['code'],$p['id'],'');$message='Đã gửi thông báo chuyển khoản. Đơn vẫn chưa được xác nhận thanh toán.';}
        else throw new DomainException('Thao tác không được hỗ trợ.');
        $reply=bh_agent_reply($message,['links'=>[['label'=>'Chi tiết đơn','url'=>link_to('order',['code'=>$d['code']])]]]);
    }
    if($type==='checkout' && $order['payment_method']==='BANK'){
        $snapshot=order_payment_snapshot((int)$order['id']);
        if($snapshot)$reply['text'].="\nNgân hàng: ".bank_display_label((string)$snapshot['bank_id'])."\nSố tài khoản: ".$snapshot['bank_account']."\nChủ tài khoản: ".$snapshot['bank_account_name']."\nSố tiền: ".money((int)$snapshot['expected_amount'])."\nNội dung: ".$snapshot['transfer_content'];
    }
    $state['agent_done'][$token]=['principal'=>$p,'reply'=>$reply];
    $state['agent_done']=array_slice($state['agent_done'],-20,null,true);
    return $reply;
}
