<?php
declare(strict_types=1);

// Only the intersection with an active, priced database row may be sold.
// Unknown models keep the capacities explicitly configured by the merchant.
const BH_CAPACITIES = ['128GB','256GB','512GB','1TB'];
const BH_MODEL_CAPACITIES = [
    '128GB,256GB' => ['iphone 12','samsung galaxy s21','samsung galaxy a16'],
    '128GB,256GB,512GB' => ['iphone 12 pro max','iphone 13','iphone 14','iphone 14 plus',
        'iphone 15','iphone 15 plus','iphone 16','iphone 16 plus','samsung galaxy s24','samsung galaxy s25'],
    '256GB,512GB' => ['iphone 17','samsung galaxy z flip7','oppo reno 14','oppo reno14'],
    '256GB,512GB,1TB' => ['iphone 15 pro max','iphone 16 pro max','iphone 17 pro','iphone 17 pro max',
        'samsung galaxy s24 ultra','samsung galaxy z fold6'],
    '128GB,512GB' => ['samsung galaxy s10'],
    '128GB' => ['oppo a5x','oppo a57','oppo f19 pro+','realme c35','realme x','realme xt','vivo s1','vivo x21'],
];

function phone_capacities(string $name): array
{
    $key=mb_strtolower(trim($name),'UTF-8');
    foreach (BH_MODEL_CAPACITIES as $codes=>$models) {
        if (in_array($key,$models,true)) return explode(',',$codes);
    }
    return BH_CAPACITIES;
}

function sale_variants(string $name,array $prices): array
{
    $result=[];
    foreach (phone_capacities($name) as $code) {
        if (($prices[$code]??0)>0) $result[$code]=(int)$prices[$code];
    }
    return $result;
}

// The listing, budget filter and price sort all use the same first saleable
// capacity. The composite (product_id, variant_code) index bounds each lookup.
function catalog_from(): string
{
    static $sql;
    if (isset($sql)) return $sql;
    $quoted=static fn(array $values):string=>implode(',',array_map(static fn($v)=>db()->quote($v),$values));
    $cases=[];
    foreach (BH_MODEL_CAPACITIES as $codes=>$models) {
        $cases[]='WHEN LOWER(TRIM(p.tensanpham)) IN ('.$quoted($models).') THEN v.variant_code IN ('.$quoted(explode(',',$codes)).')';
    }
    $all=$quoted(BH_CAPACITIES);
    return $sql=" FROM tbl_sanpham p JOIN tbl_danhmuc c ON c.id_danhmuc=p.id_danhmuc
        LEFT JOIN tbl_product_variants offer ON offer.product_id=p.id_sanpham AND offer.variant_code=(
          SELECT v.variant_code FROM tbl_product_variants v
          WHERE v.product_id=p.id_sanpham AND v.is_active=1 AND v.price>0
            AND CASE ".implode(' ',$cases)." ELSE v.variant_code IN ($all) END
          ORDER BY FIELD(v.variant_code,$all) LIMIT 1) ";
}
const BH_LIST_PRICE="CASE WHEN LOWER(c.tendanhmuc) LIKE '%điện thoại%' THEN offer.price ELSE p.giasp END";
const BH_LIST_FIELDS='p.id_sanpham,p.tensanpham,p.masp,p.giasp,p.hinhanh,p.soluong,p.id_danhmuc,c.tendanhmuc,offer.variant_code AS listed_variant,offer.price AS listed_price';

function catalog_card_price(array $product): array
{
    if (!is_phone_product($product)) {
        $price=(int)$product['giasp'];
        return ['BASE',$price>0?$price:null];
    }
    if (array_key_exists('listed_variant',$product)) {
        return [$product['listed_variant']??'',isset($product['listed_price'])?(int)$product['listed_price']:null];
    }
    $prices=available_variants((int)$product['id_sanpham']);
    $variant=array_key_first($prices)??'';
    return [$variant,$prices[$variant]??null];
}

