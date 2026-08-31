<?php

require_once __DIR__ . '/config.php';

$pdo = db();


/*
|--------------------------------------------------------------------------
| Require login
|--------------------------------------------------------------------------
*/

$user = require_user();

$userId = (int) $user['id'];


/*
|--------------------------------------------------------------------------
| Get last order ID
|--------------------------------------------------------------------------
*/

$orderId = (int) (
    $_SESSION['last_order_id'] ?? 0
);


if ($orderId <= 0) {

    header('Location: account.php');

    exit;
}


/*
|--------------------------------------------------------------------------
| Get order
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT
        id,
        user_id,
        first_name,
        last_name,
        email,
        phone,
        address,
        city,
        postal_code,
        notes,
        subtotal,
        shipping_cost,
        total,
        status,
        payment_status,
        payment_method,
        created_at
     FROM orders
     WHERE id = ?
       AND user_id = ?
     LIMIT 1'
);

$stmt->execute([
    $orderId,
    $userId
]);

$order = $stmt->fetch();


/*
|--------------------------------------------------------------------------
| Security
|--------------------------------------------------------------------------
|
| Αν η παραγγελία δεν ανήκει στον συγκεκριμένο χρήστη,
| δεν την εμφανίζουμε.
|
*/

if (!$order) {

    unset(
        $_SESSION['last_order_id']
    );

    header('Location: account.php');

    exit;
}


/*
|--------------------------------------------------------------------------
| Get order items
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT
        id,
        product_id,
        product_name,
        price,
        quantity,
        subtotal
     FROM order_items
     WHERE order_id = ?
     ORDER BY id ASC'
);

$stmt->execute([
    $orderId
]);

$orderItems =
    $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Payment label
|--------------------------------------------------------------------------
*/

$paymentMethod =
    $order['payment_method'];


if ($paymentMethod === 'cash_on_delivery') {

    $paymentLabel =
        'Αντικαταβολή';

} else {

    $paymentLabel =
        $paymentMethod ?: 'Δεν έχει οριστεί';
}


/*
|--------------------------------------------------------------------------
| Status label
|--------------------------------------------------------------------------
*/

$statusLabels = [

    'pending' =>
        'Σε αναμονή',

    'confirmed' =>
        'Επιβεβαιωμένη',

    'processing' =>
        'Σε επεξεργασία',

    'shipped' =>
        'Απεστάλη',

    'completed' =>
        'Ολοκληρώθηκε',

    'cancelled' =>
        'Ακυρώθηκε'

];


$statusLabel =
    $statusLabels[
        $order['status']
    ]
    ?? $order['status'];


/*
|--------------------------------------------------------------------------
| Date
|--------------------------------------------------------------------------
*/

$orderDate = date(
    'd/m/Y H:i',
    strtotime(
        $order['created_at']
    )
);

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
        Η παραγγελία ολοκληρώθηκε | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="order-success-page">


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
     SUCCESS
========================================================= -->

<main class="order-success-container">


    <!-- SUCCESS HEADER -->

    <section class="success-card">

        <div class="success-icon">
            ✓
        </div>


        <div class="eyebrow">
            Η παραγγελία ολοκληρώθηκε
        </div>


        <h1>
            Ευχαριστούμε
            <?= e($order['first_name']) ?>!
        </h1>


        <p>
            Η παραγγελία σου καταχωρήθηκε
            επιτυχώς.
        </p>


        <div class="order-number">

            Παραγγελία

            <strong>
                #<?= (int) $order['id'] ?>
            </strong>

        </div>

    </section>


    <!-- =====================================================
         ORDER INFORMATION
    ====================================================== -->

    <div class="success-grid">


        <!-- ORDER DETAILS -->

        <section class="success-details">

            <h2>
                Στοιχεία παραγγελίας
            </h2>


            <div class="success-info-row">

                <span>
                    Ημερομηνία
                </span>

                <strong>
                    <?= e($orderDate) ?>
                </strong>

            </div>


            <div class="success-info-row">

                <span>
                    Κατάσταση
                </span>

                <strong>
                    <?= e($statusLabel) ?>
                </strong>

            </div>


            <div class="success-info-row">

                <span>
                    Τρόπος πληρωμής
                </span>

                <strong>
                    <?= e($paymentLabel) ?>
                </strong>

            </div>


            <div class="success-info-row">

                <span>
                    Email
                </span>

                <strong>
                    <?= e($order['email']) ?>
                </strong>

            </div>


            <h3>
                Αποστολή
            </h3>


            <div class="shipping-address">

                <?= e($order['first_name']) ?>
                <?= e($order['last_name']) ?>

                <br>

                <?= e($order['address']) ?>

                <br>

                <?= e($order['postal_code']) ?>

                <?= e($order['city']) ?>

                <br>

                <?= e($order['phone']) ?>

            </div>

        </section>


        <!-- =================================================
             ORDER ITEMS
        ================================================== -->

        <section class="success-order-items">

            <h2>
                Τα προϊόντα σου
            </h2>


            <?php foreach ($orderItems as $item): ?>

                <div class="success-item">


                    <div class="success-item-info">

                        <strong>
                            <?= e(
                                $item['product_name']
                            ) ?>
                        </strong>

                        <span>
                            <?= (int)
                                $item['quantity'] ?>

                            ×

                            <?= number_format(
                                (float)
                                $item['price'],
                                2,
                                ',',
                                '.'
                            ) ?>

                            €
                        </span>

                    </div>


                    <strong>

                        <?= number_format(
                            (float)
                            $item['subtotal'],
                            2,
                            ',',
                            '.'
                        ) ?>

                        €

                    </strong>

                </div>

            <?php endforeach; ?>


            <div class="success-total-row">

                <span>
                    Υποσύνολο
                </span>

                <strong>
                    <?= number_format(
                        (float)
                        $order['subtotal'],
                        2,
                        ',',
                        '.'
                    ) ?>

                    €
                </strong>

            </div>


            <div class="success-total-row">

                <span>
                    Μεταφορικά
                </span>

                <strong>

                    <?php if (
                        (float)
                        $order['shipping_cost'] == 0
                    ): ?>

                        Δωρεάν

                    <?php else: ?>

                        <?= number_format(
                            (float)
                            $order['shipping_cost'],
                            2,
                            ',',
                            '.'
                        ) ?>

                        €

                    <?php endif; ?>

                </strong>

            </div>


            <div class="success-grand-total">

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

        </section>


    </div>


    <!-- =====================================================
         ACTIONS
    ====================================================== -->

    <div class="success-actions">

        <a
            href="orders.php"
            class="btn dark"
        >
            Οι παραγγελίες μου
        </a>


        <a
            href="index.php"
            class="btn outline-dark"
        >
            Συνέχισε τις αγορές
        </a>

    </div>


</main>


</body>

</html>