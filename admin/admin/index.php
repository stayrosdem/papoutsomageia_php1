<?php

require_once __DIR__ . '/../../config.php';

$pdo = db();


/*
|--------------------------------------------------------------------------
| Admin access
|--------------------------------------------------------------------------
*/

$user = require_user();


if (
    !isset($user['role']) ||
    $user['role'] !== 'admin'
) {

    http_response_code(403);

    die(
        '403 - Δεν έχεις δικαίωμα πρόσβασης.'
    );
}


/*
|--------------------------------------------------------------------------
| Dashboard statistics
|--------------------------------------------------------------------------
*/


/*
| Total users
*/

$totalUsers = (int) $pdo
    ->query(
        "SELECT COUNT(*) FROM users"
    )
    ->fetchColumn();


/*
| Total products
*/

$totalProducts = (int) $pdo
    ->query(
        "SELECT COUNT(*) FROM products"
    )
    ->fetchColumn();


/*
| Total orders
*/

$totalOrders = (int) $pdo
    ->query(
        "SELECT COUNT(*) FROM orders"
    )
    ->fetchColumn();


/*
| Pending orders
*/

$pendingOrders = (int) $pdo
    ->query(
        "SELECT COUNT(*)
         FROM orders
         WHERE status = 'pending'"
    )
    ->fetchColumn();


/*
| Total sales
*/

$totalSales = (float) $pdo
    ->query(
        "SELECT COALESCE(
            SUM(total),
            0
        )
        FROM orders
        WHERE status != 'cancelled'"
    )
    ->fetchColumn();


/*
|--------------------------------------------------------------------------
| Latest orders
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query(
    "SELECT
        id,
        user_id,
        first_name,
        last_name,
        total,
        status,
        created_at
     FROM orders
     ORDER BY created_at DESC
     LIMIT 8"
);

$latestOrders =
    $stmt->fetchAll();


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
        Admin Dashboard | Παπουτσομαγεία
    </title>

    <link rel="stylesheet" href="../../assets/style.css">

</head>


<body class="admin-page">


<!-- =========================================================
     ADMIN NAVIGATION
========================================================= -->

<nav class="admin-nav">

    <div class="admin-brand">

        <a href="index.php">
            ΠΑΠΟΥΤΣΟΜΑΓΕΙΑ
        </a>

        <span>
            ADMIN PANEL
        </span>

    </div>


    <div class="admin-nav-links">

        <a
            href="index.php"
            class="active"
        >
            Dashboard
        </a>

        <a href="orders.php">
            Παραγγελίες
        </a>

        <a href="../product_form.php">
    Προϊόντα
</a>

        <a href="users.php">
            Χρήστες
        </a>

        <a
            href="../index.php"
            target="_blank"
        >
            Προβολή site
        </a>

        <a href="../logout.php">
            Logout
        </a>

    </div>

</nav>


<!-- =========================================================
     MAIN
========================================================= -->

<main class="admin-container">


    <div class="admin-header">

        <div>

            <div class="eyebrow">
                Administration
            </div>

            <h1>
                Dashboard
            </h1>

        </div>


        <div class="admin-welcome">

            Καλώς ήρθες,
            <strong>
                <?= e(
                    $user['first_name']
                ) ?>
            </strong>

        </div>

    </div>


    <!-- =====================================================
         STATISTICS
    ====================================================== -->

    <section class="admin-stats">


        <div class="admin-stat">

            <span>
                Χρήστες
            </span>

            <strong>
                <?= $totalUsers ?>
            </strong>

        </div>


        <div class="admin-stat">

            <span>
                Προϊόντα
            </span>

            <strong>
                <?= $totalProducts ?>
            </strong>

        </div>


        <div class="admin-stat">

            <span>
                Παραγγελίες
            </span>

            <strong>
                <?= $totalOrders ?>
            </strong>

        </div>


        <div class="admin-stat">

            <span>
                Σε αναμονή
            </span>

            <strong>
                <?= $pendingOrders ?>
            </strong>

        </div>


        <div class="admin-stat admin-stat-sales">

            <span>
                Συνολικές πωλήσεις
            </span>

            <strong>
                <?= number_format(
                    $totalSales,
                    2,
                    ',',
                    '.'
                ) ?>
                €
            </strong>

        </div>


    </section>


    <!-- =====================================================
         QUICK ACTIONS
    ====================================================== -->

    <section class="admin-section">

        <div class="admin-section-header">

            <div>

                <div class="eyebrow">
                    Διαχείριση
                </div>

                <h2>
                    Γρήγορες ενέργειες
                </h2>

            </div>

        </div>


        <div class="admin-actions">


            <a
                href="orders.php"
                class="admin-action"
            >

                <span class="admin-action-icon">
                    📦
                </span>

                <strong>
                    Παραγγελίες
                </strong>

                <small>
                    Δες και διαχειρίσου παραγγελίες
                </small>

            </a>


            <a
                href="../product_form.php"
                class="admin-action"
            >

                <span class="admin-action-icon">
                    👟
                </span>

                <strong>
                    Προϊόντα
                </strong>

                <small>
                    Προσθήκη και επεξεργασία προϊόντων
                </small>

            </a>


            <a
                href="users.php"
                class="admin-action"
            >

                <span class="admin-action-icon">
                    👥
                </span>

                <strong>
                    Χρήστες
                </strong>

                <small>
                    Προβολή πελατών και λογαριασμών
                </small>

            </a>


        </div>

    </section>


    <!-- =====================================================
         LATEST ORDERS
    ====================================================== -->

    <section class="admin-section">

        <div class="admin-section-header">

            <div>

                <div class="eyebrow">
                    Πρόσφατη δραστηριότητα
                </div>

                <h2>
                    Τελευταίες παραγγελίες
                </h2>

            </div>


            <a
                href="orders.php"
                class="admin-view-all"
            >
                Όλες οι παραγγελίες →
            </a>

        </div>


        <?php if (!$latestOrders): ?>


            <div class="admin-empty">

                Δεν υπάρχουν ακόμα παραγγελίες.

            </div>


        <?php else: ?>


            <div class="admin-orders-table">

                <div class="admin-table-head">

                    <span>
                        Παραγγελία
                    </span>

                    <span>
                        Πελάτης
                    </span>

                    <span>
                        Ημερομηνία
                    </span>

                    <span>
                        Κατάσταση
                    </span>

                    <span>
                        Σύνολο
                    </span>

                </div>


                <?php foreach (
                    $latestOrders
                    as $order
                ): ?>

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


                    <a
                        href="order.php?id=<?= (int) $order['id'] ?>"
                        class="admin-table-row"
                    >

                        <span>

                            <strong>
                                #<?= (int)
                                    $order['id'] ?>
                            </strong>

                        </span>


                        <span>

                            <?= e(
                                $order['first_name']
                            ) ?>

                            <?= e(
                                $order['last_name']
                            ) ?>

                        </span>


                        <span>
                            <?= e($date) ?>
                        </span>


                        <span>

                            <span
                                class="admin-status status-<?= e(
                                    $order['status']
                                ) ?>"
                            >
                                <?= e($status) ?>
                            </span>

                        </span>


                        <span>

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

                        </span>

                    </a>

                <?php endforeach; ?>


            </div>


        <?php endif; ?>


    </section>


</main>


</body>

</html>