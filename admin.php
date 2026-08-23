<?php
session_start();
require_once 'config.php';

// Проверка авторизации и роли
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
$me = getUser($pdo, $_SESSION['user_id']);
if (!$me || $me['role'] !== 'admin') { http_response_code(403); die('Доступ запрещён'); }

// Логирование действий
function adminLog($pdo, $adminId, $action, $targetType = null, $targetId = null, $details = null) {
    $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$adminId, $action, $targetType, $targetId, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}

// Получение настройки
function getSetting($pdo, $key, $default = '') {
    $s = $pdo->prepare("SELECT key_value FROM site_settings WHERE key_name = ?");
    $s->execute([$key]);
    $v = $s->fetchColumn();
    return $v !== false ? $v : $default;
}

$page = $_GET['page'] ?? 'dashboard';
$action = $_POST['action'] ?? '';
$adminId = $me['id'];

// ========== ОБРАБОТКА ДЕЙСТВИЙ ==========
if ($action) {
    header('Content-Type: application/json');
    try {
        switch ($action) {
            // --- Пользователи ---
            case 'ban_user':
                $id = (int)$_POST['id']; $reason = trim($_POST['reason'] ?? '');
                $pdo->prepare("UPDATE users SET role = 'banned', bio = ? WHERE id = ? AND role != 'admin'")->execute([$reason, $id]);
                adminLog($pdo, $adminId, 'ban_user', 'user', $id, $reason);
                exit(json_encode(['success' => true]));
            case 'unban_user':
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'unban_user', 'user', $id);
                exit(json_encode(['success' => true]));
            case 'delete_user':
                $id = (int)$_POST['id'];
                $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$id]);
                adminLog($pdo, $adminId, 'delete_user', 'user', $id);
                exit(json_encode(['success' => true]));
            case 'give_coins':
                $id = (int)$_POST['id']; $amount = (int)$_POST['amount'];
                $pdo->prepare("UPDATE users SET gv_coins = gv_coins + ? WHERE id = ?")->execute([$amount, $id]);
                adminLog($pdo, $adminId, 'give_coins', 'user', $id, "+{$amount}");
                exit(json_encode(['success' => true]));
            case 'give_energy':
                $id = (int)$_POST['id']; $amount = (int)$_POST['amount'];
                $pdo->prepare("UPDATE users SET energy = LEAST(100, energy + ?) WHERE id = ?")->execute([$amount, $id]);
                adminLog($pdo, $adminId, 'give_energy', 'user', $id, "+{$amount}");
                exit(json_encode(['success' => true]));
            case 'set_level':
                $id = (int)$_POST['id']; $level = (int)$_POST['level'];
                $pdo->prepare("UPDATE cars SET level = ? WHERE user_id = ?")->execute([$level, $id]);
                adminLog($pdo, $adminId, 'set_level', 'user', $id, "lvl {$level}");
                exit(json_encode(['success' => true]));
            case 'make_admin':
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'make_admin', 'user', $id);
                exit(json_encode(['success' => true]));
            case 'remove_admin':
                $id = (int)$_POST['id'];
                if ($id == $adminId) exit(json_encode(['error' => 'Нельзя снять с себя']));
                $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'remove_admin', 'user', $id);
                exit(json_encode(['success' => true]));

            // --- Посты ---
            case 'delete_post':
                $id = (int)$_POST['id'];
                $p = $pdo->prepare("SELECT image FROM posts WHERE id = ?"); $p->execute([$id]); $post = $p->fetch();
                if ($post && $post['image']) @unlink(__DIR__.'/uploads/posts/'.$post['image']);
                $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'delete_post', 'post', $id);
                exit(json_encode(['success' => true]));
            case 'pin_post':
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE posts SET pinned = 1 WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'pin_post', 'post', $id);
                exit(json_encode(['success' => true]));

            // --- Гонки / AI ---
            case 'save_ai':
                $id = (int)$_POST['id'];
                $name = trim($_POST['name']); $emoji = $_POST['emoji']; $power = (float)$_POST['power_mult'];
                $minlvl = (int)$_POST['min_player_level']; $reward = (float)$_POST['reward_mult'];
                $diff = $_POST['difficulty']; $color = $_POST['color']; $desc = $_POST['description'];
                $pdo->prepare("UPDATE ai_opponents SET name=?, emoji=?, power_mult=?, min_player_level=?, reward_mult=?, difficulty=?, color=?, description=? WHERE id=?")
                    ->execute([$name, $emoji, $power, $minlvl, $reward, $diff, $color, $desc, $id]);
                adminLog($pdo, $adminId, 'save_ai', 'ai', $id);
                exit(json_encode(['success' => true]));
            case 'add_ai':
                $name = trim($_POST['name']); $emoji = $_POST['emoji'] ?? '🤖';
                $pdo->prepare("INSERT INTO ai_opponents (name, emoji, power_mult, min_player_level, reward_mult, difficulty, color, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$name, $emoji, 1.0, 1, 1.0, 'easy', '#22c55e', '']);
                adminLog($pdo, $adminId, 'add_ai', 'ai', $pdo->lastInsertId());
                exit(json_encode(['success' => true, 'id' => $pdo->lastInsertId()]));
            case 'delete_ai':
                $id = (int)$_POST['id'];
                $pdo->prepare("DELETE FROM ai_opponents WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'delete_ai', 'ai', $id);
                exit(json_encode(['success' => true]));

            // --- Кейсы ---
            case 'save_case':
                $id = (int)$_POST['id'];
                $name = trim($_POST['name']); $icon = $_POST['icon']; $price = (int)$_POST['price'];
                $desc = $_POST['description']; $weights = $_POST['rarity_weights'];
                $pdo->prepare("UPDATE cases SET name=?, icon=?, price=?, description=?, rarity_weights=? WHERE id=?")
                    ->execute([$name, $icon, $price, $desc, $weights, $id]);
                adminLog($pdo, $adminId, 'save_case', 'case', $id);
                exit(json_encode(['success' => true]));

            // --- Сезоны ---
            case 'close_season':
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE seasons SET status = 'ended' WHERE id = ?")->execute([$id]);
                adminLog($pdo, $adminId, 'close_season', 'season', $id);
                exit(json_encode(['success' => true]));
            case 'create_season':
                $name = trim($_POST['name']); $days = (int)$_POST['days'];
                $end = date('Y-m-d H:i:s', strtotime("+{$days} days"));
                $pdo->prepare("UPDATE seasons SET status = 'ended' WHERE status = 'active'");
                $pdo->prepare("INSERT INTO seasons (name, start_date, end_date, status) VALUES (?, NOW(), ?, 'active')")->execute([$name, $end]);
                adminLog($pdo, $adminId, 'create_season', 'season', $pdo->lastInsertId());
                exit(json_encode(['success' => true]));

            // --- Рассылка ---
            case 'broadcast':
                $title = trim($_POST['title']); $body = trim($_POST['body']); $url = trim($_POST['url'] ?? '/');
                if (empty($title) || empty($body)) exit(json_encode(['error' => 'Заполни поля']));
                $users = $pdo->query("SELECT id FROM users WHERE role = 'user'")->fetchAll(PDO::FETCH_COLUMN);
                $sent = 0;
                foreach ($users as $uid) { sendWebPush($pdo, $uid, $title, $body, $url); $sent++; }
                adminLog($pdo, $adminId, 'broadcast', null, null, "to {$sent} users");
                exit(json_encode(['success' => true, 'sent' => $sent]));

            // --- Настройки ---
            case 'save_settings':
                foreach ($_POST as $k => $v) {
                    if (in_array($k, ['site_name','site_description','maintenance_mode','registration_enabled','min_withdraw_coins','welcome_bonus','daily_energy_max','energy_regen_minutes','admin_email'])) {
                        $pdo->prepare("INSERT INTO site_settings (key_name, key_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE key_value = ?")->execute([$k, $v, $v]);
                    }
                }
                adminLog($pdo, $adminId, 'save_settings');
                exit(json_encode(['success' => true]));

            // --- Очистка ---
            case 'clear_old_logs':
                $days = (int)($_POST['days'] ?? 30);
                $pdo->prepare("DELETE FROM admin_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)")->execute([$days]);
                exit(json_encode(['success' => true]));
            case 'clear_cache':
                cacheClear();
                exit(json_encode(['success' => true]));

            default:
                exit(json_encode(['error' => 'Неизвестное действие']));
        }
    } catch (Exception $e) {
        exit(json_encode(['error' => $e->getMessage()]));
    }
}

