<?php
// Local component catalog.
function sycsExtensions(): array {
    $items = [];
    foreach (glob(__DIR__ . '/*/manifest.json') ?: [] as $file) {
        $item = json_decode(file_get_contents($file), true);
        if (!is_array($item) || empty($item['id']) || empty($item['page']) ||
            !preg_match('/^[a-z0-9-]+$/', $item['id']) ||
            basename(dirname($file)) !== $item['id'] ||
            !preg_match('/^[a-z0-9_-]+\.php$/', $item['page']) ||
            !is_file(dirname($file) . '/' . $item['page'])) continue;
        $items[$item['id']] = $item;
    }
    uasort($items, fn($a, $b) => ($a['order'] ?? 100) <=> ($b['order'] ?? 100));
    return $items;
}
function sycsInstalledExtensions($db, int $userId): array {
    $stmt = $db->prepare('SELECT extension_id FROM user_extensions WHERE user_id=?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'extension_id');
}
function sycsRequireExtension($db, int $userId, string $id): void {
    if (!in_array($id, sycsInstalledExtensions($db, $userId), true)) {
        header('Location: ../../extension_store.php');
        exit;
    }
}
