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
        $variant=bh_agent_variant($p,$variant==='BASE' && is_phone_product($p)?'128GB':$variant);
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
    foreach ($preview['lines'] as $l) $lines[]=$l['name'].($l['variant']==='BASE'?'':' · '.$l['variant']).' × '.$l['qty'].' — '.money($l['price']*$l['qty']);
    return ($lines?implode("\n",$lines):'Giỏ hàng trống.')."\nTạm tính: ".money($preview['total']);
}

function bh_agent_preview(array $p,array &$state,string $type,array $data,string $text,string $ack=''): array {
    if (!bh_agent_allowed($p)) throw new DomainException('Không hỗ trợ thao tác mua hàng trong khu vực quản trị.');
    $token=bin2hex(random_bytes(24));
    $state['agent_pending']=['token'=>$token,'principal'=>$p,'type'=>$type,'data'=>$data,'expires'=>time()+300,'ack'=>$ack,'text'=>$text];
    return bh_agent_reply($text,['agent_confirmation'=>['token'=>$token,'label'=>'Xác nhận','ack'=>$ack,'expires_in'=>300]]);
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
            $v=bh_agent_variant($product,$variant==='BASE'&&is_phone_product($product)?'128GB':$variant);
            $price=variant_price($product,$v);
            if((int)$qty<1||cart_product_quantity($cart,$id)>min(20,(int)$product['soluong']))throw new DomainException('Số lượng vượt tồn kho.');
            $total+=$price*(int)$qty;
        }catch(DomainException $e){$error=$e->getMessage();$valid=false;}
        $lines[]=['key'=>(string)$key,'id'=>$id,'variant'=>$variant,'name'=>$name,'qty'=>(int)$qty,'price'=>$price,'error'=>$error];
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

