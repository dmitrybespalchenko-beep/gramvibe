<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

$host = 'localhost';
$db   = 'f1300623_gramvibe';
$user = 'f1300623_gramvibe';
$pass = 'AquaReal15';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (\PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}

define('VAPID_PUBLIC_KEY', 'BBV0uat5G6kE9wlIMvvtLie7b1XHep1N_sZL9rMAQHqFJm3WJLgj7meoQSve6iopNYTVRGPjcyuEu1Hr7xoH04k');
define('VAPID_PRIVATE_KEY', '4QW6kzBebkXigxTYZZHQdvhUEdaT7L1IiOZX_HBp5Es');
define('VAPID_SUBJECT', 'mailto:admin@gramvibe.ru');

function base64url_encode($data) { return rtrim(strtr(base64_encode($data), '+/', '-_'), '='); }
function base64url_decode($data) { return base64_decode(strtr($data, '-_', '+/')); }

function convertVapidToPem($base64urlKey) {
    $key = base64url_decode($base64urlKey);
    $oid = "\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
    $version = "\x02\x01\x01";
    $privOctet = "\x04\x20" . str_pad($key, 32, "\x00", STR_PAD_LEFT);
    $params = "\xa0" . chr(strlen($oid)) . $oid;
    $inner = $version . $privOctet . $params;
    $seq = "\x30" . chr(strlen($inner)) . $inner;
    return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($seq), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
}

function derSignatureToRaw($der) {
    $pos = 2;
    if (ord($der[1]) > 0x80) $pos += (ord($der[1]) - 0x80);
    $pos++; $rLen = ord($der[$pos]); $pos++;
    $r = substr($der, $pos, $rLen); $pos += $rLen; $pos++;
    $sLen = ord($der[$pos]); $pos++;
    $s = substr($der, $pos, $sLen);
    return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT) . str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
}

function createVapidJWT($audience) {
    $header = base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $claims = base64url_encode(json_encode(['aud' => $audience, 'exp' => time() + 43200, 'sub' => VAPID_SUBJECT]));
    $signInput = $header . '.' . $claims;
    $pem = convertVapidToPem(VAPID_PRIVATE_KEY);
    $privKey = openssl_pkey_get_private($pem);
    if (!$privKey) return null;
    $signature = '';
    if (!openssl_sign($signInput, $signature, $privKey, OPENSSL_ALGO_SHA256)) return null;
    return $signInput . '.' . base64url_encode(derSignatureToRaw($signature));
}

function sendWebPush($pdo, $userId, $title, $body, $url = '/') {
    try {
        $stmt = $pdo->prepare("SELECT endpoint, public_key, auth_token FROM push_subscriptions WHERE user_id = ?");
        $stmt->execute([$userId]);
        $subscriptions = $stmt->fetchAll();
        if (empty($subscriptions)) return;
        $payload = json_encode(['title' => $title, 'body' => $body, 'icon' => '/icon-192.png', 'badge' => '/icon-192.png', 'tag' => 'gramvibe-' . $userId . '-' . time(), 'url' => $url], JSON_UNESCAPED_UNICODE);
        foreach ($subscriptions as $sub) {
            try {
                $parsed = parse_url($sub['endpoint']);
                $audience = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? '');
                $jwt = createVapidJWT($audience);
                if (!$jwt) continue;
                $ch = curl_init($sub['endpoint']);
                curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Length: ' . strlen($payload), 'Authorization: WebPush ' . $jwt, 'Crypto-Key: p256ecdsa=' . VAPID_PUBLIC_KEY, 'TTL: 86400', 'Urgency: normal']]);
                curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code === 410 || $code === 404) $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?")->execute([$sub['endpoint']]);
            } catch (Exception $e) { error_log('WebPush error: ' . $e->getMessage()); }
        }
    } catch (Exception $e) { error_log('WebPush error: ' . $e->getMessage()); }
}

function touchOnline($pdo, $userId) { $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$userId]); }
function isOnline($lastSeen, $threshold = 120) { return $lastSeen && (time() - strtotime($lastSeen)) < $threshold; }
function formatLastSeen($lastSeen) {
    if (!$lastSeen) return 'не в сети';
    $diff = time() - strtotime($lastSeen);
    if ($diff < 120) return 'онлайн';
    if ($diff < 3600) return 'был(а) ' . floor($diff / 60) . ' мин назад';
    if ($diff < 86400) return 'был(а) ' . floor($diff / 3600) . ' ч назад';
    return 'был(а) ' . floor($diff / 86400) . ' дн назад';
}

