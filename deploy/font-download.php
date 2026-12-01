<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$files=json_decode('{"BeVietnamPro-Regular.ttf":"dfa34c09fe2bae0626e00aa3265af2119345c27b","BeVietnamPro-Medium.ttf":"d6deb87afdd7ddf003f3d0ab1070ab9df1df0724","BeVietnamPro-SemiBold.ttf":"b25bad31fe8984d5db6cbce61a23323bbb68bc97","BeVietnamPro-Bold.ttf":"52aadc6da089ed8ae647b5e0c8cac4f8b3e24750","BeVietnamPro-ExtraBold.ttf":"85484699c638dda2de01658ef2a1dae41dc54ca7","OFL.txt":"9e2c1177b1e7b9b2f63e122d37f8c21bc5dddc65"}',true,512,JSON_THROW_ON_ERROR);
$root=dirname(__DIR__).'/fonts';
if(!is_dir($root)&&!mkdir($root,0755,true))throw new RuntimeException('Cannot create font directory');
$base='https://raw.githubusercontent.com/google/fonts/3be84ecb1cb6f259e6766badc72d86fcb28f5232/ofl/bevietnampro/';
foreach($files as $name=>$sha){
    $path=$root.'/'.$name;
    $valid=static fn(string $bytes):bool=>sha1('blob '.strlen($bytes)."\0".$bytes)===$sha;
    if(is_file($path)&&$valid((string)file_get_contents($path)))continue;
    $ctx=stream_context_create(['http'=>['timeout'=>15,'follow_location'=>0,'max_redirects'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $bytes=false;
    for($i=0;$i<2;$i++){
        $bytes=@file_get_contents($base.$name,false,$ctx,0,1048576);
        if(is_string($bytes)&&$valid($bytes))break;
        $bytes=false;
    }
    if($bytes===false)throw new RuntimeException('Font integrity check failed: '.$name);
    if(file_put_contents($path,$bytes)!==strlen($bytes))throw new RuntimeException('Font save failed');
    echo 'Verified Vietnamese font asset: '.$name.PHP_EOL;
}
