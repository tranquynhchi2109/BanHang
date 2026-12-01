<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$catalog=json_decode(file_get_contents(__DIR__.'/catalog-expansion.json'),true,512,JSON_THROW_ON_ERROR);
$target=dirname(__DIR__).'/images';
foreach($catalog as $item){
    $file=$target.'/'.$item['image'];
    $valid=static function(string $bytes):bool{
        $info=@getimagesizefromstring($bytes);
        return is_array($info)&&($info['mime']??'')==='image/webp'&&$info[0]>=120&&$info[1]>=120;
    };
    if(is_file($file)&&$valid((string)file_get_contents($file)))continue;
    if(!preg_match('~^https://cdn\.dummyjson\.com/product-images/[a-z0-9/-]+/thumbnail\.webp$~D',$item['source'])||!preg_match('/^bh-ext-\d+\.webp$/D',$item['image']))throw new RuntimeException('Invalid catalog image source');
    $ctx=stream_context_create(['http'=>['timeout'=>12,'follow_location'=>0,'max_redirects'=>0,'header'=>"User-Agent: BanHang-Course-Catalog/1.0\r\n"],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $bytes=false;
    for($attempt=0;$attempt<2;$attempt++){
        $bytes=@file_get_contents($item['source'],false,$ctx,0,2097152);
        if(is_string($bytes)&&$valid($bytes))break;
        $bytes=false;
    }
    if($bytes===false)throw new RuntimeException('Missing valid product image: '.$item['sku']);
    if(file_put_contents($file,$bytes)!==strlen($bytes))throw new RuntimeException('Could not store image');
    echo 'Verified local product image: '.$item['image'].PHP_EOL;
}
echo 'Catalog image verification complete: '.count($catalog).PHP_EOL;
