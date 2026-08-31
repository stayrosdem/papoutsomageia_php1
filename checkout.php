<?php

require_once __DIR__ . '/config.php';

$pdo = db();

/*
|--------------------------------------------------------------------------
| Ο χρήστης πρέπει να είναι συνδεδεμένος
|--------------------------------------------------------------------------
*/

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| Session checkout
|--------------------------------------------------------------------------
|
| Εδώ κρατάμε τα στοιχεία του checkout ώστε να μην χάνονται
| αν ο χρήστης κάνει refresh ή επιστρέψει στη σελίδα.
|
*/

if (!isset($_SESSION['checkout'])) {
    $_SESSION['checkout'] = [];
}


/*
|--------------------------------------------------------------------------
| Default στοιχεία από τον λογαριασμό
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['checkout']['first_name'])) {
    $_SESSION['checkout']['first_name'] = $user['first_name'] ?? '';
}

if (!isset($_SESSION['checkout']['last_name'])) {
    $_SESSION['checkout']['last_name'] = $user['last_name'] ?? '';
}

if (!isset($_SESSION['checkout']['email'])) {
    $_SESSION['checkout']['email'] = $user['email'] ?? '';
}

if (!isset($_SESSION['checkout']['phone'])) {
    $_SESSION['checkout']['phone'] = $user['phone'] ?? '';
}


/*
|--------------------------------------------------------------------------
| Variables
|--------------------------------------------------------------------------
*/

$errors = [];

$checkout = $_SESSION['checkout'];


/*
|--------------------------------------------------------------------------
| Load cart
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT
        ci.product_id,
        ci.quantity,
        p.name,
        p.price,
        p.image_url,
        p.stock,
        p.active
     FROM cart_items ci
     INNER JOIN products p
        ON p.id = ci.product_id
     WHERE ci.user_id = ?
     ORDER BY ci.created_at DESC'
);

$stmt->execute([
    $user['id']
]);

$cartItems = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Empty cart
|--------------------------------------------------------------------------
*/

if (!$cartItems) {

    header('Location: cart.php');

    exit;
}


/*
|--------------------------------------------------------------------------
| Calculate cart totals
|--------------------------------------------------------------------------
*/

$subtotal = 0;

foreach ($cartItems as $item) {

    $quantity = (int) $item['quantity'];

    $price = (float) $item['price'];

    $subtotal += $price * $quantity;
}


/*
|--------------------------------------------------------------------------
| Shipping
|--------------------------------------------------------------------------
|
| Προς το παρόν δωρεάν μεταφορικά.
| Αργότερα μπορούμε να το κάνουμε δυναμικό.
|
*/

$shippingCost = 0.00;

$total = $subtotal + $shippingCost;


