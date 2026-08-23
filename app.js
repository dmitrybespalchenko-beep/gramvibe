// ============================================================
// GramVibe 3.0 — клиентская логика
// ============================================================

const API = 'api.php';
let currentChatPartner = null;
let chatPolling = null;
let feedPolling = null;

// ---------- УТИЛИТЫ ----------
function $(sel, ctx = document) { return ctx.querySelector(sel); }
function $$(sel, ctx = document) { return [...ctx.querySelectorAll(sel)]; }

function hashCode(str) {
    let h = 0;
    for (let i = 0; i < str.length; i++) { h = (h << 5) - h + str.charCodeAt(i); h |= 0; }
    return h;
}

// Аватар: реальное фото или заглушка с инициалами и цветом
function avatarUrl(avatar, name) {
    if (avatar && avatar !== 'default.png') {
        return 'uploads/' + escapeHtml(avatar);
    }
    const colors = ['6d5dfc', 'a855f7', 'ec4899', 'f59e0b', '22c55e', '06b6d4', 'ef4444', '8b5cf6'];
    const color = colors[Math.abs(hashCode(name || 'x')) % colors.length];
    return 'https://ui-avatars.com/api/?name=' + encodeURIComponent(name || '?') +
           '&background=' + color + '&color=fff&size=128&bold=true&format=png';
}

function escapeHtml(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function toast(msg, type = 'info') {
    const container = $('#toast-container');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.textContent = msg;
    container.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => {
        el.classList.remove('show');
        setTimeout(() => el.remove(), 300);
    }, 2800);
}

async function api(action, data = {}, method = 'POST') {
    try {
        if (data instanceof FormData) {
            data.append('action', action);
            const res = await fetch(API, { method: 'POST', body: data });
            return await res.json();
        }
        if (method === 'GET') {
            const qs = new URLSearchParams({ action, ...data }).toString();
            const res = await fetch(API + '?' + qs);
            return await res.json();
        }
        const fd = new FormData();
        fd.append('action', action);
        for (const k in data) fd.append(k, data[k]);
        const res = await fetch(API, { method: 'POST', body: fd });
        return await res.json();
    } catch (e) {
        return { error: 'Ошибка сети: ' + e.message };
    }
}

function updateVibe(points) {
    const el = $('#vibe-points');
    if (el) {
        el.textContent = points;
        el.classList.remove('pop');
        void el.offsetWidth;
        el.classList.add('pop');
    }
}

function timeAgo(dateStr) {
    const d = new Date(String(dateStr).replace(' ', 'T'));
    const diff = (Date.now() - d.getTime()) / 1000;
    if (isNaN(diff)) return '';
    if (diff < 60) return 'только что';
    if (diff < 3600) return Math.floor(diff / 60) + ' мин назад';
    if (diff < 86400) return Math.floor(diff / 3600) + ' ч назад';
    return d.toLocaleDateString('ru-RU');
}

