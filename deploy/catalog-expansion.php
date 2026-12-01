<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function seedExpandedCatalog(PDO $pdo,string $imageDir):void{
    $catalog=json_decode(file_get_contents(__DIR__.'/catalog-expansion.json'),true,512,JSON_THROW_ON_ERROR);
    $content=json_decode(file_get_contents(__DIR__.'/catalog-specifications.json'),true,512,JSON_THROW_ON_ERROR);
    // Verify every image before writing any catalog records.
    foreach($catalog as $item){
        if(!preg_match('/^bh-ext-\d+\.webp$/D',$item['image']))throw new RuntimeException('Invalid catalog filename');
        $info=@getimagesize($imageDir.'/'.$item['image']);
        if(!$info||($info['mime']??'')!=='image/webp'||$info[0]<120||$info[1]<120)throw new RuntimeException('Catalog image missing: '.$item['sku']);
    }
    $pdo->beginTransaction();
    try{
        $lookup=$pdo->prepare('SELECT id_sanpham FROM tbl_sanpham WHERE masp=? OR tensanpham=? LIMIT 1');
        $category=$pdo->prepare('SELECT id_danhmuc FROM tbl_danhmuc WHERE tendanhmuc=? ORDER BY id_danhmuc LIMIT 1');
        $createCategory=$pdo->prepare('INSERT INTO tbl_danhmuc(tendanhmuc,thutu) VALUES (?,6)');
        $createProduct=$pdo->prepare('INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc) VALUES (?,?,?,?,?,?,?,1,?)');
        $createVariant=$pdo->prepare('INSERT INTO tbl_product_variants(product_id,variant_code,price,is_active) VALUES (?,?,?,1)');
        $added=0;
        foreach($catalog as $item){
            $lookup->execute([$item['sku'],$item['name']]);
            if($lookup->fetchColumn()!==false)continue;
            $category->execute([$item['category']]);$cid=$category->fetchColumn();
            if($cid===false){$createCategory->execute([$item['category']]);$cid=(int)$pdo->lastInsertId();}
            if($item['category']==='Điện thoại'&&($item['variants']['128GB']??null)!==$item['price'])throw new RuntimeException('Missing base phone price');
            $details=$content[$item['sku']]??null;
            $summary=[];foreach($details['spec']??[] as $key=>$value)$summary[]=$key.': '.$value;
            $createProduct->execute([$item['name'],$item['sku'],$item['price'],$item['stock'],$item['image'],$summary?implode('<br>',$summary):$item['summary'],$details['description']??$item['summary'],(int)$cid]);
            $id=(int)$pdo->lastInsertId();
            foreach($item['variants'] as $variant=>$price)$createVariant->execute([$id,$variant,$price]);
            $added++;
        }
        $count=(int)$pdo->query('SELECT COUNT(*) FROM tbl_sanpham WHERE tinhtrang=1')->fetchColumn();
        $ext=(int)$pdo->query("SELECT COUNT(*) FROM tbl_sanpham WHERE masp LIKE 'BH-EXT-%'")->fetchColumn();
        $pdo->commit();
        echo "Catalog expansion verified: added={$added}; expansion_products={$ext}; active_products={$count}.\n";
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
