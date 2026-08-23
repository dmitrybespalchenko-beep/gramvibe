<?php
ini_set('display_errors',1); error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');

$DB = ['host'=>'localhost','db'=>'f1300623_gramvibe','user'=>'f1300623_gramvibe','pass'=>'AquaReal15'];
$report = [];
function check($group,$name,$ok,$fix='',$warn=false){ global $report; $report[]= ['g'=>$group,'n'=>$name,'ok'=>$ok,'fix'=>$fix,'w'=>$warn]; }

// ========== 1. ОКРУЖЕНИЕ ==========
check('Окружение','PHP >= 8.0 (нужен для match())', version_compare(PHP_VERSION,'8.0.0','>='), 'FIX-101: PHP ниже 8.0 — нужен config.php с switch() вместо match()');
foreach(['pdo_mysql','gd','curl','openssl','json'] as $ext) check('Окружение',"Расширение $ext", extension_loaded($ext), "FIX-102: включи расширение $ext в панели хостинга");

// ========== 2. ФАЙЛЫ ==========
$files = ['config.php','api.php','app.php','index.php','auth.php','privacy.php','script.js','style.css','sw.js','manifest.json','icon-192.png','logout.php'];
foreach($files as $f) check('Файлы', $f, file_exists(__DIR__.'/'.$f), "FIX-201: файл $f отсутствует — запроси у меня");

$dirs = ['uploads','uploads/posts','uploads/media','cache'];
foreach($dirs as $d){ if(!is_dir(__DIR__.'/'.$d)) @mkdir(__DIR__.'/'.$d,0755,true); check('Файлы',"Папка $d (запись)", is_writable(__DIR__.'/'.$d), "FIX-202: chmod 755/777 на папку $d"); }

// ========== 3. ПРОВЕРКА КОДА (текст) ==========
$cfg = @file_get_contents(__DIR__.'/config.php') ?: '';
check('Код','config.php: функция getAiOpponents', strpos($cfg,'getAiOpponents')!==false, 'FIX-301: обнови config.php (нет AI-функций)');
check('Код','config.php: finishRace с rewardMult', strpos($cfg,'rewardMult')!==false, 'FIX-302: обнови config.php (finishRace без множителя)');
if(version_compare(PHP_VERSION,'8.0.0','<')) check('Код','config.php: нет match() (PHP7)', strpos($cfg,'match(')===false, 'FIX-303: PHP7 не понимает match() — нужен config.php на switch()');

$api = @file_get_contents(__DIR__.'/api.php') ?: '';
check('Код','api.php: подключает config', strpos($api,"require_once 'config.php'")!==false, 'FIX-304: в api.php нет require config.php');
check('Код','api.php: action get_ai_opponents', strpos($api,'get_ai_opponents')!==false, 'FIX-305: обнови api.php (нет AI)');
check('Код','api.php: start_race принимает ai_id', strpos($api,'ai_id')!==false, 'FIX-306: обнови api.php (гонка без AI)');

$app = @file_get_contents(__DIR__.'/app.php') ?: '';
check('Код','app.php: подключает config', strpos($app,"require_once 'config.php'")!==false, 'FIX-307: в app.php нет require config.php — ошибка 500!');
check('Код','app.php: экран гаража', strpos($app,'screen-garage')!==false, 'FIX-308: обнови app.php');
check('Код','app.php: экран гонки', strpos($app,'screen-race')!==false, 'FIX-309: обнови app.php');
check('Код','app.php: блок AI (#ai-list)', strpos($app,'ai-list')!==false, 'FIX-310: в app.php нет контейнера #ai-list');
check('Код','app.php: модалка выбора машины', strpos($app,'modal-choose-car')!==false, 'FIX-311: обнови app.php');

