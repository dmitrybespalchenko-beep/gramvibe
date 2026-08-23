<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#6d5dfc">
    <title>GramVibe — Социальная сеть нового поколения</title>

    <!-- PWA -->
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="apple-touch-icon" href="icon-192.svg">

    <link rel="stylesheet" href="style.css?v=7">
</head>
<body class="landing-body">

    <div class="landing-bg-orb orb-1"></div>
    <div class="landing-bg-orb orb-2"></div>

    <div class="landing-wrapper fade-in">
        <div class="landing-logo">
            <span class="logo-swirl">🌀</span>
            <h1 class="glow-text">GramVibe <span class="version">4.0</span></h1>
            <p class="tagline">Социальная сеть с душой</p>
        </div>

        <div class="auth-card glass">
            <div class="auth-tabs">
                <button class="tab-btn active" onclick="switchTab('login')">Вход</button>
                <button class="tab-btn" onclick="switchTab('register')">Регистрация</button>
            </div>

            <!-- Вход -->
            <form class="auth-form active" id="form-login" method="POST" action="auth.php">
                <input type="hidden" name="action" value="login">
                <div class="input-group">
                    <span class="ig-icon">📧</span>
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="input-group">
                    <span class="ig-icon">🔒</span>
                    <input type="password" name="password" placeholder="Пароль" required>
                </div>
                <button type="submit" class="primary-btn">Войти</button>
            </form>

            <!-- Регистрация -->
            <form class="auth-form" id="form-register" method="POST" action="auth.php">
                <input type="hidden" name="action" value="register">
                <div class="input-group">
                    <span class="ig-icon">👤</span>
                    <input type="text" name="full_name" placeholder="Полное имя" required>
                </div>
                <div class="input-group">
                    <span class="ig-icon">@</span>
                    <input type="text" name="username" placeholder="Логин" required>
                </div>
                <div class="input-group">
                    <span class="ig-icon">📧</span>
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="input-group">
                    <span class="ig-icon">🔒</span>
                    <input type="password" name="password" placeholder="Пароль" required minlength="6">
                </div>
                <button type="submit" class="primary-btn">Создать аккаунт</button>
            </form>
        </div>

        <div class="landing-footer">
            <p>© 2024–2026 GramVibe</p>
            <p>Сделано с 💜 для сообщества</p>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
            if (tab === 'login') {
                document.querySelectorAll('.tab-btn')[0].classList.add('active');
                document.getElementById('form-login').classList.add('active');
            } else {
                document.querySelectorAll('.tab-btn')[1].classList.add('active');
                document.getElementById('form-register').classList.add('active');
            }
        }

        // Регистрация Service Worker на лендинге тоже
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
    </script>
</body>
</html>