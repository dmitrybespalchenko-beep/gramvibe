<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: app.php'); exit; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#6d5dfc">
    <meta name="description" content="GramVibe — социальная сеть с гоночной душой. Общайся, гоняй, побеждай.">
    <title>GramVibe — Соцсеть с душой гонщика</title>
    <link rel="icon" type="image/png" href="icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        :root{--primary:#6d5dfc;--primary-2:#8b5cf6;--accent:#a855f7;--bg:#07080d;--panel:rgba(22,24,38,.72);--border:rgba(255,255,255,.07);--text:#f3f4f8;--text-2:#9aa0b4;--text-3:#6b7186;--radius:18px;--glow:0 0 30px rgba(109,93,252,.35)}
        html{scroll-behavior:smooth}
        body{font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--text);overflow-x:hidden;-webkit-font-smoothing:antialiased;line-height:1.6}
        a{text-decoration:none;color:inherit}

        /* ФОН */
        .bg-orbs{position:fixed;inset:0;pointer-events:none;z-index:0;overflow:hidden}
        .bg-orbs .orb{position:absolute;border-radius:50%;filter:blur(100px);opacity:.4}
        .bg-orbs .orb-1{width:500px;height:500px;background:var(--primary);top:-150px;left:-150px;animation:orbFloat 12s ease-in-out infinite}
        .bg-orbs .orb-2{width:400px;height:400px;background:var(--accent);bottom:-100px;right:-100px;animation:orbFloat 15s ease-in-out infinite reverse}
        .bg-orbs .orb-3{width:300px;height:300px;background:#3b82f6;top:50%;left:50%;transform:translate(-50%,-50%);animation:orbFloat 10s ease-in-out infinite 3s}
        @keyframes orbFloat{0%,100%{transform:translate(0,0) scale(1)}33%{transform:translate(30px,-20px) scale(1.05)}66%{transform:translate(-20px,30px) scale(.95)}}

        /* ОБЩЕЕ */
        .container{max-width:1000px;margin:0 auto;padding:0 20px;position:relative;z-index:1}
        .glass{background:var(--panel);backdrop-filter:blur(20px) saturate(140%);-webkit-backdrop-filter:blur(20px) saturate(140%);border:1px solid var(--border)}
        .gradient-text{background:linear-gradient(135deg,#8b7dff,#c084fc,#6d5dfc);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
        .btn-primary{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--primary),var(--primary-2));color:#fff;padding:14px 28px;border-radius:14px;font-weight:600;font-size:1rem;transition:all .3s;border:none;cursor:pointer}
        .btn-primary:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(109,93,252,.4);filter:brightness(1.1)}
        .btn-ghost{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.06);color:var(--text);padding:14px 28px;border-radius:14px;font-weight:600;font-size:1rem;border:1px solid var(--border);transition:all .3s;cursor:pointer}
        .btn-ghost:hover{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);transform:translateY(-2px)}
        .section-title{font-size:clamp(1.6rem,4vw,2.4rem);font-weight:800;text-align:center;margin-bottom:16px}
        .section-sub{text-align:center;color:var(--text-2);font-size:clamp(.9rem,2vw,1.05rem);max-width:550px;margin:0 auto 40px}

        /* АНИМАЦИИ ПОЯВЛЕНИЯ */
        .reveal{opacity:0;transform:translateY(40px);transition:all .7s cubic-bezier(.16,1,.3,1)}
        .reveal.visible{opacity:1;transform:translateY(0)}

        /* ===== HERO ===== */
        .hero{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:60px 20px 40px;position:relative}
        .hero-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(109,93,252,.12);border:1px solid rgba(109,93,252,.25);padding:6px 16px;border-radius:20px;font-size:.8rem;color:var(--text-2);margin-bottom:24px}
        .hero-badge span{color:var(--primary)}
        .hero-car{font-size:clamp(60px,12vw,100px);margin-bottom:16px;display:inline-block;animation:carBounce 3s ease-in-out infinite;filter:drop-shadow(0 20px 40px rgba(109,93,252,.4))}
        @keyframes carBounce{0%,100%{transform:translateY(0) rotate(0)}25%{transform:translateY(-10px) rotate(-2deg)}75%{transform:translateY(5px) rotate(1deg)}}
        .hero h1{font-size:clamp(2.5rem,8vw,4.5rem);font-weight:900;line-height:1.1;margin-bottom:16px;letter-spacing:-.02em}
        .hero .subtitle{font-size:clamp(1rem,2.5vw,1.25rem);color:var(--text-2);max-width:520px;margin:0 auto 28px;line-height:1.6}
        .hero-tags{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:32px}
        .hero-tags span{background:rgba(255,255,255,.05);border:1px solid var(--border);padding:6px 14px;border-radius:20px;font-size:.8rem;color:var(--text-3)}
        .hero-btns{display:flex;gap:12px;flex-wrap:wrap;justify-content:center}
        .hero-btns .btn-primary{padding:16px 36px;font-size:1.1rem}
        .hero-btns .btn-ghost{padding:16px 36px;font-size:1.1rem}
        .scroll-indicator{position:absolute;bottom:24px;left:50%;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center;gap:6px;color:var(--text-3);font-size:.75rem;animation:scrollBounce 2s ease-in-out infinite}
        .scroll-indicator .arrow{font-size:1.2rem}
        @keyframes scrollBounce{0%,100%{transform:translateX(-50%) translateY(0)}50%{transform:translateX(-50%) translateY(8px)}}

        /* ===== ФИШКИ ===== */
        .features{padding:80px 0}
        .features-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
        .feat-card{padding:28px 20px;border-radius:var(--radius);text-align:center;transition:all .3s}
        .feat-card:hover{transform:translateY(-6px);box-shadow:var(--glow);border-color:rgba(109,93,252,.3)}
        .feat-card .icon{font-size:2.8rem;margin-bottom:14px;display:block}
        .feat-card h3{font-size:1.05rem;font-weight:700;margin-bottom:8px}
        .feat-card p{color:var(--text-2);font-size:.85rem;line-height:1.5}

        /* ===== КАК НАЧАТЬ ===== */
        .how{padding:80px 0}
        .steps{display:flex;flex-direction:column;gap:16px;max-width:600px;margin:0 auto}
        .step{display:flex;align-items:center;gap:20px;padding:20px 24px;border-radius:var(--radius);transition:all .3s}
        .step:hover{transform:translateX(6px);border-color:rgba(109,93,252,.3)}
        .step-num{width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-2));color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:800;flex-shrink:0}
        .step-text h3{font-size:1rem;font-weight:700;margin-bottom:2px}
        .step-text p{color:var(--text-2);font-size:.85rem}

        /* ===== ЭКРАНЫ ===== */
        .screens{padding:80px 0}
        .screens-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
        .screen-card{padding:24px 16px;border-radius:var(--radius);text-align:center;transition:all .3s}
        .screen-card:hover{transform:translateY(-4px);box-shadow:var(--glow)}
        .screen-card .s-icon{font-size:2.5rem;margin-bottom:10px;display:block}
        .screen-card h4{font-size:.9rem;font-weight:700;margin-bottom:4px}
        .screen-card p{color:var(--text-3);font-size:.75rem}

        /* ===== ПОЧЕМУ МЫ ===== */
        .why{padding:80px 0}
        .why-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
        .why-item{display:flex;align-items:center;gap:12px;padding:16px;border-radius:14px;font-size:.9rem;font-weight:500;transition:all .3s}
        .why-item:hover{border-color:rgba(109,93,252,.3);transform:translateY(-2px)}
        .why-item .wi-icon{font-size:1.4rem;flex-shrink:0}

        /* ===== CTA ===== */
        .cta{padding:100px 0;text-align:center}
        .cta h2{font-size:clamp(2rem,5vw,3rem);font-weight:900;margin-bottom:12px}
        .cta p{color:var(--text-2);font-size:1.1rem;margin-bottom:32px}
        .cta .btn-primary{padding:18px 44px;font-size:1.15rem}
        .cta .sub-link{display:block;margin-top:16px;color:var(--text-3);font-size:.85rem}
        .cta .sub-link a{color:var(--primary)}

        /* ===== ФУТЕР ===== */
        .footer{text-align:center;padding:30px 20px;border-top:1px solid var(--border);color:var(--text-3);font-size:.8rem}
        .footer a{color:var(--text-2);transition:color .2s}
        .footer a:hover{color:var(--primary)}

        /* ===== АДАПТИВ ===== */
        @media(max-width:768px){
            .features-grid{grid-template-columns:repeat(2,1fr)}
            .screens-row{grid-template-columns:repeat(2,1fr)}
            .why-grid{grid-template-columns:repeat(2,1fr)}
        }
        @media(max-width:480px){
            .features-grid{grid-template-columns:1fr}
            .screens-row{grid-template-columns:1fr 1fr}
            .why-grid{grid-template-columns:1fr}
            .hero-btns{flex-direction:column;width:100%;padding:0 20px}
            .hero-btns .btn-primary,.hero-btns .btn-ghost{width:100%;justify-content:center}
            .step{flex-direction:column;text-align:center;gap:12px}
            .container{padding:0 16px}
            .feat-card{padding:20px 16px}
        }
    </style>
