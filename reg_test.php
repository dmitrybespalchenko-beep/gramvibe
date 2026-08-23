<?php
ini_set('display_errors',1); error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');
$out = [];
function line($ok,$msg,$detail=''){ global $out; $out[]=['ok'=>$ok,'msg'=>$msg,'d'=>$detail]; }

$DB=['host'=>'localhost','db'=>'f1300623_gramvibe','user'=>'f1300623_gramvibe','pass'=>'AquaReal15'];

// ========== 1. PHP ==========
line(version_compare(PHP_VERSION,'8.0.0','>='),'PHP '.PHP_VERSION, version_compare(PHP_VERSION,'8.0.0','<')?'ФИКС: нужен PHP 8.0+ ИЛИ config.php на switch() вместо match()':'');

// ========== 2. КОД auth.php ==========
$auth=@file_get_contents(__DIR__.'/auth.php')?:'';
line(strpos($auth,'config.php')!==false,'auth.php подключает config.php','ФИКС: добавь require_once config.php в auth.php');
line(strpos($auth,'password_hash')!==false,'auth.php хэширует пароль (bcrypt)');
line(strpos($auth,'agree_privacy')!==false,'auth.php проверяет галочку политики');
line(strpos($auth,'header(\'Location: app.php\')')!==false,'auth.php редиректит в app.php после успеха');

// ========== 3. config.php ==========
$cfg=@file_get_contents(__DIR__.'/config.php')?:'';
line(strpos($cfg,'grantDefaultPacks')!==false,'config.php: функция grantDefaultPacks есть');
if(version_compare(PHP_VERSION,'8.0.0','<')) line(strpos($cfg,'match(')===false,'config.php без match() (для PHP7)','ФИКС: пришли config.php на switch()');

// ========== 4. БАЗА ==========
$pdo=null;
try{
    $pdo=new PDO("mysql:host={$DB['host']};dbname={$DB['db']};charset=utf8mb4",$DB['user'],$DB['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    line(true,'Подключение к БД');
    $ucols=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    foreach(['username','full_name','password','energy','gv_coins','last_energy_ts'] as $c) line(in_array($c,$ucols),"users: колонка $c","ФИКС: ALTER TABLE users ADD $c");
    $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach(['cars','car_inventory','sticker_packs','user_sticker_packs','daily_logins','achievements'] as $t) line(in_array($t,$tables),"Таблица $t","ФИКС: создай таблицу $t");
    if(in_array('cars',$tables)){ $ccols=$pdo->query("SHOW COLUMNS FROM cars")->fetchAll(PDO::FETCH_COLUMN); foreach(['car_type','level','fuel','condition_pct','exp','chosen'] as $c) line(in_array($c,$ccols),"cars: колонка $c","ФИКС: ALTER TABLE cars ADD $c"); }
}catch(Exception $e){ line(false,'Подключение к БД',$e->getMessage()); }

// ========== 5. СИМУЛЯЦИЯ РЕГИСТРАЦИИ В БД ==========
$testUser='tester_'.rand(10000,99999);
if($pdo){
    try{
        $pdo->beginTransaction();
        $hash=password_hash('test1234',PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (username,full_name,password,energy,gv_coins,last_energy_ts) VALUES (?,?,?,100,50,NOW())")->execute([$testUser,'Тест Тестер',$hash]);
        $nid=$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO cars (user_id,car_type,name,level,fuel,condition_pct,exp) VALUES (?,'sedan','Мой Седан',1,100,100,0)")->execute([$nid]);
        $pdo->prepare("INSERT INTO car_inventory (user_id,car_type,rarity,level,is_active) VALUES (?,'sedan','common',1,1)")->execute([$nid]);
        $pdo->prepare("INSERT IGNORE INTO user_sticker_packs (user_id,pack_id) SELECT ?, id FROM sticker_packs WHERE is_default=1")->execute([$nid]);
        $pdo->commit();
        line(true,'✅ Симуляция INSERT-ов регистрации прошла (users+cars+inventory+паки)');
        // чистим
        $pdo->prepare("DELETE FROM user_sticker_packs WHERE user_id=?")->execute([$nid]);
        $pdo->prepare("DELETE FROM car_inventory WHERE user_id=?")->execute([$nid]);
        $pdo->prepare("DELETE FROM cars WHERE user_id=?")->execute([$nid]);
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$nid]);
    }catch(Exception $e){
        $pdo->rollBack();
        line(false,'❌ Симуляция регистрации УПАЛА','ТОЧНАЯ ОШИБКА: '.$e->getMessage());
    }
}

// ========== 6. HTTP END-TO-END (реальная регистрация через сайт) ==========
$scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
$host=$_SERVER['HTTP_HOST']?:'gramvibe.ru';
$jar=tempnam(sys_get_temp_dir(),'gvjar');
$tu='tester_'.rand(10000,99999);

$ch=curl_init("$scheme://$host/auth.php");
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>0,CURLOPT_FOLLOWLOCATION=>1,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>http_build_query(['action'=>'register','username'=>$tu,'full_name'=>'HTTP Тест','password'=>'test1234','agree_privacy'=>'1'])]);
$body=curl_exec($ch);
$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);
$eff=curl_getinfo($ch,CURLINFO_EFFECTIVE_URL);
curl_close($ch);
line($code==200,"HTTP POST auth.php (код $code)",$code!=200?'ФИКС: auth.php падает — включи display_errors и смотри текст':'');
if($code==200&&strpos($body,'Fatal error')!==false) line(false,'В ответе auth.php Fatal error','ТЕКСТ: '.substr(strip_tags($body),0,400));

