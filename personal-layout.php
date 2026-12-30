<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="../personal.css">
<script defer src="../personal.js"></script>
</head>
<body data-user="<?= htmlspecialchars($storageScope, ENT_QUOTES, 'UTF-8') ?>" data-feature="<?= htmlspecialchars($feature, ENT_QUOTES, 'UTF-8') ?>">
<main>
<a href="../../index.php">← SYCS に戻る</a>
<h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
<?= $content ?>
<p id="status" role="status" aria-live="polite"></p>
<noscript>この機能には JavaScript が必要です。</noscript>
</main>
</body>
</html>
