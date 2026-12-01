<?php
declare(strict_types=1);
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/support_service.php';
$users=[];$admin=0;
function support_assert(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);echo "PASS $m\n";}
function support_refuse(callable $f,string $m):void{try{$f();}catch(DomainException $e){echo "PASS refused $m\n";return;}throw new RuntimeException("Unexpected permission: $m");}
try{
    $suffix=bin2hex(random_bytes(6));
    foreach(['a','b']as$n){run('INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai) VALUES(?,?,?,?,?)',['CI support',"$n-$suffix@example.invalid",'',password_hash('TestPassword123!',PASSWORD_DEFAULT),'0900000000']);$users[]=(int)db()->lastInsertId();}
    run('INSERT INTO tbl_admin(username,password,admin_status) VALUES(?,?,1)',["support-$suffix",password_hash('TestPassword123!',PASSWORD_DEFAULT)]);$admin=(int)db()->lastInsertId();
    $id=support_create($users[0],'Support test','Testing isolated support requests.');
    support_assert(count(support_for_user($users[0]))===1,'owner can see support ticket');
    support_assert(count(support_for_user($users[1]))===0,'other customer cannot see ticket');
    support_refuse(fn()=>support_reply(0,$id,'Unauthorized reply'),'non-admin reply');
    support_reply($admin,$id,'Test answer');
    support_assert(support_for_user($users[0])[0]['reply']==='Test answer','owner sees admin response');
    support_refuse(fn()=>support_reply($admin,$id,'Second response'),'duplicate reply');
    for($i=0;$i<4;$i++)support_create($users[0],'Support test','Testing daily limit.');
    support_refuse(fn()=>support_create($users[0],'Support test','Testing daily limit.'),'daily ticket limit');
    for($i=0;$i<10;$i++)chat_reserve_quota($users[0]);
    support_refuse(fn()=>chat_reserve_quota($users[0]),'daily AI quota');
}finally{
    foreach($users as$id){run('DELETE FROM tbl_support_requests WHERE user_id=?',[$id]);run('DELETE FROM tbl_chat_usage WHERE user_id=?',[$id]);run('DELETE FROM tbl_dangky WHERE id_dangky=?',[$id]);}
    run('DELETE FROM tbl_chat_usage WHERE user_id=0');
    if($admin)run('DELETE FROM tbl_admin WHERE id_admin=?',[$admin]);
}
