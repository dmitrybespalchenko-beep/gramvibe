<?php
// ============================================================
// GramVibe Debug Script — полная диагностика
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/html; charset=utf-8');

echo "<h1>🔍 GramVibe Debug Report</h1>";
echo "<pre style='background:#0d1117; color:#3fb950; padding:20px; border-radius:10px; font-family:monospace; font-size:13px; line-height:1.6;'>";

$errors = [];
$warnings = [];

// ========== [1] CONFIG ==========
echo "[1] Подключение к БД...\n";
try {
    require_once 'config.php';
    echo "    ✅ config.php подключён, PDO работает\n";
} catch (Exception $e) {
    echo "    ❌ " . $e->getMessage() . "\n";
    die("</pre>");
}

// ========== [2] СЕССИЯ ==========
echo "\n[2] Сессия...\n";
$uid = null;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    echo "    ✅ Авторизован, user_id = $uid\n";
} else {
    echo "    ⚠️  НЕ авторизован! Открой debug.php после входа на сайт.\n";
    $warnings[] = "Нет сессии — тесты пользователя пропущены";
}

// ========== [3] ТАБЛИЦЫ ==========
echo "\n[3] Таблицы БД...\n";
$tables = ['users', 'minions', 'posts', 'messages', 'battles', 'sticker_packs', 'stickers', 'user_sticker_packs'];
foreach ($tables as $t) {
    try {
        $c = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "    ✅ $t ($c строк)\n";
    } catch (PDOException $e) {
        echo "    ❌ $t — ОТСУТСТВУЕТ\n";
        $errors[] = "Таблица `$t` не создана";
    }
}

// ========== [4] КОЛОНКИ ==========
echo "\n[4] Колонки users...\n";
foreach (['energy', 'gv_coins', 'last_energy_ts', 'vibe_points', 'avatar'] as $col) {
    try {
        $pdo->query("SELECT `$col` FROM users LIMIT 1");
        echo "    ✅ $col\n";
    } catch (PDOException $e) {
        echo "    ❌ $col — НЕТ\n";
        $errors[] = "Колонка users.$col отсутствует";
    }
}
echo "\n[4.1] Колонки messages...\n";
foreach (['media_type', 'media_url', 'sticker_id'] as $col) {
    try {
        $pdo->query("SELECT `$col` FROM messages LIMIT 1");
        echo "    ✅ $col\n";
    } catch (PDOException $e) {
        echo "    ❌ $col — НЕТ\n";
        $errors[] = "Колонка messages.$col отсутствует";
    }
}
echo "\n[4.2] Колонки battles...\n";
foreach (['user_id', 'opponent_id', 'winner_id', 'energy_gained', 'coins_gained'] as $col) {
    try {
        $pdo->query("SELECT `$col` FROM battles LIMIT 1");
        echo "    ✅ $col\n";
    } catch (PDOException $e) {
        echo "    ❌ $col — НЕТ\n";
        $errors[] = "Колонка battles.$col отсутствует";
    }
}

// ========== [5] ФУНКЦИИ ==========
echo "\n[5] Функции config.php...\n";
foreach (['addVibe', 'addEnergy', 'addCoins', 'syncEnergy', 'getUser', 'getMinion', 'getMinionPower', 'grantDefaultPacks', 'getAvatarUrl'] as $fn) {
    if (function_exists($fn)) {
        echo "    ✅ $fn()\n";
    } else {
        echo "    ❌ $fn() — НЕТ (старый config.php!)\n";
        $errors[] = "Функция $fn() не найдена — обнови config.php";
    }
}

