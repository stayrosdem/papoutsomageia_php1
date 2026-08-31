<?php require_once __DIR__ . '/auth.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
db()->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
header('Location:index.php');
exit;
