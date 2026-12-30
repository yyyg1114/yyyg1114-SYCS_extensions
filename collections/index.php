<?php
$feature = 'collections';
$pageTitle = 'コレクション';
require __DIR__ . '/../plugin-page.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    personalCheckPost($token);
    $action = $_POST['action'] ?? '';
    $folder = (int)($_POST['folder'] ?? 0);
    $thread = (int)($_POST['thread'] ?? 0);
    if ($action === 'create') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) $error = 'フォルダ名を80文字以内で入力してください。';
        else {
            personalQuery($mysqli, 'INSERT IGNORE INTO personal_collection_folders (user_id,name) VALUES (?,?)', 'is', $userId, $name);
            personalRedirect();
        }
    } elseif ($action === 'delete') {
        personalQuery($mysqli, 'DELETE FROM personal_collection_folders WHERE id=? AND user_id=?', 'ii', $folder, $userId);
        personalRedirect();
    } elseif ($action === 'assign') {
        personalQuery($mysqli, 'INSERT IGNORE INTO personal_collection_items (folder_id,thread_id) SELECT p.id,f.thread_id FROM personal_collection_folders p JOIN favorites f ON f.user_id=p.user_id WHERE p.id=? AND p.user_id=? AND f.thread_id=?', 'iii', $folder, $userId, $thread);
        personalRedirect();
    } elseif ($action === 'remove') {
        personalQuery($mysqli, 'DELETE i FROM personal_collection_items i JOIN personal_collection_folders p ON p.id=i.folder_id WHERE p.user_id=? AND i.folder_id=? AND i.thread_id=?', 'iii', $userId, $folder, $thread);
        personalRedirect();
    }
}
$folders = personalRows(personalQuery($mysqli, 'SELECT id,name FROM personal_collection_folders WHERE user_id=? ORDER BY name', 'i', $userId));
$favorites = personalRows(personalQuery($mysqli, 'SELECT t.id,t.name FROM favorites f JOIN threads t ON t.id=f.thread_id WHERE f.user_id=? ORDER BY t.name', 'i', $userId));
$items = personalRows(personalQuery($mysqli, 'SELECT i.folder_id,t.id,t.name FROM personal_collection_items i JOIN personal_collection_folders p ON p.id=i.folder_id JOIN favorites f ON f.user_id=p.user_id AND f.thread_id=i.thread_id JOIN threads t ON t.id=i.thread_id WHERE p.user_id=? ORDER BY t.name', 'i', $userId));
ob_start();
?>
<p>SYCS のお気に入りスレッドをフォルダに整理します。</p>
<section><h2>フォルダを作成</h2>
<form method="post"><?php personalToken($token); ?>
<label>フォルダ名 <input name="name" maxlength="80" required></label>
<button name="action" value="create">作成</button></form>
<?php if ($error): ?><p role="alert"><?= personalEscape($error) ?></p><?php endif; ?></section>
<?php foreach ($folders as $folder): ?>
<section><h2><?= personalEscape($folder['name']) ?></h2>
<ul><?php foreach ($items as $item): if ($item['folder_id'] != $folder['id']) continue; ?>
<li><a href="../../index.php?thread_id=<?= (int)$item['id'] ?>"><?= personalEscape($item['name']) ?></a>
<form method="post"><?php personalToken($token); ?>
<input type="hidden" name="folder" value="<?= (int)$folder['id'] ?>"><input type="hidden" name="thread" value="<?= (int)$item['id'] ?>">
<button name="action" value="remove">フォルダから外す</button></form></li>
<?php endforeach; ?></ul>
<?php if ($favorites): ?><form method="post"><?php personalToken($token); ?>
<input type="hidden" name="folder" value="<?= (int)$folder['id'] ?>">
<label>お気に入り <select name="thread"><?php foreach ($favorites as $fav): ?>
<option value="<?= (int)$fav['id'] ?>"><?= personalEscape($fav['name']) ?></option><?php endforeach; ?></select></label>
<button name="action" value="assign">追加</button></form><?php endif; ?>
<form method="post"><?php personalToken($token); ?><input type="hidden" name="folder" value="<?= (int)$folder['id'] ?>">
<button name="action" value="delete">フォルダを削除</button></form></section>
<?php endforeach; ?>
<?php if (!$favorites): ?><p>先に SYCS でスレッドをお気に入りに登録してください。</p><?php endif; ?>
<?php $content = ob_get_clean(); require __DIR__ . '/../personal-layout.php'; ?>