// ========== ДАННЫЕ ДЛЯ СТРАНИЦ ==========
$stats = [];
$stats['users_total'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['users_online'] = $pdo->query("SELECT COUNT(*) FROM users WHERE last_seen > DATE_SUB(NOW(), INTERVAL 10 MINUTE)")->fetchColumn();
$stats['posts_total'] = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$stats['messages_total'] = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$stats['races_total'] = $pdo->query("SELECT COUNT(*) FROM races")->fetchColumn();
$stats['coins_in_circulation'] = $pdo->query("SELECT SUM(gv_coins) FROM users")->fetchColumn();
$stats['new_users_7d'] = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$stats['revenue_cases'] = $pdo->query("SELECT COALESCE(SUM(c.price),0) FROM case_opens co JOIN cases c ON co.case_id = c.id WHERE co.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

$settings = [];
foreach ($pdo->query("SELECT * FROM site_settings") as $s) $settings[$s['key_name']] = $s['key_value'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Админка · GramVibe</title>
<link rel="stylesheet" href="admin.css?v=1">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-logo">🌀 GramVibe <small>ADMIN</small></div>
        <nav class="admin-nav">
            <a href="?page=dashboard" class="<?= $page==='dashboard'?'active':'' ?>">📊 Дашборд</a>
            <a href="?page=users" class="<?= $page==='users'?'active':'' ?>">👥 Пользователи</a>
            <a href="?page=posts" class="<?= $page==='posts'?'active':'' ?>">📝 Посты</a>
            <a href="?page=messages" class="<?= $page==='messages'?'active':'' ?>">💬 Сообщения</a>
            <a href="?page=races" class="<?= $page==='races'?'active':'' ?>"> Гонки / AI</a>
            <a href="?page=cars" class="<?= $page==='cars'?'active':'' ?>">🚗 Машины</a>
            <a href="?page=cases" class="<?= $page==='cases'?'active':'' ?>">📦 Кейсы</a>
            <a href="?page=seasons" class="<?= $page==='seasons'?'active':'' ?>">🏆 Сезоны</a>
            <a href="?page=stickers" class="<?= $page==='stickers'?'active':'' ?>">🎁 Стикеры</a>
            <a href="?page=achievements" class="<?= $page==='achievements'?'active':'' ?>">🏅 Достижения</a>
            <a href="?page=broadcast" class="<?= $page==='broadcast'?'active':'' ?>">📢 Рассылка</a>
            <a href="?page=logs" class="<?= $page==='logs'?'active':'' ?>">📋 Логи</a>
            <a href="?page=settings" class="<?= $page==='settings'?'active':'' ?>">️ Настройки</a>
            <a href="app.php" class="admin-back">← На сайт</a>
        </nav>
        <div class="admin-user">
            <img src="<?= getAvatarUrl($me) ?>" class="mini-avatar">
            <div><strong><?= htmlspecialchars($me['full_name']) ?></strong><small>Администратор</small></div>
        </div>
    </aside>

    <main class="admin-content">
        <?php if ($page === 'dashboard'): ?>
        <h1>📊 Дашборд</h1>
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-value"><?= $stats['users_total'] ?></div><div class="stat-label">Всего пользователей</div></div>
            <div class="stat-card"><div class="stat-icon"></div><div class="stat-value"><?= $stats['users_online'] ?></div><div class="stat-label">Онлайн сейчас</div></div>
            <div class="stat-card"><div class="stat-icon">📝</div><div class="stat-value"><?= $stats['posts_total'] ?></div><div class="stat-label">Постов</div></div>
            <div class="stat-card"><div class="stat-icon">💬</div><div class="stat-value"><?= $stats['messages_total'] ?></div><div class="stat-label">Сообщений</div></div>
            <div class="stat-card"><div class="stat-icon">🏁</div><div class="stat-value"><?= $stats['races_total'] ?></div><div class="stat-label">Гонок</div></div>
            <div class="stat-card"><div class="stat-icon">💠</div><div class="stat-value"><?= number_format($stats['coins_in_circulation']) ?></div><div class="stat-label">💠 в обороте</div></div>
            <div class="stat-card"><div class="stat-icon"></div><div class="stat-value"><?= $stats['new_users_7d'] ?></div><div class="stat-label">Новых за 7 дней</div></div>
            <div class="stat-card"><div class="stat-icon">💰</div><div class="stat-value"><?= number_format($stats['revenue_cases']) ?></div><div class="stat-label">Доход кейсов (7д)</div></div>
        </div>
        <h2>Последние регистрации</h2>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Логин</th><th>Имя</th><th>Дата</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT * FROM users ORDER BY id DESC LIMIT 10") as $u): ?>
            <tr><td><?= $u['id'] ?></td><td>@<?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars($u['full_name']) ?></td><td><?= $u['created_at'] ?></td>
            <td><a href="?page=users&id=<?= $u['id'] ?>" class="btn-sm">Открыть</a></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'users'): ?>
        <h1>👥 Пользователи</h1>
        <?php
        $search = $_GET['q'] ?? '';
        $sql = "SELECT * FROM users";
        if ($search) { $sql .= " WHERE username LIKE ? OR full_name LIKE ? OR id = ?"; $params = ["%$search%", "%$search%", (int)$search]; }
        else { $sql .= " ORDER BY id DESC"; $params = []; }
        $sql .= " LIMIT 100";
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $users = $stmt->fetchAll();
        ?>
        <form method="get" class="admin-search"><input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Поиск по логину, имени или ID..."><input type="hidden" name="page" value="users"><button>🔍</button></form>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Аватар</th><th>Логин</th><th>Имя</th><th></th><th>⚡</th><th>Роль</th><th>Онлайн</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $online = isOnline($u['last_seen']); ?>
            <tr class="<?= $u['role']==='admin'?'row-admin':'' ?>">
                <td><?= $u['id'] ?></td>
                <td><img src="<?= getAvatarUrl($u) ?>" class="mini-avatar"></td>
                <td>@<?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['full_name']) ?></td>
                <td><?= (int)$u['gv_coins'] ?></td>
                <td><?= (int)$u['energy'] ?></td>
                <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                <td><span class="online-<?= $online?'on':'off' ?>"><?= $online?'🟢':'' ?></span></td>
                <td class="actions">
                    <button onclick="adminAction('give_coins',{id:<?= $u['id'] ?>,amount:prompt('Сколько 💠?')})">💠</button>
                    <button onclick="adminAction('give_energy',{id:<?= $u['id'] ?>,amount:prompt('Сколько ⚡?')})">⚡</button>
                    <button onclick="adminAction('set_level',{id:<?= $u['id'] ?>,level:prompt('Уровень машины?')})">️</button>
                    <?php if ($u['role']==='user'): ?>
                        <button onclick="adminAction('ban_user',{id:<?= $u['id'] ?>,reason:prompt('Причина бана?')})">🚫</button>
                        <button onclick="adminAction('make_admin',{id:<?= $u['id'] ?>})">⭐</button>
                    <?php elseif ($u['role']==='admin'): ?>
                        <button onclick="adminAction('remove_admin',{id:<?= $u['id'] ?>})">↓</button>
                    <?php elseif ($u['role']==='banned'): ?>
                        <button onclick="adminAction('unban_user',{id:<?= $u['id'] ?>})">✅</button>
                    <?php endif; ?>
                    <button onclick="if(confirm('Удалить?'))adminAction('delete_user',{id:<?= $u['id'] ?>})">🗑️</button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'posts'): ?>
        <h1>📝 Посты</h1>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Автор</th><th>Контент</th><th>❤️</th><th>Дата</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.id DESC LIMIT 200") as $p): ?>
            <tr><td><?= $p['id'] ?></td><td>@<?= htmlspecialchars($p['username']) ?></td><td><?= htmlspecialchars(mb_substr($p['content'],0,60)) ?></td><td><?= $p['likes'] ?></td><td><?= $p['created_at'] ?></td>
            <td><button onclick="if(confirm('Удалить?'))adminAction('delete_post',{id:<?= $p['id'] ?>})">🗑️</button></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'messages'): ?>
        <h1>💬 Сообщения (последние 100)</h1>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>От</th><th>Кому</th><th>Текст</th><th>Тип</th><th>Дата</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT m.*, u1.username AS from_u, u2.username AS to_u FROM messages m JOIN users u1 ON m.sender_id=u1.id JOIN users u2 ON m.receiver_id=u2.id ORDER BY m.id DESC LIMIT 100") as $m): ?>
            <tr><td><?= $m['id'] ?></td><td>@<?= htmlspecialchars($m['from_u']) ?></td><td>@<?= htmlspecialchars($m['to_u']) ?></td><td><?= htmlspecialchars(mb_substr($m['content']?:$m['media_type'],0,50)) ?></td><td><?= $m['media_type']?:'text' ?></td><td><?= $m['created_at'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'races'): ?>
        <h1> AI-соперники</h1>
        <button class="btn-primary" onclick="adminAction('add_ai',{name:prompt('Имя AI?'),emoji:prompt('Эмодзи?','🤖')})"> Добавить AI</button>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Имя</th><th>Эмодзи</th><th>Сила x</th><th>Мин. ур.</th><th>Награда x</th><th>Сложность</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT * FROM ai_opponents ORDER BY power_mult") as $ai): ?>
            <tr>
                <td><?= $ai['id'] ?></td>
                <td><input value="<?= htmlspecialchars($ai['name']) ?>" id="ai-name-<?= $ai['id'] ?>"></td>
                <td><input value="<?= htmlspecialchars($ai['emoji']) ?>" id="ai-emoji-<?= $ai['id'] ?>" style="width:50px"></td>
                <td><input type="number" step="0.1" value="<?= $ai['power_mult'] ?>" id="ai-power-<?= $ai['id'] ?>" style="width:60px"></td>
                <td><input type="number" value="<?= $ai['min_player_level'] ?>" id="ai-minlvl-<?= $ai['id'] ?>" style="width:50px"></td>
                <td><input type="number" step="0.1" value="<?= $ai['reward_mult'] ?>" id="ai-reward-<?= $ai['id'] ?>" style="width:60px"></td>
                <td><select id="ai-diff-<?= $ai['id'] ?>"><?php foreach(['easy','medium','hard','legend','boss'] as $d) echo "<option value='$d' ".($ai['difficulty']===$d?'selected':'').">$d</option>"; ?></select></td>
                <td><button onclick="saveAi(<?= $ai['id'] ?>)">💾</button> <button onclick="if(confirm('Удалить?'))adminAction('delete_ai',{id:<?= $ai['id'] ?>})">🗑️</button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'cars'): ?>
        <h1> Машины</h1>
        <p>Управление машинами через <code>config.php</code> (массивы getCarName/getCarRarity). Здесь — статистика по инвентарю.</p>
        <table class="admin-table">
            <thead><tr><th>Тип</th><th>Владельцев</th><th>Средний уровень</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT car_type, COUNT(*) as cnt, AVG(level) as avg_lvl FROM car_inventory GROUP BY car_type") as $row): ?>
            <tr><td><?= htmlspecialchars($row['car_type']) ?></td><td><?= $row['cnt'] ?></td><td><?= round($row['avg_lvl'],1) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'cases'): ?>
        <h1>📦 Кейсы</h1>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Имя</th><th>Иконка</th><th>Цена </th><th>Открытий</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT c.*, (SELECT COUNT(*) FROM case_opens WHERE case_id=c.id) as opens FROM cases c ORDER BY c.price") as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><input value="<?= htmlspecialchars($c['name']) ?>" id="c-name-<?= $c['id'] ?>"></td>
                <td><input value="<?= htmlspecialchars($c['icon']) ?>" id="c-icon-<?= $c['id'] ?>" style="width:50px"></td>
                <td><input type="number" value="<?= $c['price'] ?>" id="c-price-<?= $c['id'] ?>" style="width:70px"></td>
                <td><?= $c['opens'] ?></td>
                <td><button onclick="saveCase(<?= $c['id'] ?>)">💾</button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'seasons'): ?>
        <h1>🏆 Сезоны</h1>
        <form onsubmit="event.preventDefault();adminAction('create_season',{name:this.name.value,days:this.days.value})" class="inline-form">
            <input name="name" placeholder="Название сезона" required>
            <input name="days" type="number" value="30" min="1" max="365" required>
            <button>➕ Новый сезон</button>
        </form>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Название</th><th>Статус</th><th>Начало</th><th>Конец</th><th>Участников</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT s.*, (SELECT COUNT(*) FROM season_scores WHERE season_id=s.id) as players FROM seasons s ORDER BY s.id DESC") as $s): ?>
            <tr><td><?= $s['id'] ?></td><td><?= htmlspecialchars($s['name']) ?></td><td><span class="badge badge-<?= $s['status'] ?>"><?= $s['status'] ?></span></td><td><?= $s['start_date'] ?></td><td><?= $s['end_date'] ?></td><td><?= $s['players'] ?></td>
            <td><?php if($s['status']==='active'): ?><button onclick="if(confirm('Завершить сезон?'))adminAction('close_season',{id:<?= $s['id'] ?>})">🏁 Завершить</button><?php endif; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'stickers'): ?>
        <h1>🎁 Стикеры</h1>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Пак</th><th>Цена 💠</th><th>Стикеров</th><th>Покупателей</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT sp.*, (SELECT COUNT(*) FROM stickers WHERE pack_id=sp.id) as cnt, (SELECT COUNT(*) FROM user_sticker_packs WHERE pack_id=sp.id) as buyers FROM sticker_packs sp ORDER BY sp.price") as $p): ?>
            <tr><td><?= $p['id'] ?></td><td><?= htmlspecialchars($p['name']) ?></td><td><?= $p['price'] ?></td><td><?= $p['cnt'] ?></td><td><?= $p['buyers'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'achievements'): ?>
        <h1>🏅 Достижения</h1>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Иконка</th><th>Название</th><th>Условие</th><th>Получили</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT a.*, (SELECT COUNT(*) FROM user_achievements WHERE achievement_id=a.id) as cnt FROM achievements a ORDER BY a.id") as $a): ?>
            <tr><td><?= $a['id'] ?></td><td><?= $a['icon'] ?></td><td><?= htmlspecialchars($a['name']) ?></td><td><?= htmlspecialchars($a['condition_type']) ?> ≥ <?= $a['condition_value'] ?></td><td><?= $a['cnt'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'broadcast'): ?>
        <h1>📢 Массовая рассылка Push</h1>
        <form onsubmit="event.preventDefault();sendBroadcast(this)" class="admin-form">
            <label>Заголовок</label><input name="title" required maxlength="100">
            <label>Текст</label><textarea name="body" rows="4" required maxlength="500"></textarea>
            <label>Ссылка (необязательно)</label><input name="url" value="/">
            <button class="btn-primary">📤 Отправить всем пользователям</button>
        </form>
        <p class="hint">Будет отправлено <?= $stats['users_total'] ?> пользователям. Уведомления получат только те, кто подписался на Push.</p>

        <?php elseif ($page === 'logs'): ?>
        <h1>📋 Логи действий админов</h1>
        <button class="btn-sm" onclick="if(confirm('Удалить логи старше 30 дней?'))adminAction('clear_old_logs',{days:30})">️ Очистить старые</button>
        <table class="admin-table">
            <thead><tr><th>Время</th><th>Админ</th><th>Действие</th><th>Объект</th><th>Детали</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($pdo->query("SELECT l.*, u.username FROM admin_logs l JOIN users u ON l.admin_id=u.id ORDER BY l.id DESC LIMIT 200") as $l): ?>
            <tr><td><?= $l['created_at'] ?></td><td>@<?= htmlspecialchars($l['username']) ?></td><td><code><?= htmlspecialchars($l['action']) ?></code></td><td><?= $l['target_type'] ?>#<?= $l['target_id'] ?></td><td><?= htmlspecialchars($l['details'] ?? '') ?></td><td><?= $l['ip'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif ($page === 'settings'): ?>
        <h1>⚙️ Настройки сайта</h1>
        <form onsubmit="event.preventDefault();saveSettings(this)" class="admin-form">
            <?php foreach ($settings as $k => $v): ?>
            <label><?= htmlspecialchars($k) ?></label>
            <input name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
            <?php endforeach; ?>
            <button class="btn-primary">💾 Сохранить</button>
        </form>
        <h2 style="margin-top:30px">Система</h2>
        <div class="system-actions">
            <button onclick="adminAction('clear_cache',{}).then(()=>alert('Кэш очищен'))">🗑️ Очистить кэш</button>
            <a href="admin_backup.php" class="btn-primary"> Скачать дамп БД</a>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
