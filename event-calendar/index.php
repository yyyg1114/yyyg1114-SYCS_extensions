<?php
$feature = 'event-calendar';
$pageTitle = 'イベントカレンダー';
require __DIR__ . '/../plugin-page.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    personalCheckPost($token);
    if (($_POST['action'] ?? '') === 'delete') {
        personalQuery($mysqli, 'DELETE FROM personal_calendar_events WHERE id=? AND user_id=?', 'ii', (int)($_POST['id'] ?? 0), $userId);
        personalRedirect();
    }
    $title = trim((string)($_POST['title'] ?? ''));
    $date = (string)($_POST['starts_at'] ?? '');
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date);
    $minutes = filter_var($_POST['minutes'] ?? null, FILTER_VALIDATE_INT);
    $meeting = trim((string)($_POST['meeting_id'] ?? ''));
    if ($title === '' || mb_strlen($title) > 160 || !$parsed || $parsed->format('Y-m-d\TH:i') !== $date ||
        !in_array($minutes, [0, 5, 10, 30, 60], true) || !preg_match('/^[a-zA-Z0-9_-]{0,20}$/', $meeting)) {
        $error = 'タイトル、日時、通知時間、会議 ID を確認してください。';
    } else {
        $sqlDate = $parsed->format('Y-m-d H:i:s');
        personalQuery($mysqli, 'INSERT INTO personal_calendar_events (user_id,title,starts_at,remind_minutes,meeting_id) VALUES (?,?,?,?,?)', 'issis', $userId, $title, $sqlDate, $minutes, $meeting);
        personalRedirect();
    }
}
$events = personalRows(personalQuery($mysqli, 'SELECT * FROM personal_calendar_events WHERE user_id=? ORDER BY starts_at', 'i', $userId));
ob_start();
?>
<p>個人の会議予定を登録します。日時はサーバーのタイムゾーン（<?= personalEscape(date_default_timezone_get()) ?>）で扱います。</p>
<section><h2>予定を追加</h2>
<?php if ($error): ?><p role="alert"><?= personalEscape($error) ?></p><?php endif; ?>
<form method="post"><?php personalToken($token); ?>
<label>タイトル <input name="title" maxlength="160" required></label>
<label>開始日時 <input type="datetime-local" name="starts_at" required></label>
<label>画面内のリマインダー <select name="minutes">
<?php foreach ([0,5,10,30,60] as $n): ?><option value="<?= $n ?>" <?= $n === 10 ? 'selected' : '' ?>><?= $n === 0 ? '開始時' : $n . '分前' ?></option><?php endforeach; ?>
</select></label>
<label>会議 ID（任意） <input name="meeting_id" maxlength="20"></label>
<button>追加</button></form></section>
<section><h2>予定一覧</h2>
<p class="muted">リマインダーはこのページを開いている間に表示します。</p>
<p id="reminder" role="status" aria-live="polite"></p>
<?php if (!$events): ?><p>予定はありません。</p><?php endif; ?>
<?php foreach ($events as $event): ?>
<article class="item" data-event-id="<?= (int)$event['id'] ?>" data-start="<?= strtotime($event['starts_at']) ?>" data-minutes="<?= (int)$event['remind_minutes'] ?>">
<strong><?= personalEscape($event['title']) ?></strong>
<div><?= personalEscape($event['starts_at']) ?> · <?= (int)$event['remind_minutes'] ?>分前</div>
<?php if ($event['meeting_id'] !== ''): ?><div>会議 ID <?= personalEscape($event['meeting_id']) ?> · <a href="../../meetings.php">会議一覧</a></div><?php endif; ?>
<form method="post"><?php personalToken($token); ?><input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
<button name="action" value="delete">削除</button></form></article>
<?php endforeach; ?></section>
<?php $content = ob_get_clean(); require __DIR__ . '/../personal-layout.php'; ?>
