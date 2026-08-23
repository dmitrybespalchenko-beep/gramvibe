<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: app.php'); exit; }

require_once 'config.php';

$error = '';
$success = '';
$tab = $_GET['tab'] ?? 'register';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $agree = $_POST['agree_privacy'] ?? '';

        if (empty($username) || empty($fullName) || empty($password)) {
            $error = 'Заполни все поля';
        } elseif (strlen($username) < 3) {
            $error = 'Логин минимум 3 символа';
        } elseif (strlen($password) < 4) {
            $error = 'Пароль минимум 4 символа';
        } elseif (empty($agree)) {
            $error = 'Нужно согласиться с политикой конфиденциальности';
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$username]);
            if ($check->fetch()) {
                $error = 'Логин уже занят';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password, energy, gv_coins, last_energy_ts) VALUES (?, ?, ?, 100, 50, NOW())");
                $stmt->execute([$username, $fullName, $hash]);
                $newId = $pdo->lastInsertId();

                // Создаём стартовую машину
                $pdo->prepare("INSERT INTO cars (user_id, car_type, name, level, fuel, condition_pct, exp) VALUES (?, 'sedan', 'Мой Седан', 1, 100, 100, 0)")->execute([$newId]);
                $pdo->prepare("INSERT INTO car_inventory (user_id, car_type, rarity, level, is_active) VALUES (?, 'sedan', 'common', 1, 1)")->execute([$newId]);

                // Даём стартовые стикер-паки
                grantDefaultPacks($pdo, $newId);

                $_SESSION['user_id'] = $newId;
                header('Location: app.php');
                exit;
            }
        }
        $tab = 'register';
    }

    elseif ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Заполни все поля';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                header('Location: app.php');
                exit;
            } else {
                $error = 'Неверный логин или пароль';
            }
        }
        $tab = 'login';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#6d5dfc">
    <title>Вход — GramVibe</title>
    <link rel="icon" type="image/png" href="icon-192.png">
    <link rel="stylesheet" href="style.css?v=12">
    <style>
        .privacy-check{display:flex;align-items:flex-start;gap:10px;margin:8px 0;text-align:left}
        .privacy-check input[type="checkbox"]{width:20px;height:20px;margin-top:2px;accent-color:var(--primary);flex-shrink:0;cursor:pointer}
        .privacy-check label{font-size:.82rem;color:var(--text-2);cursor:pointer;line-height:1.4}
        .privacy-check label a{color:var(--primary);text-decoration:underline}
        .auth-error{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#fca5a5;padding:10px 14px;border-radius:var(--radius-sm);font-size:.85rem;margin-bottom:12px;animation:fadeIn .3s ease}
        .auth-success{background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#bbf7d0;padding:10px 14px;border-radius:var(--radius-sm);font-size:.85rem;margin-bottom:12px;animation:fadeIn .3s ease}
        .back-to-landing{display:inline-block;margin-top:16px;color:var(--text-3);font-size:.85rem;transition:color .2s}
        .back-to-landing:hover{color:var(--primary)}
    </style>
</head>
<body class="landing-body">
    <div class="landing-bg-orb orb-1"></div>
    <div class="landing-bg-orb orb-2"></div>

    <div class="landing-wrapper fade-in">
        <div class="landing-logo">
            <span class="logo-swirl">🌀</span>
            <h1 class="glow-text">GramVibe</h1>
            <p class="tagline">Соцсеть с душой гонщика</p>
        </div>

        <div class="auth-card glass">
            <div class="auth-tabs">
                <button class="tab-btn <?= $tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">Регистрация</button>
                <button class="tab-btn <?= $tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">Вход</button>
            </div>

            <?php if ($error): ?><div class="auth-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="auth-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

            <!-- РЕГИСТРАЦИЯ -->
            <form class="auth-form <?= $tab === 'register' ? 'active' : '' ?>" method="POST" id="form-register">
                <input type="hidden" name="action" value="register">
                <div class="input-group"><span class="ig-icon">👤</span><input type="text" name="username" placeholder="Логин (мин. 3 символа)" required minlength="3" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"></div>
                <div class="input-group"><span class="ig-icon">📝</span><input type="text" name="full_name" placeholder="Как тебя зовут?" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"></div>
                <div class="input-group"><span class="ig-icon">🔒</span><input type="password" name="password" placeholder="Пароль (мин. 4 символа)" required minlength="4"></div>

                <div class="privacy-check">
                    <input type="checkbox" name="agree_privacy" id="agree_privacy" required <?= isset($_POST['agree_privacy']) ? 'checked' : '' ?>>
                    <label for="agree_privacy">Я согласен(а) с <a href="privacy.php" target="_blank">политикой конфиденциальности</a> и даю согласие на обработку персональных данных</label>
                </div>

                <button type="submit" class="primary-btn">🚀 Создать аккаунт</button>
            </form>

            <!-- ВХОД -->
            <form class="auth-form <?= $tab === 'login' ? 'active' : '' ?>" method="POST" id="form-login">
                <input type="hidden" name="action" value="login">
                <div class="input-group"><span class="ig-icon">👤</span><input type="text" name="username" placeholder="Логин" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"></div>
                <div class="input-group"><span class="ig-icon">🔒</span><input type="password" name="password" placeholder="Пароль" required></div>
                <button type="submit" class="primary-btn">Войти</button>
            </form>
        </div>

        <a href="index.php" class="back-to-landing">← На главную</a>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach((btn, i) => {
                btn.classList.toggle('active', (tab === 'register' && i === 0) || (tab === 'login' && i === 1));
            });
            document.getElementById('form-register').classList.toggle('active', tab === 'register');
            document.getElementById('form-login').classList.toggle('active', tab === 'login');
            // Обновляем URL без перезагрузки
            history.replaceState(null, '', '?tab=' + tab);
        }

        // Если пришли с ?tab=login
        <?php if ($tab === 'login'): ?>switchTab('login');<?php endif; ?>
    </script>
</body>
</html>