// ---------- НАВИГАЦИЯ ----------
function navigate(screen) {
    $$('.screen').forEach(s => s.classList.remove('active'));
    const target = $('#screen-' + screen);
    if (target) target.classList.add('active');

    $$('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.screen === screen));

    if (screen === 'feed') loadFeed();
    if (screen === 'chats') loadDialogs();
    if (screen === 'profile') loadProfile();
    if (screen === 'minion') loadMinionStats();
    if (screen !== 'chats') closeChat(true);
}

$$('.nav-item').forEach(item => {
    item.addEventListener('click', e => {
        e.preventDefault();
        navigate(item.dataset.screen);
    });
});

// ---------- ЛЕНТА ----------
async function loadFeed() {
    const res = await api('get_feed', {}, 'GET');
    const list = $('#feed-list');
    if (!list) return;
    if (!res.success || !res.posts.length) {
        list.innerHTML = '<p class="empty-hint">Пока нет постов. Будь первым! ✨</p>';
        return;
    }
    list.innerHTML = res.posts.map(p => `
        <article class="post-card glass fade-in">
            <header class="post-header">
                <img src="${avatarUrl(p.avatar, p.full_name)}" alt="" class="mini-avatar">
                <div>
                    <strong>${escapeHtml(p.full_name)}</strong>
                    <small>@${escapeHtml(p.username)} · ${timeAgo(p.created_at)}</small>
                </div>
                <span class="post-mood">${escapeHtml(p.mood)}</span>
            </header>
            <p class="post-content">${escapeHtml(p.content)}</p>
            <footer class="post-footer">
                <button class="like-btn" data-id="${p.id}">
                    ❤️ <span class="like-count">${p.likes}</span>
                </button>
                <span class="post-time">${timeAgo(p.created_at)}</span>
            </footer>
        </article>
    `).join('');

    $$('.like-btn', list).forEach(btn => {
        btn.addEventListener('click', async () => {
            const r = await api('like_post', { post_id: btn.dataset.id });
            if (r.success) {
                btn.querySelector('.like-count').textContent = r.likes;
                btn.classList.add('liked');
                updateVibe(r.points);
                toast('+2 Vibe за лайк ❤️', 'success');
            } else toast(r.error || 'Ошибка', 'error');
        });
    });
}

// ---------- СОЗДАНИЕ ПОСТА ----------
function openCreatePost() {
    $('#post-content').value = '';
    $$('#mood-picker .mood').forEach(m => m.classList.toggle('active', m.dataset.mood === '😊'));
    openModal('modal-create-post');
    setTimeout(() => $('#post-content').focus(), 200);
}

$$('#mood-picker .mood').forEach(m => {
    m.addEventListener('click', () => {
        $$('#mood-picker .mood').forEach(x => x.classList.remove('active'));
        m.classList.add('active');
    });
});

$('#publish-post-btn')?.addEventListener('click', async () => {
    const content = $('#post-content').value.trim();
    const mood = $('#mood-picker .mood.active')?.dataset.mood || '😊';
    if (!content) { toast('Напиши что-нибудь!', 'error'); return; }

    const btn = $('#publish-post-btn');
    btn.disabled = true; btn.textContent = 'Публикуем...';

    const r = await api('create_post', { content, mood });
    btn.disabled = false; btn.textContent = 'Опубликовать';

    if (r.success) {
        closeModal('modal-create-post');
        updateVibe(r.points);
        toast(r.msg, 'success');
        loadFeed();
    } else toast(r.error || 'Ошибка', 'error');
});

// ---------- ЧАТЫ ----------
async function loadDialogs() {
    const res = await api('get_dialogs', {}, 'GET');
    const list = $('#dialogs-list');
    if (!list) return;
    if (!res.success || !res.dialogs.length) {
        list.innerHTML = '<p class="empty-hint">Нет диалогов. Найди друзей через Поиск 🔍</p>';
        return;
    }
    list.innerHTML = res.dialogs.map(d => `
        <div class="dialog-item" data-id="${d.partner_id}">
            <img src="${avatarUrl(d.avatar, d.full_name)}" alt="" class="mini-avatar">
            <div class="dialog-info">
                <strong>${escapeHtml(d.full_name)}</strong>
                <small>${escapeHtml(d.last_message || 'Нет сообщений')}</small>
            </div>
            <div class="dialog-meta">
                <small>${timeAgo(d.last_time)}</small>
                ${d.unread > 0 ? `<span class="unread-badge">${d.unread}</span>` : ''}
            </div>
        </div>
    `).join('');

    $$('.dialog-item', list).forEach(el => {
        el.addEventListener('click', () => openChat(
            el.dataset.id,
            el.querySelector('strong').textContent,
            el.querySelector('img').src
        ));
    });
}

async function openChat(partnerId, name, avatarSrc) {
    currentChatPartner = partnerId;
    $('#chat-partner-name').textContent = name;
    $('#chat-partner-avatar').src = avatarSrc;
    $('#msg-receiver').value = partnerId;
    $('#chat-window').classList.remove('hidden');
    $('#dialogs-list').classList.add('hidden');
    $('#screen-chats .screen-header')?.classList.add('hidden');

    await loadMessages();
    $('#msg-input').focus();

    clearInterval(chatPolling);
    chatPolling = setInterval(loadMessages, 3000);
}

function closeChat(silent = false) {
    currentChatPartner = null;
    clearInterval(chatPolling);
    $('#chat-window')?.classList.add('hidden');
    $('#dialogs-list')?.classList.remove('hidden');
    $('#screen-chats .screen-header')?.classList.remove('hidden');
    if (!silent) loadDialogs();
}

async function loadMessages() {
    if (!currentChatPartner) return;
    const res = await api('get_messages', { partner_id: currentChatPartner }, 'GET');
    const list = $('#messages-list');
    if (!res.success) return;

    const myId = parseInt(document.body.dataset.userId || '0');
    list.innerHTML = res.messages.map(m => `
        <div class="message ${parseInt(m.sender_id) === myId ? 'mine' : 'theirs'}">
            <div class="bubble">${escapeHtml(m.content)}</div>
            <small>${timeAgo(m.created_at)}</small>
        </div>
    `).join('');
    list.scrollTop = list.scrollHeight;
}

$('#message-form')?.addEventListener('submit', async e => {
    e.preventDefault();
    const input = $('#msg-input');
    const content = input.value.trim();
    const receiver = $('#msg-receiver').value;
    if (!content || !receiver) return;

    input.value = '';
    const r = await api('send_message', { receiver_id: receiver, content });
    if (r.success) {
        updateVibe(r.points);
        toast('+1 Vibe за сообщение 💬', 'success');
        loadMessages();
    } else {
        toast(r.error || 'Ошибка', 'error');
        input.value = content;
    }
});

// ---------- ПОИСК ----------
let searchTimer = null;
$('#search-input')?.addEventListener('input', e => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => doSearch(e.target.value.trim()), 250);
});

