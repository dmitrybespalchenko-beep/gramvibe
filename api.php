<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) exit(json_encode(['error' => 'Требуется авторизация']));
$uid = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

$rlKey = 'rl_' . $uid;
$rlData = cacheGet($rlKey) ?? ['count' => 0, 'time' => time()];
if (time() - $rlData['time'] > 60) $rlData = ['count' => 0, 'time' => time()];
$skipRateLimit = in_array($action, ['poll_messages', 'send_typing', 'get_online_status']);
if (!$skipRateLimit) { $rlData['count']++; cacheSet($rlKey, $rlData, 60); if ($rlData['count'] > 300) exit(json_encode(['error' => 'Слишком много запросов ⏳'])); }

try { syncEnergy($pdo, $uid); } catch (Exception $e) {}
try { touchOnline($pdo, $uid); } catch (Exception $e) {}

try {

    if ($action === 'app_init') {
        $daily = checkDailyReward($pdo, $uid);
        $newAch = checkAchievements($pdo, $uid);
        $u = getUser($pdo, $uid);
        $car = getCar($pdo, $uid);
        $unread = getUnreadNotificationsCount($pdo, $uid);
        if ($car) {
            $inv = $pdo->prepare("SELECT tuning FROM car_inventory WHERE user_id = ? AND car_type = ? LIMIT 1");
            $inv->execute([$uid, $car['car_type']]);
            $invRow = $inv->fetch();
            $car['tuning'] = $invRow ? (int)$invRow['tuning'] : 0;
            $car['image'] = getCarImage($car['car_type']);
        }
        exit(json_encode(['success' => true, 'user' => $u, 'car' => $car, 'daily' => $daily, 'new_achievements' => $newAch, 'unread' => $unread]));
    }

    elseif ($action === 'get_online_status') {
        $partnerId = (int)($_GET['partner_id'] ?? 0);
        if ($partnerId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        $u = getUser($pdo, $partnerId);
        if (!$u) exit(json_encode(['error' => 'Пользователь не найден']));
        exit(json_encode(['success' => true, 'online' => isOnline($u['last_seen'] ?? null), 'status' => formatLastSeen($u['last_seen'] ?? null)]));
    }

    elseif ($action === 'get_feed') {
        $stmt = $pdo->prepare("SELECT p.*, u.username, u.full_name, u.avatar, (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments_count, (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes, (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id AND pl.user_id = ?) AS liked_by_me FROM posts p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 50");
        $stmt->execute([$uid]);
        exit(json_encode(['success' => true, 'posts' => $stmt->fetchAll()]));
    }

    elseif ($action === 'create_post') {
        $content = trim($_POST['content'] ?? '');
        $mood = $_POST['mood'] ?? '😊';
        $hasImage = isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;
        if (empty($content) && !$hasImage) exit(json_encode(['error' => 'Пост не может быть пустым']));
        $imageName = null;
        if ($hasImage) {
            $file = $_FILES['image'];
            if (!in_array($file['type'], ['image/jpeg','image/png','image/gif','image/webp'])) exit(json_encode(['error' => 'Только JPG, PNG, GIF, WEBP']));
            if ($file['size'] > 8*1024*1024) exit(json_encode(['error' => 'Фото больше 8 МБ']));
            $postsDir = __DIR__ . '/uploads/posts/';
            if (!is_dir($postsDir)) mkdir($postsDir, 0755, true);
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $tmpName = 'post_' . $uid . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $postsDir . $tmpName)) {
                $resized = resizePostImage($postsDir . $tmpName, 800, 80);
                $imageName = $resized ? $resized : $tmpName;
            }
        }
        $pdo->prepare("INSERT INTO posts (user_id, content, mood, image) VALUES (?, ?, ?, ?)")->execute([$uid, $content, $mood, $imageName]);
        addCoins($pdo, $uid, 3);
        checkAchievements($pdo, $uid);
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'msg' => 'Пост создан! +3 💠', 'points' => (int)$newCoins]));
    }

    elseif ($action === 'edit_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        $mood = $_POST['mood'] ?? '😊';
        if ($postId <= 0) exit(json_encode(['error' => 'Неверные данные']));
        $check = $pdo->prepare("SELECT user_id, image FROM posts WHERE id = ?"); $check->execute([$postId]); $post = $check->fetch();
        if (!$post) exit(json_encode(['error' => 'Пост не найден']));
        if ((int)$post['user_id'] !== $uid) exit(json_encode(['error' => 'Можно редактировать только свои посты']));
        $imageName = $post['image'];
        $hasNewImage = isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;
        $removeImage = ($_POST['remove_image'] ?? '0') === '1';
        if ($removeImage && $imageName) { $old = __DIR__.'/uploads/posts/'.$imageName; if (file_exists($old)) @unlink($old); $imageName = null; }
        elseif ($hasNewImage) {
            $file = $_FILES['image'];
            if (in_array($file['type'], ['image/jpeg','image/png','image/gif','image/webp']) && $file['size'] <= 8*1024*1024) {
                $postsDir = __DIR__.'/uploads/posts/'; if (!is_dir($postsDir)) mkdir($postsDir, 0755, true);
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $tmpName = 'post_'.$uid.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
                if (move_uploaded_file($file['tmp_name'], $postsDir.$tmpName)) {
                    if ($imageName) { $old = __DIR__.'/uploads/posts/'.$imageName; if (file_exists($old)) @unlink($old); }
                    $resized = resizePostImage($postsDir.$tmpName, 800, 80);
                    $imageName = $resized ? $resized : $tmpName;
                }
            }
        }
        $pdo->prepare("UPDATE posts SET content = ?, mood = ?, image = ? WHERE id = ?")->execute([$content, $mood, $imageName, $postId]);
        exit(json_encode(['success' => true, 'msg' => 'Пост обновлён']));
    }

    elseif ($action === 'delete_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        if ($postId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        $check = $pdo->prepare("SELECT user_id, image FROM posts WHERE id = ?"); $check->execute([$postId]); $post = $check->fetch();
        if (!$post) exit(json_encode(['error' => 'Пост не найден']));
        if ((int)$post['user_id'] !== $uid) exit(json_encode(['error' => 'Можно удалять только свои посты']));
        if ($post['image']) { $old = __DIR__.'/uploads/posts/'.$post['image']; if (file_exists($old)) @unlink($old); }
        $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$postId]);
        exit(json_encode(['success' => true, 'msg' => 'Пост удалён']));
    }

    elseif ($action === 'like_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        if ($postId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        $post = $pdo->prepare("SELECT user_id, likes FROM posts WHERE id = ?");
        $post->execute([$postId]); $post = $post->fetch();
        if (!$post) exit(json_encode(['error' => 'Пост не найден']));
        $check = $pdo->prepare("SELECT id FROM post_likes WHERE user_id = ? AND post_id = ?");
        $check->execute([$uid, $postId]); $alreadyLiked = $check->fetch();
        if ($alreadyLiked) {
            $pdo->prepare("DELETE FROM post_likes WHERE id = ?")->execute([$alreadyLiked['id']]);
            $pdo->prepare("UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id = ?")->execute([$postId]);
            exit(json_encode(['success' => true, 'liked' => false, 'likes' => max(0, (int)$post['likes'] - 1)]));
        } else {
            try {
                $pdo->prepare("INSERT INTO post_likes (user_id, post_id) VALUES (?, ?)")->execute([$uid, $postId]);
                $pdo->prepare("UPDATE posts SET likes = likes + 1 WHERE id = ?")->execute([$postId]);
                addCoins($pdo, $uid, 2);
                $newLikes = (int)$post['likes'] + 1;
                if ((int)$post['user_id'] !== $uid) {
                    $liker = getUser($pdo, $uid);
                    createNotification($pdo, $post['user_id'], $uid, 'like', "{$liker['full_name']} оценил(а) ваш пост", $postId);
                }
                $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
                exit(json_encode(['success' => true, 'liked' => true, 'likes' => $newLikes, 'points' => (int)$newCoins]));
            } catch (PDOException $e) {
                exit(json_encode(['error' => 'Уже лайкнули']));
            }
        }
    }

    elseif ($action === 'get_comments') {
        $postId = (int)($_GET['post_id'] ?? 0);
        if ($postId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        exit(json_encode(['success' => true, 'comments' => getCommentsForPost($pdo, $postId)]));
    }

    elseif ($action === 'add_comment') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        if ($postId <= 0 || empty($content)) exit(json_encode(['error' => 'Неверные данные']));
        $post = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?"); $post->execute([$postId]); $post = $post->fetch();
        if (!$post) exit(json_encode(['error' => 'Пост не найден']));
        $commentId = addComment($pdo, $postId, $uid, $content);
        addCoins($pdo, $uid, 1);
        checkAchievements($pdo, $uid);
        $me = getUser($pdo, $uid);
        createNotification($pdo, $post['user_id'], $uid, 'comment', "{$me['full_name']} прокомментировал(а) ваш пост", $postId, $commentId);
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'msg' => '+1 за комментарий', 'points' => (int)$newCoins]));
    }

    elseif ($action === 'get_notifications') {
        $stmt = $pdo->prepare("SELECT n.*, u.full_name AS from_name, u.avatar AS from_avatar FROM notifications n LEFT JOIN users u ON n.from_user_id = u.id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT 20");
        $stmt->execute([$uid]);
        exit(json_encode(['success' => true, 'notifications' => $stmt->fetchAll(), 'unread' => getUnreadNotificationsCount($pdo, $uid)]));
    }

    elseif ($action === 'mark_notifications_read') { markNotificationsRead($pdo, $uid); exit(json_encode(['success' => true])); }

    elseif ($action === 'poll_messages') {
        $partnerId = (int)($_GET['partner_id'] ?? 0);
        $lastId = (int)($_GET['last_id'] ?? 0);
        if ($partnerId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        session_write_close();
        @set_time_limit(35);
        $start = time();
        while (time() - $start < 25) {
            $msgs = checkNewMessages($pdo, $uid, $partnerId, $lastId);
            if (!empty($msgs)) {
                $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0")->execute([$partnerId, $uid]);
                exit(json_encode(['success' => true, 'messages' => $msgs, 'last_id' => (int)end($msgs)['id']]));
            }
            if (cacheGet("typing_{$partnerId}_{$uid}")) exit(json_encode(['success' => true, 'messages' => [], 'last_id' => $lastId, 'typing' => true]));
            usleep(500000);
        }
        exit(json_encode(['success' => true, 'messages' => [], 'last_id' => $lastId, 'timeout' => true]));
    }

    elseif ($action === 'send_typing') {
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        if ($receiverId > 0) cacheSet("typing_{$uid}_{$receiverId}", 1, 4);
        exit(json_encode(['success' => true]));
    }

    elseif ($action === 'search_users') {
        $q = trim($_GET['q'] ?? '');
        if (empty($q)) exit(json_encode(['success' => true, 'users' => []]));
        $stmt = $pdo->prepare("SELECT id, username, full_name, avatar, bio, last_seen FROM users WHERE id = ? OR username LIKE ? OR full_name LIKE ? LIMIT 20");
        $like = "%$q%"; $stmt->execute([(int)$q, $like, $like]);
        $users = $stmt->fetchAll();
        foreach ($users as &$u) $u['online'] = isOnline($u['last_seen'] ?? null);
        exit(json_encode(['success' => true, 'users' => $users]));
    }

    elseif ($action === 'get_dialogs') {
        $stmt = $pdo->prepare("SELECT CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END AS partner_id, MAX(m.created_at) AS last_time, SUM(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread FROM messages m WHERE m.sender_id = ? OR m.receiver_id = ? GROUP BY partner_id ORDER BY last_time DESC");
        $stmt->execute([$uid, $uid, $uid, $uid]);
        $dialogs = $stmt->fetchAll();
        foreach ($dialogs as &$d) {
            $u = getUser($pdo, $d['partner_id']);
            $d['username'] = $u['username'] ?? '?'; $d['full_name'] = $u['full_name'] ?? '?'; $d['avatar'] = $u['avatar'] ?? 'default.png'; $d['online'] = isOnline($u['last_seen'] ?? null);
            $last = $pdo->prepare("SELECT m.content, m.media_type, s.emoji AS sticker_emoji, s.image AS sticker_image FROM messages m LEFT JOIN stickers s ON m.sticker_id = s.id WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?) ORDER BY m.created_at DESC LIMIT 1");
            $last->execute([$uid, $d['partner_id'], $d['partner_id'], $uid]); $row = $last->fetch();
            if ($row && $row['media_type'] === 'voice') $d['last_message'] = 'Голосовое';
            elseif ($row && $row['media_type'] === 'video') $d['last_message'] = 'Видеокружок';
            elseif ($row && $row['media_type'] === 'photo') $d['last_message'] = 'Фото';
            elseif ($row && $row['media_type'] === 'sticker') $d['last_message'] = 'Стикер';
            else $d['last_message'] = $row['content'] ?? '';
        }
        exit(json_encode(['success' => true, 'dialogs' => $dialogs]));
    }

    elseif ($action === 'get_messages') {
        $partnerId = (int)($_GET['partner_id'] ?? 0);
        if ($partnerId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        $stmt = $pdo->prepare("SELECT m.*, u.username, u.avatar, s.emoji AS sticker_emoji, s.image AS sticker_image FROM messages m JOIN users u ON m.sender_id = u.id LEFT JOIN stickers s ON m.sticker_id = s.id WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY m.created_at ASC LIMIT 200");
        $stmt->execute([$uid, $partnerId, $partnerId, $uid]);
        $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$partnerId, $uid]);
        exit(json_encode(['success' => true, 'messages' => $stmt->fetchAll(), 'last_id' => getLastMessageId($pdo, $uid, $partnerId)]));
    }

    elseif ($action === 'send_message') {
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        if ($receiverId <= 0 || empty($content)) exit(json_encode(['error' => 'Неверные данные']));
        if ($receiverId == $uid) exit(json_encode(['error' => 'Нельзя писать самому себе']));
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)")->execute([$uid, $receiverId, $content]);
        addCoins($pdo, $uid, 1);
        $me = getUser($pdo, $uid);
        createNotification($pdo, $receiverId, $uid, 'message', "Новое сообщение от {$me['full_name']}");
        checkAchievements($pdo, $uid);
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'points' => (int)$newCoins, 'msg_id' => $pdo->lastInsertId()]));
    }

    elseif ($action === 'send_media') {
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $mediaType = $_POST['media_type'] ?? '';
        if ($receiverId <= 0 || !in_array($mediaType, ['voice', 'video', 'photo'])) exit(json_encode(['error' => 'Неверные данные']));
        if (!isset($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) exit(json_encode(['error' => 'Ошибка загрузки']));
        $file = $_FILES['media'];
        if ($mediaType === 'photo') {
            if (!in_array($file['type'], ['image/jpeg','image/png','image/gif','image/webp'])) exit(json_encode(['error' => 'Только JPG, PNG, GIF, WEBP']));
            if ($file['size'] > 8*1024*1024) exit(json_encode(['error' => 'Фото больше 8 МБ']));
        } else { if ($file['size'] > 25*1024*1024) exit(json_encode(['error' => 'Файл больше 25 МБ'])); }
        $mediaDir = __DIR__.'/uploads/media/'; if (!is_dir($mediaDir)) mkdir($mediaDir, 0755, true);
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: ($mediaType === 'photo' ? 'jpg' : 'webm');
        $newName = $mediaType.'_'.$uid.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
        if (!move_uploaded_file($file['tmp_name'], $mediaDir.$newName)) exit(json_encode(['error' => 'Не удалось сохранить']));
        if ($mediaType === 'photo') { $resized = resizePostImage($mediaDir.$newName, 800, 80); if ($resized && $resized !== $newName) $newName = $resized; }
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content, media_type, media_url) VALUES (?, ?, ?, ?, ?)")->execute([$uid, $receiverId, '', $mediaType, $newName]);
        addCoins($pdo, $uid, 1);
        $me = getUser($pdo, $uid);
        $labels = ['voice'=>'голосовое','video'=>'видеокружок','photo'=>'фото'];
        createNotification($pdo, $receiverId, $uid, 'message', "{$me['full_name']} прислал(а) вам {$labels[$mediaType]}");
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'points' => (int)$newCoins, 'media_url' => $newName, 'media_type' => $mediaType]));
    }

    elseif ($action === 'send_sticker') {
        $receiverId = (int)($_POST['receiver_id'] ?? 0);
        $stickerId = (int)($_POST['sticker_id'] ?? 0);
        if ($receiverId <= 0 || $stickerId <= 0) exit(json_encode(['error' => 'Неверные данные']));
        if ($receiverId == $uid) exit(json_encode(['error' => 'Нельзя отправлять самому себе']));
        $check = $pdo->prepare("SELECT s.emoji, s.image FROM stickers s JOIN user_sticker_packs usp ON s.pack_id = usp.pack_id WHERE s.id = ? AND usp.user_id = ?");
        $check->execute([$stickerId, $uid]);
        $sticker = $check->fetch();
        if (!$sticker) exit(json_encode(['error' => 'Стикер недоступен']));
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content, media_type, sticker_id, media_url) VALUES (?, ?, ?, ?, ?, ?)")->execute([$uid, $receiverId, '', 'sticker', $stickerId, $sticker['image'] ?? '']);
        addCoins($pdo, $uid, 1);
        $me = getUser($pdo, $uid);
        createNotification($pdo, $receiverId, $uid, 'message', "{$me['full_name']} прислал(а) вам стикер");
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'points' => (int)$newCoins]));
    }

    elseif ($action === 'get_garage') {
        $car = getCar($pdo, $uid);
        if (!$car) {
            $pdo->prepare("INSERT INTO cars (user_id, car_type, name, level, fuel, condition_pct, exp, chosen) VALUES (?, 'sedan', 'LADA Vesta Sport', 1, 100, 100, 0, 1)")->execute([$uid]);
            $pdo->prepare("INSERT IGNORE INTO car_inventory (user_id, car_type, rarity, level, is_active, tuning) VALUES (?, 'sedan', 'common', 1, 1, 0)")->execute([$uid]);
            $car = getCar($pdo, $uid);
        }
        $inv = $pdo->prepare("SELECT tuning FROM car_inventory WHERE user_id = ? AND car_type = ? LIMIT 1");
        $inv->execute([$uid, $car['car_type']]);
        $invRow = $inv->fetch();
        $car['tuning'] = $invRow ? (int)$invRow['tuning'] : 0;
        $u = getUser($pdo, $uid);
        if ($car) $car['image'] = getCarImage($car['car_type']);
        exit(json_encode(['success' => true, 'car' => $car, 'coins' => (int)$u['gv_coins'], 'energy' => (int)$u['energy'], 'power' => getCarPower($car)]));
    }

    elseif ($action === 'choose_car') {
        $carType = $_POST['car_type'] ?? 'sedan';
        $allowed = ['sedan', 'suv', 'taxi', 'f1'];
        if (!in_array($carType, $allowed)) exit(json_encode(['error' => 'Неверный тип машины']));
        $car = getCar($pdo, $uid);
        if ($car && (int)$car['chosen'] === 1) exit(json_encode(['error' => 'Машину можно выбрать только один раз']));
        if (!$car) {
            $pdo->prepare("INSERT INTO cars (user_id, car_type, name, level, fuel, condition_pct, exp, chosen) VALUES (?, ?, ?, 1, 100, 100, 0, 1)")->execute([$uid, $carType, getCarName($carType)]);
        } else {
            $pdo->prepare("UPDATE cars SET car_type = ?, name = ?, chosen = 1 WHERE user_id = ?")->execute([$carType, getCarName($carType), $uid]);
        }
        $pdo->prepare("INSERT IGNORE INTO car_inventory (user_id, car_type, rarity, level, is_active, tuning) VALUES (?, ?, ?, 1, 1, 0)")->execute([$uid, $carType, getCarRarity($carType)]);
        exit(json_encode(['success' => true, 'msg' => getCarEmoji($carType) . ' ' . getCarName($carType) . ' — твой!']));
    }

    elseif ($action === 'fuel_car') {
        $car = getCar($pdo, $uid);
        if (!$car) exit(json_encode(['error' => 'Нет машины']));
        $u = getUser($pdo, $uid);
        if ($u['gv_coins'] < 10) exit(json_encode(['error' => 'Недостаточно! Нужно 10']));
        if ($car['fuel'] >= 100) exit(json_encode(['error' => 'Бак уже полный!']));
        addCoins($pdo, $uid, -10);
        fuelCar($pdo, $uid);
        $newCar = getCar($pdo, $uid);
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'msg' => 'Заправлено! +30% топлива', 'car' => $newCar, 'coins' => (int)$newCoins]));
    }

    elseif ($action === 'repair_car') {
        $car = getCar($pdo, $uid);
        if (!$car) exit(json_encode(['error' => 'Нет машины']));
        $u = getUser($pdo, $uid);
        if ($u['gv_coins'] < 25) exit(json_encode(['error' => 'Недостаточно! Нужно 25']));
        if ($car['condition_pct'] >= 100) exit(json_encode(['error' => 'Машина в идеале!']));
        addCoins($pdo, $uid, -25);
        repairCar($pdo, $uid);
        $newCar = getCar($pdo, $uid);
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'msg' => 'Починено! +40% состояния', 'car' => $newCar, 'coins' => (int)$newCoins]));
    }

    elseif ($action === 'tune_car') {
        $car = getCar($pdo, $uid);
        if (!$car) exit(json_encode(['error' => 'Нет машины']));
        $u = getUser($pdo, $uid);
        if ($u['gv_coins'] < 50) exit(json_encode(['error' => 'Недостаточно! Нужно 50']));
        $pdo->prepare("UPDATE car_inventory SET tuning = tuning + 5 WHERE user_id = ? AND car_type = ?")->execute([$uid, $car['car_type']]);
        addCoins($pdo, $uid, -50);
        $newInv = $pdo->prepare("SELECT tuning FROM car_inventory WHERE user_id = ? AND car_type = ?");
        $newInv->execute([$uid, $car['car_type']]);
        $car['tuning'] = (int)$newInv->fetchColumn();
        $newCar = getCar($pdo, $uid);
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'msg' => 'Тюнинг! +5 л.с. навсегда', 'car' => $newCar, 'coins' => (int)$newCoins, 'power' => getCarPower($newCar)]));
    }

    elseif ($action === 'get_tracks') {
        $car = getCar($pdo, $uid);
        $tracks = [];
        foreach (['city', 'desert', 'ice', 'volcano'] as $t) {
            $info = getTrackInfo($t);
            $info['locked'] = ($car && (int)$car['level'] < $info['min_level']);
            $tracks[$t] = $info;
        }
        $u = getUser($pdo, $uid);
        exit(json_encode(['success' => true, 'tracks' => $tracks, 'energy' => (int)$u['energy'], 'car_level' => (int)($car['level'] ?? 1)]));
    }

    elseif ($action === 'get_ai_opponents') {
        $car = getCar($pdo, $uid);
        $myPower = getCarPower($car);
        $ais = getAiOpponents($pdo);
        foreach ($ais as &$ai) {
            $ai['locked'] = ($car && (int)$car['level'] < (int)$ai['min_player_level']);
            $ai['est_power'] = (int)($myPower * (float)$ai['power_mult']);
        }
        exit(json_encode(['success' => true, 'ai' => $ais, 'my_power' => $myPower]));
    }

    elseif ($action === 'start_race') {
        $track = $_POST['track'] ?? 'city';
        $usedNitro = ($_POST['nitro'] ?? '0') === '1';
        $aiId = (int)($_POST['ai_id'] ?? 0);
        $car = getCar($pdo, $uid);
        if (!$car) exit(json_encode(['error' => 'Нет машины!']));
        if ($car['fuel'] < 10) exit(json_encode(['error' => 'Недостаточно топлива!']));
        if ($car['condition_pct'] < 10) exit(json_encode(['error' => 'Машина сломана!']));
        $u = getUser($pdo, $uid);
        if ($u['energy'] < 10) exit(json_encode(['error' => 'Недостаточно энергии!']));
        $trackInfo = getTrackInfo($track);
        if ((int)$car['level'] < $trackInfo['min_level']) exit(json_encode(['error' => "Нужен уровень {$trackInfo['min_level']}"]));
        $rewardMult = 1.0; $oppEmoji = ''; $oppCarType = 'sedan';
        if ($aiId > 0) {
            $ai = getAiOpponent($pdo, $aiId);
            if (!$ai) exit(json_encode(['error' => 'AI не найден']));
            if ((int)$car['level'] < (int)$ai['min_player_level']) exit(json_encode(['error' => "Нужен уровень {$ai['min_player_level']}"]));
            $opponentId = -$aiId; $oppName = $ai['name']; $oppEmoji = $ai['emoji']; $oppLevel = 0;
            $rewardMult = (float)$ai['reward_mult'];
            $oppPower = getAiPower($ai, $car);
        } else {
            $opp = $pdo->query("SELECT c.*, u.id AS user_id, u.username, u.full_name FROM cars c JOIN users u ON c.user_id = u.id WHERE c.user_id != $uid AND u.username != 'arena_bot' ORDER BY RAND() LIMIT 1")->fetch();
            if (!$opp) $opp = $pdo->query("SELECT c.*, u.id AS user_id, u.username, u.full_name FROM cars c JOIN users u ON c.user_id = u.id WHERE u.username = 'arena_bot' LIMIT 1")->fetch();
            if (!$opp) exit(json_encode(['error' => 'Нет соперников']));
            $opponentId = $opp['user_id']; $oppName = $opp['full_name'];
            $oppEmoji = getCarEmoji($opp['car_type']); $oppCarType = $opp['car_type']; $oppLevel = (int)$opp['level'];
            $oppPower = calcRacePower($opp, getWeather(), rand(0,1) === 1);
        }
        $weather = getWeather();
        $myPower = calcRacePower($car, $weather, $usedNitro);
        $winnerId = $myPower >= $oppPower ? $uid : abs($opponentId);
        addEnergy($pdo, $uid, -10);
        $result = finishRace($pdo, $uid, $opponentId, $winnerId, $track, $weather, $myPower, $oppPower, $usedNitro, $rewardMult);
        $newU = getUser($pdo, $uid); $newCar = getCar($pdo, $uid);
        $myImage = getCarImage($car['car_type']);
        $oppImage = ($aiId > 0) ? null : getCarImage($oppCarType);
        exit(json_encode([
            'success' => true, 'win' => $result['win'],
            'my_power' => $myPower, 'opp_power' => $oppPower,
            'opponent' => ['name' => $oppName, 'car_type' => $oppCarType, 'level' => $oppLevel, 'emoji' => $oppEmoji, 'is_ai' => $aiId > 0],
            'track' => $trackInfo, 'weather' => $weather,
            'coins' => $result['coins'], 'exp' => $result['exp'],
            'energy_delta' => $result['energy_delta'],
            'streak' => $result['streak'], 'streak_mult' => $result['streak_mult'],
            'new_level' => $result['new_level'], 'new_exp' => $result['new_exp'],
            'fuel_loss' => $result['fuel_loss'], 'cond_loss' => $result['cond_loss'],
            'energy' => (int)$newU['energy'], 'coins_total' => (int)$newU['gv_coins'],
            'car' => $newCar, 'my_image' => $myImage, 'opp_image' => $oppImage
        ]));
    }

    elseif ($action === 'get_cases') {
        $cases = getCases($pdo);
        $u = getUser($pdo, $uid);
        exit(json_encode(['success' => true, 'cases' => $cases, 'coins' => (int)$u['gv_coins']]));
    }

    elseif ($action === 'open_case') {
        $caseId = (int)($_POST['case_id'] ?? 0);
        if ($caseId <= 0) exit(json_encode(['error' => 'Неверный кейс']));
        $result = openCase($pdo, $uid, $caseId);
        exit(json_encode($result));
    }

    elseif ($action === 'get_collection') {
        $collection = getCollection($pdo, $uid);
        $owned = array_filter($collection, function($c){ return $c['owned']; });
        exit(json_encode(['success' => true, 'collection' => $collection, 'owned_count' => count($owned), 'total_count' => count($collection)]));
    }

    elseif ($action === 'switch_car') {
        $carType = $_POST['car_type'] ?? '';
        if (empty($carType)) exit(json_encode(['error' => 'Неверная машина']));
        $check = $pdo->prepare("SELECT id, tuning, level FROM car_inventory WHERE user_id = ? AND car_type = ?");
        $check->execute([$uid, $carType]);
        $inv = $check->fetch();
        if (!$inv) exit(json_encode(['error' => 'Машина не в коллекции']));
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE car_inventory SET is_active = 0 WHERE user_id = ?")->execute([$uid]);
        $pdo->prepare("UPDATE car_inventory SET is_active = 1 WHERE user_id = ? AND car_type = ?")->execute([$uid, $carType]);
        $pdo->prepare("UPDATE cars SET car_type = ?, name = ?, level = ?, power_bonus = ? WHERE user_id = ?")->execute([$carType, getCarName($carType), $inv['level'], $inv['tuning'], $uid]);
        $pdo->commit();
        exit(json_encode(['success' => true, 'msg' => getCarEmoji($carType) . ' ' . getCarName($carType) . ' активирована!']));
    }

    elseif ($action === 'get_championship') {
        $data = getChampionship($pdo);
        $myScore = 0; $myRank = 0;
        foreach ($data['scores'] as $i => $s) {
            if ((int)$s['user_id'] === $uid) { $myScore = (int)$s['points']; $myRank = $i + 1; break; }
        }
        exit(json_encode(['success' => true, 'season' => $data['season'], 'scores' => $data['scores'], 'my_score' => $myScore, 'my_rank' => $myRank]));
    }

    elseif ($action === 'get_friends') {
        $friends = getFriends($pdo, $uid);
        foreach ($friends as &$f) $f['online'] = isOnline($f['last_seen'] ?? null);
        $requests = getFriendRequests($pdo, $uid);
        exit(json_encode(['success' => true, 'friends' => $friends, 'requests' => $requests, 'count' => count($friends), 'req_count' => count($requests)]));
    }

    elseif ($action === 'get_friend_status') {
        $otherId = (int)($_GET['other_id'] ?? 0);
        if ($otherId <= 0 || $otherId == $uid) exit(json_encode(['success' => true, 'status' => 'none']));
        $row = getFriendRow($pdo, $uid, $otherId);
        $status = 'none';
        if ($row) {
            if ($row['status'] === 'accepted') $status = 'friends';
            elseif ((int)$row['friend_id'] === $uid) $status = 'incoming';
            else $status = 'outgoing';
        }
        exit(json_encode(['success' => true, 'status' => $status]));
    }

    elseif ($action === 'send_friend_request') {
        $otherId = (int)($_POST['other_id'] ?? 0);
        if ($otherId <= 0) exit(json_encode(['error' => 'Неверный ID']));
        if ($otherId == $uid) exit(json_encode(['error' => 'Нельзя добавить самого себя']));
        $other = getUser($pdo, $otherId);
        if (!$other) exit(json_encode(['error' => 'Пользователь не найден']));
        $row = getFriendRow($pdo, $uid, $otherId);
        if ($row) {
            if ($row['status'] === 'accepted') exit(json_encode(['error' => 'Вы уже друзья']));
            if ((int)$row['user_id'] === $uid) exit(json_encode(['error' => 'Заявка уже отправлена']));
            $pdo->prepare("UPDATE friends SET status = 'accepted' WHERE id = ?")->execute([$row['id']]);
            $me = getUser($pdo, $uid);
            createNotification($pdo, $otherId, $uid, 'friend', "{$me['full_name']} принял(а) твою заявку в друзья!");
            exit(json_encode(['success' => true, 'status' => 'friends', 'msg' => 'Теперь вы друзья!']));
        }
        $pdo->prepare("INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')")->execute([$uid, $otherId]);
        $me = getUser($pdo, $uid);
        createNotification($pdo, $otherId, $uid, 'friend', "{$me['full_name']} отправил(а) тебе заявку в друзья");
        exit(json_encode(['success' => true, 'status' => 'outgoing', 'msg' => 'Заявка отправлена']));
    }

    elseif ($action === 'accept_friend_request') {
        $otherId = (int)($_POST['other_id'] ?? 0);
        $row = getFriendRow($pdo, $uid, $otherId);
        if (!$row || (int)$row['friend_id'] !== $uid || $row['status'] !== 'pending') exit(json_encode(['error' => 'Заявка не найдена']));
        $pdo->prepare("UPDATE friends SET status = 'accepted' WHERE id = ?")->execute([$row['id']]);
        $me = getUser($pdo, $uid);
        createNotification($pdo, $otherId, $uid, 'friend', "{$me['full_name']} принял(а) твою заявку в друзья!");
        exit(json_encode(['success' => true, 'msg' => 'Теперь вы друзья!']));
    }

    elseif ($action === 'decline_friend_request') {
        $otherId = (int)($_POST['other_id'] ?? 0);
        $row = getFriendRow($pdo, $uid, $otherId);
        if ($row && $row['status'] === 'pending') $pdo->prepare("DELETE FROM friends WHERE id = ?")->execute([$row['id']]);
        exit(json_encode(['success' => true, 'msg' => 'Заявка отклонена']));
    }

    elseif ($action === 'remove_friend') {
        $otherId = (int)($_POST['other_id'] ?? 0);
        $row = getFriendRow($pdo, $uid, $otherId);
        if ($row && $row['status'] === 'accepted') $pdo->prepare("DELETE FROM friends WHERE id = ?")->execute([$row['id']]);
        exit(json_encode(['success' => true, 'msg' => 'Удалено из друзей']));
    }

    elseif ($action === 'get_me') {
        $u = getUser($pdo, $uid);
        $car = getCar($pdo, $uid);
        $unread = getUnreadNotificationsCount($pdo, $uid);
        $st = $pdo->prepare("SELECT MAX(streak) FROM daily_logins WHERE user_id = ?"); $st->execute([$uid]);
        if ($car) {
            $inv = $pdo->prepare("SELECT tuning FROM car_inventory WHERE user_id = ? AND car_type = ? LIMIT 1");
            $inv->execute([$uid, $car['car_type']]);
            $invRow = $inv->fetch();
            $car['tuning'] = $invRow ? (int)$invRow['tuning'] : 0;
            $car['image'] = getCarImage($car['car_type']);
        }
        exit(json_encode(['success' => true, 'user' => $u, 'car' => $car, 'unread' => $unread, 'streak' => (int)$st->fetchColumn(), 'power' => getCarPower($car), 'friends_count' => getFriendsCount($pdo, $uid)]));
    }

    elseif ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $username = trim($_POST['username'] ?? '');
        if (empty($fullName) || empty($username)) exit(json_encode(['error' => 'Имя и логин обязательны']));
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?"); $check->execute([$username, $uid]);
        if ($check->fetch()) exit(json_encode(['error' => 'Логин занят']));
        $pdo->prepare("UPDATE users SET full_name = ?, bio = ?, username = ? WHERE id = ?")->execute([$fullName, $bio, $username, $uid]);
        exit(json_encode(['success' => true, 'msg' => 'Профиль обновлён']));
    }

    elseif ($action === 'upload_avatar') {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) exit(json_encode(['error' => 'Ошибка загрузки']));
        $file = $_FILES['avatar'];
        if (!in_array($file['type'], ['image/jpeg','image/png','image/gif','image/webp'])) exit(json_encode(['error' => 'Только JPG, PNG, GIF, WEBP']));
        if ($file['size'] > 2*1024*1024) exit(json_encode(['error' => 'Файл больше 2 МБ']));
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $newName = 'avatar_'.$uid.'_'.time().'.'.$ext;
        $uploadDir = __DIR__.'/uploads/'; if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $uploadDir.$newName)) exit(json_encode(['error' => 'Не удалось сохранить']));
        resizeImage($uploadDir.$newName, 200, 200, 85);
        $user = getUser($pdo, $uid);
        if ($user['avatar'] && $user['avatar'] !== 'default.png') { $old = __DIR__.'/uploads/'.$user['avatar']; if (file_exists($old)) @unlink($old); }
        $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")->execute([$newName, $uid]);
        exit(json_encode(['success' => true, 'avatar' => $newName]));
    }

    elseif ($action === 'get_achievements') {
        $all = $pdo->query("SELECT * FROM achievements ORDER BY id")->fetchAll();
        $earned = array_column(getUserAchievements($pdo, $uid), 'id');
        foreach ($all as &$a) $a['earned'] = in_array($a['id'], $earned);
        exit(json_encode(['success' => true, 'achievements' => $all]));
    }

    elseif ($action === 'get_shop') {
        $packs = $pdo->query("SELECT * FROM sticker_packs ORDER BY price ASC")->fetchAll();
        foreach ($packs as &$pack) {
            $owned = $pdo->prepare("SELECT COUNT(*) FROM user_sticker_packs WHERE user_id = ? AND pack_id = ?"); $owned->execute([$uid, $pack['id']]); $pack['owned'] = $owned->fetchColumn() > 0;
            $stickers = $pdo->prepare("SELECT id, emoji, image FROM stickers WHERE pack_id = ? LIMIT 6"); $stickers->execute([$pack['id']]); $pack['preview'] = $stickers->fetchAll();
        }
        exit(json_encode(['success' => true, 'packs' => $packs]));
    }

    elseif ($action === 'buy_pack') {
        $packId = (int)($_POST['pack_id'] ?? 0);
        if ($packId <= 0) exit(json_encode(['error' => 'Неверный пак']));
        $check = $pdo->prepare("SELECT COUNT(*) FROM user_sticker_packs WHERE user_id = ? AND pack_id = ?"); $check->execute([$uid, $packId]);
        if ($check->fetchColumn() > 0) exit(json_encode(['error' => 'Пак уже куплен']));
        $pack = $pdo->prepare("SELECT price, name FROM sticker_packs WHERE id = ?"); $pack->execute([$packId]); $pack = $pack->fetch();
        if (!$pack) exit(json_encode(['error' => 'Пак не найден']));
        $u = getUser($pdo, $uid);
        if ($u['gv_coins'] < $pack['price']) exit(json_encode(['error' => "Недостаточно! Нужно {$pack['price']}"]));
        $pdo->beginTransaction();
        addCoins($pdo, $uid, -$pack['price']);
        $pdo->prepare("INSERT INTO user_sticker_packs (user_id, pack_id) VALUES (?, ?)")->execute([$uid, $packId]);
        $pdo->commit();
        $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = $uid")->fetchColumn();
        exit(json_encode(['success' => true, 'msg' => "Пак «{$pack['name']}» куплен!", 'gv_coins' => (int)$newCoins]));
    }

    elseif ($action === 'get_my_stickers') {
        $packs = $pdo->prepare("SELECT sp.* FROM sticker_packs sp JOIN user_sticker_packs usp ON sp.id = usp.pack_id WHERE usp.user_id = ? ORDER BY sp.is_default DESC, sp.name ASC");
        $packs->execute([$uid]); $packs = $packs->fetchAll();
        foreach ($packs as &$pack) {
            $stickers = $pdo->prepare("SELECT id, emoji, image FROM stickers WHERE pack_id = ?");
            $stickers->execute([$pack['id']]);
            $pack['stickers'] = $stickers->fetchAll();
        }
        exit(json_encode(['success' => true, 'packs' => $packs]));
    }

    elseif ($action === 'save_push_subscription') {
        $subscriptionJson = $_POST['subscription'] ?? '';
        if (empty($subscriptionJson)) exit(json_encode(['error' => 'Нет данных подписки']));
        $sub = json_decode($subscriptionJson, true);
        if (!$sub || !isset($sub['endpoint']) || !isset($sub['keys'])) exit(json_encode(['error' => 'Неверный формат подписки']));
        $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?")->execute([$sub['endpoint']]);
        $pdo->prepare("INSERT INTO push_subscriptions (user_id, endpoint, public_key, auth_token) VALUES (?, ?, ?, ?)")->execute([$uid, $sub['endpoint'], $sub['keys']['p256dh'] ?? '', $sub['keys']['auth'] ?? '']);
        exit(json_encode(['success' => true, 'msg' => 'Push-подписка сохранена']));
    }

    else { exit(json_encode(['error' => 'Неизвестное действие: ' . $action])); }

} catch (Exception $e) { exit(json_encode(['error' => $e->getMessage()])); }
?>