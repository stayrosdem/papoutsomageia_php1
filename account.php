<?php

require_once 'config.php';

/*
|--------------------------------------------------------------------------
| Require login
|--------------------------------------------------------------------------
*/

$user = require_user();


/*
|--------------------------------------------------------------------------
| User data
|--------------------------------------------------------------------------
*/

$firstName = $user['first_name'] ?? '';
$lastName  = $user['last_name'] ?? '';
$email     = $user['email'] ?? '';
$phone     = $user['phone'] ?? '';

$cartCount = cart_count((int) $user['id']);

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
        Ο λογαριασμός μου | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="account-page">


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


    <div class="account-nav-actions">

        <a
            href="index.php"
            class="btn"
        >
            Αρχική
        </a>

        <a
            href="logout.php"
            class="btn dark"
        >
            Αποσύνδεση
        </a>

    </div>

</nav>


<!-- =========================================================
     ACCOUNT
========================================================= -->

<main class="account-container">


    <!-- HEADER -->

    <section class="account-header">

        <div>

            <div class="eyebrow">
                Ο λογαριασμός μου
            </div>

            <h1>
                Καλώς ήρθες,
                <?= e($firstName) ?>!
            </h1>

            <p>
                Από εδώ μπορείς να διαχειριστείς
                τον λογαριασμό σου και τις αγορές σου.
            </p>

        </div>


        <div class="account-avatar">

            <?= e(
                mb_strtoupper(
                    mb_substr($firstName, 0, 1)
                )
            ) ?>

        </div>

    </section>


    <!-- =====================================================
         ACCOUNT GRID
    ====================================================== -->

    <section class="account-grid">


        <!-- PERSONAL INFORMATION -->

        <div class="account-card">

            <div class="account-card-icon">
                👤
            </div>

            <h2>
                Προσωπικά στοιχεία
            </h2>

            <div class="account-info">

                <div>

                    <span>
                        Όνομα
                    </span>

                    <strong>
                        <?= e($firstName) ?>
                        <?= e($lastName) ?>
                    </strong>

                </div>


                <div>

                    <span>
                        Email
                    </span>

                    <strong>
                        <?= e($email) ?>
                    </strong>

                </div>


                <div>

                    <span>
                        Τηλέφωνο
                    </span>

                    <strong>
                        <?= e($phone ?: 'Δεν έχει δηλωθεί') ?>
                    </strong>

                </div>

            </div>

        </div>


        <!-- CART -->

        <a
            href="cart.php"
            class="account-card account-card-link"
        >

            <div class="account-card-icon">
                🛒
            </div>

            <h2>
                Το καλάθι μου
            </h2>

            <p>
                Τα προϊόντα που έχεις επιλέξει
                βρίσκονται εδώ.
            </p>

            <div class="account-card-number">

                <?= $cartCount ?>

                <span>
                    προϊόν<?= $cartCount === 1 ? '' : 'τα' ?>
                </span>

            </div>

            <span class="account-card-arrow">
                →
            </span>

        </a>


        <!-- ORDERS -->

        <a
            href="orders.php"
            class="account-card account-card-link"
        >

            <div class="account-card-icon">
                📦
            </div>

            <h2>
                Οι παραγγελίες μου
            </h2>

            <p>
                Δες τις προηγούμενες και
                τις τρέχουσες παραγγελίες σου.
            </p>

            <span class="account-card-arrow">
                →
            </span>

        </a>


        <!-- SETTINGS -->

        <a
            href="account-settings.php"
            class="account-card account-card-link"
        >

            <div class="account-card-icon">
                ⚙️
            </div>

            <h2>
                Ρυθμίσεις λογαριασμού
            </h2>

            <p>
                Ενημέρωσε τα προσωπικά στοιχεία
                και τον κωδικό σου.
            </p>

            <span class="account-card-arrow">
                →
            </span>

        </a>


    </section>


    <!-- =====================================================
         QUICK ACTIONS
    ====================================================== -->

    <section class="account-actions">

        <a
            href="index.php"
            class="btn dark"
        >
            Συνέχισε τις αγορές
        </a>

        <a
            href="logout.php"
            class="btn outline-dark"
        >
            Αποσύνδεση
        </a>

    </section>


</main>


</body>

</html>