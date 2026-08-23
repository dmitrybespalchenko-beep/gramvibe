<?php
require_once 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }

$me = getUser($pdo, $_SESSION['user_id']);
if (!$me) { session_destroy(); header('Location: auth.php'); exit; }

$myCar = getCar($pdo, $me['id']);
if (!$myCar) {
    $pdo->prepare("INSERT INTO cars (user_id, car_type, name, level, fuel, condition_pct, exp, chosen) VALUES (?, 'sedan', 'LADA Vesta Sport', 1, 100, 100, 0, 1)")->execute([$me['id']]);
    $pdo->prepare("INSERT IGNORE INTO car_inventory (user_id, car_type, rarity, level, is_active, tuning) VALUES (?, 'sedan', 'common', 1, 1, 0)")->execute([$me['id']]);
    $myCar = getCar($pdo, $me['id']);
}
$unreadNotifs = getUnreadNotificationsCount($pdo, $me['id']);
$carImg = getCarImage($myCar['car_type']);

$postsCount = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?"); $postsCount->execute([$me['id']]); $postsCount = $postsCount->fetchColumn();
$likesReceived = $pdo->prepare("SELECT SUM(likes) FROM posts WHERE user_id = ?"); $likesReceived->execute([$me['id']]); $likesReceived = $likesReceived->fetchColumn() ?? 0;
$friendsCount = getFriendsCount($pdo, $me['id']);
$st = $pdo->prepare("SELECT MAX(streak) FROM daily_logins WHERE user_id = ?"); $st->execute([$me['id']]); $myStreak = (int)$st->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="format-detection" content="telephone=no">
    <meta name="user-id" content="<?= (int)$me['id'] ?>">
    <meta name="theme-color" content="#0a0a14">
    <meta name="apple-mobile-web-app-title" content="GramVibe">
    <title>GramVibe</title>
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="icon-192.png">
    <link rel="apple-touch-icon" href="icon-192.png">
    <link rel="stylesheet" href="style.css?v=21">
