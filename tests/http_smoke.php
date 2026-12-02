<?php
declare(strict_types=1);
require dirname(__DIR__).'/app.php';
// app.php enforces CLI + explicit test mode + *_test database.
$root=dirname(__DIR__);$tmp=sys_get_temp_dir().'/banhang-http-'.bin2hex(random_bytes(8));
if(!mkdir($tmp,0700))throw new RuntimeException('Could not create HTTP test workspace');
$proc=null;$uid=0;$aid=0;
try{
    $suffix=bin2hex(random_bytes(6));$email="http-$suffix@example.invalid";$username="http-$suffix";$password='HttpTestOnly123!';
    run('INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai) VALUES (?,?,?,?,?)',['HTTP Test Customer',$email,'Test delivery address',password_hash($password,PASSWORD_DEFAULT),'0900000000']);$uid=(int)db()->lastInsertId();
    run('INSERT INTO tbl_admin(username,password,admin_status) VALUES (?,?,1)',[$username,password_hash($password,PASSWORD_DEFAULT)]);$aid=(int)db()->lastInsertId();
    $p=row("SELECT p.id_sanpham FROM tbl_sanpham p JOIN tbl_product_variants v ON v.product_id=p.id_sanpham AND v.variant_code='128GB' AND v.is_active=1 WHERE p.tinhtrang=1 AND p.soluong>0 LIMIT 1");
    if(!$p)throw new RuntimeException('Missing CI phone fixture');
    $pid=(int)$p['id_sanpham'];
    session_write_close();
    $sock=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    if(!$sock)throw new RuntimeException('Cannot allocate HTTP port');
    $addr=stream_socket_get_name($sock,false);fclose($sock);
    $proc=proc_open([PHP_BINARY,'-d','output_buffering=0','-d','session.save_path='.$tmp,'-S',$addr,'-t',$root],[0=>['pipe','r'],1=>['file',$tmp.'/server.log','a'],2=>['file',$tmp.'/server.log','a']],$pipes,$root);
    if(!is_resource($proc))throw new RuntimeException('Cannot start test server');
    fclose($pipes[0]);$ready=false;
    for($i=0;$i<50;$i++){if($c=@stream_socket_client('tcp://'.$addr,$errno,$error,0.1)){fclose($c);$ready=true;break;}usleep(100000);}
    if(!$ready)throw new RuntimeException('HTTP test server not ready');
    $request=static function(string $path,array &$jar,?array $post=null)use($addr):array{
        $headers="Connection: close\r\n";
        if(isset($jar['sid']))$headers.='Cookie: PHPSESSID='.$jar['sid']."\r\n";
        if($post!==null)$headers.="Content-Type: application/x-www-form-urlencoded\r\n";
        $ctx=stream_context_create(['http'=>['method'=>$post===null?'GET':'POST','header'=>$headers,'content'=>$post===null?'':http_build_query($post),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>10]]);
        $body=file_get_contents('http://'.$addr.$path,false,$ctx);$hs=$http_response_header??[];
        foreach($hs as$line)if(preg_match('/^Set-Cookie:\s*PHPSESSID=([^;]+)/i',$line,$m))$jar['sid']=$m[1];
        if($body===false||!preg_match('/\s(\d{3})\s/',$hs[0]??'',$m))throw new RuntimeException('HTTP response missing: '.$path);
        return [(int)$m[1],$body,$hs];
    };
    $page=static function(string $path,array &$jar,string $needle)use($request):string{
        [$status,$body]=$request($path,$jar);
        if($status!==200||!str_contains($body,$needle)||!str_contains($body,'</html>')||str_contains($body,'Không thể hiển thị trang lúc này.')||str_contains($body,'Có lỗi hiển thị trang quản trị'))throw new RuntimeException('Render failed: '.$path.' HTTP '.$status);
        echo "PASS HTTP GET ".$path."\n";return $body;
    };
    $csrf=static function(string $body):string{
        if(!preg_match('/name="_csrf" value="([a-f0-9]+)"/',$body,$m))throw new RuntimeException('CSRF token missing');
        return $m[1];
    };
    $redirect=static function(string $path,array &$jar,array $post,string $target)use($request):void{
        [$status,,$hs]=$request($path,$jar,$post);
        if($status!==303||!in_array('Location: '.$target,$hs,true))throw new RuntimeException('POST redirect failed: '.$path.' HTTP '.$status);
        echo "PASS HTTP POST ".$post['action']."\n";
    };
    $guest=[];$customer=[];$manager=[];
    foreach(['home'=>'Nâng tầm','products'=>'Khám phá sản phẩm','news'=>'Tin công nghệ','contact'=>'Gửi yêu cầu hỗ trợ','register'=>'Tạo tài khoản']as$route=>$needle)$page('/index.php?page='.$route,$guest,$needle);
    $login=$page('/index.php?page=login',$customer,'Đăng nhập');
    $redirect('/index.php',$customer,['_csrf'=>$csrf($login),'action'=>'login','email'=>$email,'password'=>$password],'/index.php?page=account');
    $product=$page('/index.php?page=product&id='.$pid,$customer,'Chọn dung lượng');
    $redirect('/index.php',$customer,['_csrf'=>$csrf($product),'action'=>'add_cart','product_id'=>$pid,'variant'=>'128GB','qty'=>1],'/index.php?page=cart');
    foreach(['cart'=>'Sản phẩm đã chọn','checkout'=>'checkout-form','account'=>'Thông tin cá nhân','password'=>'Đổi mật khẩu','orders'=>'Đơn hàng của tôi','notifications'=>'Thông báo','contact'=>'Yêu cầu của tôi']as$route=>$needle)$page('/index.php?page='.$route,$customer,$needle);
    $contact=$page('/index.php?page=contact',$customer,'support_create');
    $redirect('/index.php',$customer,['_csrf'=>$csrf($contact),'action'=>'support_create','subject'=>'HTTP ticket','message'=>'Isolated HTTP support message'], '/index.php?page=contact');
    $page('/index.php?page=contact',$customer,'HTTP ticket');
    $loginAdmin=$page('/admin/index.php?page=login',$manager,'login_admin');
    $redirect('/admin/index.php',$manager,['_csrf'=>$csrf($loginAdmin),'action'=>'login_admin','username'=>$username,'password'=>$password],'/admin/index.php?page=dashboard');
    foreach(['dashboard'=>'Quản trị','orders'=>'Đơn hàng','products'=>'Sản phẩm','inventory'=>'Kho hàng','payments'=>'Thanh toán','revenue'=>'Doanh thu','settings'=>'Đổi mật khẩu quản trị','support'=>'HTTP ticket']as$route=>$needle)$page('/admin/index.php?page='.$route,$manager,$needle);
    [$denied]=$request('/admin/index.php?page=support',$guest);
    if($denied!==303)throw new RuntimeException('Guest can access Admin');
    [$denied]=$request('/api.php?action=admin_summary',$customer);
    if(!in_array($denied,[401,403],true))throw new RuntimeException('Customer can access Admin API');
    echo "PASS HTTP role isolation\n";
    $shop=$page('/index.php?page=home',$customer,'data-bh-chat');
    $chatToken=$csrf($shop);
    $chatPost=['_csrf'=>$chatToken,'action'=>'bh_chat','surface'=>'shop','op'=>'ask','question'=>'Điện thoại dưới 30 triệu','context'=>'{}'];
    [$status,$answer]=$request('/api.php',$customer,$chatPost);
    $data=json_decode($answer,true);
    if($status!==200||($data['reply']['source']??'')!=='unavailable'||($data['reply']['products']??null)!==[])throw new RuntimeException('Chat without consent must not return scripted recommendations');
    $chatPost['op']='history';
    [$status,$answer]=$request('/api.php',$customer,$chatPost);
    if($status!==200||count(json_decode($answer,true)['history']??[])!==1)throw new RuntimeException('Chat history HTTP failed');
    $chatPost['surface']='admin';$chatPost['op']='ask';$chatPost['question']='Doanh thu hôm nay';
    [$status]=$request('/api.php',$customer,$chatPost);
    if($status===200)throw new RuntimeException('Customer spoofed admin chat surface');
    $adminPage=$page('/admin/index.php?page=dashboard',$manager,'data-bh-chat');
    $chatPost['_csrf']=$csrf($adminPage);
    [$status,$answer]=$request('/api.php',$manager,$chatPost);
    if($status!==200||!str_contains(json_decode($answer,true)['reply']['text']??'','Doanh thu'))throw new RuntimeException('Admin chat report HTTP failed');
    $chatPost['_csrf']='bad';
    [$status]=$request('/api.php',$manager,$chatPost);
    if($status!==403)throw new RuntimeException('Chat CSRF accepted');
    echo "PASS HTTP chat roles, history, AI unavailable and CSRF\n";
    $settings=$page('/admin/index.php?page=settings',$manager,'Tài khoản quản trị');
    $second=[];$secondLogin=$page('/admin/index.php?page=login',$second,'login_admin');
    $redirect('/admin/index.php',$second,['_csrf'=>$csrf($secondLogin),'action'=>'login_admin','username'=>$username,'password'=>$password],'/admin/index.php?page=dashboard');
    $changed='changed-'.$suffix;$new='NewHttpPassword123!';
    $post=['_csrf'=>$csrf($settings),'action'=>'change_admin_credentials','new_username'=>$changed,'current_password'=>'wrong-password','new_password'=>$new,'confirm_password'=>$new];
    $redirect('/admin/index.php',$manager,$post,'/admin/index.php?page=settings');
    if(row('SELECT username FROM tbl_admin WHERE id_admin=?',[$aid])['username']!==$username)throw new RuntimeException('Invalid current password changed admin');
    $post['current_password']=$password;
    $post['confirm_password']='mismatch';
    $redirect('/admin/index.php',$manager,$post,'/admin/index.php?page=settings');
    if(row('SELECT username FROM tbl_admin WHERE id_admin=?',[$aid])['username']!==$username)throw new RuntimeException('Mismatch changed admin');
    $post['confirm_password']=$new;
    $redirect('/admin/index.php',$manager,$post,'/admin/index.php?page=login');
    $updated=row('SELECT username,password FROM tbl_admin WHERE id_admin=?',[$aid]);
    if($updated['username']!==$changed||!password_verify($new,$updated['password']))throw new RuntimeException('Admin credential update failed');
    [$denied]=$request('/admin/index.php?page=dashboard',$second);
    if($denied!==303)throw new RuntimeException('Old authenticated admin session remained active');
    $login=$page('/admin/index.php?page=login',$manager,'login_admin');
    $redirect('/admin/index.php',$manager,['_csrf'=>$csrf($login),'action'=>'login_admin','username'=>$changed,'password'=>$new],'/admin/index.php?page=dashboard');
    $settings=$page('/admin/index.php?page=settings',$manager,'Tài khoản quản trị');
    $redirect('/admin/index.php',$manager,['_csrf'=>$csrf($settings),'action'=>'change_admin_credentials','new_username'=>'rename-'.$suffix,'current_password'=>$new,'new_password'=>'','confirm_password'=>''],'/admin/index.php?page=login');
    $updated=row('SELECT username,password FROM tbl_admin WHERE id_admin=?',[$aid]);
    if($updated['username']!=='rename-'.$suffix||!password_verify($new,$updated['password']))throw new RuntimeException('Username-only change failed');
    echo "PASS HTTP admin credentials and session invalidation\n";
}finally{
    if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}
    if($uid){run('DELETE FROM tbl_support_requests WHERE user_id=?',[$uid]);run('DELETE FROM tbl_dangky WHERE id_dangky=?',[$uid]);}
    if($aid)run('DELETE FROM tbl_admin WHERE id_admin=?',[$aid]);
    foreach(glob($tmp.'/*')?:[]as$f)unlink($f);
    rmdir($tmp);
}
