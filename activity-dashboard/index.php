<?php
require_once __DIR__ . '/../../../backend/session_config.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../../login.php'); exit; }
require_once __DIR__ . '/../../../backend/db.php';
require_once __DIR__ . '/../registry.php';
sycsRequireExtension($mysqli, (int)$_SESSION['user_id'], 'activity-dashboard');
$userId = (int) $_SESSION['user_id'];
function activityCount($db, $sql, $userId) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_assoc()['total'];
}
$posts = activityCount($mysqli, 'SELECT COUNT(*) total FROM messages WHERE user_id = ? AND created_at >= NOW() - INTERVAL 7 DAY', $userId);
$dms = activityCount($mysqli, 'SELECT COUNT(*) total FROM direct_messages WHERE sender_id = ? AND created_at >= NOW() - INTERVAL 7 DAY', $userId);
$days = [];
$stmt = $mysqli->prepare('SELECT DATE(created_at) AS activity_day, COUNT(*) total FROM direct_messages WHERE sender_id = ? AND created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(created_at)');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $days[$row['activity_day']] = (int)$row['total'];
?>
<!doctype html><html lang="ja"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>活動ダッシュボード</title><link rel="stylesheet" href="../shared.css">
<main><a href="../../index.php">← SYCS に戻る</a><h1>活動ダッシュボード</h1>
<section><h2>直近7日間</h2><div class="cards"><article>投稿<strong><?= $posts ?></strong></article><article>送信した DM<strong><?= $dms ?></strong></article></div></section>
<section><h2>日別の DM 送信数</h2>
<?php for ($i=6;$i>=0;$i--): $day=date('Y-m-d', strtotime("-$i days")); $n=$days[$day]??0; ?>
<div class="barrow"><span><?= $day ?></span><meter min="0" max="<?= max(1,...array_values($days ?: [0])) ?>" value="<?= $n ?>"></meter><span><?= $n ?></span></div>
<?php endfor; ?></section></main></html>


