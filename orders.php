<?php

require_once __DIR__ . '/config.php';

$pdo = db();

$user = require_user();

$userId = (int) $user['id'];


/*
|--------------------------------------------------------------------------
| Get user's orders
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT
        id,
        subtotal,
        shipping_cost,
        total,
        status,
        payment_status,
        payment_method,
        created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC'
);

$stmt->execute([
    $userId
]);

$orders = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Status labels
|--------------------------------------------------------------------------
*/

$statusLabels = [

    'pending' => 'Σε αναμονή',

    'confirmed' => 'Επιβεβαιωμένη',

    'processing' => 'Σε επεξεργασία',

    'shipped' => 'Απεστάλη',

    'completed' => 'Ολοκληρώθηκε',

    'cancelled' => 'Ακυρώθηκε'

];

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
        Οι παραγγελίες μου | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="orders-page">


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
            href="account.php"
            class="btn dark"
        >
            Ο λογαριασμός μου
        </a>

    </div>

</nav>


<!-- =========================================================
     ORDERS
========================================================= -->

<main class="orders-container">


    <div class="eyebrow">
        Ιστορικό αγορών
    </div>


    <h1>
        Οι παραγγελίες μου
    </h1>


    <?php if (!$orders): ?>


        <!-- EMPTY -->

        <section class="orders-empty">

            <div class="orders-empty-icon">
                📦
            </div>

            <h2>
                Δεν έχεις κάνει ακόμα παραγγελία
            </h2>

            <p>
                Όταν πραγματοποιήσεις την πρώτη σου
                παραγγελία, θα εμφανιστεί εδώ.
            </p>

            <a
                href="index.php"
                class="btn dark"
            >
                Ξεκίνα τις αγορές σου
            </a>

        </section>


    <?php else: ?>


        <!-- ORDERS -->

        <section class="orders-list">


            <?php foreach ($orders as $order): ?>

                <?php

                $status =
                    $statusLabels[
                        $order['status']
                    ]
                    ?? $order['status'];

                $date = date(
                    'd/m/Y H:i',
                    strtotime(
                        $order['created_at']
                    )
                );

                ?>


                <article class="order-card">


                    <div class="order-card-header">

                        <div>

                            <span class="order-label">
                                Παραγγελία
                            </span>

                            <h2>
                                #<?= (int) $order['id'] ?>
                            </h2>

                        </div>


                        <span
                            class="order-status status-<?= e(
                                $order['status']
                            ) ?>"
                        >
                            <?= e($status) ?>
                        </span>

                    </div>


                    <div class="order-card-info">


                        <div>

                            <span>
                                Ημερομηνία
                            </span>

                            <strong>
                                <?= e($date) ?>
                            </strong>

                        </div>


                        <div>

                            <span>
                                Τρόπος πληρωμής
                            </span>

                            <strong>

                                <?php if (
                                    $order['payment_method']
                                    === 'cash_on_delivery'
                                ): ?>

                                    Αντικαταβολή

                                <?php else: ?>

                                    <?= e(
                                        $order['payment_method']
                                        ?: 'Δεν έχει οριστεί'
                                    ) ?>

                                <?php endif; ?>

                            </strong>

                        </div>


                        <div>

                            <span>
                                Σύνολο
                            </span>

                            <strong>
                                <?= number_format(
                                    (float)
                                    $order['total'],
                                    2,
                                    ',',
                                    '.'
                                ) ?>
                                €
                            </strong>

                        </div>


                    </div>


                    <div class="order-card-footer">

                        <a
                            href="order.php?id=<?= (int) $order['id'] ?>"
                            class="order-view-link"
                        >
                            Προβολή παραγγελίας →
                        </a>

                    </div>


                </article>


            <?php endforeach; ?>


        </section>


    <?php endif; ?>


</main>


</body>

</html>