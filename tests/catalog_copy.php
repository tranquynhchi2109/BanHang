<?php
declare(strict_types=1);
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/deploy/catalog-specifications.php';
$manifest=json_decode(file_get_contents(dirname(__DIR__).'/deploy/catalog-specifications.json'),true,512,JSON_THROW_ON_ERROR);
function cc(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS catalog ".$label."\n";}
cc(count($manifest)===80,'80 product descriptions');
foreach($manifest as$data)cc(!preg_match('/cần xác nhận|xác nhận mã|kiểm tra kích thước/iu',implode(' ',$data['spec'])),'clean specifications '.$data['name']);
foreach($manifest as $data)cc(!preg_match('/cần xác nhận|trước khi (mua|chọn|đặt)|theo ảnh|đồ án|tại Admin|vui lòng/iu',$data['description']),'customer copy '.$data['name']);
$sku='BH-EXT-81';$data=$manifest[$sku];$id=0;$category=0;
try{
    if(row('SELECT id_sanpham FROM tbl_sanpham WHERE masp=?',[$sku]))throw new RuntimeException('Test fixture SKU already exists');
    run('INSERT INTO tbl_danhmuc(tendanhmuc,thutu) VALUES (?,999)',['Catalog copy CI']);$category=(int)db()->lastInsertId();
    $specs=[];foreach($data['spec'] as $key=>$value)$specs[]=$key.': '.$value;
    $summary=implode('<br>',$specs);
    $previousSummary=$data['previous_summaries'][0];
    cc($previousSummary!==$summary,'fixture uses previous specification data');
    run('INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc) VALUES (?,?,?,?,?,?,?,1,?)',[$data['name'],$sku,9990000,12,'',$previousSummary,$data['previous_description'],$category]);$id=(int)db()->lastInsertId();
    enrichProductContent(db());
    $p=row('SELECT * FROM tbl_sanpham WHERE id_sanpham=?',[$id]);
    cc($p['noidung']===$data['description'],'existing deployed copy migrated');
    cc($p['tomtat']===$summary&&(int)$p['giasp']===9990000&&(int)$p['soluong']===12,'specs updated, price and stock preserved');
    $visible=catalog_display_specs($p['tomtat']);
    cc(isset($visible['CPU (dòng máy)'],$visible['RAM (dòng máy)'],$visible['SSD (dòng máy)']),'family specs parsed');
    cc(!preg_match('/cần xác nhận/iu',implode(' ',$visible)),'no internal notes in specs');
    enrichProductContent(db());
    cc(row('SELECT noidung FROM tbl_sanpham WHERE id_sanpham=?',[$id])['noidung']===$data['description'],'idempotent');
    run('UPDATE tbl_sanpham SET noidung=? WHERE id_sanpham=?',['Nội dung riêng do cửa hàng biên tập.',$id]);
    enrichProductContent(db());
    cc(row('SELECT noidung FROM tbl_sanpham WHERE id_sanpham=?',[$id])['noidung']==='Nội dung riêng do cửa hàng biên tập.','custom editorial changes preserved');
}finally{
    if($id)run('DELETE FROM tbl_sanpham WHERE id_sanpham=?',[$id]);
    if($category)run('DELETE FROM tbl_danhmuc WHERE id_danhmuc=?',[$category]);
}