$js = @file_get_contents(__DIR__.'/script.js') ?: '';
check('Код','script.js: модалка только для новых (chosen)', strpos($js,'r.car.chosen')!==false, 'FIX-312: script.js показывает выбор машины всем — обнови условие');
check('Код','script.js: loadAiOpponents', strpos($js,'loadAiOpponents')!==false, 'FIX-313: обнови script.js (нет AI)');

$css = @file_get_contents(__DIR__.'/style.css') ?: '';
check('Код','style.css: стили .ai-card', strpos($css,'.ai-card')!==false, 'FIX-314: НЕТ стилей AI-карточек — запроси блок стилей AI');
check('Код','style.css: кнопка нитро', strpos($css,'.race-nitro-btn')!==false, 'FIX-315: нет стилей гонки — обнови style.css');
check('Код','style.css: рулетка кейса', strpos($css,'.case-spinner')!==false, 'FIX-316: нет стилей кейсов — обнови style.css');

$auth = @file_get_contents(__DIR__.'/auth.php') ?: '';
check('Код','auth.php: галочка политики', strpos($auth,'agree_privacy')!==false, 'FIX-317: обнови auth.php');

// ========== 4. БАЗА ДАННЫХ ==========
try{
    $pdo = new PDO("mysql:host={$DB['host']};dbname={$DB['db']};charset=utf8mb4",$DB['user'],$DB['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    check('База','Подключение к БД', true);

    $tables = ['users','posts','comments','messages','notifications','stickers','sticker_packs','user_sticker_packs','daily_logins','achievements','user_achievements','push_subscriptions','cars','car_inventory','races','seasons','season_scores','cases','case_opens','ai_opponents'];
    $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach($tables as $t) check('База',"Таблица $t", in_array($t,$have), "FIX-401: создай таблицу $t (запроси SQL)");

    $cols = $pdo->query("SHOW COLUMNS FROM cars")->fetchAll(PDO::FETCH_COLUMN);
    foreach(['car_type','level','fuel','condition_pct','exp','power_bonus','wins','win_streak','chosen'] as $c) check('База',"cars: колонка $c", in_array($c,$cols), "FIX-402: ALTER TABLE cars ADD $c (запроси SQL)");

    $ucols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    foreach(['gv_coins','energy','last_energy_ts','last_seen'] as $c) check('База',"users: колонка $c", in_array($c,$ucols), "FIX-403: ALTER TABLE users ADD $c (запроси SQL)");

    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM ai_opponents")->fetchColumn();
    check('База','ai_opponents: 9 соперников', $cnt>=9, 'FIX-404: вставь AI-соперников (SQL)');
    $emo = $pdo->query("SELECT emoji FROM ai_opponents LIMIT 1")->fetchColumn();
    check('База','ai_opponents: эмодзи не битые', $emo && strpos($emo,'?')===false, 'FIX-405: эмодзи побиты кодировкой — выполни ALTER + re-INSERT');

    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM cases")->fetchColumn();
    check('База','cases: 3 кейса', $cnt>=3, 'FIX-406: вставь кейсы (SQL)');

    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM seasons WHERE status='active'")->fetchColumn();
    check('База','seasons: активный сезон', $cnt>=1, 'FIX-407: создай сезон (SQL)');

    // Кодировки таблиц с эмодзи
    foreach(['ai_opponents','cases','cars'] as $t){
        $cs = $pdo->query("SELECT CCSA.character_set_name FROM information_schema.TABLES T JOIN information_schema.COLLATION_CHARACTER_SET_APPLICABILITY CCSA ON T.table_collation=CCSA.collation_name WHERE T.table_schema=DATABASE() AND T.table_name='$t'")->fetchColumn();
        check('База',"Кодировка $t = utf8mb4", $cs==='utf8mb4', "FIX-408: ALTER TABLE $t CONVERT TO CHARACTER SET utf8mb4");
    }
}catch(Exception $e){
    check('База','Подключение к БД', false, 'FIX-400: БД недоступна: '.$e->getMessage());
}

// ========== 5. HTTP-ПРОВЕРКИ ==========
function httpCode($url){ $ch=curl_init($url); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>0,CURLOPT_NOBODY=>0]); $body=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); return [$code,$body]; }
$scheme = (!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
$host = $_SERVER['HTTP_HOST'] ?: 'gramvibe.ru';

list($c,$b)=httpCode("$scheme://$host/index.php"); check('HTTP','index.php отдаёт 200', $c==200, "FIX-501: index.php код $c");
list($c,$b)=httpCode("$scheme://$host/auth.php"); check('HTTP','auth.php отдаёт 200', $c==200, "FIX-502: auth.php код $c — ошибка 500 = синтаксис/require");
list($c,$b)=httpCode("$scheme://$host/privacy.php"); check('HTTP','privacy.php отдаёт 200', $c==200, "FIX-503: privacy.php код $c");
list($c,$b)=httpCode("$scheme://$host/api.php"); check('HTTP','api.php работает (JSON)', $c==200 && strpos($b,'авторизация')!==false, "FIX-504: api.php код $c — смотри текст ошибки");
list($c,$b)=httpCode("$scheme://$host/app.php"); check('HTTP','app.php редиректит без сессии', in_array($c,[200,302]), "FIX-505: app.php код $c");
list($c,$b)=httpCode("$scheme://$host/sw.js"); check('HTTP','sw.js доступен', $c==200, 'FIX-506: загрузи sw.js');
list($c,$b)=httpCode("$scheme://$host/manifest.json"); check('HTTP','manifest.json валидный', $c==200 && json_decode($b)!==null, 'FIX-507: почини manifest.json');
list($c,$b)=httpCode("$scheme://$host/style.css"); check('HTTP','style.css доступен', $c==200, 'FIX-508: style.css');
list($c,$b)=httpCode("$scheme://$host/script.js"); check('HTTP','script.js доступен', $c==200, 'FIX-509: script.js');

// ========== ОТЧЁТ ==========
$groups=[]; foreach($report as $r) $groups[$r['g']][]=$r;
$fail = array_filter($report, function($r){return !$r['ok'];});
?>
<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Тестер GramVibe</title>
<style>body{font-family:Inter,system-ui,sans-serif;background:#0b0c14;color:#eee;margin:0;padding:20px}.ok{color:#4ade80}.bad{color:#f87171}.warn{color:#fbbf24}h2{margin-top:30px;border-bottom:1px solid #333;padding-bottom:6px}.row{padding:6px 0;font-size:.9rem}.fix{color:#fbbf24;font-size:.8rem;margin-left:24px}pre{background:#111;border:1px solid #333;padding:14px;border-radius:10px;white-space:pre-wrap;font-size:.8rem}.sum{font-size:1.2rem;font-weight:700;margin:10px 0}</style></head><body>
<h1>🧪 Тестер GramVibe</h1>
<div class="sum"><?= count($report)-count($fail) ?> / <?= count($report) ?> проверок пройдено · ❌ <?= count($fail) ?> ошибок</div>
<?php foreach($groups as $g=>$rows){ echo "<h2>$g</h2>"; foreach($rows as $r){ echo '<div class="row">'.($r['ok']?'<span class="ok">✅</span>':'<span class="bad">❌</span>').' '.$r['n'].'</div>'; if(!$r['ok']&&$r['fix']) echo '<div class="fix">→ '.$r['fix'].'</div>'; } } ?>
<h2>📋 Отчёт для копирования</h2>
<pre id="rep"><?php foreach($fail as $r) echo $r['fix']." — ".$r['n']."\n"; if(!count($fail)) echo "ВСЁ ОК"; ?></pre>
<button onclick="navigator.clipboard.writeText(document.getElementById('rep').textContent)">📋 Скопировать ошибки</button>
<p style="color:#888;margin-top:30px">⚠️ Удали tester.php после использования!</p>
</body></html>