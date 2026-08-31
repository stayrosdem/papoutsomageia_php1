<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/auth.php';

require_login();

$pdo = db();

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    exit('Μη έγκυρη παραγγελία.');
}


/*
|--------------------------------------------------------------------------
| ORDER
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT *
     FROM orders
     WHERE id = ?
     LIMIT 1"
);

$stmt->execute([$id]);

$order = $stmt->fetch();

if (!$order) {
    exit('Η παραγγελία δεν βρέθηκε.');
}


/*
|--------------------------------------------------------------------------
| ORDER ITEMS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT *
     FROM order_items
     WHERE order_id = ?
     ORDER BY id ASC"
);

$stmt->execute([$id]);

$items = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| STATUS OPTIONS
|--------------------------------------------------------------------------
|
| Παίρνουμε τις πραγματικές επιλογές του ENUM
| από τη βάση ώστε να συμφωνούν πάντα με τον πίνακα orders.
|
*/

$statusOptions = [];

$column = $pdo->query(
    "SHOW COLUMNS FROM orders LIKE 'status'"
)->fetch();

if ($column && preg_match(
    "/^enum\((.*)\)$/",
    $column['Type'],
    $matches
)) {

    preg_match_all(
        "/'((?:[^'\\\\]|\\\\.)*)'/",
        $matches[1],
        $enumValues
    );

    $statusOptions = $enumValues[1];
}


/*
|--------------------------------------------------------------------------
| STATUS LABELS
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
        'Ακυρώθηκε',

    'delivered' =>
        'Παραδόθηκε',

];


/*
|--------------------------------------------------------------------------
| PAYMENT STATUS LABELS
|--------------------------------------------------------------------------
*/

$paymentStatusLabels = [

    'pending' =>
        'Σε αναμονή',

    'paid' =>
        'Πληρωμένη',

    'failed' =>
        'Απέτυχε',

    'refunded' =>
        'Επιστράφηκε',

];