// теперь заходим в app.php с сессией
$ch=curl_init("$scheme://$host/app.php");
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>0,CURLOPT_FOLLOWLOCATION=>1,CURLOPT_COOKIEFILE=>$jar]);
$appBody=curl_exec($ch);
$appCode=curl_getinfo($ch,CURLINFO_HTTP_CODE);
$appEff=curl_getinfo($ch,CURLINFO_EFFECTIVE_URL);
curl_close($ch);

$loggedOk = ($appCode==200 && strpos($appEff,'auth.php')===false && strpos($appBody,'screen-feed')!==false);
line($loggedOk,'Сессия создана: app.php открылся после регистрации', !$loggedOk ? 'ФИКС: после регистрации не пускает в app.php (код '.$appCode.', url '.$appEff.') ТЕКСТ: '.substr(strip_tags($appBody),0,400) : '');

// чистим тестового юзера
if($pdo){
    $st=$pdo->prepare("SELECT id FROM users WHERE username=?"); $st->execute([$tu]); $r=$st->fetch();
    if($r){ $pdo->prepare("DELETE FROM user_sticker_packs WHERE user_id=?")->execute([$r['id']]); $pdo->prepare("DELETE FROM car_inventory WHERE user_id=?")->execute([$r['id']]); $pdo->prepare("DELETE FROM cars WHERE user_id=?")->execute([$r['id']]); $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$r['id']]); line(true,'Тестовый пользователь удалён (чистота)'); }
}
@unlink($jar);

// ========== ОТЧЁТ ==========
$fail=array_filter($out,function($r){return !$r['ok'];});
?>
<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Тестер регистрации</title>
<style>body{font-family:Inter,system-ui,sans-serif;background:#0b0c14;color:#eee;margin:0;padding:20px}.ok{color:#4ade80}.bad{color:#f87171}h1{font-size:1.4rem}.row{padding:5px 0;font-size:.9rem}.d{color:#fbbf24;font-size:.8rem;margin-left:24px;white-space:pre-wrap}pre{background:#111;border:1px solid #333;padding:14px;border-radius:10px;white-space:pre-wrap;font-size:.8rem}.sum{font-size:1.1rem;font-weight:700}</style></head><body>
<h1>🧪 Тестер регистрации GramVibe</h1>
<div class="sum"><?= count($out)-count($fail) ?> / <?= count($out) ?> · ❌ <?= count($fail) ?></div>
<?php foreach($out as $r){ echo '<div class="row">'.($r['ok']?'<span class="ok">✅</span>':'<span class="bad">❌</span>').' '.htmlspecialchars($r['msg']).'</div>'; if(!$r['ok']&&$r['d']) echo '<div class="d">'.htmlspecialchars($r['d']).'</div>'; } ?>
<h2>📋 Отчёт для копирования</h2>
<pre id="rep"><?php foreach($fail as $r) echo htmlspecialchars($r['msg'].' | '.$r['d'])."\n"; if(!count($fail)) echo "РЕГИСТРАЦИЯ ИСПРАВНА"; ?></pre>
<button onclick="navigator.clipboard.writeText(document.getElementById('rep').textContent)">📋 Скопировать</button>
<p style="color:#888">⚠️ Удали reg_tester.php после теста!</p>
</body></html>