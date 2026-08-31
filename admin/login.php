<?php require_once __DIR__ . '/auth.php';
if (!empty($_SESSION['admin_id'])) {
    header('Location:index.php');
    exit;
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = db()->prepare("SELECT * FROM admins WHERE username=?");
    $s->execute([trim($_POST['username'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        $_SESSION['admin_id'] = $u['id'];
        $_SESSION['admin_user'] = $u['username'];
        header('Location:index.php');
        exit;
    }
    $err = 'Λάθος στοιχεία σύνδεσης.';
} ?>
<!doctype html>
<html lang="el">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body class="admin">
    <div class="login">
        <h1>Παπουτσομαγεία</h1>
        <p>Admin Panel</p><?php if ($err): ?><p class="danger"><?= e($err) ?></p><?php endif; ?><form method="post"><label>Username</label><input class="input" name="username" required><label>Password</label><input class="input" type="password" name="password" required><button class="btn dark" type="submit">Σύνδεση</button></form>
    </div>
</body>

</html>