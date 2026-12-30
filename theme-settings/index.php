<?php
$feature = 'theme-settings';
$pageTitle = 'テーマ拡張';
require __DIR__ . '/../plugin-page.php';
ob_start();
?>
<p>配色と表示サイズを設定します。文字サイズとレイアウトは拡張機能の画面に適用します。</p>
<section><h2>表示設定</h2>
<form id="theme-form">
<label>配色 <select name="palette"><option value="light">ライト</option><option value="dark">ダーク</option><option value="night">ナイト</option></select></label>
<label>文字サイズ <select name="size"><option value="normal">標準</option><option value="large">大</option></select></label>
<label>画面レイアウト <select name="layout"><option value="normal">標準</option><option value="wide">ワイド</option><option value="compact">コンパクト</option></select></label>
<button type="submit">保存</button><button type="button" id="theme-reset">初期設定に戻す</button>
</form></section>
<?php $content = ob_get_clean(); require __DIR__ . '/../personal-layout.php'; ?>
