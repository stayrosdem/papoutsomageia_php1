<?php

require_once 'config.php';


/*
|--------------------------------------------------------------------------
| Αν είναι ήδη συνδεδεμένος
|--------------------------------------------------------------------------
*/

if (current_user()) {
    header('Location: account.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| Variables
|--------------------------------------------------------------------------
*/

$errors = [];

$firstName = '';
$lastName = '';
$email = '';
$phone = '';


/*
|--------------------------------------------------------------------------
| Registration
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*
     * CSRF protection
     */
    verify_csrf();


    /*
     * Get form data
     */
    $firstName = trim($_POST['first_name'] ?? '');

    $lastName = trim($_POST['last_name'] ?? '');

    $email = strtolower(
        trim($_POST['email'] ?? '')
    );

    $phone = trim(
        $_POST['phone'] ?? ''
    );

    $password = $_POST['password'] ?? '';

    $passwordConfirm =
        $_POST['password_confirm'] ?? '';


    /*
     |--------------------------------------------------------------------------
     | Validation
     |--------------------------------------------------------------------------
     */

    if (
        $firstName === '' ||
        mb_strlen($firstName) < 2
    ) {
        $errors[] =
            'Το όνομα πρέπει να έχει τουλάχιστον 2 χαρακτήρες.';
    }


    if (
        $lastName === '' ||
        mb_strlen($lastName) < 2
    ) {
        $errors[] =
            'Το επώνυμο πρέπει να έχει τουλάχιστον 2 χαρακτήρες.';
    }


    if (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {
        $errors[] =
            'Παρακαλώ βάλε ένα έγκυρο email.';
    }


    /*
     * Phone is optional for now
     */
    if (
        $phone !== '' &&
        !preg_match('/^[0-9+\s()-]{7,30}$/', $phone)
    ) {
        $errors[] =
            'Το τηλέφωνο δεν είναι έγκυρο.';
    }


    /*
     * Password
     */

    if (strlen($password) < 8) {
        $errors[] =
            'Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.';
    }


    if ($password !== $passwordConfirm) {
        $errors[] =
            'Οι δύο κωδικοί δεν ταιριάζουν.';
    }


    /*
|--------------------------------------------------------------------------
| Check email
|--------------------------------------------------------------------------
*/

    if (!$errors) {

        $stmt = db()->prepare(
            'SELECT id
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([
            $email
        ]);

        if ($stmt->fetch()) {

            $errors[] =
                'Υπάρχει ήδη λογαριασμός με αυτό το email.';
        }
    }


    /*
|--------------------------------------------------------------------------
| Create user
|--------------------------------------------------------------------------
*/

    if (!$errors) {

        /*
         * Hash password.
         *
         * password_hash() δημιουργεί αυτόματα
         * ασφαλές random salt.
         */

        $passwordHash =
            hash_password($password);


        /*
         * Insert user
         */

        $stmt = db()->prepare(
            'INSERT INTO users
            (
                first_name,
                last_name,
                email,
                phone,
                password_hash
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?
            )'
        );


        $stmt->execute([
            $firstName,
            $lastName,
            $email,
            $phone !== '' ? $phone : null,
            $passwordHash
        ]);


        /*
         * Get new user ID
         */

        $userId =
            (int) db()->lastInsertId();


        /*
         * Regenerate session ID
         *
         * Protection against session fixation.
         */

        session_regenerate_id(true);


        /*
         * Login user automatically
         */

        $_SESSION['user_id'] =
            $userId;


        /*
         * Redirect
         */

        header(
            'Location: account.php'
        );

        exit;
    }
}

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
        Δημιουργία λογαριασμού | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="auth-page">


<!-- =========================================================
     NAVIGATION
========================================================= -->

<nav class="auth-nav">

    <a href="index.php" class="auth-logo-link">

        <img
            src="assets/images/logo.jpg"
            alt="Παπουτσομαγεία"
            class="auth-logo"
        >

    </a>

    <a
        class="btn dark"
        href="index.php"
    >
        Αρχική
    </a>

</nav>


<!-- =========================================================
     REGISTER CARD
========================================================= -->
<main class="auth-card">
<div class="register-logo">

    <img
        src="assets/images/logo.jpg"
        alt="Παπουτσομαγεία"
    >

</div>

    <div class="eyebrow">
        Νέος πελάτης
    </div>


    <h1>
        Δημιούργησε λογαριασμό
    </h1>


    <p class="muted">
        Δημιούργησε τον προσωπικό σου λογαριασμό
        για να αποθηκεύεις το καλάθι σου και
        να πραγματοποιείς τις παραγγελίες σου.
    </p>


    <!-- =====================================================
         ERRORS
    ====================================================== -->

    <?php if ($errors): ?>

        <div class="form-errors">

            <?php foreach ($errors as $error): ?>

                <div>
                    <?= e($error) ?>
                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         FORM
    ====================================================== -->

    <form
        method="POST"
        action="register.php"
    >


        <!-- CSRF -->

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >


        <!-- NAME / SURNAME -->

        <div class="form-grid">


            <div>

                <label for="first_name">
                    Όνομα
                </label>

                <input
                    class="input"
                    id="first_name"
                    type="text"
                    name="first_name"
                    value="<?= e($firstName) ?>"
                    autocomplete="given-name"
                    required
                >

            </div>


            <div>

                <label for="last_name">
                    Επώνυμο
                </label>

                <input
                    class="input"
                    id="last_name"
                    type="text"
                    name="last_name"
                    value="<?= e($lastName) ?>"
                    autocomplete="family-name"
                    required
                >

            </div>

        </div>


        <!-- EMAIL -->

        <label for="email">
            Email
        </label>

        <input
            class="input"
            id="email"
            type="email"
            name="email"
            value="<?= e($email) ?>"
            autocomplete="email"
            required
        >


        <!-- PHONE -->

        <label for="phone">
            Τηλέφωνο
        </label>

        <input
            class="input"
            id="phone"
            type="tel"
            name="phone"
            value="<?= e($phone) ?>"
            autocomplete="tel"
            placeholder="69XXXXXXXX"
        >


        <!-- PASSWORD -->

        <label for="password">
            Κωδικός
        </label>

        <input
            class="input"
            id="password"
            type="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            required
        >


        <small class="password-help">
            Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.
        </small>


        <!-- PASSWORD CONFIRMATION -->

        <label for="password_confirm">
            Επιβεβαίωση κωδικού
        </label>

        <input
            class="input"
            id="password_confirm"
            type="password"
            name="password_confirm"
            minlength="8"
            autocomplete="new-password"
            required
        >


        <!-- SUBMIT -->

        <button
            class="btn dark full"
            type="submit"
        >
            Δημιουργία λογαριασμού
        </button>


    </form>


    <!-- LOGIN -->

    <p class="auth-switch">

        Έχεις ήδη λογαριασμό;

        <a href="login.php">
            Συνδέσου εδώ
        </a>

    </p>


</main>


</body>

</html>