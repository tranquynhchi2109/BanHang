<?php
declare(strict_types=1);
// Isolated HTTP regression test. No database access or production session data.
if (PHP_SAPI !== 'cli') exit(1);
$root=dirname(__DIR__);
$tmp=sys_get_temp_dir().'/banhang-route-'.bin2hex(random_bytes(8));
if (!mkdir($tmp,0700)) throw new RuntimeException('Cannot create test directory');
$proc=null;
try {
    ini_set('session.save_path',$tmp);
    ini_set('session.use_cookies','0');
    ini_set('session.cache_limiter','');
    ob_start();
    session_id(bin2hex(random_bytes(16)));
    session_start();
    $_SESSION=['cart'=>['115:BASE'=>1]];
    $sid=session_id();
    session_write_close();
    $sock=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    if (!$sock) throw new RuntimeException('Cannot allocate test port');
    $addr=stream_socket_get_name($sock,false);
    fclose($sock);
    $proc=proc_open([PHP_BINARY,'-d','output_buffering=0','-d','session.save_path='.$tmp,'-S',$addr,'-t',$root],[0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']],$pipes,$root);
    if (!is_resource($proc)) throw new RuntimeException('Cannot start HTTP test server');
    fclose($pipes[0]);
    $ready=false;
    for($i=0;$i<50;$i++){
        $c=@stream_socket_client('tcp://'.$addr,$errno,$error,0.1);
        if($c){fclose($c);$ready=true;break;}
        usleep(100000);
    }
    if(!$ready) throw new RuntimeException('HTTP test server not ready');
    $check=static function(string $query,string $destination,?string $sid=null)use($addr):void {
        $ctx=stream_context_create(['http'=>['method'=>'GET','ignore_errors'=>true,'follow_location'=>0,'timeout'=>5,'header'=>$sid?'Cookie: PHPSESSID='.$sid."\r\n":'']]);
        $body=file_get_contents('http://'.$addr.'/index.php?'.$query,false,$ctx);
        $headers=$http_response_header??[];
        if(!preg_match('/\s303\s/',$headers[0]??'')||!in_array('Location: /index.php?page='.$destination,$headers,true)||$body!==''){
            throw new RuntimeException('Redirect regression: '.$query.' expected 303 to '.$destination.' with empty body; got '.($headers[0]??'no response'));
        }
        echo 'PASS '.$query.' -> '.$destination.PHP_EOL;
    };
    $check('page=checkout','cart');
    $check('page=checkout','login',$sid);
    $check('quanly=thanhtoan','login',$sid);
    foreach(['account','password','notifications','orders','order','legacy_order']as$page)$check('page='.$page,'login');
    session_id($sid);
    session_start();
    if (empty($_SESSION['checkout_after_login'])||($_SESSION['cart']['115:BASE']??0)!==1)throw new RuntimeException('Checkout continuation or cart lost');
    session_write_close();
    echo "PASS checkout continuation and cart retained\n";
    ob_end_flush();
} finally {
    if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}
    foreach(glob($tmp.'/*')?:[]as$file)unlink($file);
    rmdir($tmp);
}
