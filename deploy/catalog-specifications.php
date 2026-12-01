<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function enrichProductContent(PDO $pdo): void {
    $catalog=json_decode(file_get_contents(__DIR__.'/catalog-specifications.json'),true,512,JSON_THROW_ON_ERROR);
    $pdo->beginTransaction();
    try{
        $find=$pdo->prepare('SELECT id_sanpham,tensanpham,tomtat,noidung FROM tbl_sanpham WHERE masp=? FOR UPDATE');
        $save=$pdo->prepare('UPDATE tbl_sanpham SET tomtat=?,noidung=? WHERE id_sanpham=?');
        $changed=0;$matched=0;
        foreach($catalog as$sku=>$data){
            $find->execute([$sku]);$rows=$find->fetchAll(PDO::FETCH_ASSOC);
            foreach($rows as$p){
                if($p['tensanpham']!==$data['name'])continue;
                $matched++;
                $spec=[];foreach($data['spec']as$k=>$v)$spec[]=$k.': '.$v;
                $summary=implode('<br>',$spec);$description=$data['description'];
                // Do not overwrite descriptions that the owner has customized.
                $knownSummaries=array_merge([$data['old_summary']],$data['previous_summaries']??[]);
                $normalized=static fn($s)=>trim(str_ireplace(['<br>','<br/>','<br />'],"\n",$s));
                $nextSummary=in_array($normalized($p['tomtat']),array_map($normalized,$knownSummaries),true)?$summary:$p['tomtat'];
                $nextDescription=in_array($p['noidung'],[$data['old_description'],$data['previous_description']??$data['old_description']],true)?$description:$p['noidung'];
                $nextSummary=str_replace(['Giá tham khảo phục vụ đồ án thương mại điện tử.','Giá bán và tồn kho là dữ liệu tham khảo phục vụ đồ án BanHang.'],'',$nextSummary);
                $nextDescription=str_replace(['Giá tham khảo phục vụ đồ án thương mại điện tử.','Giá bán và tồn kho là dữ liệu tham khảo phục vụ đồ án BanHang.','Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.'],'',$nextDescription);
                if(trim($nextSummary)==='')$nextSummary=$summary;
                if(trim($nextDescription)==='')$nextDescription=$description;
                if($nextSummary!==$p['tomtat']||$nextDescription!==$p['noidung']){
                    $save->execute([trim($nextSummary),trim($nextDescription),(int)$p['id_sanpham']]);$changed++;
                }
            }
        }
        // Also remove the exact legacy boilerplate from any other catalog entries.
        $pdo->exec("UPDATE tbl_sanpham SET tomtat=REPLACE(REPLACE(tomtat,'Giá tham khảo phục vụ đồ án thương mại điện tử.',''),'Giá bán và tồn kho là dữ liệu tham khảo phục vụ đồ án BanHang.',''), noidung=REPLACE(REPLACE(noidung,'Giá bán và tồn kho là dữ liệu tham khảo phục vụ đồ án BanHang.',''),'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.','') WHERE tomtat LIKE '%phục vụ đồ án%' OR noidung LIKE '%phục vụ đồ án%' OR noidung LIKE '%minh họa trong dự án BanHang%'");
        $pdo->commit();
        echo "Catalog content: matched={$matched}; enriched={$changed}; prices, stock and orders unchanged.\n";
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
