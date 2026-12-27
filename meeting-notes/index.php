<?php
require_once __DIR__ . '/../../../backend/session_config.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../../login.php'); exit; }
require_once __DIR__ . '/../../../backend/db.php';
require_once __DIR__ . '/../registry.php';
sycsRequireExtension($mysqli, (int)$_SESSION['user_id'], 'meeting-notes');
try {
    $check = $mysqli->query('SELECT 1 FROM personal_meeting_notes LIMIT 0');
    $check->free();
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() !== 1146) throw $e;
    http_response_code(503);
    ?>
    <!doctype html><html lang="ja"><meta charset="utf-8"><title>会議メモの準備</title>
    <link rel="stylesheet" href="../shared.css">
    <main><h1>会議メモの準備が必要です</h1>
    <p>管理者は migrations/002_personal_meeting_notes.sql を対象データベースに適用してください。</p>
    <a href="../../index.php">SYCS に戻る</a></main></html>
    <?php
    exit;
}
$userId = (int)$_SESSION['user_id'];
$_SESSION['notes_token'] ??= bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim((string)($_POST['meeting_id'] ?? ''));
    $body = trim((string)($_POST['body'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    if (!hash_equals($_SESSION['notes_token'], (string)($_POST['token'] ?? ''))) {
        $error = '画面を再読み込みしてください。';
    } elseif (!preg_match('/^[a-zA-Z0-9_-]{1,20}$/', $id) || strlen($title)>240 || strlen($body)>60000) {
        $error = '会議 ID または入力の長さを確認してください。';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $stmt = $mysqli->prepare('DELETE FROM personal_meeting_notes WHERE user_id=? AND meeting_id=?');
        $stmt->bind_param('is', $userId, $id);
        $stmt->execute();
        header('Location: index.php'); exit;
    } else {
        $stmt = $mysqli->prepare('INSERT INTO personal_meeting_notes (user_id,meeting_id,title,body) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),body=VALUES(body),updated_at=CURRENT_TIMESTAMP');
        $stmt->bind_param('isss', $userId, $id, $title, $body);
        $stmt->execute();
        header('Location: index.php?meeting_id=' . rawurlencode($id)); exit;
    }
}
$stmt = $mysqli->prepare('SELECT meeting_id,title,body,updated_at FROM personal_meeting_notes WHERE user_id=? ORDER BY updated_at DESC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$selected = ['meeting_id'=>'','title'=>'','body'=>''];
foreach ($notes as $note) if ($note['meeting_id'] === ($_GET['meeting_id'] ?? '')) $selected = $note;
function noteEscape($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="ja"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>会議メモ</title><link rel="stylesheet" href="../shared.css">
<main><a href="../../index.php">← SYCS に戻る</a><h1>会議メモ</h1>
<p>会議 ID ごとに自分用のメモを保存します。同じ ID で保存すると既存のメモを更新します。</p>
<section><h2>メモの編集</h2>
<?php if ($error): ?><p role="alert"><?= noteEscape($error) ?></p><?php endif; ?>
<form method="post">
<input type="hidden" name="token" value="<?= noteEscape($_SESSION['notes_token']) ?>">
<label>会議 ID <input required maxlength="20" name="meeting_id" value="<?= noteEscape($selected['meeting_id']) ?>"></label>
<label>タイトル <input maxlength="80" name="title" value="<?= noteEscape($selected['title']) ?>"></label>
<label>メモ・ToDo <textarea rows="10" maxlength="20000" name="body"><?= noteEscape($selected['body']) ?></textarea></label>
<button name="action" value="save">保存</button>
<?php if ($selected['meeting_id'] !== ''): ?><button name="action" value="delete" formnovalidate onclick="return confirm('このメモを削除しますか？')">削除</button><?php endif; ?>
</form></section>
<section><h2>保存済みメモ</h2><a href="index.php">新規作成</a>
<?php if (!$notes): ?><p>まだメモはありません。</p><?php endif; ?>
<ul><?php foreach ($notes as $note): ?><li><a href="?meeting_id=<?= rawurlencode($note['meeting_id']) ?>"><?= noteEscape($note['title'] ?: $note['meeting_id']) ?></a> · <?= noteEscape($note['updated_at']) ?></li><?php endforeach; ?></ul>
</section></main></html>