async function doSearch(q) {
    const box = $('#search-results');
    if (!box) return;
    if (!q) { box.innerHTML = '<p class="empty-hint">Введи ID, логин или имя</p>'; return; }

    const res = await api('search_users', { q }, 'GET');
    if (!res.success || !res.users.length) {
        box.innerHTML = '<p class="empty-hint">Никого не найдено 😔</p>';
        return;
    }
    box.innerHTML = res.users.map(u => `
        <div class="search-user glass">
            <img src="${avatarUrl(u.avatar, u.full_name)}" alt="" class="mini-avatar">
            <div class="su-info">
                <strong>${escapeHtml(u.full_name)}</strong>
                <small>@${escapeHtml(u.username)} · ID ${u.id}</small>
                <p>${escapeHtml(u.bio || '')}</p>
            </div>
            <button class="primary-btn small write-btn"
                data-id="${u.id}"
                data-name="${escapeHtml(u.full_name)}"
                data-ava="${avatarUrl(u.avatar, u.full_name)}">Написать</button>
        </div>
    `).join('');

    $$('.write-btn', box).forEach(b => {
        b.addEventListener('click', () => {
            navigate('chats');
            setTimeout(() => openChat(b.dataset.id, b.dataset.name, b.dataset.ava), 150);
        });
    });
}

// ---------- ПРОФИЛЬ ----------
async function loadProfile() {
    const res = await api('get_me', {}, 'GET');
    if (!res.success) return;
    const u = res.user;
    $('#profile-name').textContent = u.full_name;
    $('#profile-username').textContent = u.username;
    $('#profile-bio').textContent = u.bio || 'Люблю путешествия, музыку и хорошее настроение ✈️';
    $('#profile-avatar').src = avatarUrl(u.avatar, u.full_name);

    const posts = await api('get_feed', {}, 'GET');
    if (posts.success) {
        const mine = posts.posts.filter(p => parseInt(p.user_id) === parseInt(u.id));
        $('#stat-posts').textContent = mine.length;
    }
}

