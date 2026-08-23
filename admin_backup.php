<?php
require_once 'config.php';
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
$me = getUser($pdo, $_SESSION['user_id']);
if (!$me || $me['role'] !== 'admin') { http_response_code(403); die('Доступ запрещён'); }

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="gramvibe_backup_' . date('Y-m-d_H-i') . '.sql"');

$tables = ['users','posts','comments','messages','cars','car_inventory','races','ai_opponents','cases','case_opens','seasons','season_scores','achievements','user_achievements','notifications','stickers','sticker_packs','user_sticker_packs','friends','post_likes','admin_logs','site_settings','push_subscriptions','daily_logins'];

foreach ($tables as $t) {
    try {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch();
        echo "--\n-- TABLE: $t\n--\nDROP TABLE IF EXISTS `$t`;\n{$create['Create Table']};\n\n";
        $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $cols = array_keys($rows[0]);
            foreach ($rows as $r) {
                $vals = array_map(function($v) use ($pdo) { return $v === null ? 'NULL' : $pdo->quote($v); }, array_values($r));
                echo "INSERT INTO `$t` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $vals) . ");\n";
            }
        }
    } catch (Exception $e) { echo "-- ERROR: {$e->getMessage()}\n"; }
}