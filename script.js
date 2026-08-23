const API='api.php';
let currentChatPartner=null,chatPolling=null,feedPolling=null,lastMessageId=0;
let typingTimeout=null,notifPolling=null,onlinePolling=null;
let mediaRecorder=null,recordedChunks=[],recordingTimer=null,recordingSeconds=0,currentMediaType=null,mediaStream=null;
let myStickerPacks=[],currentStickerPack=0;
let lazyObserver=null,postImageFile=null,editRemoveImage=false,editOriginalImage=null;
let currentCaseId=null;
let race3d=null;
let selectedAiId=0;
let currentRaceTrack='city';
const VAPID_PUBLIC_KEY='BBV0uat5G6kE9wlIMvvtLie7b1XHep1N_sZL9rMAQHqFJm3WJLgj7meoQSve6iopNYTVRGPjcyuEu1Hr7xoH04k';

// ========== УТИЛИТЫ ==========
function $(s,c=document){return c.querySelector(s)}
function $$(s,c=document){return[...c.querySelectorAll(s)]}
function hashCode(s){let h=0;for(let i=0;i<s.length;i++){h=(h<<5)-h+s.charCodeAt(i);h|=0}return h}
function avatarUrl(a,n){if(a&&a!=='default.png')return'uploads/'+escapeHtml(a);const c=['6d5dfc','a855f7','ec4899','f59e0b','22c55e','06b6d4','ef4444','8b5cf6'];return'https://ui-avatars.com/api/?name='+encodeURIComponent(n||'?')+'&background='+c[Math.abs(hashCode(n||'x'))%c.length]+'&color=fff&size=128&bold=true&format=png'}
const AVATAR_PLACEHOLDER="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3C/svg%3E";
function escapeHtml(s){if(s==null)return'';return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')}
function toast(m,t='info'){const c=$('#toast-container');if(!c)return;const e=document.createElement('div');e.className='toast toast-'+t;e.textContent=m;c.appendChild(e);requestAnimationFrame(()=>e.classList.add('show'));setTimeout(()=>{e.classList.remove('show');setTimeout(()=>e.remove(),300)},2800)}
function playSound(){try{const c=new(window.AudioContext||window.webkitAudioContext)(),o=c.createOscillator(),g=c.createGain();o.connect(g);g.connect(c.destination);o.type='sine';o.frequency.setValueAtTime(880,c.currentTime);o.frequency.exponentialRampToValueAtTime(440,c.currentTime+.15);g.gain.setValueAtTime(.3,c.currentTime);g.gain.exponentialRampToValueAtTime(.01,c.currentTime+.3);o.start(c.currentTime);o.stop(c.currentTime+.3)}catch(e){}}
function vibrate(p){if(navigator.vibrate)navigator.vibrate(p)}
async function api(action,data={},method='POST'){try{if(data instanceof FormData){data.append('action',action);return await(await fetch(API,{method:'POST',body:data})).json()}if(method==='GET')return await(await fetch(API+'?'+new URLSearchParams({action,...data}))).json();const fd=new FormData();fd.append('action',action);for(const k in data)fd.append(k,data[k]);return await(await fetch(API,{method:'POST',body:fd})).json()}catch(e){return{error:'Ошибка сети'}}}
function updateHeader(d){if(d.energy!==undefined)$('#energy-points').textContent=d.energy;if(d.gv_coins!==undefined)$('#gv-coins').textContent=d.gv_coins;['#energy-points','#gv-coins'].forEach(s=>{const e=$(s);if(e){e.classList.remove('pop');void e.offsetWidth;e.classList.add('pop')}})}
function timeAgo(d){const dt=new Date(String(d).replace(' ','T')),diff=(Date.now()-dt.getTime())/1000;if(isNaN(diff))return'';if(diff<60)return'только что';if(diff<3600)return Math.floor(diff/60)+' мин';if(diff<86400)return Math.floor(diff/3600)+' ч';return dt.toLocaleDateString('ru-RU')}
function formatTime(s){const m=Math.floor(s/60),sec=s%60;return m+':' +(sec<10?'0':'')+sec}
function openLightbox(src){const o=document.createElement('div');o.className='lightbox-overlay';o.innerHTML=`<img src="${src}"><button class="lightbox-close">✕</button>`;document.body.appendChild(o);o.addEventListener('click',()=>o.remove())}

// ========== НАВИГАЦИЯ ==========
function navigate(screen){
    $$('.screen').forEach(s=>s.classList.remove('active'));
    const t=$('#screen-'+screen);
    if(t){
        t.classList.add('active');
        const wrapper=$('.app-wrapper');
        if(wrapper)wrapper.scrollTop=0;
    }
    $$('.nav-item').forEach(n=>n.classList.toggle('active',n.dataset.screen===screen));
    if(screen==='feed')loadFeed();
    if(screen==='chats'){loadDialogs();startOnlinePolling()}else stopOnlinePolling();
    if(screen==='garage')loadGarage();
    if(screen==='track'){loadTracks();loadAiOpponents();}
    if(screen==='cases')loadCases();
    if(screen==='collection')loadCollection();
    if(screen==='championship')loadChampionship();
    if(screen==='shop')loadShop();
    if(screen==='profile')loadProfile();
    if(screen!=='chats')closeChat(true);
    if(screen!=='race'&&race3d){race3d.destroy();race3d=null}
}
$$('.nav-item').forEach(i=>i.addEventListener('click',e=>{e.preventDefault();navigate(i.dataset.screen)}));

// ========== ИНИЦИАЛИЗАЦИЯ ==========
async function appInit(){
    const r=await api('app_init',{},'GET');
    if(r.success){
        updateHeader({energy:r.user.energy,gv_coins:r.user.gv_coins});
        updateNotifBadge(r.unread);
        if(r.daily&&r.daily.rewarded)toast(`🔥 +${r.daily.reward} 💠 (серия: ${r.daily.streak} дн.)`,'success');
        if(r.new_achievements&&r.new_achievements.length>0)r.new_achievements.forEach(a=>toast(`${a.icon} ${a.name}`,'success'));
    }
}

// ========== УВЕДОМЛЕНИЯ ==========
function updateNotifBadge(c){const b=$('#notif-badge');if(!b)return;b.textContent=c;b.classList.toggle('hidden',c===0)}
$('#btn-notifications')?.addEventListener('click',async()=>{const d=$('#notif-dropdown');if(d.classList.contains('hidden')){d.classList.remove('hidden');await loadNotifications()}else d.classList.add('hidden')});
document.addEventListener('click',e=>{const d=$('#notif-dropdown'),b=$('#btn-notifications');if(d&&!d.classList.contains('hidden')&&!d.contains(e.target)&&!b.contains(e.target))d.classList.add('hidden')});
async function loadNotifications(){const r=await api('get_notifications',{},'GET');const l=$('#notif-list');if(!l||!r.success)return;updateNotifBadge(r.unread);if(!r.notifications.length){l.innerHTML='<p class="empty-hint" style="padding:20px">Нет уведомлений</p>';return}l.innerHTML=r.notifications.map(n=>`<div class="notif-item ${n.is_read==0?'unread':''}" data-post="${n.post_id||''}"><img src="${AVATAR_PLACEHOLDER}" data-src="${n.from_avatar?avatarUrl(n.from_avatar,n.from_name):''}" class="mini-avatar" style="${!n.from_avatar?'visibility:hidden':''}"><div class="notif-content"><p>${escapeHtml(n.message)}</p><small>${timeAgo(n.created_at)}</small></div></div>`).join('');observeLazy(l);$$('.notif-item',l).forEach(el=>el.addEventListener('click',()=>{const p=el.dataset.post;if(p){navigate('feed');setTimeout(()=>{const c=$(`.post-card[data-id="${p}"]`);if(c)c.scrollIntoView({behavior:'smooth',block:'center'})},300)}$('#notif-dropdown').classList.add('hidden')}))}
$('#btn-notif-read')?.addEventListener('click',async()=>{await api('mark_notifications_read',{});updateNotifBadge(0);$$('.notif-item.unread').forEach(e=>e.classList.remove('unread'));toast('Прочитано ✓','success')});
function startNotifPolling(){notifPolling=setInterval(async()=>{const r=await api('get_notifications',{},'GET');if(r.success&&r.unread>0){const b=$('#notif-badge'),cur=parseInt(b?.textContent||'0');if(r.unread>cur){updateNotifBadge(r.unread);playSound();vibrate([100])}}},15000)}

// ========== ОНЛАЙН ==========
async function refreshPartnerStatus(){if(!currentChatPartner)return;const r=await api('get_online_status',{partner_id:currentChatPartner},'GET');if(r.success){const s=$('#chat-partner-status');if(s){s.textContent=r.status;s.classList.toggle('online',r.online)}}}
function startOnlinePolling(){stopOnlinePolling();onlinePolling=setInterval(()=>{if($('#screen-chats')?.classList.contains('active'))loadDialogsSilent();if(currentChatPartner)refreshPartnerStatus()},20000)}
function stopOnlinePolling(){if(onlinePolling){clearInterval(onlinePolling);onlinePolling=null}}
async function loadDialogsSilent(){const r=await api('get_dialogs',{},'GET');if(!r.success)return;r.dialogs.forEach(d=>{const dot=$(`.dialog-item[data-id="${d.partner_id}"] .online-dot`);if(dot)dot.classList.toggle('show',!!d.online)})}

// ========== ЛЕНТА ==========
async function loadFeed(){if($('.comments-section:not(.hidden)')||!$('#modal-create-post')?.classList.contains('hidden'))return;const r=await api('get_feed',{},'GET');const l=$('#feed-list');if(!l)return;if(!r.success||!r.posts.length){l.innerHTML='<p class="empty-hint">Пока нет постов </p>';return}renderPosts(r.posts,l)}
function renderPosts(posts,container){
    const myId=parseInt(document.body.dataset.userId||'0');
    container.innerHTML=posts.map(p=>{const mine=parseInt(p.user_id)===myId;const act=mine?`<div class="post-actions"><button class="post-action-btn edit-post-btn" data-id="${p.id}" data-content="${escapeHtml(p.content)}" data-mood="${escapeHtml(p.mood)}" data-image="${escapeHtml(p.image||'')}">✏️</button><button class="post-action-btn delete-post-btn" data-id="${p.id}">️</button></div>`:'';const img=p.image?`<div class="post-image"><img src="${AVATAR_PLACEHOLDER}" data-src="uploads/posts/${escapeHtml(p.image)}" class="post-photo"></div>`:'';return`<article class="post-card glass fade-in" data-id="${p.id}"><header class="post-header"><img src="${AVATAR_PLACEHOLDER}" data-src="${avatarUrl(p.avatar,p.full_name)}" class="mini-avatar post-avatar-clickable" data-userid="${p.user_id}" data-name="${escapeHtml(p.full_name)}" data-username="${escapeHtml(p.username)}" data-avatar="${escapeHtml(p.avatar||'')}"><div><strong>${escapeHtml(p.full_name)}</strong><small>@${escapeHtml(p.username)} · ${timeAgo(p.created_at)}</small></div><span class="post-mood">${escapeHtml(p.mood)}</span>${act}</header><p class="post-content">${escapeHtml(p.content)}</p>${img}<footer class="post-footer"><button class="like-btn ${p.liked_by_me?'liked':''}" data-id="${p.id}" data-liked="${p.liked_by_me||0}"><span class="like-icon">${p.liked_by_me?'❤️':''}</span> <span class="like-count">${p.likes}</span></button><button class="comment-toggle-btn" data-id="${p.id}"> <span class="comment-count">${p.comments_count||0}</span></button><span class="post-time">${timeAgo(p.created_at)}</span></footer><div class="comments-section hidden" id="comments-${p.id}"><div class="comments-list" id="comments-list-${p.id}"></div><form class="comment-form" data-post-id="${p.id}"><input type="text" class="comment-input" placeholder="Комментарий..." autocomplete="off"><button type="submit" class="comment-send-btn">➤</button></form></div></article>`}).join('');
    observeLazy(container);
    $$('.post-photo',container).forEach(i=>i.addEventListener('click',()=>openLightbox(i.dataset.src||i.src)));
    $$('.like-btn',container).forEach(b=>{
        b.addEventListener('click',async()=>{
            const r=await api('like_post',{post_id:b.dataset.id});
            if(r.success){
                b.querySelector('.like-count').textContent=r.likes;
                if(r.liked){b.classList.add('liked');b.querySelector('.like-icon').textContent='❤️';updateHeader({gv_coins:r.points});toast('+2 💠','success');vibrate([50]);}
                else{b.classList.remove('liked');b.querySelector('.like-icon').textContent='';toast('Лайк снят','info');}
            }else toast(r.error||'Ошибка','error');
        });
    });
    $$('.edit-post-btn',container).forEach(b=>b.addEventListener('click',()=>openEditPost(parseInt(b.dataset.id),b.dataset.content,b.dataset.mood,b.dataset.image)));
    $$('.delete-post-btn',container).forEach(b=>b.addEventListener('click',()=>deletePost(parseInt(b.dataset.id))));
    $$('.comment-toggle-btn',container).forEach(b=>b.addEventListener('click',()=>{const s=$(`#comments-${b.dataset.id}`);if(s){s.classList.toggle('hidden');if(!s.classList.contains('hidden'))loadComments(b.dataset.id)}}));
    $$('.comment-form',container).forEach(f=>f.addEventListener('submit',async e=>{e.preventDefault();const inp=f.querySelector('.comment-input'),c=inp.value.trim(),pid=f.dataset.postId;if(!c||!pid)return;inp.value='';const r=await api('add_comment',{post_id:pid,content:c});if(r.success){updateHeader({gv_coins:r.points});toast(r.msg,'success');loadComments(pid);const ce=container.querySelector(`.comment-toggle-btn[data-id="${pid}"] .comment-count`);if(ce)ce.textContent=parseInt(ce.textContent)+1}else toast(r.error||'Ошибка','error')}))
}
async function loadComments(pid){const r=await api('get_comments',{post_id:pid},'GET');const l=$(`#comments-list-${pid}`);if(!l||!r.success)return;if(!r.comments.length){l.innerHTML='<p class="empty-hint" style="padding:10px">Нет комментариев</p>';return}l.innerHTML=r.comments.map(c=>`<div class="comment-item"><img src="${AVATAR_PLACEHOLDER}" data-src="${avatarUrl(c.avatar,c.full_name)}" class="mini-avatar" style="width:28px;height:28px"><div class="comment-body"><strong>${escapeHtml(c.full_name)}</strong><p>${escapeHtml(c.content)}</p><small>${timeAgo(c.created_at)}</small></div></div>`).join('');observeLazy(l)}

// ========== ПОСТЫ ==========
function resetPostImage(){postImageFile=null;editRemoveImage=false;editOriginalImage=null;$('#post-image-input').value='';$('#post-image-preview').classList.add('hidden');$('#post-image-preview-img').src=''}
function showPostPreview(s){$('#post-image-preview-img').src=s;$('#post-image-preview').classList.remove('hidden')}
function openCreatePost(){$('#post-modal-title').textContent='✏️ Создать пост';$('#publish-post-btn').textContent='Опубликовать';$('#edit-post-id').value='';$('#post-content').value='';resetPostImage();$$('#mood-picker .mood').forEach(m=>m.classList.toggle('active',m.dataset.mood==='😊'));openModal('modal-create-post');setTimeout(()=>$('#post-content').focus(),200)}
function openEditPost(id,content,mood,image){$('#post-modal-title').textContent='✏️ Редактировать';$('#publish-post-btn').textContent='Сохранить';$('#edit-post-id').value=id;$('#post-content').value=content;resetPostImage();editOriginalImage=image||null;if(editOriginalImage)showPostPreview('uploads/posts/'+editOriginalImage);$$('#mood-picker .mood').forEach(m=>m.classList.toggle('active',m.dataset.mood===mood));openModal('modal-create-post');setTimeout(()=>$('#post-content').focus(),200)}
async function deletePost(id){if(!confirm('Удалить пост?'))return;const r=await api('delete_post',{post_id:id});if(r.success){toast(r.msg,'success');const c=$(`.delete-post-btn[data-id="${id}"]`)?.closest('.post-card');if(c){c.style.opacity='0';c.style.transform='scale(0.9)';c.style.transition='all .3s';setTimeout(()=>c.remove(),300)}if($('#screen-profile').classList.contains('active'))setTimeout(loadProfile,350)}else toast(r.error||'Ошибка','error')}
$$('#mood-picker .mood').forEach(m=>m.addEventListener('click',()=>{$$('#mood-picker .mood').forEach(x=>x.classList.remove('active'));m.classList.add('active')}));
$('#btn-attach-photo')?.addEventListener('click',()=>$('#post-image-input').click());
$('#post-image-input')?.addEventListener('change',e=>{const f=e.target.files[0];if(!f)return;if(!f.type.startsWith('image/')){toast('Выбери фото','error');e.target.value='';return}if(f.size>8*1024*1024){toast('Макс 8 МБ','error');e.target.value='';return}postImageFile=f;editRemoveImage=false;showPostPreview(URL.createObjectURL(f))});
$('#btn-remove-photo')?.addEventListener('click',()=>{postImageFile=null;if(editOriginalImage)editRemoveImage=true;$('#post-image-input').value='';$('#post-image-preview').classList.add('hidden');$('#post-image-preview-img').src=''});
$('#publish-post-btn')?.addEventListener('click',async()=>{const c=$('#post-content').value.trim(),m=$('#mood-picker .mood.active')?.dataset.mood||'😊',eid=$('#edit-post-id').value;if(!c&&!postImageFile&&!editOriginalImage){toast('Напиши что-нибудь!','error');return}const btn=$('#publish-post-btn'),orig=btn.textContent;btn.disabled=true;btn.textContent=eid?'Сохраняем...':'Публикуем...';const fd=new FormData();fd.append('content',c);fd.append('mood',m);if(postImageFile)fd.append('image',postImageFile);if(eid){fd.append('post_id',eid);if(editRemoveImage&&!postImageFile)fd.append('remove_image','1')}const r=await api(eid?'edit_post':'create_post',fd);btn.disabled=false;btn.textContent=orig;if(r.success){closeModal('modal-create-post');resetPostImage();if(r.points!==undefined)updateHeader({gv_coins:r.points});toast(r.msg,'success');loadFeed();if($('#screen-profile').classList.contains('active'))loadProfile()}else toast(r.error||'Ошибка','error')});

// ========== ЧАТЫ ==========
async function loadDialogs(){const r=await api('get_dialogs',{},'GET');const l=$('#dialogs-list');if(!l)return;if(!r.success||!r.dialogs.length){l.innerHTML='<p class="empty-hint">Нет диалогов 🔍</p>';return}l.innerHTML=r.dialogs.map(d=>`<div class="dialog-item" data-id="${d.partner_id}"><div class="avatar-wrap-mini"><img src="${AVATAR_PLACEHOLDER}" data-src="${avatarUrl(d.avatar,d.full_name)}" class="mini-avatar"><span class="online-dot ${d.online?'show':''}"></span></div><div class="dialog-info"><strong>${escapeHtml(d.full_name)}</strong><small>${escapeHtml(d.last_message||'')}</small></div><div class="dialog-meta"><small>${timeAgo(d.last_time)}</small>${d.unread>0?`<span class="unread-badge">${d.unread}</span>`:''}</div></div>`).join('');observeLazy(l);$$('.dialog-item',l).forEach(el=>el.addEventListener('click',()=>openChat(el.dataset.id,el.querySelector('strong').textContent,el.querySelector('img').src)))}

async function openChat(pid,name,ava){
    if(currentChatPartner===parseInt(pid)) return;
    currentChatPartner=parseInt(pid);
    $('#chat-partner-name').textContent=name;
    $('#chat-partner-avatar').src=ava;
    $('#msg-receiver').value=pid;
    $('#chat-window').classList.remove('hidden');
    $('#dialogs-list').classList.add('hidden');
    $('#screen-chats .screen-header')?.classList.add('hidden');
    $('#sticker-panel').classList.add('hidden');
    $('#typing-indicator').classList.add('hidden');
    $('#messages-list').innerHTML='';
    const r=await api('get_messages',{partner_id:pid},'GET');
    if(r.success){lastMessageId=r.last_id||0;renderMessages(r.messages)}
    $('#msg-input').focus();
    clearTimeout(chatPolling);
    startLongPolling();
    refreshPartnerStatus();
}

function renderMessages(msgs){
    const l=$('#messages-list');
    if(!l) return;
    const myId=parseInt(document.body.dataset.userId||'0');
    msgs.forEach(m=>{
        if(l.querySelector(`[data-msg-id="${m.id}"]`)) return;
        let h='';
        if(m.media_type==='voice'&&m.media_url) h=`<audio controls src="uploads/media/${escapeHtml(m.media_url)}" class="msg-audio"></audio>`;
        else if(m.media_type==='video'&&m.media_url) h=`<video controls playsinline src="uploads/media/${escapeHtml(m.media_url)}" class="msg-video-circle"></video>`;
        else if(m.media_type==='photo'&&m.media_url) h=`<img src="uploads/media/${escapeHtml(m.media_url)}" class="msg-photo" data-full="uploads/media/${escapeHtml(m.media_url)}">`;
        else if(m.media_type==='sticker'){
            if(m.media_url) h=`<img src="uploads/stickers/${escapeHtml(m.media_url)}" class="msg-sticker-img" alt="sticker">`;
            else h=`<div class="msg-sticker">${m.sticker_emoji||'🎁'}</div>`;
        }
        else h=`<div class="bubble">${escapeHtml(m.content)}</div>`;
        const d=document.createElement('div');
        d.className=`message ${parseInt(m.sender_id)===myId?'mine':'theirs'} fade-in`;
        d.setAttribute('data-msg-id', m.id);
        d.innerHTML=h+`<small>${timeAgo(m.created_at)}</small>`;
        l.appendChild(d);
    });
    $$('.msg-photo',l).forEach(i=>{if(!i.dataset.bound){i.dataset.bound='1';i.addEventListener('click',()=>openLightbox(i.dataset.full))}});
    l.scrollTop=l.scrollHeight;
}

async function startLongPolling(){
    if(!currentChatPartner) return;
    try{
        const r=await api('poll_messages',{partner_id:currentChatPartner,last_id:lastMessageId},'GET');
        if(r.success){
            if(r.messages&&r.messages.length>0){
                renderMessages(r.messages);
                lastMessageId=r.last_id;
                playSound();
                vibrate([50]);
                $('#typing-indicator').classList.add('hidden');
            }
            if(r.typing){$('#typing-indicator').classList.remove('hidden');$('#messages-list').scrollTop=$('#messages-list').scrollHeight}
            else $('#typing-indicator').classList.add('hidden');
        }
    } catch(e){}
    if(currentChatPartner) chatPolling=setTimeout(startLongPolling,100);
}

function closeChat(silent=false){
    currentChatPartner=null;
    clearTimeout(chatPolling);
    lastMessageId=0;
    $('#chat-window')?.classList.add('hidden');
    $('#dialogs-list')?.classList.remove('hidden');
    $('#screen-chats .screen-header')?.classList.remove('hidden');
    $('#sticker-panel').classList.add('hidden');
    $('#typing-indicator').classList.add('hidden');
    if(!silent) loadDialogs();
}

$('#message-form')?.addEventListener('submit',async e=>{e.preventDefault();const inp=$('#msg-input'),c=inp.value.trim(),recv=$('#msg-receiver').value;if(!c||!recv)return;inp.value='';const r=await api('send_message',{receiver_id:recv,content:c});if(r.success)updateHeader({gv_coins:r.points});else{toast(r.error||'Ошибка','error');inp.value=c}});
$('#msg-input')?.addEventListener('input',()=>{const recv=$('#msg-receiver').value;if(!recv)return;clearTimeout(typingTimeout);api('send_typing',{receiver_id:recv});typingTimeout=setTimeout(()=>{},3000)});

$('#btn-send-photo')?.addEventListener('click',()=>$('#chat-photo-input').click());
$('#chat-photo-input')?.addEventListener('change',async e=>{const f=e.target.files[0];if(!f)return;const recv=$('#msg-receiver').value;if(!recv){toast('Открой чат','error');e.target.value='';return}if(!f.type.startsWith('image/')){toast('Выбери фото','error');e.target.value='';return}if(f.size>8*1024*1024){toast('Макс 8 МБ','error');e.target.value='';return}const fd=new FormData();fd.append('media',f);fd.append('media_type','photo');fd.append('receiver_id',recv);toast('Отправляем...','info');const r=await api('send_media',fd);if(r.success){updateHeader({gv_coins:r.points});toast('Фото отправлено! 🖼️','success')}else toast(r.error||'Ошибка','error');e.target.value=''});

// ========== СТИКЕРЫ ==========
$('#btn-stickers')?.addEventListener('click',async()=>{const p=$('#sticker-panel');if(p.classList.contains('hidden')){p.classList.remove('hidden');await loadMyStickers()}else p.classList.add('hidden')});

async function loadMyStickers(){
    const r=await api('get_my_stickers',{},'GET');
    if(!r.success||!r.packs.length){$('#sticker-tabs').innerHTML='<p class="empty-hint">Нет стикеров</p>';$('#sticker-grid').innerHTML='';return}
    myStickerPacks=r.packs;
    currentStickerPack=0;
    $('#sticker-tabs').innerHTML=myStickerPacks.map((p,i)=>`<button class="sticker-tab ${i===0?'active':''}" data-pack="${i}">${escapeHtml(p.name)}</button>`).join('');
    $$('.sticker-tab').forEach(t=>t.addEventListener('click',()=>{$$('.sticker-tab').forEach(x=>x.classList.remove('active'));t.classList.add('active');currentStickerPack=parseInt(t.dataset.pack);renderStickerGrid()}));
    renderStickerGrid();
}

function renderStickerGrid(){
    const p=myStickerPacks[currentStickerPack];
    if(!p||!p.stickers.length){$('#sticker-grid').innerHTML='<p class="empty-hint">Пусто</p>';return}
    $('#sticker-grid').innerHTML=p.stickers.map(s=>{
        if(s.image) return `<button class="sticker-item sticker-img-btn" data-id="${s.id}"><img src="uploads/stickers/${escapeHtml(s.image)}" alt="${escapeHtml(s.emoji||'')}"></button>`;
        return `<button class="sticker-item" data-id="${s.id}">${s.emoji||''}</button>`;
    }).join('');
    $$('.sticker-item', $('#sticker-grid')).forEach(b=>b.addEventListener('click',()=>sendSticker(parseInt(b.dataset.id))));
}

async function sendSticker(id){
    const recv=$('#msg-receiver').value;
    if(!recv) return;
    const r=await api('send_sticker',{receiver_id:recv,sticker_id:id});
    if(r.success){updateHeader({gv_coins:r.points});toast('Стикер! 🎁','success');$('#sticker-panel').classList.add('hidden')}
    else toast(r.error||'Ошибка','error');
}

// ========== ЗАПИСЬ ==========
$('#btn-record-voice')?.addEventListener('click',()=>startRecording('voice'));
$('#btn-record-video')?.addEventListener('click',()=>startRecording('video'));

async function startRecording(type){
    if(!navigator.mediaDevices){toast('Не поддерживается','error');return}
    currentMediaType=type;
    recordedChunks=[];
    recordingSeconds=0;
    $('#recorder-title').textContent=type==='voice'?'🎤 Голос':'🎥 Видео';
    const btn=type==='voice'?$('#btn-record-voice'):$('#btn-record-video');
    btn.classList.add('recording');
    try{
        const cons=type==='voice'?{audio:true}:{audio:true,video:{width:{ideal:320},height:{ideal:320}}};
        mediaStream=await navigator.mediaDevices.getUserMedia(cons);
        if(type==='video'){
            const v=$('#recorder-video');
            v.srcObject=mediaStream;
            v.style.display='block';
            $('#recorder-audio').style.display='none';
            $('#recorder-placeholder').style.display='none';
            await v.play();
        } else {
            $('#recorder-audio').style.display='none';
            $('#recorder-video').style.display='none';
            $('#recorder-placeholder').style.display='flex';
        }
        let mime=type==='voice'?'audio/webm':'video/webm';
        if(!MediaRecorder.isTypeSupported(mime)) mime='';
        mediaRecorder=new MediaRecorder(mediaStream,mime?{mimeType:mime}:{});
        mediaRecorder.ondataavailable=e=>{if(e.data&&e.data.size>0)recordedChunks.push(e.data)};
        mediaRecorder.onstop=()=>{
            if(mediaStream) mediaStream.getTracks().forEach(t=>t.stop());
            if(!recordedChunks.length){toast('Пусто','error');stopRecording(true);return}
            const blob=new Blob(recordedChunks,{type:mime||'audio/webm'}),url=URL.createObjectURL(blob);
            if(type==='voice'){
                const a=$('#recorder-audio');
                a.src=url;
                a.style.display='block';
                $('#recorder-placeholder').style.display='none';
            } else {
                const v=$('#recorder-video');
                v.srcObject=null;
                v.src=url;
                v.controls=true;
                v.muted=false;
            }
            $('#btn-start-record').style.display='none';
            $('#btn-send-record').disabled=false;
            $('#btn-send-record').onclick=()=>sendMedia(blob,type);
        };
        mediaRecorder.start(1000);
        recordingTimer=setInterval(()=>{
            recordingSeconds++;
            $('#recorder-timer').textContent=formatTime(recordingSeconds);
            if(recordingSeconds>=60){mediaRecorder.stop();clearInterval(recordingTimer)}
        },1000);
        $('#btn-start-record').style.display='flex';
        $('#btn-send-record').disabled=true;
        $('#recorder-timer').textContent='0:00';
        openModal('modal-recorder');
    } catch(err){
        btn.classList.remove('recording');
        toast('Ошибка: '+err.message,'error');
    }
}

$('#btn-start-record')?.addEventListener('click',()=>{
    if(mediaRecorder&&mediaRecorder.state==='recording'){
        mediaRecorder.stop();
        clearInterval(recordingTimer);
        $('#btn-start-record').classList.add('recording');
    }
});

function stopRecording(cancel=false){
    $('#btn-record-voice')?.classList.remove('recording');
    $('#btn-record-video')?.classList.remove('recording');
    if(cancel){
        if(mediaRecorder&&mediaRecorder.state==='recording') mediaRecorder.stop();
        if(mediaStream) mediaStream.getTracks().forEach(t=>t.stop());
        clearInterval(recordingTimer);
    }
    closeModal('modal-recorder');
    setTimeout(()=>{
        $('#recorder-audio').style.display='none';
        $('#recorder-video').style.display='none';
        $('#recorder-placeholder').style.display='flex';
        $('#btn-start-record').style.display='flex';
        $('#btn-start-record').classList.remove('recording');
        $('#recorder-timer').textContent='0:00';
        recordedChunks=[];
    },300);
}

async function sendMedia(blob,type){
    const recv=$('#msg-receiver').value;
    if(!recv) return;
    const fd=new FormData();
    fd.append('media',blob,type+'_'+Date.now()+'.webm');
    fd.append('media_type',type);
    fd.append('receiver_id',recv);
    $('#btn-send-record').disabled=true;
    $('#btn-send-record').textContent='Отправка...';
    try{
        const r=await api('send_media',fd);
        if(r.success){updateHeader({gv_coins:r.points});toast(type==='voice'?'Голос отправлен! 🎤':'Видео отправлено! 🎥','success');stopRecording(false)}
        else{toast(r.error||'Ошибка','error');$('#btn-send-record').disabled=false}
    } catch(e){toast('Ошибка','error');$('#btn-send-record').disabled=false}
}

// ========== ГАРАЖ ==========
async function loadGarage(){
    const r=await api('get_garage',{},'GET');
    if(!r.success) return;
    const c=r.car;
    const img=$('#garage-car-img'),emo=$('#garage-car-emoji');
    if(c.image){img.src=c.image;img.classList.remove('hidden');if(emo) emo.classList.add('hidden')}
    else{img.classList.add('hidden');if(emo){emo.classList.remove('hidden');emo.textContent=getCarEmojiLocal(c.car_type)}}
    $('#garage-car-name').textContent=c.name||getCarNameLocal(c.car_type);
    $('#garage-car-level').textContent=c.level;
    $('#garage-car-power').textContent=r.power;
    $('#bar-fuel').style.width=c.fuel+'%';$('#val-fuel').textContent=c.fuel+'%';
    $('#bar-condition').style.width=c.condition_pct+'%';$('#val-condition').textContent=c.condition_pct+'%';
    const expNeeded=c.level*100;
    $('#bar-exp').style.width=Math.min(100,c.exp/expNeeded*100)+'%';$('#val-exp').textContent=c.exp+'/'+expNeeded;
    $('#garage-wins').textContent=c.wins;
    $('#garage-streak').textContent=c.win_streak;
    $('#garage-races').textContent=c.races_total;
    updateHeader({energy:r.energy,gv_coins:r.coins});
}

function getCarEmojiLocal(t){return{sedan:'🚗',suv:'🚙',taxi:'🚕',pickup:'🛻',sport:'🏎️',police:'',f1:'🏎️',firetruck:'🚒',cyber:'👾',ufo:'🛸',drift:'',monster:'🛻'}[t]||'🚗'}
function getCarNameLocal(t){return{sedan:'LADA Vesta Sport',suv:'Toyota RAV4',taxi:'NYC Yellow Cab',pickup:'Ford F-150 Raptor',sport:'Porsche 911 Turbo',police:'Dodge Charger Pursuit',f1:'Ferrari SF90',firetruck:'Rosenbauer Panther',cyber:'DeLorean DMC-12',ufo:'Tesla Cybertruck UFO',drift:'Nissan Silvia S15',monster:'Monster Jam Grave Digger'}[t]||'Машина'}

$('#btn-fuel')?.addEventListener('click',async()=>{const r=await api('fuel_car',{});if(r.success){toast(r.msg,'success');updateHeader({gv_coins:r.coins});loadGarage()}else toast(r.error||'Ошибка','error')});
$('#btn-repair')?.addEventListener('click',async()=>{const r=await api('repair_car',{});if(r.success){toast(r.msg,'success');updateHeader({gv_coins:r.coins});loadGarage()}else toast(r.error||'Ошибка','error')});
$('#btn-tune')?.addEventListener('click',async()=>{const r=await api('tune_car',{});if(r.success){toast(r.msg,'success');updateHeader({gv_coins:r.coins});loadGarage()}else toast(r.error||'Ошибка','error')});

// ========== ТРАССЫ ==========
async function loadTracks(){
    const r=await api('get_tracks',{},'GET');
    if(!r.success) return;
    $('#track-energy').textContent=r.energy;
    const list=$('#tracks-list');
    list.innerHTML=Object.entries(r.tracks).map(([key,t])=>`<div class="track-card glass ${t.locked?'locked':''}" data-track="${key}"><div class="track-emoji">${t.emoji}</div><div class="track-info"><strong>${t.name}</strong><small>${t.desc}</small><small>Награда: x${t.reward_mult}</small></div>${t.locked?`<span class="track-lock">🔒 Lvl ${t.min_level}</span>`:`<button class="primary-btn small race-btn" data-track="${key}">🎲 Случайный соперник</button>`}</div>`).join('');
    $$('.race-btn',list).forEach(b=>b.addEventListener('click',()=>{selectedAiId=0;startRace(b.dataset.track)}));
}

async function loadAiOpponents(){
    const r=await api('get_ai_opponents',{},'GET');
    if(!r.success) return;
    const list=$('#ai-list');
    if(!list) return;
    list.innerHTML=r.ai.map(ai=>{
        const diffLabel={easy:'🟢 Новичок',medium:'🟡 Любитель',hard:'🟠 Профи',legend:'🔴 Легенда',boss:'💀 Босс'}[ai.difficulty]||ai.difficulty;
        return`<div class="ai-card glass ${ai.locked?'locked':''}" style="--ai-color:${ai.color}"><div class="ai-emoji">${ai.emoji}</div><div class="ai-info"><strong>${escapeHtml(ai.name)}</strong><small>${diffLabel}</small><small>${escapeHtml(ai.description)}</small><small> ~${ai.est_power} л.с. · Награда x${ai.reward_mult}</small></div>${ai.locked?`<span class="ai-lock">🔒 Lvl ${ai.min_player_level}</span>`:`<button class="primary-btn small ai-race-btn" data-id="${ai.id}">⚔️ Вызов</button>`}</div>`;
    }).join('');
    $$('.ai-race-btn',list).forEach(b=>b.addEventListener('click',()=>{selectedAiId=parseInt(b.dataset.id);startRace('city')}));
}

// ========== 3D ГОНКА ==========
async function startRace(track) {
    currentRaceTrack = track;
    selectedAiId = 0;
    
    $$('.screen').forEach(s => s.classList.remove('active'));
    const raceScreen = $('#screen-race');
    if (raceScreen) raceScreen.classList.add('active');
    $$('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.screen === 'race'));
    
    $('#race3d-result').classList.add('hidden');
    $('#race3d-actions').classList.add('hidden');
    
    const canvas = $('#race3d-canvas');
    if (!canvas) {
        toast('Ошибка: canvas не найден', 'error');
        return;
    }
    
    await new Promise(r => setTimeout(r, 100));
    
    const result = await api('start_race', { track: track, nitro: '0', ai_id: '0' });
    if (!result || !result.success) {
        toast(result?.error || 'Ошибка гонки', 'error');
        navigate('garage');
        return;
    }
    
    $('#race3d-track-name').textContent = result.track.emoji + ' ' + result.track.name;
    $('#race3d-weather').textContent = result.weather === 'rain' ? '️ Дождь' : '☀️ Сухо';
    
    if (race3d) race3d.destroy();
    race3d = new Pseudo3DRace(canvas);
    
    if (race3d.cars.length > 0) {
        race3d.cars[0].speed = result.opp_power * 10;
    }
    
    race3d.onFinish = () => showRaceResult(result);
    race3d.start();
    setupTouchControls();
}

function setupTouchControls() {
    const bind = (id, name) => {
        const el = document.getElementById(id);
        if (!el) return;
        
        // Удаляем старые обработчики
        el.replaceWith(el.cloneNode(true));
        const newEl = document.getElementById(id);
        
        const start = (e) => { 
            if (e) e.preventDefault();
            race3d?.setTouchControl(name, true);
            newEl.classList.add('active');
        };
        const end = (e) => { 
            if (e) e.preventDefault();
            race3d?.setTouchControl(name, false);
            newEl.classList.remove('active');
        };
        
        newEl.addEventListener('touchstart', start, { passive: false });
        newEl.addEventListener('touchend', end, { passive: false });
        newEl.addEventListener('touchcancel', end, { passive: false });
        newEl.addEventListener('mousedown', start);
        newEl.addEventListener('mouseup', end);
        newEl.addEventListener('mouseleave', end);
    };
    bind('touch-left', 'left');
    bind('touch-right', 'right');
    bind('touch-gas', 'up');
    bind('touch-brake', 'down');
    bind('touch-nitro', 'nitro');
}

function showRaceResult(r) {
    if (race3d) race3d.destroy();
    race3d = null;
    
    updateHeader({ energy: r.energy, gv_coins: r.coins_total });
    
    const myImg = r.my_image ? `<img src="${r.my_image}" class="vs-car-img">` : `<span class="vs-car-emoji">${getCarEmojiLocal(r.car.car_type)}</span>`;
    const oppImg = r.opp_image ? `<img src="${r.opp_image}" class="vs-car-img">` : `<span class="vs-car-emoji">${r.opponent.emoji || getCarEmojiLocal(r.opponent.car_type)}</span>`;
    
    const res = $('#race3d-result');
    res.classList.remove('hidden');
    
    if (r.win) {
        const place = r.streak >= 5 ? '🏆 ЧЕМПИОН ГОНКИ' : (r.streak >= 3 ? '🥇 1 место' : '🏆 ПОБЕДА');
        res.innerHTML = `<div class="race-victory"><div class="victory-trophy">🏆</div><h2 class="victory-title">ПОБЕДА!</h2><p class="victory-place">${place}</p><div class="victory-vs"><div class="fighter">${myImg}<strong>Ты</strong><small>${r.my_power} л.с.</small></div><div class="vs-text">VS</div><div class="fighter">${oppImg}<strong>${escapeHtml(r.opponent.name)}</strong><small>${r.opp_power} л.с.</small></div></div><div class="victory-rewards"><span class="rw-item">💎 +${r.coins}</span><span class="rw-item">🏁 +${r.exp} опыта</span><span class="rw-item">⚡ +${r.energy_delta}</span></div>${r.streak > 1 ? `<div class="victory-streak">🔥 Серия: ${r.streak} (x${r.streak_mult.toFixed(1)})</div>` : ''}${r.new_level > r.car.level ? `<div class="victory-levelup">⬆️ УРОВЕНЬ ${r.new_level}!</div>` : ''}</div>`;
        playSound();
        vibrate([100, 50, 100, 50, 100]);
    } else {
        res.innerHTML = `<div class="race-defeat"><div class="defeat-icon">💀</div><h2 class="defeat-title">ПОРАЖЕНИЕ</h2><div class="victory-vs"><div class="fighter">${myImg}<strong>Ты</strong><small>${r.my_power} л.с.</small></div><div class="vs-text">VS</div><div class="fighter">${oppImg}<strong>${escapeHtml(r.opponent.name)}</strong><small>${r.opp_power} л.с.</small></div></div><div class="victory-rewards"><span class="rw-item">💎 +${r.coins}</span><span class="rw-item"> +${r.exp} опыта</span></div><div class="defeat-losses">⛽ −${r.fuel_loss}% · ⚙️ −${r.cond_loss}%</div></div>`;
        vibrate([200]);
    }
    $('#race3d-actions').classList.remove('hidden');
}

$('#btn-race-again')?.addEventListener('click', () => { navigate('track'); });

// ========== КЕЙСЫ ==========
async function loadCases(){
    const r=await api('get_cases',{},'GET');
    if(!r.success) return;
    $('#cases-coins').textContent=r.coins;
    $('#cases-list').innerHTML=r.cases.map(c=>`<div class="case-card glass"><div class="case-icon">${c.icon}</div><h4>${escapeHtml(c.name)}</h4><p>${escapeHtml(c.description)}</p><div class="case-price">💠 ${c.price}</div><button class="primary-btn small open-case-btn" data-id="${c.id}" ${r.coins<c.price?'disabled':''}>Открыть</button></div>`).join('');
    $$('.open-case-btn').forEach(b=>b.addEventListener('click',()=>openCaseAnim(parseInt(b.dataset.id))));
}

async function openCaseAnim(caseId){
    currentCaseId=caseId;
    navigate('case-open');
    $('#case-result').classList.add('hidden');
    $('#case-open-actions').classList.add('hidden');
    const spinner=$('#case-spinner');
    const allCars=['🚗','🚙','🚕','🛻','🏎️','🚓','','👾','🛸',''];
    spinner.innerHTML=allCars.map(e=>`<span class="spin-item">${e}</span>`).join('');
    spinner.classList.add('spinning');
    let spins=0;
    const maxSpins=20;
    let interval=setInterval(()=>{spins++;if(spins>=maxSpins){clearInterval(interval);spinner.classList.remove('spinning');revealCase()}},150);
    async function revealCase(){
        const r=await api('open_case',{case_id:caseId});
        if(!r.success){toast(r.error||'Ошибка','error');navigate('cases');return}
        updateHeader({gv_coins:r.new_coins});
        const res=$('#case-result');
        res.classList.remove('hidden');
        res.style.borderColor=r.rarity_color;
        res.innerHTML=`<div class="case-reveal" style="--rarity-color:${r.rarity_color}"><div class="reveal-emoji">${r.car_emoji}</div><h3>${r.car_name}</h3><p class="reveal-rarity" style="color:${r.rarity_color}">${r.rarity_label}</p>${r.is_duplicate?`<p class="reveal-dup">Дубликат! +${r.refund} </p>`:`<p class="reveal-new">✨ Новая машина!</p>`}</div>`;
        playSound();
        vibrate([100,50,100]);
        $('#case-open-actions').classList.remove('hidden');
    }
}

$('#btn-case-again')?.addEventListener('click',()=>{if(currentCaseId)openCaseAnim(currentCaseId);else navigate('cases')});

// ========== КОЛЛЕКЦИЯ ==========
async function loadCollection(){
    const r=await api('get_collection',{},'GET');
    if(!r.success) return;
    $('#collection-count').textContent=r.owned_count;
    $('#collection-grid').innerHTML=r.collection.map(c=>`<div class="collection-item glass ${c.owned?'owned':'locked'}" ${c.owned?`data-car="${c.type}"`:''}><div class="coll-emoji">${c.emoji}</div><strong>${c.name}</strong><small style="color:${c.rarity_color}">${c.rarity_label}</small>${c.owned?`<small>Lvl ${c.level} | 🔧${c.tuning}</small>`:'<small>🔒</small>'}</div>`).join('');
    $$('.collection-item.owned').forEach(el=>el.addEventListener('click',async()=>{const t=el.dataset.car;const r=await api('switch_car',{car_type:t});if(r.success){toast(r.msg,'success');loadGarage()}else toast(r.error||'Ошибка','error')}));
}

// ========== ЧЕМПИОНАТ ==========
async function loadChampionship(){
    const r=await api('get_championship',{},'GET');
    if(!r.success) return;
    const info=$('#championship-info');
    if(r.season){const daysLeft=Math.max(0,Math.ceil((new Date(r.season.end_date)-Date.now())/86400000));info.innerHTML=`<h3>${escapeHtml(r.season.name)}</h3><p>До конца: <strong>${daysLeft} дн.</strong></p><p>Твои очки: <strong>${r.my_score}</strong> · Место: <strong>#${r.my_rank||'—'}</strong></p>`}
    else info.innerHTML='<p>Нет активного сезона</p>';
    const list=$('#championship-list');
    if(!r.scores.length){list.innerHTML='<p class="empty-hint">Пока никто не гонял</p>';return}
    list.innerHTML=r.scores.slice(0,20).map((s,i)=>{const isMe=parseInt(s.user_id)===parseInt(document.body.dataset.userId);const medal=i===0?'':i===1?'🥈':i===2?'🥉':'#'+(i+1);return`<div class="champ-row ${isMe?'champ-me':''}"><span class="champ-rank">${medal}</span><img src="${AVATAR_PLACEHOLDER}" data-src="${avatarUrl(s.avatar,s.full_name)}" class="mini-avatar"><div class="champ-info"><strong>${escapeHtml(s.full_name)}</strong><small>@${escapeHtml(s.username)}</small></div><span class="champ-points">⭐ ${s.points}</span></div>`}).join('');
    observeLazy(list);
}

// ========== МАГАЗИН ==========
async function loadShop(){
    const r=await api('get_shop',{},'GET');
    const b=$('#shop-packs');
    if(!b) return;
    if(!r.success||!r.packs.length){b.innerHTML='<p class="empty-hint">Пусто</p>';return}
    b.innerHTML=r.packs.map(p=>`<div class="shop-pack glass ${p.owned?'owned':''}"><div class="pack-preview">${p.preview.map(s=>s.image?`<img src="uploads/stickers/${escapeHtml(s.image)}" style="width:36px;height:36px;object-fit:contain">`:`<span>${s.emoji||''}</span>`).join('')}</div><h4>${escapeHtml(p.name)}</h4><div class="pack-price">${p.price===0?'<span class="free">Бесплатно</span>':`<span>💠 ${p.price}</span>`}</div>${p.owned?'<button class="ghost-btn small" disabled>✓ Куплено</button>':`<button class="primary-btn small buy-pack-btn" data-id="${p.id}">Купить</button>`}</div>`).join('');
    $$('.buy-pack-btn').forEach(b=>b.addEventListener('click',()=>buyPack(parseInt(b.dataset.id))));
}

async function buyPack(id){
    const r=await api('buy_pack',{pack_id:id});
    if(r.success){updateHeader({gv_coins:r.gv_coins});$('#shop-coins').textContent=r.gv_coins;toast(r.msg,'success');loadShop()}
    else toast(r.error||'Ошибка','error');
}

// ========== ПОИСК ==========
let searchTimer=null;
$('#search-input')?.addEventListener('input',e=>{clearTimeout(searchTimer);searchTimer=setTimeout(()=>doSearch(e.target.value.trim()),250)});
async function doSearch(q){
    const b=$('#search-results');
    if(!b) return;
    if(!q){b.innerHTML='<p class="empty-hint">Введи ID, логин или имя</p>';return}
    const r=await api('search_users',{q},'GET');
    if(!r.success||!r.users.length){b.innerHTML='<p class="empty-hint">Никого не найдено 😔</p>';return}
    b.innerHTML=r.users.map(u=>`<div class="search-user glass"><div class="avatar-wrap-mini"><img src="${AVATAR_PLACEHOLDER}" data-src="${avatarUrl(u.avatar,u.full_name)}" class="mini-avatar"><span class="online-dot ${u.online?'show':''}"></span></div><div class="su-info"><strong>${escapeHtml(u.full_name)}</strong><small>@${escapeHtml(u.username)} · ID ${u.id} · ${u.online?'<span style="color:var(--success)">онлайн</span>':'не в сети'}</small></div><button class="primary-btn small write-btn" data-id="${u.id}" data-name="${escapeHtml(u.full_name)}" data-ava="${avatarUrl(u.avatar,u.full_name)}">Написать</button></div>`).join('');
    observeLazy(b);
    $$('.write-btn',b).forEach(b=>b.addEventListener('click',()=>{navigate('chats');setTimeout(()=>openChat(b.dataset.id,b.dataset.name,b.dataset.ava),150)}));
}

// ========== ПРОФИЛЬ ==========
async function loadProfile(){
    const r=await api('get_me',{},'GET');
    if(!r.success) return;
    const u=r.user;
    $('#profile-name').textContent=u.full_name;
    $('#profile-username').textContent=u.username;
    $('#profile-bio').textContent=u.bio||'Гоняю на GramVibe 🏎️';
    $('#profile-avatar').src=avatarUrl(u.avatar,u.full_name);
    const se=$('#profile-streak');
    if(se){if(r.streak>0){se.classList.remove('hidden');$('#streak-days').textContent=r.streak}else se.classList.add('hidden')}
    const pr=await api('get_feed',{},'GET');
    if(pr.success){const mp=pr.posts.filter(p=>parseInt(p.user_id)===parseInt(u.id));const c=$('#my-posts');if(c){if(!mp.length)c.innerHTML='<p class="empty-hint">Нет постов</p>';else renderPosts(mp,c)}}
    loadAchievements();
    if(typeof renderFriendsSection==='function')renderFriendsSection();
}

async function loadAchievements(){
    const r=await api('get_achievements',{},'GET');
    const g=$('#achievements-grid');
    if(!g||!r.success) return;
    g.innerHTML=r.achievements.map(a=>`<div class="achievement-card ${a.earned?'earned':'locked'}"><div class="achievement-icon">${a.icon}</div><div class="achievement-info"><strong>${escapeHtml(a.name)}</strong><small>${escapeHtml(a.description)}</small></div>${a.earned?'<span class="achievement-check">✓</span>':'<span class="achievement-lock">🔒</span>'}</div>`).join('');
}

function openEditProfile(){$('#edit-username').value=$('#profile-username').textContent;$('#edit-fullname').value=$('#profile-name').textContent;$('#edit-bio').value=$('#profile-bio').textContent;openModal('modal-edit-profile')}
$('#save-profile-btn')?.addEventListener('click',async()=>{const r=await api('update_profile',{username:$('#edit-username').value.trim(),full_name:$('#edit-fullname').value.trim(),bio:$('#edit-bio').value.trim()});if(r.success){closeModal('modal-edit-profile');toast(r.msg,'success');loadProfile()}else toast(r.error||'Ошибка','error')});
$('#avatar-input')?.addEventListener('change',async e=>{const f=e.target.files[0];if(!f)return;if(f.size>2*1024*1024){toast('Макс 2 МБ','error');e.target.value='';return}const fd=new FormData();fd.append('avatar',f);toast('Загружаем...','info');try{const r=await api('upload_avatar',fd);if(r.success){const ns='uploads/'+r.avatar+'?t='+Date.now();$('#profile-avatar').src=ns;const ha=$('.header-right .mini-avatar');if(ha)ha.src=ns;toast('Аватар обновлён ✨','success')}else toast(r.error||'Ошибка','error')}catch(e){toast('Ошибка','error')}e.target.value=''});

// ========== МОДАЛКИ ==========
function openModal(id){$('#'+id)?.classList.remove('hidden')}
function closeModal(id){$('#'+id)?.classList.add('hidden')}
$$('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o){if(o.id==='modal-recorder')stopRecording(true);else o.classList.add('hidden')}}));

// ========== ЛЕНИВАЯ ЗАГРУЗКА ==========
function initLazyLoad(){return new IntersectionObserver(entries=>{entries.forEach(e=>{if(e.isIntersecting){const img=e.target;if(img.dataset.src){img.src=img.dataset.src;img.removeAttribute('data-src')}}})},{rootMargin:'100px'})}
function observeLazy(c){if(!lazyObserver)return;$$('img[data-src]',c).forEach(i=>lazyObserver.observe(i))}

// ========== PUSH ==========
async function registerSW(){if(!('serviceWorker'in navigator))return;try{const reg=await navigator.serviceWorker.register('/sw.js');await subscribePush(reg)}catch(e){}}
async function subscribePush(reg){if(!('PushManager'in window)||!VAPID_PUBLIC_KEY)return;try{let sub=await reg.pushManager.getSubscription();if(sub){await api('save_push_subscription',{subscription:JSON.stringify(sub)});return}const perm=await Notification.requestPermission();if(perm!=='granted')return;sub=await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:urlB64ToUint8(VAPID_PUBLIC_KEY)});await api('save_push_subscription',{subscription:JSON.stringify(sub)})}catch(e){}}
function urlB64ToUint8(s){const p='='.repeat((4-s.length%4)%4),b=(s+p).replace(/-/g,'+').replace(/_/g,'/'),r=window.atob(b),a=new Uint8Array(r.length);for(let i=0;i<r.length;++i)a[i]=r.charCodeAt(i);return a}

// ========== ТЕМА ==========
function initTheme(){const saved=localStorage.getItem('gramvibe_theme'),btn=$('#btn-theme');if(!btn)return;if(saved==='light'){document.body.classList.add('light-theme');btn.textContent='☀️'}else btn.textContent='';btn.addEventListener('click',()=>{document.body.classList.toggle('light-theme');const l=document.body.classList.contains('light-theme');btn.textContent=l?'☀️':'🌙';localStorage.setItem('gramvibe_theme',l?'light':'dark');vibrate([30])})}

// ========== ГОРЯЧИЕ КЛАВИШИ ==========
function initHotkeys(){document.addEventListener('keydown',e=>{const tag=e.target.tagName.toLowerCase(),isInput=tag==='input'||tag==='textarea';if(e.key==='Escape'){$$('.modal-overlay:not(.hidden)').forEach(m=>{if(m.id==='modal-recorder')stopRecording(true);else m.classList.add('hidden')});$('#notif-dropdown')?.classList.add('hidden');$$('.lightbox-overlay').forEach(l=>l.remove());return}if(isInput)return;if(e.key==='n'||e.key==='N'||e.key==='т'){e.preventDefault();openCreatePost()}if(e.key==='/'){e.preventDefault();navigate('search');setTimeout(()=>$('#search-input')?.focus(),200)}})}

// ========== ПОПАП ==========
let activePopover=null;
function showProfilePopover(img){removePopover();const name=img.dataset.name,username=img.dataset.username,ava=img.dataset.avatar||'',rect=img.getBoundingClientRect(),pop=document.createElement('div');pop.className='profile-popover glass';pop.innerHTML=`<img src="${img.src&&!img.src.includes('data:image/svg')?img.src:avatarUrl(ava,name)}"><strong>${escapeHtml(name)}</strong><small>@${escapeHtml(username)}</small>`;let top=rect.bottom+8,left=rect.left+rect.width/2-140;if(left<10)left=10;if(left+280>window.innerWidth)left=window.innerWidth-290;if(top+200>window.innerHeight)top=rect.top-210;pop.style.top=top+'px';pop.style.left=left+'px';document.body.appendChild(pop);activePopover=pop;setTimeout(()=>document.addEventListener('click',closePopHandler),10)}
function closePopHandler(e){if(activePopover&&!activePopover.contains(e.target))removePopover()}
function removePopover(){if(activePopover){activePopover.remove();activePopover=null}document.removeEventListener('click',closePopHandler)}
function initPopover(){document.addEventListener('click',e=>{const img=e.target.closest('.post-avatar-clickable');if(img){e.stopPropagation();showProfilePopover(img)}})}

// ========== DOMContentLoaded ==========
document.addEventListener('DOMContentLoaded',()=>{
    const meta=document.querySelector('meta[name="user-id"]');if(meta)document.body.dataset.userId=meta.content;
    lazyObserver=initLazyLoad();initTheme();initHotkeys();initPopover();
    appInit();loadFeed();startNotifPolling();registerSW();
    feedPolling=setInterval(()=>{if($('#screen-feed')?.classList.contains('active')&&!$('.comments-section:not(.hidden)')&&$('#modal-create-post')?.classList.contains('hidden'))loadFeed()},15000);
});

// ========== ОРИЕНТАЦИЯ ЭКРАНА ==========
let orientationTimeout;
window.addEventListener('orientationchange', () => {
    clearTimeout(orientationTimeout);
    orientationTimeout = setTimeout(() => {
        // Пересоздаём touch controls
        if ($('#screen-race').classList.contains('active') && race3d) {
            setupTouchControls();
            race3d.resize();
        }
    }, 300);
});

// Resize observer для canvas
if (window.ResizeObserver) {
    const resizeObserver = new ResizeObserver(() => {
        if (race3d && race3d.running) {
            race3d.resize();
        }
    });
    const raceContainer = $('.race3d-container');
    if (raceContainer) resizeObserver.observe(raceContainer);
}