function addCoins($pdo, $userId, $delta) { $pdo->prepare("UPDATE users SET gv_coins = GREATEST(0, gv_coins + ?) WHERE id = ?")->execute([$delta, $userId]); }
function addEnergy($pdo, $userId, $delta) { $pdo->prepare("UPDATE users SET energy = GREATEST(0, LEAST(100, energy + ?)) WHERE id = ?")->execute([$delta, $userId]); }
function syncEnergy($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT energy, last_energy_ts FROM users WHERE id = ?"); $stmt->execute([$userId]); $row = $stmt->fetch();
    if (!$row) return;
    $gain = intdiv(time() - strtotime($row['last_energy_ts']), 600);
    if ($gain > 0) $pdo->prepare("UPDATE users SET energy = LEAST(100, energy + ?), last_energy_ts = NOW() WHERE id = ?")->execute([$gain, $userId]);
}

function getUser($pdo, $id) { $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?"); $stmt->execute([$id]); return $stmt->fetch(); }

function getCar($pdo, $userId) { $stmt = $pdo->prepare("SELECT * FROM cars WHERE user_id = ?"); $stmt->execute([$userId]); return $stmt->fetch(); }
function getCarPower($car) {
    if (!$car) return 0;
    $tuning = isset($car['tuning']) ? (int)$car['tuning'] : 0;
    return (int)$car['level'] * 10 + (int)$car['condition_pct'] * 0.5 + (int)$car['fuel'] * 0.5 + $tuning;
}
function getCarEmoji($type) {
    $map = ['sedan'=>'','suv'=>'🚙','taxi'=>'🚕','pickup'=>'🛻','sport'=>'🏎️','police'=>'🚓','f1'=>'🏎️','firetruck'=>'🚒','cyber'=>'👾','ufo'=>'🛸','drift'=>'🚗','monster'=>'🛻'];
    return $map[$type] ?? '🚗';
}
function getCarName($type) {
    $map = ['sedan'=>'LADA Vesta Sport','suv'=>'Toyota RAV4','taxi'=>'NYC Yellow Cab','pickup'=>'Ford F-150 Raptor','sport'=>'Porsche 911 Turbo','police'=>'Dodge Charger Pursuit','f1'=>'Ferrari SF90','firetruck'=>'Rosenbauer Panther','cyber'=>'DeLorean DMC-12','ufo'=>'Tesla Cybertruck UFO','drift'=>'Nissan Silvia S15','monster'=>'Monster Jam Grave Digger'];
    return $map[$type] ?? 'Машина';
}
function getCarRarity($type) {
    $map = ['sedan'=>'common','suv'=>'common','taxi'=>'rare','pickup'=>'rare','sport'=>'epic','police'=>'epic','f1'=>'legendary','firetruck'=>'legendary','cyber'=>'mythic','ufo'=>'mythic','drift'=>'rare','monster'=>'epic'];
    return $map[$type] ?? 'common';
}
function getRarityColor($rarity) {
    $map = ['common'=>'#9ca3af','rare'=>'#22c55e','epic'=>'#3b82f6','legendary'=>'#a855f7','mythic'=>'#f59e0b'];
    return $map[$rarity] ?? '#9ca3af';
}
function getRarityLabel($rarity) {
    $map = ['common'=>'⚪ Common','rare'=>' Rare','epic'=>'🔵 Epic','legendary'=>'🟣 Legendary','mythic'=>' Mythic'];
    return $map[$rarity] ?? '⚪ Common';
}

function getCarImage($type) {
    foreach (['png', 'jpg', 'webp'] as $ext) {
        $path = __DIR__ . '/uploads/cars/' . $type . '.' . $ext;
        if (file_exists($path)) return 'uploads/cars/' . $type . '.' . $ext;
    }
    return null;
}

function fuelCar($pdo, $userId) { $pdo->prepare("UPDATE cars SET fuel = LEAST(100, fuel + 30), last_fueled = NOW() WHERE user_id = ?")->execute([$userId]); }
function repairCar($pdo, $userId) { $pdo->prepare("UPDATE cars SET condition_pct = LEAST(100, condition_pct + 40) WHERE user_id = ?")->execute([$userId]); }
function tuneCar($pdo, $userId) { $pdo->prepare("UPDATE car_inventory SET tuning = tuning + 5 WHERE user_id = ? AND car_type = (SELECT car_type FROM cars WHERE user_id = ? LIMIT 1)")->execute([$userId, $userId]); }

function getAiOpponents($pdo) { return $pdo->query("SELECT * FROM ai_opponents ORDER BY power_mult ASC")->fetchAll(); }
function getAiOpponent($pdo, $id) { $stmt = $pdo->prepare("SELECT * FROM ai_opponents WHERE id = ?"); $stmt->execute([$id]); return $stmt->fetch(); }
function getAiPower($ai, $playerCar) { return (int)(getCarPower($playerCar) * (float)$ai['power_mult']) + rand(-8, 8); }

function getTrackInfo($track) {
    $tracks = [
        'city' => ['name' => 'Ночной город', 'emoji' => '🏙️', 'min_level' => 1, 'reward_mult' => 1.0, 'desc' => 'Стандартная трасса'],
        'desert' => ['name' => 'Пустыня', 'emoji' => '🏜️', 'min_level' => 3, 'reward_mult' => 1.3, 'desc' => 'Бонус кроссоверам'],
        'ice' => ['name' => 'Ледяное озеро', 'emoji' => '❄️', 'min_level' => 5, 'reward_mult' => 1.5, 'desc' => 'Нужен полный бак'],
        'volcano' => ['name' => 'Вулкан', 'emoji' => '', 'min_level' => 10, 'reward_mult' => 2.0, 'desc' => 'Высокий риск, x2 награда']
    ];
    return $tracks[$track] ?? $tracks['city'];
}
function getWeather() { return rand(1, 100) <= 30 ? 'rain' : 'dry'; }
function calcRacePower($car, $weather, $usedNitro) {
    $power = getCarPower($car);
    if ($weather === 'rain') $power *= 0.85;
    if ($usedNitro) $power *= 1.2;
    return (int)($power + rand(-10, 10));
}

function finishRace($pdo, $userId, $opponentId, $winnerId, $track, $weather, $myPower, $oppPower, $usedNitro, $rewardMult = 1.0) {
    $car = getCar($pdo, $userId);
    $trackInfo = getTrackInfo($track);
    $isWin = ($winnerId == $userId);
    $baseCoins = $isWin ? rand(30, 50) : rand(10, 20);
    $coins = (int)($baseCoins * $trackInfo['reward_mult'] * $rewardMult);
    $exp = $isWin ? rand(20, 35) : rand(5, 15);
    $newStreak = $isWin ? ((int)$car['win_streak'] + 1) : 0;
    $streakMult = 1 + min($newStreak * 0.1, 0.5);
    $coins = (int)($coins * $streakMult);
    $pdo->beginTransaction();
    addCoins($pdo, $userId, $coins);
    $energyDelta = $isWin ? 20 : -10;
    addEnergy($pdo, $userId, $energyDelta);
    $newExp = (int)$car['exp'] + $exp;
    $newLevel = (int)$car['level'];
    $expNeeded = $newLevel * 100;
    if ($newExp >= $expNeeded) { $newLevel++; $newExp -= $expNeeded; }
    $fuelLoss = rand(15, 25);
    $condLoss = rand(10, 20);
    $pdo->prepare("UPDATE cars SET exp = ?, level = ?, wins = wins + ?, losses = losses + ?, races_total = races_total + 1, win_streak = ?, best_streak = GREATEST(best_streak, ?), fuel = GREATEST(0, fuel - ?), condition_pct = GREATEST(0, condition_pct - ?) WHERE user_id = ?")->execute([$newExp, $newLevel, $isWin ? 1 : 0, $isWin ? 0 : 1, $newStreak, $newStreak, $fuelLoss, $condLoss, $userId]);
    $pdo->prepare("INSERT INTO races (user_id, opponent_id, winner_id, track, weather, my_power, opp_power, used_nitro, coins_reward, exp_reward) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")->execute([$userId, $opponentId, $winnerId, $track, $weather, $myPower, $oppPower, $usedNitro ? 1 : 0, $coins, $exp]);
    $season = $pdo->query("SELECT id FROM seasons WHERE status = 'active' LIMIT 1")->fetch();
    if ($season) {
        $points = $isWin ? 50 : 10;
        $pdo->prepare("INSERT INTO season_scores (user_id, season_id, points, races_count, wins) VALUES (?, ?, ?, 1, ?) ON DUPLICATE KEY UPDATE points = points + ?, races_count = races_count + 1, wins = wins + ?")->execute([$userId, $season['id'], $points, $isWin ? 1 : 0, $points, $isWin ? 1 : 0]);
    }
    $pdo->commit();
    checkAchievements($pdo, $userId);
    return ['win' => $isWin, 'coins' => $coins, 'exp' => $exp, 'energy_delta' => $energyDelta, 'new_level' => $newLevel, 'new_exp' => $newExp, 'streak' => $newStreak, 'fuel_loss' => $fuelLoss, 'cond_loss' => $condLoss, 'streak_mult' => $streakMult];
}

function getCases($pdo) { return $pdo->query("SELECT * FROM cases ORDER BY price ASC")->fetchAll(); }
function openCase($pdo, $userId, $caseId) {
    $case = $pdo->prepare("SELECT * FROM cases WHERE id = ?"); $case->execute([$caseId]); $case = $case->fetch();
    if (!$case) return ['error' => 'Кейс не найден'];
    $user = getUser($pdo, $userId);
    if ($user['gv_coins'] < $case['price']) return ['error' => 'Недостаточно 💠! Нужно ' . $case['price']];
    $weights = json_decode($case['rarity_weights'], true);
    $totalWeight = array_sum($weights);
    $roll = rand(1, $totalWeight);
    $cumulative = 0;
    $wonRarity = 'common';
    foreach ($weights as $rarity => $weight) { $cumulative += $weight; if ($roll <= $cumulative) { $wonRarity = $rarity; break; } }
    $carsByRarity = ['common' => ['sedan', 'suv'], 'rare' => ['taxi', 'pickup', 'drift'], 'epic' => ['sport', 'police', 'monster'], 'legendary' => ['f1', 'firetruck'], 'mythic' => ['cyber', 'ufo']];
    $available = $carsByRarity[$wonRarity] ?? ['sedan'];
    $wonCar = $available[array_rand($available)];
    $existing = $pdo->prepare("SELECT id FROM car_inventory WHERE user_id = ? AND car_type = ?"); $existing->execute([$userId, $wonCar]);
    $isDuplicate = $existing->fetch() ? true : false;
    $refund = 0;
    if ($isDuplicate) { $refundMap = ['common' => 10, 'rare' => 30, 'epic' => 80, 'legendary' => 200, 'mythic' => 500]; $refund = $refundMap[$wonRarity] ?? 10; }
    $pdo->beginTransaction();
    addCoins($pdo, $userId, -$case['price'] + $refund);
    if (!$isDuplicate) { $pdo->prepare("INSERT INTO car_inventory (user_id, car_type, rarity, level, is_active, tuning) VALUES (?, ?, ?, 1, 0, 0)")->execute([$userId, $wonCar, $wonRarity]); }
    $pdo->prepare("INSERT INTO case_opens (user_id, case_id, car_type, rarity, was_duplicate, coins_refund) VALUES (?, ?, ?, ?, ?, ?)")->execute([$userId, $caseId, $wonCar, $wonRarity, $isDuplicate ? 1 : 0, $refund]);
    $pdo->commit();
    checkAchievements($pdo, $userId);
    $newCoins = $pdo->query("SELECT gv_coins FROM users WHERE id = " . (int)$userId)->fetchColumn();
    return ['success' => true, 'car_type' => $wonCar, 'car_name' => getCarName($wonCar), 'car_emoji' => getCarEmoji($wonCar), 'rarity' => $wonRarity, 'rarity_label' => getRarityLabel($wonRarity), 'rarity_color' => getRarityColor($wonRarity), 'is_duplicate' => $isDuplicate, 'refund' => $refund, 'price_paid' => $case['price'], 'new_coins' => (int)$newCoins];
}
function getCollection($pdo, $userId) {
    $allCars = ['sedan','suv','taxi','pickup','sport','police','f1','firetruck','cyber','ufo','drift','monster'];
    $owned = $pdo->prepare("SELECT car_type, rarity, level, tuning FROM car_inventory WHERE user_id = ?"); $owned->execute([$userId]);
    $ownedMap = [];
    foreach ($owned->fetchAll() as $row) $ownedMap[$row['car_type']] = $row;
    $collection = [];
    foreach ($allCars as $type) {
        $r = getCarRarity($type);
        $collection[] = ['type' => $type, 'name' => getCarName($type), 'emoji' => getCarEmoji($type), 'rarity' => $r, 'rarity_label' => getRarityLabel($r), 'rarity_color' => getRarityColor($r), 'owned' => isset($ownedMap[$type]), 'level' => $ownedMap[$type]['level'] ?? 0, 'tuning' => $ownedMap[$type]['tuning'] ?? 0];
    }
    return $collection;
}
function switchCar($pdo, $userId, $carType) {
    $check = $pdo->prepare("SELECT id, tuning, level FROM car_inventory WHERE user_id = ? AND car_type = ?"); $check->execute([$userId, $carType]);
    $inv = $check->fetch();
    if (!$inv) return ['error' => 'Машина не в коллекции'];
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE car_inventory SET is_active = 0 WHERE user_id = ?")->execute([$userId]);
    $pdo->prepare("UPDATE car_inventory SET is_active = 1 WHERE user_id = ? AND car_type = ?")->execute([$userId, $carType]);
    $pdo->prepare("UPDATE cars SET car_type = ?, name = ?, level = ?, power_bonus = ? WHERE user_id = ?")->execute([$carType, getCarName($carType), $inv['level'], $inv['tuning'], $userId]);
    $pdo->commit();
    return ['success' => true];
}

function getChampionship($pdo) {
    $season = $pdo->query("SELECT * FROM seasons WHERE status = 'active' LIMIT 1")->fetch();
    if (!$season) return ['season' => null, 'scores' => []];
    $scores = $pdo->prepare("SELECT ss.*, u.username, u.full_name, u.avatar FROM season_scores ss JOIN users u ON ss.user_id = u.id WHERE ss.season_id = ? ORDER BY ss.points DESC LIMIT 100");
    $scores->execute([$season['id']]);
    return ['season' => $season, 'scores' => $scores->fetchAll()];
}

function getFriendRow($pdo, $a, $b) {
    $stmt = $pdo->prepare("SELECT * FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?) LIMIT 1");
    $stmt->execute([$a, $b, $b, $a]);
    return $stmt->fetch();
}
function getFriends($pdo, $uid) {
    $stmt = $pdo->prepare("SELECT u.id, u.username, u.full_name, u.avatar, u.last_seen FROM friends f JOIN users u ON u.id = CASE WHEN f.user_id = ? THEN f.friend_id ELSE f.user_id END WHERE (f.user_id = ? OR f.friend_id = ?) AND f.status = 'accepted' ORDER BY u.full_name ASC");
    $stmt->execute([$uid, $uid, $uid]);
    return $stmt->fetchAll();
}
function getFriendRequests($pdo, $uid) {
    $stmt = $pdo->prepare("SELECT u.id, u.username, u.full_name, u.avatar, u.last_seen FROM friends f JOIN users u ON u.id = f.user_id WHERE f.friend_id = ? AND f.status = 'pending' ORDER BY f.created_at DESC");
    $stmt->execute([$uid]);
    return $stmt->fetchAll();
}
function getFriendsCount($pdo, $uid) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM friends WHERE (user_id = ? OR friend_id = ?) AND status = 'accepted'");
    $stmt->execute([$uid, $uid]);
    return (int)$stmt->fetchColumn();
}