// Only this verified pair of demo SKUs represents the same model. Keep both
// order references, prices and stock ledgers intact. No fuzzy deduplication.
function catalog_model_offers(): array
{
    static $offers;
    if (isset($offers)) return $offers;
    $items=rows('SELECT '.BH_LIST_FIELDS.catalog_from()." WHERE p.tinhtrang=1
        AND p.masp IN ('IP15PM','BH-TECH-P025') AND LOWER(TRIM(p.tensanpham))='iphone 15 pro max'
        AND LOWER(c.tendanhmuc) LIKE '%điện thoại%' AND offer.price IS NOT NULL
        ORDER BY (p.soluong>0) DESC, offer.price, p.id_sanpham DESC");
    return $offers=count($items)===2?$items:[];
}

function catalog_visibility(string $query=''): string
{
    $offers=catalog_model_offers();
    if (!$offers || strcasecmp(trim($query),$offers[1]['masp'])===0) return 'p.tinhtrang=1';
    return 'p.tinhtrang=1 AND p.id_sanpham<>'.(int)$offers[1]['id_sanpham'];
}

function product_variant_link(int $id,string $variant): string
{
    $params=['id'=>$id];
    if (in_array($variant,BH_CAPACITIES,true)) $params['variant']=$variant;
    return link_to('product',$params);
}

function catalog_fold(string $s): string
{
    $s=mb_strtolower($s,'UTF-8');
    foreach (['a'=>'àáạảãâầấậẩẫăằắặẳẵ','e'=>'èéẹẻẽêềếệểễ','i'=>'ìíịỉĩ','o'=>'òóọỏõôồốộổỗơờớợởỡ','u'=>'ùúụủũưừứựửữ','y'=>'ỳýỵỷỹ','d'=>'đ'] as $to=>$chars) {
        $s=str_replace(preg_split('//u',$chars,-1,PREG_SPLIT_NO_EMPTY),$to,$s);
    }
    return trim(preg_replace('/\s+/u',' ',preg_replace('/\p{Mn}+/u','',$s)));
}

// LIKE is explicit about collation on both MySQL and MariaDB. %, ! and _ in
// user input are literal characters, never query wildcards.
function catalog_search(string $q,array &$where,array &$params,array &$rankParams): string
{
    $query=catalog_fold(mb_substr($q,0,120));
    if ($query==='') return '';
    $aliases=['dien thoai'=>'dien thoai','smartphone'=>'dien thoai','laptop'=>'laptop',
        'may tinh xach tay'=>'laptop','lap top'=>'laptop','may tinh bang'=>'may tinh bang',
        'tablet'=>'may tinh bang','tai nghe & loa'=>'tai nghe','tai nghe'=>'tai nghe',
        'dong ho'=>'dong ho','phu kien dien tu'=>'phu kien','phu kien'=>'phu kien'];
    $fold=static fn($field)=>"REPLACE(LOWER(CONVERT($field USING utf8mb4)), 'đ', 'd') COLLATE utf8mb4_unicode_ci";
    foreach ($aliases as $term=>$cat) {
        if ($query===$term || str_starts_with($query,$term.' ')) {
            $where[]=$fold('c.tendanhmuc')." LIKE ? ESCAPE '!'";
            $params[]='%'.$cat.'%';
            $query=trim(substr($query,strlen($term)));
            break;
        }
    }
    if ($query==='') return '';
    $name=$fold('p.tensanpham');
    $sku=$fold('p.masp');
    $like=strtr($query,['!'=>'!!','%'=>'!%','_'=>'!_']);
    $where[]="($name LIKE ? ESCAPE '!' OR $sku LIKE ? ESCAPE '!')";
    array_push($params,'%'.$like.'%','%'.$like.'%');
    $rankParams=[$query,$query,$like.'%'];
    return "CASE WHEN $name=? OR $sku=? THEN 0 WHEN $name LIKE ? ESCAPE '!' THEN 1 ELSE 2 END, ";
}
