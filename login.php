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

$email = '';


/*
|--------------------------------------------------------------------------
| Login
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

    $email = strtolower(
        trim($_POST['email'] ?? '')
    );

    $password = $_POST['password'] ?? '';


    /*
     * Validation
     */

    if (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {
        $errors[] =
            'Παρακαλώ βάλε ένα έγκυρο email.';
    }


    if ($password === '') {
        $errors[] =
            'Παρακαλώ βάλε τον κωδικό σου.';
    }


    /*
    |--------------------------------------------------------------------------
    | Find user
    |--------------------------------------------------------------------------
    */

    if (!$errors) {

        $stmt = db()->prepare(
            'SELECT
                id,
                first_name,
                last_name,
                email,
                phone,
                password_hash,
                active
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([
            $email
        ]);

        $user = $stmt->fetch();


        /*
         * Check user + password
         */

        if (
            !$user ||
            !(bool) $user['active'] ||
            !password_verify(
                $password,
                $user['password_hash']
            )
        ) {

            /*
             * Εσκεμμένα χρησιμοποιούμε ένα
             * γενικό μήνυμα ώστε να μην αποκαλύπτουμε
             * αν υπάρχει συγκεκριμένο email.
             */

            $errors[] =
                'Το email ή ο κωδικός είναι λανθασμένος.';
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Successful login
    |--------------------------------------------------------------------------
    */

    if (!$errors) {

        /*
         * Regenerate session ID
         *
         * Protection against session fixation.
         */

        session_regenerate_id(true);


        /*
         * Store user ID in session
         */

        $_SESSION['user_id'] =
            (int) $user['id'];


        /*
         * Redirect to previous page if one exists
         */

        $redirect =
            $_SESSION['after_login']
            ?? 'account.php';


        unset(
            $_SESSION['after_login']
        );


        /*
         * Prevent external redirects.
         */

        if (
            !str_starts_with(
                $redirect,
                '/'
            ) &&
            !str_starts_with(
                $redirect,
                'http'
            )
        ) {

            header(
                'Location: ' . $redirect
            );

        } else {

            header(
                'Location: account.php'
            );
        }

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
        Σύνδεση | Παπουτσομαγεία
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


    <a
        class="btn dark"
        href="index.php"
    >
        Αρχική
    </a>

</nav>


<!-- =========================================================
     LOGIN CARD
========================================================= -->

<main class="auth-card">


    <!-- LOGO -->

    <div class="register-logo">

        <img
            src="assets/images/logo.jpg"
            alt="Παπουτσομαγεία"
        >

    </div>


    <div class="eyebrow">
        Καλώς ήρθες
    </div>


    <h1>
        Σύνδεση
    </h1>


    <p class="muted">
        Συνδέσου στον λογαριασμό σου για να
        συνεχίσεις τις αγορές σου.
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
        action="login.php"
    >


        <!-- CSRF -->

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >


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


        <!-- PASSWORD -->

        <label for="password">
            Κωδικός
        </label>

        <input
            class="input"
            id="password"
            type="password"
            name="password"
            autocomplete="current-password"
            required
        >


        <!-- SUBMIT -->

        <button
            class="btn dark full"
            type="submit"
        >
            Σύνδεση
        </button>


    </form>


    <!-- REGISTER -->

    <p class="auth-switch">

        Δεν έχεις λογαριασμό;

        <a href="register.php">
            Δημιούργησε έναν εδώ
        </a>

    </p>


</main>


</body>

</html>