async function adminAction(action, data) {
    const fd = new FormData();
    fd.append('action', action);
    for (const k in data) if (data[k] !== null && data[k] !== undefined) fd.append(k, data[k]);
    try {
        const r = await (await fetch('admin.php', { method: 'POST', body: fd })).json();
        if (r.error) alert('Ошибка: ' + r.error);
        else { alert('✅ Готово'); location.reload(); }
    } catch (e) { alert('Ошибка сети'); }
}
function saveAi(id) {
    adminAction('save_ai', {
        id, name: document.getElementById('ai-name-'+id).value,
        emoji: document.getElementById('ai-emoji-'+id).value,
        power_mult: document.getElementById('ai-power-'+id).value,
        min_player_level: document.getElementById('ai-minlvl-'+id).value,
        reward_mult: document.getElementById('ai-reward-'+id).value,
        difficulty: document.getElementById('ai-diff-'+id).value,
        color: '#6d5dfc', description: ''
    });
}
function saveCase(id) {
    adminAction('save_case', {
        id, name: document.getElementById('c-name-'+id).value,
        icon: document.getElementById('c-icon-'+id).value,
        price: document.getElementById('c-price-'+id).value,
        description: '', rarity_weights: '{"common":60,"rare":25,"epic":10,"legendary":4,"mythic":1}'
    });
}
function sendBroadcast(form) {
    const fd = new FormData(form);
    fd.append('action', 'broadcast');
    fetch('admin.php', { method: 'POST', body: fd }).then(r=>r.json()).then(r=>{
        if (r.error) alert('Ошибка: '+r.error);
        else { alert('✅ Отправлено '+r.sent+' пользователям'); form.reset(); }
    });
}
function saveSettings(form) {
    const fd = new FormData(form);
    fd.append('action', 'save_settings');
    fetch('admin.php', { method: 'POST', body: fd }).then(r=>r.json()).then(r=>{
        alert(r.error ? 'Ошибка: '+r.error : '✅ Настройки сохранены');
    });
}
</script>
</body>
</html>