</head>
<body class="app-body">
<div class="app-wrapper fade-in">

    <!-- ШАПКА -->
    <header class="app-header glass">
        <div class="logo-small">
            <svg class="logo-swirl-sm" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10"/><path d="M12 6c-3.31 0-6 2.69-6 6s2.69 6 6 6 6-2.69 6-6"/><path d="M12 10c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2"/></svg>
            <span>GramVibe</span>
        </div>
        <div class="header-right">
            <div class="energy-badge" title="Энергия">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                <span id="energy-points"><?= (int)$me['energy'] ?></span>
            </div>
            <div class="coins-badge" title="GV-Coin">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#a855f7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                <span id="gv-coins"><?= (int)$me['gv_coins'] ?></span>
            </div>
            <button class="theme-toggle-btn" id="btn-theme" type="button">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <div class="notif-wrapper">
                <button class="notif-btn" id="btn-notifications" type="button">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span class="notif-badge <?= $unreadNotifs == 0 ? 'hidden' : '' ?>" id="notif-badge"><?= $unreadNotifs ?></span>
                </button>
                <div class="notif-dropdown glass hidden" id="notif-dropdown">
                    <div class="notif-header"><strong>🔔 Уведомления</strong><button class="notif-read-all" id="btn-notif-read" type="button">Прочитано</button></div>
                    <div class="notif-list" id="notif-list"></div>
                </div>
            </div>
            <?php if ($me['role'] === 'admin'): ?>
            <a href="admin.php" class="admin-link-btn">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </a>
            <?php endif; ?>
            <img src="<?= getAvatarUrl($me) ?>" alt="ava" class="mini-avatar" onclick="navigate('profile')">
            <a href="logout.php" class="logout-btn">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
        </div>
    </header>

    <!-- ЛЕНТА -->
    <section class="screen active" id="screen-feed">
        <div class="greeting"><h2>Привет, <?= htmlspecialchars($me['full_name']) ?>! 👋</h2><p>@<?= htmlspecialchars($me['username']) ?><?= $myStreak > 0 ? ' · 🔥 серия ' . $myStreak . ' дн.' : '' ?></p></div>
        <button class="create-post-btn pulse-anim" onclick="openCreatePost()" type="button">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Создать пост
        </button>
        <h3 class="section-title">Лента</h3>
        <div id="feed-list" class="feed"></div>
    </section>

    <!-- ЧАТЫ -->
    <section class="screen" id="screen-chats">
        <div class="screen-header"><h2>Чаты</h2><button class="icon-btn" onclick="navigate('search')" type="button">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </button></div>
        <div id="dialogs-list" class="dialogs-list"></div>
        <div id="chat-window" class="chat-window hidden">
            <div class="chat-header glass">
                <button class="back-btn" onclick="closeChat()" type="button">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                </button>
                <img id="chat-partner-avatar" src="" alt="" class="mini-avatar">
                <div class="chat-partner-info"><strong id="chat-partner-name"></strong><small id="chat-partner-status">онлайн</small></div>
            </div>
            <div id="typing-indicator" class="typing-indicator hidden"><span class="typing-dots"><span></span><span></span><span></span></span> печатает...</div>
            <div id="messages-list" class="messages-list"></div>
            <div id="sticker-panel" class="sticker-panel hidden">
                <div class="sticker-tabs" id="sticker-tabs"></div>
                <div class="sticker-grid" id="sticker-grid"></div>
                <button class="ghost-btn small" onclick="navigate('shop')" type="button" style="margin-top:8px;">🛒 Магазин</button>
            </div>
            <form id="message-form" class="message-form" autocomplete="off">
                <input type="hidden" id="msg-receiver" value="">
                <button type="button" class="media-btn sticker-btn" id="btn-stickers">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                </button>
                <button type="button" class="media-btn photo-btn" id="btn-send-photo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                </button>
                <input type="file" id="chat-photo-input" accept="image/*" capture="environment" style="display:none">
                <button type="button" class="media-btn voice-btn" id="btn-record-voice">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
                </button>
                <button type="button" class="media-btn video-btn" id="btn-record-video">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
                </button>
                <input type="text" id="msg-input" placeholder="Сообщение..." autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false">
                <button type="submit" class="send-btn">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                </button>
            </form>
        </div>
    </section>

    <!-- ПОИСК -->
    <section class="screen" id="screen-search">
        <div class="screen-header"><h2>Поиск</h2></div>
        <div class="search-box">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="search-input" placeholder="ID, логин или имя..." autocomplete="off" autocapitalize="off" autocorrect="off">
        </div>
        <div id="search-results" class="search-results"></div>
    </section>

    <!-- ГАРАЖ -->
    <section class="screen" id="screen-garage">
        <div class="screen-header"><h2>
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:6px"><path d="M5 17h14M5 17a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1l2-3h8l2 3h1a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2M5 17v2m14-2v2"/><circle cx="7.5" cy="13" r="1.5"/><circle cx="16.5" cy="13" r="1.5"/></svg>
            Гараж
        </h2></div>
        <div class="garage-card glass">
            <div class="car-display">
                <div class="car-image-wrap">
                    <img src="<?= $carImg ? htmlspecialchars($carImg) : '' ?>" alt="" class="car-image <?= $carImg ? '' : 'hidden' ?>" id="garage-car-img">
                    <span class="car-emoji <?= $carImg ? 'hidden' : '' ?>" id="garage-car-emoji"><?= getCarEmoji($myCar['car_type']) ?></span>
                </div>
                <div class="car-info">
                    <h3 id="garage-car-name"><?= htmlspecialchars(getCarName($myCar['car_type'])) ?></h3>
                    <p class="car-level">Уровень <span id="garage-car-level"><?= (int)$myCar['level'] ?></span> · <span id="garage-car-power"><?= getCarPower($myCar) ?></span> л.с.</p>
                </div>
            </div>
            <div class="car-bars">
                <div class="bar-row"><span>⛽ Топливо</span><div class="bar"><div class="bar-fill fuel" id="bar-fuel" style="width:<?= (int)$myCar['fuel'] ?>%"></div></div><span id="val-fuel"><?= (int)$myCar['fuel'] ?>%</span></div>
                <div class="bar-row"><span>⚙️ Состояние</span><div class="bar"><div class="bar-fill condition" id="bar-condition" style="width:<?= (int)$myCar['condition_pct'] ?>%"></div></div><span id="val-condition"><?= (int)$myCar['condition_pct'] ?>%</span></div>
                <div class="bar-row"><span>🏁 Опыт</span><div class="bar"><div class="bar-fill exp" id="bar-exp" style="width:<?= min(100, (int)$myCar['exp'] / max(1, (int)$myCar['level']) * 100) ?>%"></div></div><span id="val-exp"><?= (int)$myCar['exp'] ?>/<?= (int)$myCar['level'] * 100 ?></span></div>
            </div>
            <div class="car-stats-mini">
                <span>🏆 <span id="garage-wins"><?= (int)$myCar['wins'] ?></span></span>
                <span>🔥 <span id="garage-streak"><?= (int)$myCar['win_streak'] ?></span></span>
                <span>🏁 <span id="garage-races"><?= (int)$myCar['races_total'] ?></span></span>
            </div>
            <h3 class="section-title">🔧 Автосервис</h3>
            <div class="service-shop">
                <button class="service-btn fuel-btn" id="btn-fuel" type="button"> Заправить<br><small>10 💠</small></button>
                <button class="service-btn repair-btn" id="btn-repair" type="button">🔧 Ремонт<br><small>25 💠</small></button>
                <button class="service-btn tune-btn" id="btn-tune" type="button">💨 Тюнинг<br><small>50 💠</small></button>
            </div>
        </div>
        <button class="primary-btn" onclick="navigate('track')" type="button" style="margin-top:16px;"> На трассу!</button>
        <button class="ghost-btn" onclick="navigate('cases')" type="button" style="margin-top:8px;">📦 Кейсы</button>
        <button class="ghost-btn" onclick="navigate('collection')" type="button" style="margin-top:8px;"> Коллекция</button>
    </section>

    <!-- ТРАССА -->
    <section class="screen" id="screen-track">
        <div class="screen-header"><h2>🏁 Гоночная трасса</h2><button class="icon-btn" onclick="navigate('garage')" type="button">🏎️</button></div>
        <div class="track-energy"><span></span><strong id="track-energy"><?= (int)$me['energy'] ?></strong><span>/ 100</span></div>
        <h3 class="section-title">🤖 AI-соперники</h3>
        <p style="color:var(--text-3);font-size:.8rem;margin:-8px 0 12px;">Выбери соперника — чем сложнее, тем больше награда!</p>
        <div id="ai-list" class="ai-list"></div>
        <h3 class="section-title">🗺️ Трассы</h3>
        <div id="tracks-list" class="tracks-list"></div>
    </section>

    <!-- 3D ГОНКА -->
    <section class="screen" id="screen-race">
        <div class="race3d-container">
            <canvas id="race3d-canvas"></canvas>
            <div class="race3d-touch-controls">
                <button class="touch-btn touch-left" id="touch-left" type="button"></button>
                <div class="touch-center">
                    <button class="touch-btn touch-gas" id="touch-gas" type="button">▲</button>
                    <button class="touch-btn touch-brake" id="touch-brake" type="button">▼</button>
                </div>
                <button class="touch-btn touch-right" id="touch-right" type="button">▶</button>
                <button class="touch-btn touch-nitro" id="touch-nitro" type="button">⚡</button>
            </div>
        </div>
        <div class="race3d-hud-top">
            <span id="race3d-track-name">🏙️ Ночной город</span>
            <span id="race3d-weather">☀️ Сухо</span>
        </div>
        <div id="race3d-result" class="race-result hidden"></div>
        <div class="race-actions hidden" id="race3d-actions">
            <button class="primary-btn" id="btn-race-again" type="button">🔄 Ещё гонку</button>
            <button class="ghost-btn" onclick="navigate('garage')" type="button">🏠 В гараж</button>
        </div>
    </section>

    <!-- КЕЙСЫ -->
    <section class="screen" id="screen-cases">
        <div class="screen-header"><h2>📦 Кейсы</h2><button class="icon-btn" onclick="navigate('garage')" type="button">🏎️</button></div>
        <div class="cases-coins"><span></span><strong id="cases-coins"><?= (int)$me['gv_coins'] ?></strong></div>
        <div id="cases-list" class="cases-list"></div>
    </section>

    <!-- ОТКРЫТИЕ КЕЙСА -->
    <section class="screen" id="screen-case-open">
        <div class="case-open-arena">
            <div class="case-spinner" id="case-spinner"></div>
            <div class="case-result hidden" id="case-result"></div>
        </div>
        <div class="case-open-actions hidden" id="case-open-actions">
            <button class="primary-btn" id="btn-case-again" type="button">📦 Ещё кейс</button>
            <button class="ghost-btn" onclick="navigate('collection')" type="button">🚗 Коллекция</button>
            <button class="ghost-btn" onclick="navigate('garage')" type="button"> В гараж</button>
        </div>
    </section>

    <!-- КОЛЛЕКЦИЯ -->
    <section class="screen" id="screen-collection">
        <div class="screen-header"><h2>🚗 Коллекция</h2><button class="icon-btn" onclick="navigate('garage')" type="button">🏎️</button></div>
        <div class="collection-progress"><span id="collection-count">0</span> / 12 собрано</div>
        <div id="collection-grid" class="collection-grid"></div>
    </section>

    <!-- ЧЕМПИОНАТ -->
    <section class="screen" id="screen-championship">
        <div class="screen-header"><h2>🏆 Чемпионат сезона</h2></div>
        <div id="championship-info" class="championship-info"></div>
        <div id="championship-list" class="championship-list"></div>
    </section>

    <!-- МАГАЗИН -->
    <section class="screen" id="screen-shop">
        <div class="screen-header"><h2>🛒 Магазин стикеров</h2><button class="icon-btn" onclick="navigate('garage')" type="button">️</button></div>
        <div class="shop-coins"><span>💠</span><strong id="shop-coins"><?= (int)$me['gv_coins'] ?></strong></div>
        <div id="shop-packs" class="shop-packs"></div>
    </section>

    <!-- ПРОФИЛЬ -->
    <section class="screen" id="screen-profile">
        <div class="screen-header"><h2>Профиль</h2></div>
        <div class="profile-card glass">
            <div class="avatar-wrap">
                <img id="profile-avatar" src="<?= getAvatarUrl($me) ?>" alt="" class="big-avatar">
                <label for="avatar-input" class="avatar-edit-btn">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="white" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </label>
                <input type="file" id="avatar-input" accept="image/*" capture="environment" style="display:none">
            </div>
            <h2 id="profile-name"><?= htmlspecialchars($me['full_name']) ?></h2>
            <p class="profile-username">@<span id="profile-username"><?= htmlspecialchars($me['username']) ?></span> · ID <?= (int)$me['id'] ?></p>
            <p class="profile-streak <?= $myStreak > 0 ? '' : 'hidden' ?>" id="profile-streak">🔥 Серия: <strong id="streak-days"><?= $myStreak ?></strong> дн.</p>
            <div class="profile-bio" id="profile-bio"><?= htmlspecialchars($me['bio'] ?? 'Гоняю на GramVibe 🏎️') ?></div>
            <div class="profile-stats">
                <div class="stat"><strong><?= $postsCount ?></strong><span>Постов</span></div>
                <div class="stat"><strong><?= $friendsCount ?></strong><span>Друзей</span></div>
                <div class="stat"><strong><?= $likesReceived ?></strong><span>Лайков</span></div>
                <div class="stat"><strong><?= (int)$me['gv_coins'] ?></strong><span>💠</span></div>
            </div>
            <button class="primary-btn" onclick="openEditProfile()" type="button" style="margin-top:16px;">✏️ Редактировать профиль</button>
            <?php if ($me['role'] === 'admin'): ?>
            <a href="admin.php" class="ghost-btn admin-panel-btn" style="margin-top:8px; display:block; text-align:center; text-decoration:none;">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:6px"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Открыть админку
            </a>
            <?php endif; ?>
        </div>
        <h3 class="section-title">🏅 Достижения</h3>
        <div id="achievements-grid" class="achievements-grid"></div>
        <h3 class="section-title">Мои посты</h3>
        <div id="my-posts" class="feed"></div>
        <p style="text-align:center;margin-top:20px;"><a href="privacy.php" style="color:var(--text-3);font-size:0.8rem;">📜 Политика конфиденциальности</a></p>
    </section>

    <!-- МОДАЛКИ -->
    <div class="modal-overlay hidden" id="modal-create-post">
        <div class="modal glass fade-in">
            <div class="modal-header"><h3 id="post-modal-title">✏️ Создать пост</h3><button class="close-btn" onclick="closeModal('modal-create-post')" type="button">✕</button></div>
            <input type="hidden" id="edit-post-id" value="">
            <textarea id="post-content" placeholder="Что нового?" rows="4" autocomplete="off"></textarea>
            <div class="post-image-row">
                <button type="button" class="attach-photo-btn" id="btn-attach-photo">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    Фото
                </button>
                <input type="file" id="post-image-input" accept="image/*" capture="environment" style="display:none">
            </div>
            <div id="post-image-preview" class="post-image-preview hidden"><img id="post-image-preview-img" src="" alt=""><button type="button" class="remove-photo-btn" id="btn-remove-photo"></button></div>
            <p class="modal-label">Настроение</p>
            <div class="mood-picker" id="mood-picker">
                <span class="mood active" data-mood="😊">😊</span><span class="mood" data-mood="🔥"></span><span class="mood" data-mood="❤️">❤️</span><span class="mood" data-mood="🤔">🤔</span><span class="mood" data-mood="😎">😎</span><span class="mood" data-mood="">😢</span>
            </div>
            <div class="modal-actions"><button class="ghost-btn" onclick="closeModal('modal-create-post')" type="button">Отмена</button><button class="primary-btn" id="publish-post-btn" type="button">Опубликовать</button></div>
        </div>
    </div>

    <div class="modal-overlay hidden" id="modal-edit-profile">
        <div class="modal glass fade-in">
            <div class="modal-header"><h3>✏️ Редактировать профиль</h3><button class="close-btn" onclick="closeModal('modal-edit-profile')" type="button">✕</button></div>
            <div class="input-group"><span></span><input type="text" id="edit-username" value="<?= htmlspecialchars($me['username']) ?>" autocomplete="off" autocapitalize="off"></div>
            <div class="input-group"><span></span><input type="text" id="edit-fullname" value="<?= htmlspecialchars($me['full_name']) ?>" autocomplete="off"></div>
            <div class="input-group" style="align-items:flex-start;padding:8px 12px;"><span style="padding-top:8px;">💭</span><textarea id="edit-bio" rows="3" style="flex:1;background:transparent;border:none;color:var(--text);resize:vertical;font-family:inherit;" autocomplete="off"><?= htmlspecialchars($me['bio'] ?? '') ?></textarea></div>
            <div class="modal-actions"><button class="ghost-btn" onclick="closeModal('modal-edit-profile')" type="button">Отмена</button><button class="primary-btn" id="save-profile-btn" type="button">Сохранить</button></div>
        </div>
    </div>

    <div class="modal-overlay hidden" id="modal-recorder">
        <div class="modal glass fade-in recorder-modal">
            <div class="modal-header"><h3 id="recorder-title">🎤 Запись</h3><button class="close-btn" onclick="stopRecording(true)" type="button">✕</button></div>
            <div class="recorder-preview">
                <audio id="recorder-audio" controls style="display:none;width:100%;"></audio>
                <video id="recorder-video" playsinline muted style="display:none;width:100%;border-radius:12px;"></video>
                <div id="recorder-placeholder" class="recorder-placeholder"><div class="pulse-ring"></div><span id="recorder-timer">0:00</span></div>
            </div>
            <div class="recorder-controls">
                <button class="record-btn" id="btn-start-record" type="button"><svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="8"/></svg></button>
                <button class="ghost-btn" onclick="stopRecording(true)" type="button">Отмена</button>
                <button class="primary-btn" id="btn-send-record" disabled type="button">➤ Отправить</button>
            </div>
        </div>
    </div>

    <div id="toast-container"></div>

    <!-- НИЖНИЙ БАР -->
    <nav class="bottom-nav glass">
        <a href="#" class="nav-item active" data-screen="feed">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Лента</span>
        </a>
        <a href="#" class="nav-item" data-screen="chats">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span>Чаты</span>
        </a>
        <a href="#" class="nav-item" data-screen="garage">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 17h14M5 17a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1l2-3h8l2 3h1a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2M5 17v2m14-2v2"/><circle cx="7.5" cy="13" r="1.5"/><circle cx="16.5" cy="13" r="1.5"/></svg>
            <span>Гараж</span>
        </a>
        <a href="#" class="nav-item" data-screen="championship">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4a2 2 0 0 1-2-2V5h4m12 4h2a2 2 0 0 0 2-2V5h-4M6 9c0 3.31 2.69 6 6 6s6-2.69 6-6V3H6v6zm6 6v3m-4 3h8"/></svg>
            <span>Топ</span>
        </a>
        <a href="#" class="nav-item" data-screen="profile">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Профиль</span>
        </a>
    </nav>
</div>

<script src="race3d.js?v=2"></script>
<script src="script.js?v=21"></script>
<script src="friends.js?v=1"></script>
</body>
</html>