/*
|--------------------------------------------------------------------------
| POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();


    /*
    |--------------------------------------------------------------------------
    | Get form data
    |--------------------------------------------------------------------------
    */

    $firstName = trim(
        $_POST['first_name'] ?? ''
    );

    $lastName = trim(
        $_POST['last_name'] ?? ''
    );

    $email = strtolower(
        trim($_POST['email'] ?? '')
    );

    $phone = trim(
        $_POST['phone'] ?? ''
    );

    $address = trim(
        $_POST['address'] ?? ''
    );

    $city = trim(
        $_POST['city'] ?? ''
    );

    $postalCode = trim(
        $_POST['postal_code'] ?? ''
    );

    $notes = trim(
        $_POST['notes'] ?? ''
    );


    /*
    |--------------------------------------------------------------------------
    | Save immediately in session
    |--------------------------------------------------------------------------
    |
    | Ακόμα και αν υπάρχει validation error,
    | τα στοιχεία παραμένουν.
    |
    */

    $_SESSION['checkout'] = [

        'first_name' => $firstName,

        'last_name' => $lastName,

        'email' => $email,

        'phone' => $phone,

        'address' => $address,

        'city' => $city,

        'postal_code' => $postalCode,

        'notes' => $notes

    ];

    $checkout = $_SESSION['checkout'];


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


    if ($phone === '') {

        $errors[] =
            'Το τηλέφωνο είναι υποχρεωτικό.';
    }


    if ($address === '') {

        $errors[] =
            'Η διεύθυνση είναι υποχρεωτική.';
    }


    if ($city === '') {

        $errors[] =
            'Η πόλη είναι υποχρεωτική.';
    }


    if ($postalCode === '') {

        $errors[] =
            'Ο ταχυδρομικός κώδικας είναι υποχρεωτικός.';
    }


    /*
    |--------------------------------------------------------------------------
    | Validate stock
    |--------------------------------------------------------------------------
    */

    foreach ($cartItems as $item) {

        if (!(int) $item['active']) {

            $errors[] =
                'Το προϊόν "' .
                e($item['name']) .
                '" δεν είναι πλέον διαθέσιμο.';

            continue;
        }


        if (
            (int) $item['quantity'] >
            (int) $item['stock']
        ) {

            $errors[] =
                'Δεν υπάρχει αρκετό απόθεμα για το προϊόν "' .
                e($item['name']) .
                '".';
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Create order
    |--------------------------------------------------------------------------
    */

    if (!$errors) {

        try {

            $pdo->beginTransaction();


            /*
            |--------------------------------------------------------------------------
            | Re-check cart & stock inside transaction
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                'SELECT
                    ci.product_id,
                    ci.quantity,
                    p.name,
                    p.price,
                    p.stock,
                    p.active
                 FROM cart_items ci
                 INNER JOIN products p
                    ON p.id = ci.product_id
                 WHERE ci.user_id = ?
                 FOR UPDATE'
            );

            $stmt->execute([
                $user['id']
            ]);

            $freshCart = $stmt->fetchAll();


            if (!$freshCart) {

                throw new Exception(
                    'Το καλάθι είναι άδειο.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Recalculate totals from database
            |--------------------------------------------------------------------------
            */

            $finalSubtotal = 0;


            foreach ($freshCart as $item) {

                if (!(int) $item['active']) {

                    throw new Exception(
                        'Το προϊόν "' .
                        $item['name'] .
                        '" δεν είναι πλέον διαθέσιμο.'
                    );
                }


                if (
                    (int) $item['quantity'] >
                    (int) $item['stock']
                ) {

                    throw new Exception(
                        'Δεν υπάρχει αρκετό απόθεμα για το προϊόν "' .
                        $item['name'] .
                        '".'
                    );
                }


                $finalSubtotal +=
                    (float) $item['price'] *
                    (int) $item['quantity'];
            }


            $finalShipping = 0.00;

            $finalTotal =
                $finalSubtotal +
                $finalShipping;


            /*
            |--------------------------------------------------------------------------
            | Create order
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                'INSERT INTO orders
                (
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
                    payment_method
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )'
            );


            $stmt->execute([

                $user['id'],

                $firstName,

                $lastName,

                $email,

                $phone,

                $address,

                $city,

                $postalCode,

                $notes !== ''
                    ? $notes
                    : null,

                $finalSubtotal,

                $finalShipping,

                $finalTotal,

                'pending',

                'pending',

                'cash_on_delivery'

            ]);


            /*
            |--------------------------------------------------------------------------
            | New order ID
            |--------------------------------------------------------------------------
            */

            $orderId =
                (int) $pdo->lastInsertId();


            /*
            |--------------------------------------------------------------------------
            | Create order items
            |--------------------------------------------------------------------------
            */

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items
                (
                    order_id,
                    product_id,
                    product_name,
                    price,
                    quantity,
                    subtotal
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )'
            );


            /*
            |--------------------------------------------------------------------------
            | Reduce stock
            |--------------------------------------------------------------------------
            */

            $updateStock = $pdo->prepare(
                'UPDATE products
                 SET stock = stock - ?
                 WHERE id = ?
                   AND stock >= ?'
            );


            foreach ($freshCart as $item) {

                $quantity =
                    (int) $item['quantity'];

                $price =
                    (float) $item['price'];

                $lineSubtotal =
                    $price * $quantity;


                /*
                | Save order item
                */

                $insertItem->execute([

                    $orderId,

                    $item['product_id'],

                    $item['name'],

                    $price,

                    $quantity,

                    $lineSubtotal

                ]);


                /*
                | Reduce product stock
                */

                $updateStock->execute([

                    $quantity,

                    $item['product_id'],

                    $quantity

                ]);


                if (
                    $updateStock->rowCount() !== 1
                ) {

                    throw new Exception(
                        'Το απόθεμα ενός προϊόντος άλλαξε. Παρακαλώ δοκίμασε ξανά.'
                    );
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Clear cart
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                'DELETE FROM cart_items
                 WHERE user_id = ?'
            );

            $stmt->execute([
                $user['id']
            ]);


            /*
            |--------------------------------------------------------------------------
            | Commit
            |--------------------------------------------------------------------------
            */

            $pdo->commit();


            /*
            |--------------------------------------------------------------------------
            | Clear checkout session
            |--------------------------------------------------------------------------
            */

            unset(
                $_SESSION['checkout']
            );


            /*
            |--------------------------------------------------------------------------
            | Save order ID for success page
            |--------------------------------------------------------------------------
            */

            $_SESSION['last_order_id'] =
                $orderId;


            /*
            |--------------------------------------------------------------------------
            | Redirect
            |--------------------------------------------------------------------------
            */

            header(
                'Location: order-success.php'
            );

            exit;

        } catch (Throwable $e) {

            if (
                $pdo->inTransaction()
            ) {

                $pdo->rollBack();
            }


            $errors[] =
                'Η παραγγελία δεν ολοκληρώθηκε. Παρακαλώ δοκίμασε ξανά.';
        }
    }
}


/*
|--------------------------------------------------------------------------
| Values for form
|--------------------------------------------------------------------------
*/

$firstName =
    $checkout['first_name'] ?? '';

$lastName =
    $checkout['last_name'] ?? '';

$email =
    $checkout['email'] ?? '';

$phone =
    $checkout['phone'] ?? '';

$address =
    $checkout['address'] ?? '';

$city =
    $checkout['city'] ?? '';

$postalCode =
    $checkout['postal_code'] ?? '';

$notes =
    $checkout['notes'] ?? '';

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
        Ολοκλήρωση παραγγελίας | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="checkout-page">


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
        href="cart.php"
    >
        ← Καλάθι
    </a>

</nav>


<!-- =========================================================
     CHECKOUT
========================================================= -->

<main class="checkout-container">


    <div class="checkout-header">

        <div class="eyebrow">
            Ολοκλήρωση παραγγελίας
        </div>

        <h1>
            Τα στοιχεία σου
        </h1>

        <p class="muted">
            Συμπλήρωσε τα στοιχεία αποστολής.
            Τα στοιχεία σου αποθηκεύονται προσωρινά ώστε
            να μη χαθούν αν επιστρέψεις στη σελίδα.
        </p>

    </div>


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


    <div class="checkout-grid">


        <!-- =================================================
             FORM
        ================================================== -->

        <section class="checkout-form-card">

            <form
                method="POST"
                action="checkout.php"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(
                        csrf_token()
                    ) ?>"
                >


                <h2>
                    Στοιχεία πελάτη
                </h2>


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
                            value="<?= e(
                                $firstName
                            ) ?>"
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
                            value="<?= e(
                                $lastName
                            ) ?>"
                            required
                        >

                    </div>

                </div>


                <label for="email">
                    Email
                </label>

                <input
                    class="input"
                    id="email"
                    type="email"
                    name="email"
                    value="<?= e(
                        $email
                    ) ?>"
                    required
                >


                <label for="phone">
                    Τηλέφωνο
                </label>

                <input
                    class="input"
                    id="phone"
                    type="tel"
                    name="phone"
                    value="<?= e(
                        $phone
                    ) ?>"
                    required
                >


                <h2 class="checkout-section-title">
                    Στοιχεία αποστολής
                </h2>


                <label for="address">
                    Διεύθυνση
                </label>

                <input
                    class="input"
                    id="address"
                    type="text"
                    name="address"
                    value="<?= e(
                        $address
                    ) ?>"
                    placeholder="Οδός και αριθμός"
                    required
                >


                <div class="form-grid">


                    <div>

                        <label for="city">
                            Πόλη
                        </label>

                        <input
                            class="input"
                            id="city"
                            type="text"
                            name="city"
                            value="<?= e(
                                $city
                            ) ?>"
                            required
                        >

                    </div>


                    <div>

                        <label for="postal_code">
                            ΤΚ
                        </label>

                        <input
                            class="input"
                            id="postal_code"
                            type="text"
                            name="postal_code"
                            value="<?= e(
                                $postalCode
                            ) ?>"
                            required
                        >

                    </div>

                </div>


                <label for="notes">
                    Σημειώσεις παραγγελίας
                    <span class="optional">
                        (προαιρετικό)
                    </span>
                </label>

                <textarea
                    class="input checkout-textarea"
                    id="notes"
                    name="notes"
                    rows="5"
                    placeholder="Π.χ. ώρες παράδοσης..."
                ><?= e($notes) ?></textarea>


                <h2 class="checkout-section-title">
                    Τρόπος πληρωμής
                </h2>


                <div class="payment-option">

                    <strong>
                        Αντικαταβολή
                    </strong>

                    <span>
                        Πληρωμή κατά την παράδοση.
                    </span>

                </div>


                <button
                    type="submit"
                    class="btn dark full checkout-submit"
                >
                    Ολοκλήρωση παραγγελίας
                </button>


            </form>

        </section>


        <!-- =================================================
             ORDER SUMMARY
        ================================================== -->

        <aside class="checkout-summary">

            <h2>
                Η παραγγελία σου
            </h2>


            <?php foreach ($cartItems as $item): ?>

                <div class="checkout-product">

                    <div class="checkout-product-image">

                        <img
                            src="<?= e(
                                $item['image_url']
                                ?: 'assets/placeholder.jpg'
                            ) ?>"
                            alt="<?= e(
                                $item['name']
                            ) ?>"
                        >

                    </div>


                    <div class="checkout-product-info">

                        <strong>
                            <?= e(
                                $item['name']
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
                            $item['price'] *
                            (int)
                            $item['quantity'],
                            2,
                            ',',
                            '.'
                        ) ?>

                        €

                    </strong>

                </div>

            <?php endforeach; ?>


            <div class="checkout-total-row">

                <span>
                    Υποσύνολο
                </span>

                <strong>
                    <?= number_format(
                        $subtotal,
                        2,
                        ',',
                        '.'
                    ) ?>
                    €
                </strong>

            </div>


            <div class="checkout-total-row">

                <span>
                    Μεταφορικά
                </span>

                <strong>

                    <?php if ($shippingCost == 0): ?>

                        Δωρεάν

                    <?php else: ?>

                        <?= number_format(
                            $shippingCost,
                            2,
                            ',',
                            '.'
                        ) ?>
                        €

                    <?php endif; ?>

                </strong>

            </div>


            <div class="checkout-grand-total">

                <span>
                    Σύνολο
                </span>

                <strong>
                    <?= number_format(
                        $total,
                        2,
                        ',',
                        '.'
                    ) ?>
                    €
                </strong>

            </div>


            <a
                href="cart.php"
                class="back-to-cart"
            >
                ← Επεξεργασία καλαθιού
            </a>

        </aside>


    </div>

</main>


</body>

</html>