function bh_agent_reorder(array $p,array &$state,array $order): array {
    if(($p['role']??'')!=='customer'||(int)$order['user_id']!==$p['id'])throw new DomainException('Không tìm thấy đơn thuộc tài khoản của bạn.');
    $cart=$_SESSION['cart']??[];$next=$cart;$added=[];$skipped=[];
    $items=rows('SELECT product_id,product_name,variant_label,quantity FROM tbl_order_items WHERE order_id=? ORDER BY id LIMIT 51',[(int)$order['id']]);
    if(count($items)>50)throw new DomainException('Đơn quá nhiều dòng. Vui lòng chọn lại từng sản phẩm.');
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

function bh_agent_checkout(array $p,array &$state,string $method,?array $selected=null): array {
    if (($p['role']??'')!=='customer') {
        return bh_agent_reply('Bạn đăng nhập trước khi đặt hàng nhé. Giỏ hàng vẫn được giữ trong phiên.',['links'=>[['label'=>'Đăng nhập','url'=>link_to('login')]]]);
    }
    if (!in_array($method,['COD','BANK'],true)) { $state['agent_followup']=['type'=>'checkout_method','selected'=>$selected,'expires'=>time()+300]; return bh_agent_reply('Bạn muốn thanh toán khi nhận hàng hay chuyển khoản VietQR?',['agent_payment_choice'=>true]); }
    unset($state['agent_followup']);
    $user=current_user();
    if (!$user || (int)$user['id_dangky']!==$p['id']) throw new DomainException('Vui lòng đăng nhập lại.');
    $originalCart=$_SESSION['cart']??[];$cart=$selected??$originalCart;
    if (!$cart) throw new DomainException('Giỏ hàng đang trống.');
    $shipping=['name'=>trim((string)$user['tenkhachhang']),'phone'=>trim((string)$user['dienthoai']),'address'=>trim((string)$user['diachi']),'note'=>'','payment'=>$method];
    if (mb_strlen($shipping['name'])<2 || mb_strlen($shipping['name'])>160 || !preg_match('/^[0-9+().\-\s]{9,25}$/D',$shipping['phone']) || mb_strlen($shipping['address'])<10 || mb_strlen($shipping['address'])>500) {
        return bh_agent_reply('Thông tin nhận hàng đã lưu chưa đầy đủ. Bạn bổ sung tại trang tài khoản hoặc thanh toán nhé.',['links'=>[['label'=>'Cập nhật tài khoản','url'=>link_to('account')],['label'=>'Thanh toán','url'=>link_to('checkout')]]]);
    }
    if ($method==='BANK' && (setting('bank_id')==='' || setting('bank_account')==='')) throw new DomainException('Cửa hàng chưa cấu hình nhận chuyển khoản. Bạn chọn COD nhé.');
    $preview=bh_agent_cart_lines($cart);
    $shipping['expected_total']=$preview['total'];
    return bh_agent_preview($p,$state,'checkout',['before'=>bh_agent_cart_signature($originalCart),'cart'=>$cart,'preview'=>$preview,'shipping'=>$shipping,'preserve_cart'=>$selected!==null],
        ($selected!==null?"Đặt riêng các sản phẩm vừa yêu cầu; giữ nguyên giỏ cũ.\n":"Kiểm tra đơn trước khi đặt:\n").bh_agent_cart_text($preview)."\nNgười nhận: ".$shipping['name']."\nĐiện thoại: ".$shipping['phone']."\nĐịa chỉ: ".$shipping['address']."\nThanh toán: ".payment_method_label($method)."\nSau khi xác nhận, đơn thật sẽ được tạo và tồn kho được cập nhật.",
        'Tôi đồng ý đặt đơn theo thông tin và tổng tiền trên.');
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
            $follow['expires']=time()+300;$state['agent_followup']=$follow;
            return $reply;
        }
        if($follow['type']==='checkout_method'&&preg_match('/^(?:cod|vietqr|chuyen khoan|bank|tien mat|khi nhan hang)$/',$n))return bh_agent_checkout($p,$state,bh_agent_method($n),$follow['selected']??null);
        if($follow['type']==='cancel_reason'&&preg_match('/^(?:ly do|vi)\b/',$n)){
            $reason=trim(preg_replace('/^(?:lý do|ly do|vì|vi)\s*[:：]?\s*/iu','',$q));
            return bh_agent_prepare_order($p,$state,'cancel',bh_agent_order($p,$follow['code'],false),$reason);
        }
    }
    if(preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon)\s+)*(?:mua lai|dat lai)\s+don\b/',$n)){
        $code='';if(preg_match('/\bBH[A-Z0-9]{8,22}\b/i',$q,$m))$code=strtoupper($m[0]);
        elseif(($ctx['page']??'')==='order'&&preg_match('/\bdon nay\b/',$n))$code=(string)($ctx['code']??'');
        return bh_agent_reorder($p,$state,bh_agent_order($p,$code,(bool)preg_match('/\b(?:gan nhat|moi nhat|vua dat)\b/',$n)));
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
        elseif (($ctx['page']??'')==='order' && preg_match('/\bdon nay\b/',$n)) $code=(string)($ctx['code']??'');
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
    $mode='';
    if (preg_match('/^(?:(?:toi|minh|tao|cho minh|cho tao|giup minh|giup tao|hay|muon)\s+)*(?:them|lay|mua them|mua ngay|chot)\b/',$n) && preg_match('/\b(?:gio|lay|mua them|mua ngay|chot)\b/',$n)) $mode='add';
    elseif(preg_match('/^(?:(?:toi|minh|cho minh|giup minh|hay)\s+)*(?:xoa|bo)\b/',$n) && (str_contains($n,'gio')||preg_match('/\bra\b/',$n))) $mode='remove';
    elseif(preg_match('/^(?:(?:toi|minh|cho minh|giup minh|hay)\s+)*(?:cap nhat|doi|tang|giam|sua)\b/',$n) && preg_match('/\b(?:so luong|gio hang|len|xuong)\b/',$n)) $mode='set';
    if ($mode==='') {
        if (preg_match('/^(?:xem|kiem tra|tinh tong|tong tien)(?:.{0,25})gio hang\b/',$n)) return bh_agent_cart_view($p);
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
