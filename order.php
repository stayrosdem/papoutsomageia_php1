<?php

require_once __DIR__ . '/config.php';

$pdo = db();

$user = require_user();

$userId = (int) $user['id'];


/*
|--------------------------------------------------------------------------
| Get order ID
|--------------------------------------------------------------------------
*/

$orderId = (int) ($_GET['id'] ?? 0);

if ($orderId <= 0) {

    header('Location: orders.php');

    exit;
}


/*
|--------------------------------------------------------------------------
| Get order
|--------------------------------------------------------------------------
|
| Πολύ σημαντικό:
| user_id = ? σημαίνει ότι ο χρήστης μπορεί να δει
| μόνο τη δική του παραγγελία.
|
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
        created_at,
        updated_at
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
| Order not found
|--------------------------------------------------------------------------
*/

if (!$order) {

    header('Location: orders.php');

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

$orderItems = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Status labels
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
    $statusLabels[$order['status']]
    ?? $order['status'];


/*
|--------------------------------------------------------------------------
| Payment
|--------------------------------------------------------------------------
*/

if (
    $order['payment_method']
    === 'cash_on_delivery'
) {

    $paymentLabel =
        'Αντικαταβολή';

} else {

    $paymentLabel =
        $order['payment_method']
        ?: 'Δεν έχει οριστεί';
}


/*
|--------------------------------------------------------------------------
| Payment status
|--------------------------------------------------------------------------
*/

$paymentStatusLabels = [

    'pending' =>
        'Σε αναμονή',

    'paid' =>
        'Πληρώθηκε',

    'failed' =>
        'Απέτυχε',

    'refunded' =>
        'Επιστροφή χρημάτων'

];

$paymentStatusLabel =
    $paymentStatusLabels[
        $order['payment_status']
    ]
    ?? $order['payment_status'];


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
        Παραγγελία #<?= (int) $order['id'] ?>
        | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="order-page">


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
     MAIN
========================================================= -->

<main class="order-container">


    <!-- BACK -->

    <a
        href="orders.php"
        class="order-back"
    >
        ← Πίσω στις παραγγελίες
    </a>


    <!-- HEADER -->

    <div class="order-page-header">

        <div>

            <div class="eyebrow">
                Λεπτομέρειες παραγγελίας
            </div>

            <h1>
                Παραγγελία
                #<?= (int) $order['id'] ?>
            </h1>

        </div>


        <span
            class="order-status status-<?= e(
                $order['status']
            ) ?>"
        >
            <?= e($statusLabel) ?>
        </span>

    </div>


    <!-- =====================================================
         ORDER GRID
    ====================================================== -->

    <div class="order-page-grid">


        <!-- =================================================
             PRODUCTS
        ================================================== -->

        <section class="order-products-card">

            <h2>
                Προϊόντα
            </h2>


            <?php foreach ($orderItems as $item): ?>

                <div class="order-product-row">


                    <div class="order-product-image">

                        <?php if (
                            !empty(
                                $item['product_id']
                            )
                        ): ?>

                            <?php

                            $productStmt =
                                $pdo->prepare(
                                    'SELECT image_url
                                     FROM products
                                     WHERE id = ?
                                     LIMIT 1'
                                );

                            $productStmt->execute([
                                $item['product_id']
                            ]);

                            $product =
                                $productStmt->fetch();

                            ?>

                            <img
                                src="<?= e(
                                    $product['image_url']
                                    ?? 'assets/placeholder.jpg'
                                ) ?>"
                                alt="<?= e(
                                    $item['product_name']
                                ) ?>"
                            >

                        <?php else: ?>

                            <img
                                src="assets/placeholder.jpg"
                                alt="<?= e(
                                    $item['product_name']
                                ) ?>"
                            >

                        <?php endif; ?>

                    </div>


                    <div class="order-product-info">

                        <strong>
                            <?= e(
                                $item['product_name']
                            ) ?>
                        </strong>

                        <span>
                            Ποσότητα:
                            <?= (int)
                                $item['quantity'] ?>
                        </span>

                    </div>


                    <div class="order-product-price">

                        <span>
                            <?= number_format(
                                (float)
                                $item['price'],
                                2,
                                ',',
                                '.'
                            ) ?>
                            €
                        </span>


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


                </div>

            <?php endforeach; ?>


            <!-- TOTALS -->

            <div class="order-totals">


                <div>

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


                <div>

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


                <div class="order-total-final">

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

        </section>


        <!-- =================================================
             DETAILS
        ================================================== -->

        <aside class="order-details-card">


            <h2>
                Στοιχεία
            </h2>


            <div class="order-detail-row">

                <span>
                    Ημερομηνία
                </span>

                <strong>
                    <?= e($orderDate) ?>
                </strong>

            </div>


            <div class="order-detail-row">

                <span>
                    Κατάσταση
                </span>

                <strong>
                    <?= e($statusLabel) ?>
                </strong>

            </div>


            <div class="order-detail-row">

                <span>
                    Πληρωμή
                </span>

                <strong>
                    <?= e($paymentLabel) ?>
                </strong>

            </div>


            <div class="order-detail-row">

                <span>
                    Κατάσταση πληρωμής
                </span>

                <strong>
                    <?= e(
                        $paymentStatusLabel
                    ) ?>
                </strong>

            </div>


            <h3>
                Στοιχεία αποστολής
            </h3>


            <div class="order-address">

                <strong>
                    <?= e(
                        $order['first_name']
                    ) ?>

                    <?= e(
                        $order['last_name']
                    ) ?>
                </strong>

                <br>

                <?= e(
                    $order['address']
                ) ?>

                <br>

                <?= e(
                    $order['postal_code']
                ) ?>

                <?= e(
                    $order['city']
                ) ?>

                <br>

                <?= e(
                    $order['phone']
                ) ?>

                <br>

                <?= e(
                    $order['email']
                ) ?>

            </div>


            <?php if (
                !empty(
                    $order['notes']
                )
            ): ?>

                <h3>
                    Σημειώσεις
                </h3>

                <div class="order-notes">

                    <?= nl2br(
                        e($order['notes'])
                    ) ?>

                </div>

            <?php endif; ?>


        </aside>


    </div>


    <!-- ACTIONS -->

    <div class="order-page-actions">

        <a
            href="orders.php"
            class="btn"
        >
            ← Οι παραγγελίες μου
        </a>


        <a
            href="index.php"
            class="btn dark"
        >
            Συνέχισε τις αγορές
        </a>

    </div>


</main>


</body>

</html>