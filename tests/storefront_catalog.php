<?php
declare(strict_types=1);
// Run after the course seed on an isolated *_test database (guarded in app.php).
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/chat_service.php';
require dirname(__DIR__).'/chat_shop_agent.php';
require dirname(__DIR__).'/chat_agent_tools.php';
function storefront_check(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException('Failed: '.$label);
    echo "PASS storefront ".$label."\n";
}
function storefront_results(string $q): array {
    $where=[catalog_visibility($q)];$args=$rank=[];
    $sort=catalog_search($q,$where,$args,$rank);
    return rows('SELECT '.BH_LIST_FIELDS.catalog_from().' WHERE '.implode(' AND ',$where).' ORDER BY '.$sort.'p.id_sanpham DESC',array_merge($args,$rank));
}
$all=storefront_results('');
foreach(['điện thoại'=>'dien thoai','laptop'=>'laptop'] as $category=>$alias){
    $expected=array_column(array_filter($all,static fn($p)=>mb_strtolower($p['tendanhmuc'])===$category),'id_sanpham');
    storefront_check($expected&&$expected===array_column(storefront_results($category),'id_sanpham'),'category '.$category.' matches filter');
    storefront_check($expected===array_column(storefront_results($alias),'id_sanpham'),'unaccented '.$alias.' matches filter');
}
storefront_check(!storefront_results('iphone%_%'),'literal LIKE wildcards');
$phone=storefront_results('iPhone 15')[0];
$id=(int)$phone['id_sanpham'];
storefront_check($phone['tensanpham']==='iPhone 15','exact name before accessories');
storefront_check(count(storefront_results('iPhone 15 Pro Max'))===1&&count(catalog_model_offers())===2,'one public listing, both order references retained');
foreach(catalog_model_offers() as $offer){
    $bySku=storefront_results($offer['masp']);
    storefront_check(count($bySku)===1&&$bySku[0]['masp']===$offer['masp']&&catalog_card_price($offer)[0]==='256GB','valid primary and direct SKU '.$offer['masp']);
}
storefront_check(count(bh_chat_catalog(true))===count($all),'chat and storefront count agree');
$valid=true;
foreach(rows('SELECT p.tensanpham,v.variant_code FROM tbl_product_variants v JOIN tbl_sanpham p ON v.product_id=p.id_sanpham WHERE v.is_active=1') as $v)
    if(!in_array($v['variant_code'],phone_capacities($v['tensanpham']),true))$valid=false;
storefront_check($valid,'fresh SQL capacities agree with catalog rules');
$valid=true;
foreach(rows("SELECT i.product_name,i.variant_label FROM tbl_order_items i JOIN tbl_orders o ON o.id=i.order_id WHERE o.order_code LIKE 'BHDEMO%' AND i.variant_label<>'BASE'") as $v)
    if(!in_array($v['variant_label'],phone_capacities($v['product_name']),true))$valid=false;
storefront_check($valid,'new demo orders use real model capacities');
$guest=['role'=>'guest','id'=>0];$state=[];
db()->beginTransaction();
try{
    run("INSERT INTO tbl_product_variants(product_id,variant_code,price,is_active) VALUES (?,'1TB',1,1)",[$id]);
    storefront_check(!isset(available_variants($id)['1TB']),'old invalid price rows are not offered');
    foreach([fn()=>variant_price($phone,'1TB',true),fn()=>bh_agent_variant($phone,'1TB'),fn()=>bh_agent_cart_lines([cart_key($id,'1TB')=>1])] as $i=>$attempt){
        $refused=false;
        try{$attempt();}catch(DomainException $e){$refused=true;}
        storefront_check($refused,'legacy invalid option rejected '.($i+1));
    }
    run("UPDATE tbl_product_variants SET is_active=0 WHERE product_id=? AND variant_code='128GB'",[$id]);
    $fallback=storefront_results('iPhone 15')[0];
    storefront_check(catalog_card_price($fallback)===['256GB',variant_price($phone,'256GB')],'disabled primary falls back to an active price');
}finally{db()->rollBack();}
$_SESSION['cart']=[cart_key($id,'256GB')=>2];
foreach(['Giỏ hàng của tôi có gì, tổng bao nhiêu tiền?','gio hang cua minh tong bao nhieu'] as $q){
    $r=bh_agent_route_shop($guest,$q,['allow_ai'=>true],$state);
    $line=$r['agent_cart_lines'][0]??[];
    storefront_check(($line['qty']??0)===2&&$line['variant']==='256GB'&&str_contains($line['url'],'variant=256GB')&&str_contains($r['text'],money(2*variant_price($phone,'256GB'))),'guest cart details, link and total for '.$q);
}
$r=bh_agent_route_shop($guest,'So sánh hai sản phẩm phù hợp để học tập.',['allow_ai'=>true],$state);
storefront_check(!empty($r['clarify_category'])&&empty($r['products']),'ask about study equipment before picking');
$r=bh_agent_route_shop($guest,'Laptop dưới 20 triệu',[],$state);
storefront_check(count($r['comparison']['columns']??[])===2&&empty($state['compare_category']),'resume comparison with follow-up');
$r=bh_agent_route_shop($guest,'So sánh hai laptop dưới 20 triệu để học lập trình, ưu tiên RAM 16 GB.',['allow_ai'=>true],$state);
storefront_check(count($r['comparison']['columns']??[])===2&&count($r['products'])===2,'exactly two laptops');
foreach($r['products'] as $card){
    storefront_check($card['price']<20000000&&$card['category']==='Laptop'&&array_values(bh_chat_spec_values($card,'ram'))===[16],'prioritize fixed 16GB RAM below budget');
}
storefront_check(empty($state['agent_pending'])&&$_SESSION['cart']===[cart_key($id,'256GB')=>2],'read-only advice preserves cart');
