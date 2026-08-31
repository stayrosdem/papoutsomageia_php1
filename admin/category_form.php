<?php require_once __DIR__ . '/auth.php';
require_login();
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$c = ['name' => '', 'image_url' => '', 'sort_order' => 0];
if ($id) {
    $s = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $s->execute([$id]);
    $c = $s->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [trim($_POST['name']), trim($_POST['image_url']), intval($_POST['sort_order'])];
    if ($id) {
        $s = $pdo->prepare("UPDATE categories SET name=?,image_url=?,sort_order=? WHERE id=?");
        $data[] = $id;
    } else {
        $s = $pdo->prepare("INSERT INTO categories(name,image_url,sort_order) VALUES(?,?,?)");
    }
    $s->execute($data);
    header('Location:index.php');
    exit;
} ?>
<!doctype html>
<html lang="el">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Κατηγορία</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body class="admin">
    <div class="admin-wrap">
        <div class="panel">
            <h1><?= $id ? 'Επεξεργασία' : 'Νέα' ?> κατηγορία</h1>
            <form method="post"><label>Όνομα</label><input class="input" name="name" value="<?= e($c['name']) ?>" required><label>URL εικόνας</label><input class="input" name="image_url" value="<?= e($c['image_url']) ?>"><label>Σειρά</label><input class="input" type="number" name="sort_order" value="<?= e($c['sort_order']) ?>"><button class="btn dark">Αποθήκευση</button> <a class="btn" href="index.php">Ακύρωση</a></form>
        </div>
    </div>
</body>

</html>