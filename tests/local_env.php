<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/local_env.php';
function env_ok(bool $ok,string $name): void {
    if (!$ok) throw new RuntimeException('FAIL '.$name);
    echo "PASS ".$name.PHP_EOL;
}
function env_reject(string $input,string $name): void {
    try { bh_local_env_parse($input); } catch (RuntimeException $e) { env_ok(true,$name); return; }
    env_ok(false,$name);
}
$v=bh_local_env_parse("\xEF\xBB\xBF# local\r\nDB_HOST=127.0.0.1\r\nDB_PASS=\r\nCHAT_AI_ENABLED=1\r\nCHAT_API_URL=https://example.invalid/ai/v1/chat/completions # endpoint\r\nCHAT_API_KEY='test#value=abc'\r\nCHAT_MODEL=@cf/meta/model\r\nSMTP_FROM_NAME=\"BanHang Tech Store\"\r\n");
env_ok($v['DB_PASS']===''&&$v['DB_HOST']==='127.0.0.1','BOM CRLF and empty database password');
env_ok($v['CHAT_API_URL']==='https://example.invalid/ai/v1/chat/completions'&&$v['CHAT_API_KEY']==='test#value=abc','endpoint inline comment and quoted token');
env_ok($v['SMTP_FROM_NAME']==='BanHang Tech Store','double quoted spaces');
env_ok(bh_local_env_parse('CHAT_API_KEY="a\"b\\\\c"')['CHAT_API_KEY']==='a"b\\c','escaped double quote and backslash');
env_ok(bh_local_env_parse('ADMIN_PASSWORD=fixture-only')['ADMIN_PASSWORD']==='fixture-only','admin environment allowlisted');
env_ok(bh_local_env_parse('CHAT_API_KEY=$SECRET#literal')['CHAT_API_KEY']==='$SECRET#literal','no variable expansion');
env_ok(bh_local_env_parse("BANHANG_TEST_MODE=1\nBANHANG_BOOTSTRAP=1\nPATH=/bad\nCHAT_AI_ENABLED=1")===['CHAT_AI_ENABLED'=>'1'],'unknown keys cannot enable dangerous flags');
env_reject("DB_NAME=first\nDB_NAME=second",'duplicate keys rejected');
env_reject('CHAT_API_KEY="unterminated','invalid quote rejected');
env_reject("CHAT_API_KEY=bad\0value",'NUL rejected');
env_reject(str_repeat('x',32769),'oversized input rejected');

$tmp=tempnam(sys_get_temp_dir(),'bh-env-');
if ($tmp===false) throw new RuntimeException('Cannot create test fixture');
$keys=['DB_HOST','DB_PASS','CHAT_AI_ENABLED','CHAT_API_KEY','CHAT_MODEL'];
$before=[];foreach($keys as $key)$before[$key]=getenv($key);
try {
    putenv('DB_HOST=server-db');
    putenv('DB_PASS=');
    putenv('CHAT_API_KEY');putenv('CHAT_AI_ENABLED');putenv('CHAT_MODEL');
    file_put_contents($tmp,"DB_HOST=local-db\nDB_PASS=local-secret\nCHAT_AI_ENABLED=1\nCHAT_API_KEY=fixture-only\nCHAT_MODEL=@cf/meta/model\n");
    bh_load_local_env($tmp);
    env_ok(getenv('DB_HOST')==='server-db'&&getenv('DB_PASS')==='','real environment wins even if empty');
    env_ok(getenv('CHAT_AI_ENABLED')==='1'&&getenv('CHAT_API_KEY')==='fixture-only'&&getenv('CHAT_MODEL')==='@cf/meta/model','chat configuration available through getenv');
    putenv('CHAT_API_KEY');file_put_contents($tmp,"CHAT_API_KEY=never-apply\ninvalid line\n");
    try { bh_load_local_env($tmp);env_ok(false,'malformed file rejected'); }
    catch (RuntimeException $e) { env_ok(getenv('CHAT_API_KEY')===false,'malformed file does not partially apply values'); }
    bh_load_local_env($tmp.'.absent');
    env_ok(true,'missing dotenv is harmless');
} finally {
    foreach($before as $key=>$value)putenv($value===false?$key:$key.'='.$value);
    unlink($tmp);
}