/*
|--------------------------------------------------------------------------
| UPDATE STATUS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $status = trim(
        $_POST['status'] ?? ''
    );

    if (
        !$statusOptions ||
        !in_array(
            $status,
            $statusOptions,
            true
        )
    ) {

        exit(
            'Μη έγκυρη κατάσταση παραγγελίας.'
        );
    }


    $stmt = $pdo->prepare(
        "UPDATE orders
         SET status = ?
         WHERE id = ?"
    );

    $stmt->execute([
        $status,
        $id
    ]);


    header(
        'Location: order.php?id=' . $id
    );

    exit;
}

?>

<!doctype html>

<html lang="el">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>
        Παραγγελία #<?= $id ?> | Admin
    </title>

    <link
        rel="stylesheet"
        href="../assets/style.css"
    >

</head>


<body class="admin">


<div class="admin-nav">

    <b>
        ΠΑΠΟΥΤΣΟΜΑΓΕΙΑ · ADMIN
    </b>

    <span>

        <?= e(
            $_SESSION['admin_user'] ?? ''
        ) ?>

        ·

        <a href="logout.php">
            Έξοδος
        </a>

    </span>

</div>


<div class="admin-wrap">


    <!-- =====================================================
         BACK
    ====================================================== -->

    <div class="panel">

        <a
            class="btn"
            href="orders.php"
        >
            ← Παραγγελίες
        </a>

    </div>


    <!-- =====================================================
         ORDER TITLE
    ====================================================== -->

    <div class="panel">

        <h1>
            Παραγγελία #<?= $id ?>
        </h1>

        <p>

            <strong>
                Ημερομηνία:
            </strong>

            <?= e(
                $order['created_at'] ?? ''
            ) ?>

        </p>

    </div>


    <!-- =====================================================
         CUSTOMER DETAILS
    ====================================================== -->

    <div class="panel">

        <h2>
            Στοιχεία πελάτη
        </h2>


        <p>

            <strong>
                Ονοματεπώνυμο:
            </strong>

            <?= e(
                trim(
                    ($order['first_name'] ?? '') .
                    ' ' .
                    ($order['last_name'] ?? '')
                )
            ) ?>

        </p>


        <p>

            <strong>
                Email:
            </strong>

            <?= e(
                $order['email'] ?? ''
            ) ?>

        </p>


        <p>

            <strong>
                Τηλέφωνο:
            </strong>

            <?= e(
                $order['phone'] ?? ''
            ) ?>

        </p>

    </div>


    <!-- =====================================================
         SHIPPING DETAILS
    ====================================================== -->

    <div class="panel">

        <h2>
            Στοιχεία αποστολής
        </h2>


        <p>

            <strong>
                Διεύθυνση:
            </strong>

            <?= e(
                $order['address'] ?? ''
            ) ?>

        </p>


        <p>

            <strong>
                Πόλη:
            </strong>

            <?= e(
                $order['city'] ?? ''
            ) ?>

        </p>


        <p>

            <strong>
                Ταχυδρομικός κώδικας:
            </strong>

            <?= e(
                $order['postal_code'] ?? ''
            ) ?>

        </p>


        <?php if (!empty($order['notes'])): ?>

            <p>

                <strong>
                    Σημειώσεις:
                </strong>

                <?= nl2br(
                    e($order['notes'])
                ) ?>

            </p>

        <?php endif; ?>

    </div>


    <!-- =====================================================
         ORDER STATUS
    ====================================================== -->

    <div class="panel">

        <h2>
            Κατάσταση παραγγελίας
        </h2>


        <form
            method="POST"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(
                    csrf_token()
                ) ?>"
            >


            <label for="status">

                Κατάσταση

            </label>


            <select
                class="input"
                id="status"
                name="status"
                style="max-width:400px;"
            >

                <?php foreach (
                    $statusOptions as $status
                ): ?>

                    <option
                        value="<?= e($status) ?>"
                        <?= (
                            $order['status'] ?? ''
                        ) === $status
                            ? 'selected'
                            : ''
                        ?>
                    >

                        <?= e(
                            $statusLabels[$status]
                            ?? ucfirst($status)
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <br>


            <button
                type="submit"
                class="btn dark"
            >
                Αποθήκευση κατάστασης
            </button>

        </form>

    </div>


    <!-- =====================================================
         PAYMENT
    ====================================================== -->

    <div class="panel">

        <h2>
            Πληρωμή
        </h2>


        <p>

            <strong>
                Κατάσταση πληρωμής:
            </strong>

            <?= e(
                $paymentStatusLabels[
                    $order['payment_status'] ?? ''
                ]
                ?? (
                    $order['payment_status']
                    ?? '—'
                )
            ) ?>

        </p>


        <p>

            <strong>
                Τρόπος πληρωμής:
            </strong>

            <?= e(
                $order['payment_method']
                ?? '—'
            ) ?>

        </p>

    </div>


    <!-- =====================================================
         PRODUCTS
    ====================================================== -->

    <div class="panel">

        <h2>
            Προϊόντα παραγγελίας
        </h2>


        <table class="table">

            <tr>

                <th>
                    Προϊόν
                </th>

                <th>
                    Ποσότητα
                </th>

                <th>
                    Τιμή
                </th>

                <th>
                    Σύνολο
                </th>

            </tr>


            <?php foreach (
                $items as $item
            ): ?>

                <?php

                $quantity = (int) (
                    $item['quantity'] ?? 0
                );

                $price = (float) (
                    $item['price'] ?? 0
                );

                ?>


                <tr>

                    <td>

                        <?= e(
                            $item['product_name']
                            ?? $item['name']
                            ?? ''
                        ) ?>

                    </td>


                    <td>

                        <?= $quantity ?>

                    </td>


                    <td>

                        <?= number_format(
                            $price,
                            2,
                            ',',
                            '.'
                        ) ?>

                        €

                    </td>


                    <td>

                        <?= number_format(
                            $quantity * $price,
                            2,
                            ',',
                            '.'
                        ) ?>

                        €

                    </td>

                </tr>

            <?php endforeach; ?>


        </table>

    </div>


    <!-- =====================================================
         TOTALS
    ====================================================== -->

    <div class="panel">

        <h2>
            Οικονομικά στοιχεία
        </h2>


        <p>

            <strong>
                Υποσύνολο:
            </strong>

            <?= number_format(
                (float) (
                    $order['subtotal']
                    ?? 0
                ),
                2,
                ',',
                '.'
            ) ?>

            €

        </p>


        <p>

            <strong>
                Μεταφορικά:
            </strong>

            <?= number_format(
                (float) (
                    $order['shipping_cost']
                    ?? 0
                ),
                2,
                ',',
                '.'
            ) ?>

            €

        </p>


        <h2>

            Σύνολο:

            <?= number_format(
                (float) (
                    $order['total']
                    ?? 0
                ),
                2,
                ',',
                '.'
            ) ?>

            €

        </h2>

    </div>


</div>


</body>

</html>