function createNotification($pdo, $userId, $fromUserId, $type, $message, $postId = null, $commentId = null) {
    if ($fromUserId && (int)$fromUserId === (int)$userId) return;
    $pdo->prepare("INSERT INTO notifications (user_id, from_user_id, type, message, post_id, comment_id) VALUES (?, ?, ?, ?, ?, ?)")->execute([$userId, $fromUserId, $type, $message, $postId, $commentId]);
    sendWebPush($pdo, $userId, 'GramVibe', $message, '/');
}
function getUnreadNotificationsCount($pdo, $userId) { $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0"); $stmt->execute([$userId]); return (int)$stmt->fetchColumn(); }
function markNotificationsRead($pdo, $userId) { $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$userId]); }

function addComment($pdo, $postId, $userId, $content) { $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)"); $stmt->execute([$postId, $userId, $content]); return $pdo->lastInsertId(); }
function getCommentsForPost($pdo, $postId) { $stmt = $pdo->prepare("SELECT c.*, u.username, u.full_name, u.avatar FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? ORDER BY c.created_at ASC LIMIT 100"); $stmt->execute([$postId]); return $stmt->fetchAll(); }

function checkNewMessages($pdo, $userId, $partnerId, $lastMessageId) {
    $stmt = $pdo->prepare("SELECT m.*, u.username, u.avatar, s.emoji AS sticker_emoji FROM messages m JOIN users u ON m.sender_id = u.id LEFT JOIN stickers s ON m.sticker_id = s.id WHERE m.id > ? AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)) ORDER BY m.created_at ASC LIMIT 50");
    $stmt->execute([$lastMessageId, $userId, $partnerId, $partnerId, $userId]);
    return $stmt->fetchAll();
}
function getLastMessageId($pdo, $userId, $partnerId) { $stmt = $pdo->prepare("SELECT MAX(id) FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)"); $stmt->execute([$userId, $partnerId, $partnerId, $userId]); return (int)$stmt->fetchColumn(); }

