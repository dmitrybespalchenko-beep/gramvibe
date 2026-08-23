<?php
ini_set('display_errors',1); error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');
try {
    $pdo = new PDO("mysql:host=localhost;dbname=f1300623_gramvibe;charset=utf8mb4",'f1300623_gramvibe','AquaReal15',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

    // 1. Колонки в utf8mb4
    $pdo->exec("ALTER TABLE ai_opponents CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE cases CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 2. Перезаписываем AI-соперников
    $pdo->exec("DELETE FROM ai_opponents");
    $rows = [
        ['Черепаха Тони','🐢','easy',0.7,0.8,'Медленный, но упорный. Идеален для новичков.',1,'#22c55e'],
        ['Таксист Боб','🚕','easy',0.8,0.9,'Знает все короткие пути.',1,'#22c55e'],
        ['Гонщик Макс','🏎️','medium',1.0,1.0,'Стандартный соперник. Честная гонка.',2,'#f59e0b'],
        ['Дрифтер Кей','🚗','medium',1.1,1.1,'Мастер заносов.',3,'#f59e0b'],
        ['Профи Алекс','🏁','hard',1.3,1.5,'Быстрый и точный. Ошибок не прощает.',5,'#f97316'],
        ['Тень Нина','🌑','hard',1.4,1.6,'Появляется из ниоткуда.',6,'#f97316'],
        ['Легенда Виктор','👑','legend',1.6,2.0,'Непобеждённый чемпион 10 сезонов.',8,'#a855f7'],
        ['Фантом','👻','legend',1.7,2.2,'Никто не видел его лицо.',9,'#a855f7'],
        ['БОСС: Кибер-Зверь','👾','boss',2.0,3.0,'Машина из будущего. Победишь — станешь легендой.',12,'#ef4444'],
    ];
    $st = $pdo->prepare("INSERT INTO ai_opponents (name,emoji,difficulty,power_mult,reward_mult,description,min_player_level,color) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($rows as $r) $st->execute($r);

    // 3. Иконки кейсов
    $pdo->exec("UPDATE cases SET icon='📦' WHERE id=1");
    $pdo->exec("UPDATE cases SET icon='🎁' WHERE id=2");
    $pdo->exec("UPDATE cases SET icon='💎' WHERE id=3");

    // 4. ПРОВЕРКА
    echo "<h2>✅ Готово! Вот что теперь в базе:</h2><table border='1' cellpadding='8' style='border-collapse:collapse'>";
    foreach ($pdo->query("SELECT name, emoji, difficulty FROM ai_opponents") as $row) {
        echo "<tr><td style='font-size:24px'>{$row['emoji']}</td><td>{$row['name']}</td><td>{$row['difficulty']}</td></tr>";
    }
    echo "</table><p><b>Если в таблице видны нормальные эмодзи (🐢 ️ 👾) — всё исправлено. Удали fix_emoji.php и запусти tester.php.</b></p>";
    echo "<p>Если вместо эмодзи знаки вопроса — напиши мне.</p>";
} catch (Exception $e) {
    echo "<h2>❌ Ошибка:</h2><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}