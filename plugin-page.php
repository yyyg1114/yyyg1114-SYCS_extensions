<?php
require_once __DIR__ . '/../../backend/session_config.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../../login.php'); exit; }
require_once __DIR__ . '/../../backend/db.php';
require_once __DIR__ . '/../../backend/db_init.php';
require_once __DIR__ . '/registry.php';
ensurePersonalPluginTables($mysqli, $feature);
sycsRequireExtension($mysqli, (int)$_SESSION['user_id'], $feature);
$userId = (int)$_SESSION['user_id'];
$_SESSION['personal_plugin_token'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['personal_plugin_token'];
function personalEscape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function personalQuery($db, string $sql, string $types = '', ...$values) {
    $stmt = $db->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$values);
    $stmt->execute();
    return $stmt;
}
function personalCheckPost(string $token): void {
    if (!hash_equals($token, (string)($_POST['token'] ?? ''))) {
        http_response_code(400);
        exit('画面を再読み込みしてください。');
    }
}
function personalRedirect(): void {
    header('Location: index.php');
    exit;
}
function personalToken(string $token): void {
    echo '<input type="hidden" name="token" value="' . personalEscape($token) . '">';
}
function personalRows($stmt): array {
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