function checkDailyReward($pdo, $userId) {
    $today = date('Y-m-d');
    $check = $pdo->prepare("SELECT * FROM daily_logins WHERE user_id = ? AND login_date = ?"); $check->execute([$userId, $today]);
    $ex = $check->fetch();
    if ($ex) return ['already' => true, 'streak' => (int)$ex['streak']];
    $prev = $pdo->prepare("SELECT streak FROM daily_logins WHERE user_id = ? AND login_date = ?"); $prev->execute([$userId, date('Y-m-d', strtotime('-1 day'))]);
    $prevRow = $prev->fetch();
    $newStreak = $prevRow ? (int)$prevRow['streak'] + 1 : 1;
    $reward = $newStreak >= 7 ? 50 : ($newStreak >= 3 ? 30 : 20);
    $pdo->prepare("INSERT INTO daily_logins (user_id, login_date, streak, rewarded) VALUES (?, ?, ?, 1)")->execute([$userId, $today, $newStreak]);
    addCoins($pdo, $userId, $reward);
    createNotification($pdo, $userId, null, 'daily_reward', "🔥 Ежедневная награда! +{$reward} 💠 (серия: {$newStreak} дн.)");
    return ['rewarded' => true, 'streak' => $newStreak, 'reward' => $reward];
}

