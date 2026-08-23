<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#6d5dfc">
    <title>Политика конфиденциальности — GramVibe</title>
    <link rel="icon" type="image/png" href="icon-192.png">
    <link rel="stylesheet" href="style.css?v=12">
    <style>
        .privacy-page{max-width:700px;margin:0 auto;padding:40px 20px 60px;line-height:1.7}
        .privacy-page h1{font-size:clamp(1.5rem,4vw,2.2rem);font-weight:800;margin-bottom:8px;background:linear-gradient(135deg,#8b7dff,#c084fc,#6d5dfc);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
        .privacy-page .updated{color:var(--text-3);font-size:.85rem;margin-bottom:30px}
        .privacy-page h2{font-size:1.2rem;font-weight:700;margin:28px 0 12px;color:var(--text);padding-bottom:8px;border-bottom:1px solid var(--border)}
        .privacy-page p{color:var(--text-2);font-size:.92rem;margin-bottom:12px}
        .privacy-page ul{list-style:none;padding:0;margin:0 0 16px}
        .privacy-page ul li{color:var(--text-2);font-size:.88rem;padding:6px 0;padding-left:24px;position:relative}
        .privacy-page ul li::before{content:'•';position:absolute;left:8px;color:var(--primary);font-weight:700}
        .privacy-page .highlight{background:rgba(109,93,252,.1);border:1px solid rgba(109,93,252,.2);border-radius:var(--radius-sm);padding:14px 18px;margin:16px 0}
        .privacy-page .highlight p{color:var(--text);margin:0}
        .privacy-nav{display:flex;gap:12px;margin-bottom:30px;flex-wrap:wrap}
        .privacy-nav a{color:var(--text-2);font-size:.85rem;padding:6px 14px;border-radius:20px;border:1px solid var(--border);transition:all .2s}
        .privacy-nav a:hover{border-color:var(--primary);color:var(--primary)}
        .privacy-footer{text-align:center;padding:30px 0;border-top:1px solid var(--border);margin-top:40px}
        .privacy-footer a{color:var(--primary);font-size:.9rem}
    </style>
</head>
<body class="landing-body">
    <div class="landing-bg-orb orb-1"></div>
    <div class="landing-bg-orb orb-2"></div>

    <div class="privacy-page fade-in">
        <h1>📜 Политика конфиденциальности</h1>
        <p class="updated">Последнее обновление: 20 августа 2026 г.</p>

        <div class="privacy-nav">
            <a href="#data">Какие данные</a>
            <a href="#usage">Как используем</a>
            <a href="#cookies">Cookies</a>
            <a href="#security">Безопасность</a>
            <a href="#rights">Твои права</a>
            <a href="#contact">Контакты</a>
        </div>

        <p>GramVibe («мы», «наш сервис») уважает твою приватность. Эта политика объясняет, какие данные мы собираем, как их используем и как ты можешь ими управлять.</p>

        <h2 id="data">1. Какие данные мы собираем</h2>

        <h3 style="color:var(--text);font-size:.95rem;margin:16px 0 8px">👤 Данные аккаунта</h3>
        <ul>
            <li><strong>Логин</strong> — уникальный идентификатор, который ты выбираешь при регистрации</li>
            <li><strong>Полное имя</strong> — отображается в профиле и ленте</li>
            <li><strong>Пароль</strong> — хранится только в виде хэша (bcrypt), мы не видим его в открытом виде</li>
            <li><strong>Био / статус</strong> — текст в профиле, который ты пишешь сам</li>
            <li><strong>Аватар</strong> — фото профиля, которое ты загружаешь</li>
        </ul>

        <h3 style="color:var(--text);font-size:.95rem;margin:16px 0 8px">📝 Контент, который ты создаёшь</h3>
        <ul>
            <li>Посты (текст + настроение + фото)</li>
            <li>Комментарии к постам</li>
            <li>Лайки</li>
            <li>Сообщения в личных чатах (текст)</li>
            <li>Голосовые сообщения, видеокружки, фото в чатах</li>
            <li>Отправленные стикеры</li>
        </ul>

        <h3 style="color:var(--text);font-size:.95rem;margin:16px 0 8px">🏎️ Игровые данные</h3>
        <ul>
            <li>Машина игрока (тип, уровень, параметры)</li>
            <li>Топливо, состояние, опыт, мощность</li>
            <li>История гонок (соперник, результат, трасса)</li>
            <li>Коллекция машин (какие машины получены из кейсов)</li>
            <li>Очки сезона / позиция в чемпионате</li>
            <li>Баланс 💠 GV-Coin и ⚡ энергии</li>
        </ul>

        <h3 style="color:var(--text);font-size:.95rem;margin:16px 0 8px">⚙️ Технические данные</h3>
        <ul>
            <li><strong>Push-подписка</strong> (endpoint и ключи) — для отправки уведомлений на устройство</li>
            <li><strong>Service Worker</strong> — для работы PWA и push-уведомлений</li>
            <li><strong>localStorage</strong> — сохранение темы (тёмная/светлая) в браузере</li>
            <li><strong>Session cookie</strong> (PHPSESSID) — для поддержания авторизации</li>
            <li><strong>IP-адрес и User-Agent</strong> — стандартные логи сервера хостинга</li>
            <li><strong>Время последней активности</strong> (last_seen) — для отображения онлайн-статуса</li>
        </ul>

        <div class="highlight">
            <p>❌ <strong>Мы НЕ собираем:</strong> email, номер телефона, геолокацию, платёжные данные, реальное имя или паспортные данные. Никакая аналитика третьих сторон (Google Analytics и т.п.) не подключена.</p>
        </div>

        <h2 id="usage">2. Как мы используем данные</h2>
        <ul>
            <li><strong>Работа сервиса</strong> — авторизация, отображение профиля, лента, чаты</li>
            <li><strong>Игровая система</strong> — гонки, гараж, кейсы, чемпионат, достижения</li>
            <li><strong>Уведомления</strong> — push-уведомления о сообщениях, лайках, наградах</li>
            <li><strong>Онлайн-статус</strong> — чтобы друзья видели, кто сейчас на сайте</li>
            <li><strong>Безопасность</strong> — защита от спама, rate limiting, логи для диагностики</li>
        </ul>
        <p>Мы <strong>не продаём</strong> и <strong>не передаём</strong> твои данные третьим лицам. Никакой рекламы на основе твоих данных не показывается.</p>

        <h2 id="cookies">3. Cookies и локальное хранилище</h2>
        <ul>
            <li><strong>PHPSESSID</strong> — сессионная cookie, необходима для авторизации. Удаляется при закрытии браузера или выходе из аккаунта.</li>
            <li><strong>localStorage: gramvibe_theme</strong> — сохраняет твой выбор темы (тёмная/светлая). Хранится только в твоём браузере.</li>
            <li><strong>Service Worker</strong> — кэширует ресурсы для работы офлайн и доставки push-уведомлений.</li>
        </ul>
        <p>Мы не используем трекинговые cookies, рекламные cookies или cookies аналитики.</p>

        <h2 id="push">4. Push-уведомления</h2>
        <p>Если ты разрешишь уведомления в браузере, мы используем технологию <strong>Web Push (VAPID)</strong> для отправки уведомлений даже когда сайт закрыт.</p>
        <ul>
            <li>Подписка хранится на нашем сервере (endpoint + ключи)</li>
            <li>Приватный VAPID-ключ хранится только на сервере и никогда не передаётся клиенту</li>
            <li>Ты можешь отозвать разрешение на уведомления в настройках браузера в любой момент</li>
        </ul>

        <h2 id="security">5. Как мы защищаем данные</h2>
        <ul>
            <li><strong>Пароли</strong> — хэширование bcrypt (необратимое)</li>
            <li><strong>Соединение</strong> — HTTPS (SSL-сертификат) для всех страниц</li>
            <li><strong>SQL-инъекции</strong> — PDO prepared statements во всех запросах</li>
            <li><strong>XSS</strong> — htmlspecialchars на всём выводе пользовательских данных</li>
            <li><strong>Загрузка файлов</strong> — проверка типа MIME, ограничения размера, автоматическое сжатие</li>
            <li><strong>Rate limiting</strong> — максимум 120 запросов в минуту на пользователя</li>
            <li><strong>Сессии</strong> — PHP sessions с httponly флагом</li>
        </ul>

        <h2 id="rights">6. Твои права</h2>
        <ul>
            <li>✏️ <strong>Редактировать</strong> свой профиль, посты, комментарии в любой момент</li>
            <li>🗑️ <strong>Удалять</strong> свои посты и комментарии</li>
            <li>🚪 <strong>Выйти</strong> из аккаунта (кнопка в шапке)</li>
            <li>🔕 <strong>Отключить</strong> push-уведомления в настройках браузера</li>
            <li>📩 <strong>Запросить удаление</strong> всех своих данных — напиши нам (см. контакты ниже), и мы удалим аккаунт и все связанные данные в течение 7 дней</li>
        </ul>

        <div class="highlight">
            <p>️ При удалении аккаунта удаляются: профиль, посты, комментарии, сообщения, медиафайлы, игровые данные, push-подписка. Восстановление невозможно.</p>
        </div>

        <h2 id="children">7. Дети и подростки</h2>
        <p>GramVibe предназначен для пользователей старше 13 лет. Мы сознательно не собираем данные лиц младше 13 лет. Если ты родитель и обнаружил, что твой ребёнок зарегистрировался — напиши нам, и мы удалим аккаунт.</p>

        <h2 id="changes">8. Изменения политики</h2>
        <p>Мы можем обновлять эту политику при добавлении новых функций. Дата последнего обновления всегда указана вверху страницы. При существенных изменениях мы уведомим пользователей через уведомления в приложении.</p>

        <h2 id="contact">9. Контакты</h2>
        <p>По вопросам приватности и удаления данных пиши:</p>
        <div class="highlight">
            <p>📧 <strong>admin@gramvibe.ru</strong></p>
            <p>Мы ответим в течение 48 часов.</p>
        </div>

        <div class="privacy-footer">
            <?php if ($isLoggedIn): ?>
                <a href="app.php">← Вернуться в приложение</a>
            <?php else: ?>
                <a href="index.php">← На главную</a>
            <?php endif; ?>
            <p style="margin-top:12px;color:var(--text-3);font-size:.8rem">🌀 GramVibe © 2026 · Сделано с 💜</p>
        </div>
    </div>

    <script>
        // Плавный скролл по якорям
        document.querySelectorAll('.privacy-nav a').forEach(a => {
            a.addEventListener('click', e => {
                e.preventDefault();
                const target = document.querySelector(a.getAttribute('href'));
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    </script>
</body>
</html>