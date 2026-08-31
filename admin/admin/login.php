<?php

require_once __DIR__ . '/../../config.php';


/*
|--------------------------------------------------------------------------
| Variables
|--------------------------------------------------------------------------
*/

$errors = [];

$email = '';


/*
|--------------------------------------------------------------------------
| Already logged in
|--------------------------------------------------------------------------
*/

if (current_user()) {

    $currentUser = current_user();

    if (
        isset($currentUser['role']) &&
        $currentUser['role'] === 'admin'
    ) {

        header('Location: index.php');

        exit;
    }
}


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
        trim(
            $_POST['email'] ?? ''
        )
    );

    $password =
        $_POST['password'] ?? '';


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
                active,
                role
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([
            $email
        ]);

        $user = $stmt->fetch();


        /*
        |--------------------------------------------------------------------------
        | Check email + password
        |--------------------------------------------------------------------------
        */

        if (
            !$user ||
            !(bool) $user['active'] ||
            !password_verify(
                $password,
                $user['password_hash']
            )
        ) {

            $errors[] =
                'Το email ή ο κωδικός είναι λανθασμένος.';
        }


        /*
        |--------------------------------------------------------------------------
        | Check admin role
        |--------------------------------------------------------------------------
        */

        elseif (
            $user['role'] !== 'admin'
        ) {

            $errors[] =
                'Ο λογαριασμός σου δεν είναι διαχειριστής.';
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Successful login
    |--------------------------------------------------------------------------
    */

    if (!$errors) {

        session_regenerate_id(true);


        $_SESSION['user_id'] =
            (int) $user['id'];


        header(
            'Location: index.php'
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
        Admin Login | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="../../assets/style.css"
    >

</head>


<body class="admin-login-page">


<div class="admin-login-container">


    <!-- =====================================================
         LOGO
    ====================================================== -->

    <div class="admin-login-logo">

        <img
            src="../../assets/images/logo.jpg"
            alt="Παπουτσομαγεία"
        >

    </div>


    <div class="eyebrow">
        Administration
    </div>


    <h1>
        Admin Panel
    </h1>


    <p class="admin-login-description">
        Συνδέσου με τον λογαριασμό διαχειριστή
        του καταστήματος.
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
        class="admin-login-form"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(
                csrf_token()
            ) ?>"
        >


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


        <button
            type="submit"
            class="btn dark full"
        >
            Σύνδεση στο Admin Panel
        </button>

    </form>


    <a
        href="../../index.php"
        class="admin-back-site"
    >
        ← Επιστροφή στο site
    </a>


</div>


</body>

</html>