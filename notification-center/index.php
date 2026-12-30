<?php
$feature = 'notification-center';
$pageTitle = '通知センター';
require __DIR__ . '/../plugin-page.php';
function personalNotifications($db, int $userId): array {
    $dms = personalRows(personalQuery($db, 'SELECT d.id,d.created_at,u.username FROM direct_messages d JOIN users u ON u.id=d.sender_id WHERE d.receiver_id=? ORDER BY d.id DESC LIMIT 100', 'i', $userId));
    $replies = personalRows(personalQuery($db, 'SELECT r.id,r.thread_id,r.created_at,u.username FROM messages r JOIN messages original ON original.id=r.reply_to_id JOIN users u ON u.id=r.user_id WHERE original.user_id=? AND r.user_id<>? ORDER BY r.id DESC LIMIT 100', 'ii', $userId, $userId));
    $reads = personalRows(personalQuery($db, 'SELECT kind,source_id FROM personal_notification_reads WHERE user_id=?', 'i', $userId));
    $seen = [];
    foreach ($reads as $read) $seen[$read['kind'] . ':' . $read['source_id']] = true;
    $entries = [];
    foreach ($dms as $dm) $entries[] = ['kind'=>'dm','id'=>$dm['id'],'date'=>$dm['created_at'],'label'=>$dm['username'] . ' から DM','url'=>'../../dm.php'];
    foreach ($replies as $reply) $entries[] = ['kind'=>'reply','id'=>$reply['id'],'date'=>$reply['created_at'],'label'=>$reply['username'] . ' から返信','url'=>'../../index.php?thread_id=' . (int)$reply['thread_id']];
    foreach ($entries as &$entry) $entry['read'] = isset($seen[$entry['kind'] . ':' . $entry['id']]);
    unset($entry);
    usort($entries, fn($a,$b) => strcmp($b['date'], $a['date']));
    return $entries;
}
$entries = personalNotifications($mysqli, $userId);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    personalCheckPost($token);
    $all = ($_POST['action'] ?? '') === 'all';
    $kind = (string)($_POST['kind'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    foreach ($entries as $entry) {
        if (!$all && ($entry['kind'] !== $kind || (int)$entry['id'] !== $id)) continue;
        $k = $entry['kind'];
        $n = (int)$entry['id'];
        if (!$all && ($_POST['action'] ?? '') === 'unread') {
            personalQuery($mysqli, 'DELETE FROM personal_notification_reads WHERE user_id=? AND kind=? AND source_id=?', 'isi', $userId, $k, $n);
        } else {
            personalQuery($mysqli, 'INSERT IGNORE INTO personal_notification_reads (user_id,kind,source_id) VALUES (?,?,?)', 'isi', $userId, $k, $n);
        }
    }
    personalRedirect();
}
$unread = count(array_filter($entries, fn($e) => !$e['read']));
ob_start();
?>
<p>受信 DM と自分の投稿への返信を表示します。各種別の直近100件が対象です。</p>
<section><h2>通知一覧 · 未読 <?= $unread ?> 件</h2>
<form method="post"><?php personalToken($token); ?><button name="action" value="all">一覧をすべて既読にする</button></form>
<?php if (!$entries): ?><p>通知はありません。</p><?php endif; ?>
<?php foreach ($entries as $entry): ?>
<article class="item <?= $entry['read'] ? '' : 'unread' ?>">
<strong><?= personalEscape($entry['label']) ?></strong> · <?= $entry['read'] ? '既読' : '未読' ?>
<div class="muted"><?= personalEscape($entry['date']) ?></div>
<a href="<?= personalEscape($entry['url']) ?>">SYCS で開く</a>
<form method="post"><?php personalToken($token); ?>
<input type="hidden" name="kind" value="<?= personalEscape($entry['kind']) ?>">
<input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
<button name="action" value="<?= $entry['read'] ? 'unread' : 'read' ?>"><?= $entry['read'] ? '未読に戻す' : '既読にする' ?></button></form>
</article><?php endforeach; ?></section>
<?php $content = ob_get_clean(); require __DIR__ . '/../personal-layout.php'; ?>