// ========== [6] БОТ АРЕНЫ ==========
echo "\n[6] Бот арены...\n";
try {
    $bot = $pdo->query("SELECT id, full_name FROM users WHERE username = 'arena_bot'")->fetch();
    if ($bot) {
        echo "    ✅ arena_bot: ID={$bot['id']} ({$bot['full_name']})\n";
        $bm = $pdo->query("SELECT level, happiness, fullness FROM minions WHERE user_id = {$bot['id']}")->fetch();
        if ($bm) {
            echo "    ✅ Миньон бота: Lvl {$bm['level']}, ❤️{$bm['happiness']}%, 🍖{$bm['fullness']}%\n";
        } else {
            echo "    ❌ У бота нет миньона!\n";
            $errors[] = "У arena_bot нет миньона";
        }
    } else {
        echo "    ❌ arena_bot не найден!\n";
        $errors[] = "Пользователь arena_bot не создан";
    }
} catch (PDOException $e) {
    echo "    ❌ " . $e->getMessage() . "\n";
    $errors[] = "Бот: " . $e->getMessage();
}

// ========== [7] ТЕКУЩИЙ ПОЛЬЗОВАТЕЛЬ ==========
if ($uid) {
    echo "\n[7] Твой аккаунт...\n";
    $u = $pdo->query("SELECT * FROM users WHERE id = $uid")->fetch();
    if ($u) {
        echo "    ✅ {$u['full_name']} (@{$u['username']})\n";
        echo "    ⚡ Энергия: {$u['energy']} | 🪙 GV-Coin: {$u['gv_coins']} | ✨ Vibe: {$u['vibe_points']}\n";
        if ($u['energy'] < 10) {
            echo "    ⚠️  Энергии меньше 10 — бой не начнётся!\n";
            $warnings[] = "Мало энергии ({$u['energy']})";
        }
        $m = $pdo->query("SELECT * FROM minions WHERE user_id = $uid")->fetch();
        if ($m) {
            $power = getMinionPower($m);
            echo "    ✅ Миньон: Lvl {$m['level']}, ❤️{$m['happiness']}%, 🍖{$m['fullness']}% → сила ≈ $power\n";
        } else {
            echo "    ❌ У тебя нет миньона!\n";
            $errors[] = "У пользователя нет миньона";
        }
    } else {
        echo "    ❌ Пользователь не найден в БД!\n";
        $errors[] = "user_id=$uid не существует";
    }

    // ========== [8] СИМУЛЯЦИЯ ПОИСКА СОПЕРНИКА ==========
    echo "\n[8] Симуляция поиска соперника (как в api.php)...\n";
    try {
        $opp = $pdo->query("
            SELECT m.*, u.id AS user_id, u.username, u.full_name
            FROM minions m JOIN users u ON m.user_id = u.id
            WHERE m.user_id != $uid AND u.username != 'arena_bot'
            ORDER BY RAND() LIMIT 1
        ")->fetch();
        if ($opp) {
            echo "    ✅ Найден игрок-соперник: {$opp['full_name']} (Lvl {$opp['level']})\n";
        } else {
            echo "    ℹ️  Игроков-соперников нет, ищем бота...\n";
            $opp = $pdo->query("
                SELECT m.*, u.id AS user_id, u.username, u.full_name
                FROM minions m JOIN users u ON m.user_id = u.id
                WHERE u.username = 'arena_bot' LIMIT 1
            ")->fetch();
            if ($opp) {
                echo "    ✅ Найден бот: {$opp['full_name']} (Lvl {$opp['level']})\n";
            } else {
                echo "    ❌ СОПЕРНИК НЕ НАЙДЕН ВООБЩЕ — бой невозможен!\n";
                $errors[] = "Нет ни одного доступного соперника";
            }
        }
    } catch (PDOException $e) {
        echo "    ❌ " . $e->getMessage() . "\n";
        $errors[] = "Поиск соперника: " . $e->getMessage();
    }
}

// ========== [9] ФАЙЛЫ НА СЕРВЕРЕ ==========
echo "\n[9] Файлы проекта...\n";
foreach (['index.php', 'landing.php', 'app.php', 'auth.php', 'api.php', 'logout.php', 'script.js', 'style.css'] as $f) {
    echo (file_exists($f) ? "    ✅ $f\n" : "    ❌ $f — НЕТ\n");
    if (!file_exists($f)) $errors[] = "Файл $f отсутствует";
}

echo "\n[9.1] Проверка версий файлов (по содержимому)...\n";
$js = @file_get_contents('script.js');
if ($js === false) {
    echo "    ❌ Не удалось прочитать script.js\n";
    $errors[] = "script.js не читается";
} else {
    foreach (['btn-start-battle' => 'обработчик боя', 'loadArena' => 'экран арены', 'sendSticker' => 'стикеры', 'startRecording' => 'запись медиа'] as $marker => $desc) {
        if (strpos($js, $marker) !== false) {
            echo "    ✅ script.js: $desc — ЕСТЬ\n";
        } else {
            echo "    ❌ script.js: $desc — НЕТ (файл СТАРЫЙ!)\n";
            $errors[] = "script.js устарел (нет: $marker)";
        }
    }
}

$app = @file_get_contents('app.php');
if ($app !== false) {
    foreach (['btn-start-battle' => 'кнопка боя', 'screen-arena' => 'экран арены', 'sticker-panel' => 'панель стикеров', 'energy-badge' => 'бейдж энергии'] as $marker => $desc) {
        if (strpos($app, $marker) !== false) {
            echo "    ✅ app.php: $desc — ЕСТЬ\n";
        } else {
            echo "    ❌ app.php: $desc — НЕТ (файл СТАРЫЙ!)\n";
            $errors[] = "app.php устарел (нет: $marker)";
        }
    }
}

$api = @file_get_contents('api.php');
if ($api !== false) {
    foreach (['start_battle' => 'API боя', 'send_sticker' => 'API стикеров', 'buy_pack' => 'API магазина'] as $marker => $desc) {
        if (strpos($api, $marker) !== false) {
            echo "    ✅ api.php: $desc — ЕСТЬ\n";
        } else {
            echo "    ❌ api.php: $desc — НЕТ (файл СТАРЫЙ!)\n";
            $errors[] = "api.php устарел (нет: $marker)";
        }
    }
}

// ========== [10] ПАПКИ ==========
echo "\n[10] Папки uploads...\n";
foreach (['uploads', 'uploads/media'] as $dir) {
    if (is_dir($dir)) {
        echo "    ✅ $dir/ (права: " . substr(sprintf('%o', fileperms($dir)), -3) . ")\n";
    } else {
        echo "    ⚠️  $dir/ — не существует\n";
        $warnings[] = "Папка $dir не создана";
    }
}

// ========== ИТОГ ==========
echo "\n============================================\n";
echo "📋 ИТОГ ДИАГНОСТИКИ\n";
echo "============================================\n";
if (empty($errors) && empty($warnings)) {
    echo "🎉 ВСЁ В ПОРЯДКЕ! Серверная часть работает.\n";
    echo "   Если кнопка «В БОЙ» всё равно не реагирует —\n";
    echo "   это КЕШ БРАУЗЕРА. Добавь в app.php:\n";
    echo "   <script src=\"script.js?v=2\"></script>\n";
    echo "   и <link rel=\"stylesheet\" href=\"style.css?v=2\">\n";
} else {
    if ($errors) {
        echo "❌ ОШИБКИ (" . count($errors) . "):\n";
        foreach ($errors as $e) echo "   • $e\n";
    }
    if ($warnings) {
        echo "⚠️  ПРЕДУПРЕЖДЕНИЯ (" . count($warnings) . "):\n";
        foreach ($warnings as $w) echo "   • $w\n";
    }
}
echo "\n Скопируй этот отчёт и отправь его мне — я скажу, что чинить.\n";
echo "🗑️ После диагностики УДАЛИ файл debug.php с хостинга!\n";
echo "</pre>";
?>