</head>
<body>
    <div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-badge">🌀 <span>Новое поколение соцсетей</span></div>
        <div class="hero-car">🏎️</div>
        <h1 class="gradient-text">GramVibe</h1>
        <p class="subtitle">Социальная сеть с душой гонщика. Общайся с друзьями, собирай машины, гоняй на трассах и побеждай в чемпионате.</p>
        <div class="hero-tags">
            <span>🆓 Бесплатно</span>
            <span>🚫 Без рекламы</span>
            <span>📱 Как приложение</span>
            <span>🌙 Тёмная тема</span>
        </div>
        <div class="hero-btns">
            <a href="auth.php" class="btn-primary">🚀 Начать бесплатно</a>
            <a href="auth.php?tab=login" class="btn-ghost">Войти</a>
        </div>
        <div class="scroll-indicator"><span class="arrow">↓</span><span>Листай вниз</span></div>
    </section>

    <!-- ФИШКИ -->
    <section class="features">
        <div class="container">
            <h2 class="section-title gradient-text reveal">Что внутри</h2>
            <p class="section-sub reveal">Соцсеть + гонки в одном приложении. Такого ещё не было.</p>
            <div class="features-grid">
                <div class="feat-card glass reveal"><span class="icon">🏎️</span><h3>Гараж</h3><p>Собери коллекцию машин. Заправляй, чини, тюнингуй. Каждая тачка прокачивается.</p></div>
                <div class="feat-card glass reveal"><span class="icon">🏁</span><h3>Гонки с нитро</h3><p>4 трассы, погода, анимация в реальном времени. Жми НИТРО в нужный момент!</p></div>
                <div class="feat-card glass reveal"><span class="icon">📦</span><h3>Кейсы</h3><p>Открывай кейсы и выбивай редкие машины. От Common до Mythic!</p></div>
                <div class="feat-card glass reveal"><span class="icon">💬</span><h3>Чаты</h3><p>Голосовые, видеокружки, фото, стикеры. Онлайн-статус. Мгновенные сообщения.</p></div>
                <div class="feat-card glass reveal"><span class="icon">🏆</span><h3>Чемпионат</h3><p>Глобальный рейтинг сезона. 30 дней чтобы попасть в топ-3 и забрать трофей.</p></div>
                <div class="feat-card glass reveal"><span class="icon">⚔️</span><h3>Вызов друга</h3><p>Кидай вызов прямо из чата. Реванш? Гонка начнётся через секунду.</p></div>
            </div>
        </div>
    </section>

    <!-- КАК НАЧАТЬ -->
    <section class="how">
        <div class="container">
            <h2 class="section-title gradient-text reveal">Как начать</h2>
            <p class="section-sub reveal">Три шага — и ты на трассе.</p>
            <div class="steps">
                <div class="step glass reveal"><div class="step-num">1</div><div class="step-text"><h3>Зарегистрируйся</h3><p>Логин + пароль. 10 секунд. Никакого email и телефона.</p></div></div>
                <div class="step glass reveal"><div class="step-num">2</div><div class="step-text"><h3>Выбери машину</h3><p>Седан, кроссовер, такси-болид или F1. Первая машина — бесплатно.</p></div></div>
                <div class="step glass reveal"><div class="step-num">3</div><div class="step-text"><h3>Гоняй и общайся</h3><p>Побеждай в гонках, зарабатывай 💠, открывай кейсы, зови друзей на дуэль.</p></div></div>
            </div>
        </div>
    </section>

    <!-- ЭКРАНЫ -->
    <section class="screens">
        <div class="container">
            <h2 class="section-title gradient-text reveal">Как это выглядит</h2>
            <p class="section-sub reveal">Неоновый дизайн. Тёмная тема. Всё на своих местах.</p>
            <div class="screens-row">
                <div class="screen-card glass reveal"><span class="s-icon">🏎️</span><h4>Гараж</h4><p>Машина, параметры, сервис</p></div>
                <div class="screen-card glass reveal"><span class="s-icon">🏁</span><h4>Гонка</h4><p>Трасса, нитро, финиш</p></div>
                <div class="screen-card glass reveal"><span class="s-icon">🏆</span><h4>Чемпионат</h4><p>Рейтинг, трофеи, таймер</p></div>
                <div class="screen-card glass reveal"><span class="s-icon">📦</span><h4>Кейсы</h4><p>Рулетка, редкости, коллекция</p></div>
            </div>
        </div>
    </section>

    <!-- ПОЧЕМУ МЫ -->
    <section class="why">
        <div class="container">
            <h2 class="section-title gradient-text reveal">Почему GramVibe</h2>
            <p class="section-sub reveal">Без лишнего. Только то, что нужно.</p>
            <div class="why-grid">
                <div class="why-item glass reveal"><span class="wi-icon">🆓</span> Бесплатно навсегда</div>
                <div class="why-item glass reveal"><span class="wi-icon">🚫</span> Никакой рекламы</div>
                <div class="why-item glass reveal"><span class="wi-icon">🔒</span> Данные защищены</div>
                <div class="why-item glass reveal"><span class="wi-icon">⚡</span> Работает как приложение</div>
                <div class="why-item glass reveal"><span class="wi-icon">🌙</span> Тёмная тема по умолчанию</div>
                <div class="why-item glass reveal"><span class="wi-icon">🏎️</span> Уникальная гоночная система</div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="container reveal">
            <h2 class="gradient-text">Готов стать пилотом?</h2>
            <p>Регистрация занимает 10 секунд. Машина уже ждёт в гараже.</p>
            <a href="auth.php" class="btn-primary">🏁 Создать аккаунт бесплатно</a>
            <span class="sub-link">Уже есть аккаунт? <a href="auth.php?tab=login">Войти</a></span>
        </div>
    </section>

    <!-- ФУТЕР -->
    <footer class="footer">
        <p>🌀 GramVibe © 2026 · <a href="privacy.php">Политика конфиденциальности</a> · Сделано с 💜</p>
    </footer>

    <script>
        // Плавное появление при скролле
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, i) => {
                if (entry.isIntersecting) {
                    setTimeout(() => entry.target.classList.add('visible'), i * 80);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    </script>
</body>
</html>