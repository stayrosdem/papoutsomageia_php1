<?php

require_once 'config.php';

$user = require_user();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | UPDATE PERSONAL INFORMATION
    |--------------------------------------------------------------------------
    */

    if ($action === 'update_info') {

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');

        if ($firstName === '' || $lastName === '' || $email === '') {

            $error = 'Συμπλήρωσε όλα τα υποχρεωτικά πεδία.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = 'Το email δεν είναι έγκυρο.';

        } else {

            // Check if another user already uses this email
            $stmt = db()->prepare(
                'SELECT id
                 FROM users
                 WHERE email = ?
                 AND id != ?
                 LIMIT 1'
            );

            $stmt->execute([
                $email,
                (int) $user['id']
            ]);

            if ($stmt->fetch()) {

                $error = 'Αυτό το email χρησιμοποιείται ήδη από άλλον λογαριασμό.';

            } else {

                $stmt = db()->prepare(
                    'UPDATE users
                     SET first_name = ?,
                         last_name = ?,
                         email = ?,
                         phone = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $firstName,
                    $lastName,
                    $email,
                    $phone,
                    (int) $user['id']
                ]);

                $message = 'Τα προσωπικά στοιχεία ενημερώθηκαν επιτυχώς.';

                $user = current_user();
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CHANGE PASSWORD
    |--------------------------------------------------------------------------
    */

    if ($action === 'change_password') {

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {

            $error = 'Συμπλήρωσε όλα τα πεδία του κωδικού.';

        } elseif ($newPassword !== $confirmPassword) {

            $error = 'Οι νέοι κωδικοί δεν ταιριάζουν.';

        } elseif (strlen($newPassword) < 8) {

            $error = 'Ο νέος κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.';

        } else {

            $stmt = db()->prepare(
                'SELECT password_hash
                 FROM users
                 WHERE id = ?
                 LIMIT 1'
            );

            $stmt->execute([
                (int) $user['id']
            ]);

            $row = $stmt->fetch();

            if (!$row || !password_verify($currentPassword, $row['password_hash'])) {

                $error = 'Ο τρέχων κωδικός είναι λανθασμένος.';

            } else {

                $newHash = hash_password($newPassword);

                $stmt = db()->prepare(
                    'UPDATE users
                     SET password_hash = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $newHash,
                    (int) $user['id']
                ]);

                $message = 'Ο κωδικός σου άλλαξε επιτυχώς.';
            }
        }
    }
}

$firstName = $user['first_name'] ?? '';
$lastName  = $user['last_name'] ?? '';
$email     = $user['email'] ?? '';
$phone     = $user['phone'] ?? '';

?>

<!DOCTYPE html>

<html lang="el">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Ρυθμίσεις λογαριασμού | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="account-page">


<nav class="auth-nav">

    <a
        href="index.php"
        class="auth-logo-link"
    >

        <img
            src="assets/images/logo.jpg"
            alt="Παπουτσομαγεία"
            class="auth-logo"
        >

    </a>


    <div class="account-nav-actions">

        <a
            href="account.php"
            class="btn"
        >
            Ο λογαριασμός μου
        </a>

        <a
            href="logout.php"
            class="btn dark"
        >
            Αποσύνδεση
        </a>

    </div>

</nav>


<main class="account-container">


    <section class="account-header">

        <div>

            <div class="eyebrow">
                Ρυθμίσεις
            </div>

            <h1>
                Ρυθμίσεις λογαριασμού
            </h1>

            <p>
                Διαχειρίσου τα προσωπικά στοιχεία
                και τον κωδικό πρόσβασής σου.
            </p>

        </div>

    </section>


    <?php if ($message): ?>

        <div class="success">
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="danger">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <!-- PERSONAL INFORMATION -->

    <section class="account-card">

        <div class="account-card-icon">
            👤
        </div>

        <h2>
            Προσωπικά στοιχεία
        </h2>


        <form method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="update_info"
            >


            <label>
                Όνομα
            </label>

            <input
                class="input"
                type="text"
                name="first_name"
                value="<?= e($firstName) ?>"
                required
            >


            <label>
                Επώνυμο
            </label>

            <input
                class="input"
                type="text"
                name="last_name"
                value="<?= e($lastName) ?>"
                required
            >


            <label>
                Email
            </label>

            <input
                class="input"
                type="email"
                name="email"
                value="<?= e($email) ?>"
                required
            >


            <label>
                Τηλέφωνο
            </label>

            <input
                class="input"
                type="text"
                name="phone"
                value="<?= e($phone) ?>"
            >


            <br>

            <button
                class="btn dark"
                type="submit"
            >
                Αποθήκευση αλλαγών
            </button>

        </form>

    </section>


    <br>


    <!-- PASSWORD -->

    <section class="account-card">

        <div class="account-card-icon">
            🔒
        </div>

        <h2>
            Αλλαγή κωδικού
        </h2>


        <form method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="change_password"
            >


            <label>
                Τρέχων κωδικός
            </label>

            <input
                class="input"
                type="password"
                name="current_password"
                required
            >


            <label>
                Νέος κωδικός
            </label>

            <input
                class="input"
                type="password"
                name="new_password"
                minlength="8"
                required
            >


            <label>
                Επιβεβαίωση νέου κωδικού
            </label>

            <input
                class="input"
                type="password"
                name="confirm_password"
                minlength="8"
                required
            >


            <br>

            <button
                class="btn dark"
                type="submit"
            >
                Αλλαγή κωδικού
            </button>

        </form>

    </section>


    <section class="account-actions">

        <a
            href="account.php"
            class="btn outline-dark"
        >
            ← Πίσω στον λογαριασμό
        </a>

    </section>


</main>


</body>

</html>