function openEditProfile() {
    $('#edit-username').value = $('#profile-username').textContent;
    $('#edit-fullname').value = $('#profile-name').textContent;
    $('#edit-bio').value = $('#profile-bio').textContent;
    openModal('modal-edit-profile');
}

$('#save-profile-btn')?.addEventListener('click', async () => {
    const r = await api('update_profile', {
        username: $('#edit-username').value.trim(),
        full_name: $('#edit-fullname').value.trim(),
        bio: $('#edit-bio').value.trim()
    });
    if (r.success) {
        closeModal('modal-edit-profile');
        toast(r.msg, 'success');
        loadProfile();
    } else toast(r.error || 'Ошибка', 'error');
});

// ---------- ЗАГРУЗКА АВАТАРКИ ----------
$('#avatar-input')?.addEventListener('change', async e => {
    const file = e.target.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('avatar', file);
    toast('Загружаем...', 'info');
    const r = await api('upload_avatar', fd);
    if (r.success) {
        const newSrc = 'uploads/' + r.avatar + '?t=' + Date.now();
        $('#profile-avatar').src = newSrc;
        const headerAva = $('.header-right .mini-avatar');
        if (headerAva) headerAva.src = newSrc;
        toast('Аватар обновлён ✨', 'success');
    } else toast(r.error || 'Ошибка', 'error');
    e.target.value = '';
});

// ---------- МИНЬОН ----------
function updateMinionUI(d) {
    updateVibe(d.vibe_points);
    $('#bar-happiness').style.width = d.happiness + '%';
    $('#bar-fullness').style.width = d.fullness + '%';
    $('#bar-exp').style.width = d.exp + '%';
    $('#val-happiness').textContent = d.happiness + '%';
    $('#val-fullness').textContent = d.fullness + '%';
    $('#val-exp').textContent = d.exp + '/100';
    const lvlEl = $('.minion-level');
    if (lvlEl) lvlEl.textContent = 'Уровень ' + d.level;
}

$$('.food-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        const r = await api('feed_minion', { food_type: btn.dataset.food });
        btn.disabled = false;
        if (r.success) {
            updateMinionUI(r.data);
            const fig = $('.minion-figure');
            if (fig) { fig.classList.add('eating'); setTimeout(() => fig.classList.remove('eating'), 800); }
            toast('Ням-ням! 🐉', 'success');
            loadMinionStats();
        } else toast(r.error || 'Ошибка', 'error');
    });
});

async function loadMinionStats() {
    const res = await api('get_minion_stats', {}, 'GET');
    const box = $('#minion-stats');
    if (!box || !res.success) return;
    box.innerHTML = res.stats.map((s, i) => `
        <div class="stat-row glass">
            <span class="rank">${i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉' : '#' + (i + 1)}</span>
            <img src="${avatarUrl(s.avatar, s.full_name)}" alt="" class="mini-avatar">
            <div class="sr-info">
                <strong>${escapeHtml(s.full_name)}</strong>
                <small>${escapeHtml(s.name)} · Lvl ${s.level}</small>
            </div>
            <span class="sr-hap">❤️ ${s.happiness}%</span>
        </div>
    `).join('');
}

// ---------- МОДАЛКИ ----------
function openModal(id) { $('#' + id)?.classList.remove('hidden'); }
function closeModal(id) { $('#' + id)?.classList.add('hidden'); }

$$('.modal-overlay').forEach(ov => {
    ov.addEventListener('click', e => { if (e.target === ov) ov.classList.add('hidden'); });
});

// ---------- ИНИЦИАЛИЗАЦИЯ ----------
document.addEventListener('DOMContentLoaded', () => {
    const meta = document.querySelector('meta[name="user-id"]');
    if (meta) document.body.dataset.userId = meta.content;

    loadFeed();

    feedPolling = setInterval(() => {
        if ($('#screen-feed')?.classList.contains('active')) loadFeed();
    }, 15000);
});