function checkAchievements($pdo, $userId) {
    $newAch = [];
    $stmt = $pdo->prepare("SELECT a.* FROM achievements a WHERE a.id NOT IN (SELECT achievement_id FROM user_achievements WHERE user_id = ?)"); $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $a) {
        $earned = false;
        switch ($a['condition_type']) {
            case 'posts_count': $c = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'likes_received': $c = $pdo->prepare("SELECT COALESCE(SUM(likes),0) FROM posts WHERE user_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'car_level': $car = getCar($pdo, $userId); $earned = $car && (int)$car['level'] >= $a['condition_value']; break;
            case 'coins': $u = getUser($pdo, $userId); $earned = $u && (int)$u['gv_coins'] >= $a['condition_value']; break;
            case 'messages_sent': $c = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'comments_count': $c = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'cars_collected': $c = $pdo->prepare("SELECT COUNT(*) FROM car_inventory WHERE user_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'mythic_obtained': $c = $pdo->prepare("SELECT COUNT(*) FROM car_inventory WHERE user_id = ? AND rarity = 'mythic'"); $c->execute([$userId]); $earned = $c->fetchColumn() >= 1; break;
            case 'streak_days': $c = $pdo->prepare("SELECT MAX(streak) FROM daily_logins WHERE user_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'battles_won': $c = $pdo->prepare("SELECT SUM(wins) FROM cars WHERE user_id = ?"); $c->execute([$userId]); $earned = $c->fetchColumn() >= $a['condition_value']; break;
            case 'friends_count': $earned = getFriendsCount($pdo, $userId) >= $a['condition_value']; break;
        }
        if ($earned) {
            $pdo->prepare("INSERT INTO user_achievements (user_id, achievement_id) VALUES (?, ?)")->execute([$userId, $a['id']]);
            createNotification($pdo, $userId, null, 'achievement', "{$a['icon']} Достижение: {$a['name']}");
            $newAch[] = $a;
        }
    }
    return $newAch;
}
function getUserAchievements($pdo, $userId) { $stmt = $pdo->prepare("SELECT a.* FROM achievements a JOIN user_achievements ua ON a.id = ua.achievement_id WHERE ua.user_id = ? ORDER BY ua.earned_at DESC"); $stmt->execute([$userId]); return $stmt->fetchAll(); }

function grantDefaultPacks($pdo, $userId) { $pdo->prepare("INSERT IGNORE INTO user_sticker_packs (user_id, pack_id) SELECT ?, id FROM sticker_packs WHERE is_default = 1")->execute([$userId]); }

function getAvatarUrl($user) {
    if (!empty($user['avatar']) && $user['avatar'] !== 'default.png') { $path = __DIR__ . '/uploads/' . $user['avatar']; if (file_exists($path)) return 'uploads/' . htmlspecialchars($user['avatar']); }
    $name = urlencode($user['full_name'] ?? $user['username'] ?? '?');
    $colors = ['6d5dfc','a855f7','ec4899','f59e0b','22c55e','06b6d4','ef4444','8b5cf6'];
    return "https://ui-avatars.com/api/?name={$name}&background=" . $colors[abs(crc32($user['username'] ?? 'x')) % count($colors)] . "&color=fff&size=128&bold=true&format=png";
}

function cacheGet($key, $ttl = 60) { $f = __DIR__.'/cache/'.md5($key).'.json'; if (!file_exists($f)) return null; $d = json_decode(file_get_contents($f), true); if (!$d || time() > $d['expires']) { @unlink($f); return null; } return $d['value']; }
function cacheSet($key, $value, $ttl = 60) { $dir = __DIR__.'/cache/'; if (!is_dir($dir)) mkdir($dir, 0755, true); file_put_contents($dir.md5($key).'.json', json_encode(['expires'=>time()+$ttl,'value'=>$value])); }
function cacheClear($key = null) { if ($key) { $f = __DIR__.'/cache/'.md5($key).'.json'; if (file_exists($f)) @unlink($f); } else { foreach (glob(__DIR__.'/cache/*.json') as $f) @unlink($f); } }

function resizeImage($filePath, $maxW = 200, $maxH = 200, $q = 85) {
    if (!function_exists('imagecreatefromstring')) return false;
    $info = getimagesize($filePath); if (!$info) return false;
    $src = match($info['mime']) { 'image/jpeg' => imagecreatefromjpeg($filePath), 'image/png' => imagecreatefrompng($filePath), 'image/gif' => imagecreatefromgif($filePath), 'image/webp' => imagecreatefromwebp($filePath), default => null };
    if (!$src) return false;
    $ratio = min($maxW/$info[0], $maxH/$info[1]); if ($ratio >= 1) { imagedestroy($src); return false; }
    $dst = imagecreatetruecolor((int)($info[0]*$ratio), (int)($info[1]*$ratio));
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $info[0], $info[1]);
    $result = function_exists('imagewebp') ? imagewebp($dst, $filePath, $q) : imagejpeg($dst, $filePath, $q);
    imagedestroy($src); imagedestroy($dst); return $result;
}

function resizePostImage($filePath, $maxSize = 800, $q = 80) {
    if (!function_exists('imagecreatefromstring')) return false;
    $info = getimagesize($filePath); if (!$info) return false;
    $src = match($info['mime']) { 'image/jpeg' => imagecreatefromjpeg($filePath), 'image/png' => imagecreatefrompng($filePath), 'image/gif' => imagecreatefromgif($filePath), 'image/webp' => imagecreatefromwebp($filePath), default => null };
    if (!$src) return false;
    if ($info[0] <= $maxSize && $info[1] <= $maxSize) { imagedestroy($src); return basename($filePath); }
    $ratio = min($maxSize/$info[0], $maxSize/$info[1]);
    $dst = imagecreatetruecolor((int)($info[0]*$ratio), (int)($info[1]*$ratio));
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $info[0], $info[1]);
    $jpg = preg_replace('/\.\w+$/', '.jpg', $filePath);
    $result = imagejpeg($dst, $jpg, $q);
    imagedestroy($src); imagedestroy($dst);
    if ($jpg !== $filePath && file_exists($filePath)) @unlink($filePath);
    return $result ? basename($jpg) : false;
}
?>