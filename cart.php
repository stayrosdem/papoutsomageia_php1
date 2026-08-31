<?php

require_once 'config.php';

/*
|--------------------------------------------------------------------------
| Require login
|--------------------------------------------------------------------------
*/

$user = require_user();

$userId = (int) $user['id'];

$pdo = db();


/*
|--------------------------------------------------------------------------
| Cart actions
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    $productId = (int) (
        $_POST['product_id'] ?? 0
    );

    $variantId = (int) (
        $_POST['variant_id'] ?? 0
    );


    /*
    |--------------------------------------------------------------------------
    | ADD TO CART
    |--------------------------------------------------------------------------
    */

    if ($action === 'add') {

        if (
            $productId <= 0 ||
            $variantId <= 0
        ) {
            header('Location: cart.php');
            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | Check variant
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare(
            'SELECT
                pv.id,
                pv.product_id,
                pv.color,
                pv.size,
                pv.sku,
                pv.stock,
                p.name,
                p.price,
                p.active
             FROM product_variants pv
             INNER JOIN products p
                ON p.id = pv.product_id
             WHERE pv.id = ?
               AND pv.product_id = ?
             LIMIT 1'
        );

        $stmt->execute([
            $variantId,
            $productId
        ]);

        $variant = $stmt->fetch();


        if (
            !$variant ||
            !(bool) $variant['active'] ||
            (int) $variant['stock'] <= 0
        ) {
            header('Location: cart.php');
            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | Check existing cart item
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare(
            'SELECT
                id,
                quantity
             FROM cart_items
             WHERE user_id = ?
               AND product_id = ?
               AND variant_id = ?
             LIMIT 1'
        );

        $stmt->execute([
            $userId,
            $productId,
            $variantId
        ]);

        $item = $stmt->fetch();


        if ($item) {

            /*
            |--------------------------------------------------------------------------
            | Increase quantity
            |--------------------------------------------------------------------------
            */

            $newQuantity =
                (int) $item['quantity'] + 1;


            /*
            |--------------------------------------------------------------------------
            | Do not exceed variant stock
            |--------------------------------------------------------------------------
            */

            $stock =
                (int) $variant['stock'];


            if ($newQuantity > $stock) {
                $newQuantity = $stock;
            }


            $stmt = $pdo->prepare(
                'UPDATE cart_items
                 SET quantity = ?
                 WHERE id = ?
                   AND user_id = ?'
            );

            $stmt->execute([
                $newQuantity,
                (int) $item['id'],
                $userId
            ]);

        } else {

            /*
            |--------------------------------------------------------------------------
            | First item
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                'INSERT INTO cart_items
                (
                    user_id,
                    product_id,
                    variant_id,
                    quantity
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    1
                )'
            );

            $stmt->execute([
                $userId,
                $productId,
                $variantId
            ]);
        }


        header('Location: cart.php');
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE QUANTITY
    |--------------------------------------------------------------------------
    */

    if ($action === 'update') {

        $quantity = (int) (
            $_POST['quantity'] ?? 1
        );


        if (
            $productId <= 0 ||
            $variantId <= 0 ||
            $quantity <= 0
        ) {

            /*
            |--------------------------------------------------------------------------
            | Quantity 0 = remove
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                'DELETE FROM cart_items
                 WHERE user_id = ?
                   AND product_id = ?
                   AND variant_id = ?'
            );

            $stmt->execute([
                $userId,
                $productId,
                $variantId
            ]);

        } else {

            /*
            |--------------------------------------------------------------------------
            | Get variant stock
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare(
                'SELECT
                    pv.stock,
                    p.active
                 FROM product_variants pv
                 INNER JOIN products p
                    ON p.id = pv.product_id
                 WHERE pv.id = ?
                   AND pv.product_id = ?
                 LIMIT 1'
            );

            $stmt->execute([
                $variantId,
                $productId
            ]);

            $variant = $stmt->fetch();


            if (
                !$variant ||
                !(bool) $variant['active'] ||
                (int) $variant['stock'] <= 0
            ) {

                $stmt = $pdo->prepare(
                    'DELETE FROM cart_items
                     WHERE user_id = ?
                       AND product_id = ?
                       AND variant_id = ?'
                );

                $stmt->execute([
                    $userId,
                    $productId,
                    $variantId
                ]);

            } else {

                $stock =
                    (int) $variant['stock'];


                $quantity = min(
                    $quantity,
                    $stock
                );


                $stmt = $pdo->prepare(
                    'UPDATE cart_items
                     SET quantity = ?
                     WHERE user_id = ?
                       AND product_id = ?
                       AND variant_id = ?'
                );

                $stmt->execute([
                    $quantity,
                    $userId,
                    $productId,
                    $variantId
                ]);
            }
        }


        header('Location: cart.php');
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | REMOVE
    |--------------------------------------------------------------------------
    */

    if ($action === 'remove') {

        $stmt = $pdo->prepare(
            'DELETE FROM cart_items
             WHERE user_id = ?
               AND product_id = ?
               AND variant_id = ?'
        );

        $stmt->execute([
            $userId,
            $productId,
            $variantId
        ]);


        header('Location: cart.php');
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CLEAR CART
    |--------------------------------------------------------------------------
    */

    if ($action === 'clear') {

        $stmt = $pdo->prepare(
            'DELETE FROM cart_items
             WHERE user_id = ?'
        );

        $stmt->execute([
            $userId
        ]);


        header('Location: cart.php');
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| Get cart
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT
        ci.product_id,
        ci.variant_id,
        ci.quantity,

        p.name,
        p.description,
        p.price,
        p.image_url,
        p.badge,

        pv.color,
        pv.size,
        pv.sku,
        pv.stock

     FROM cart_items ci

     INNER JOIN products p
        ON p.id = ci.product_id

     INNER JOIN product_variants pv
        ON pv.id = ci.variant_id

     WHERE ci.user_id = ?

     ORDER BY ci.created_at DESC'
);

$stmt->execute([
    $userId
]);

$cartItems = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Calculate totals
|--------------------------------------------------------------------------
*/

$subtotal = 0;

$totalItems = 0;


foreach ($cartItems as $item) {

    $quantity =
        (int) $item['quantity'];

    $price =
        (float) $item['price'];


    $subtotal +=
        $price * $quantity;


    $totalItems +=
        $quantity;
}


$shipping = 0;

$total =
    $subtotal + $shipping;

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
        Το καλάθι μου | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

</head>


<body class="cart-page">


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
            class="btn"
        >
            Ο λογαριασμός μου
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
     CART
========================================================= -->

<main class="cart-container">


    <div class="eyebrow">
        Οι επιλογές σου
    </div>


    <h1>
        Το καλάθι μου
    </h1>


    <?php if (!$cartItems): ?>


        <!-- EMPTY CART -->

        <section class="cart-empty">

            <div class="cart-empty-icon">
                🛒
            </div>


            <h2>
                Το καλάθι σου είναι άδειο
            </h2>


            <p>
                Δεν έχεις προσθέσει ακόμα κάποιο προϊόν.
            </p>


            <a
                href="index.php"
                class="btn dark"
            >
                Συνέχισε τις αγορές
            </a>

        </section>


    <?php else: ?>


        <div class="cart-layout">


            <!-- =================================================
                 ITEMS
            ================================================== -->

            <section class="cart-items">


                <?php foreach ($cartItems as $item): ?>


                    <article class="cart-item">


                        <!-- IMAGE -->

                        <div class="cart-item-image">

                            <?php if (
                                !empty(
                                    $item['image_url']
                                )
                            ): ?>

                                <img
                                    src="<?= e(
                                        $item['image_url']
                                    ) ?>"
                                    alt="<?= e(
                                        $item['name']
                                    ) ?>"
                                >

                            <?php else: ?>

                                <div class="cart-no-image">
                                    Χωρίς εικόνα
                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- INFO -->

                        <div class="cart-item-info">


                            <?php if (
                                !empty(
                                    $item['badge']
                                )
                            ): ?>

                                <span class="cart-badge">

                                    <?= e(
                                        $item['badge']
                                    ) ?>

                                </span>

                            <?php endif; ?>


                            <h2>

                                <?= e(
                                    $item['name']
                                ) ?>

                            </h2>


                            <?php if (
                                !empty(
                                    $item['description']
                                )
                            ): ?>

                                <p>

                                    <?= e(
                                        $item['description']
                                    ) ?>

                                </p>

                            <?php endif; ?>


                            <!-- VARIANT -->

                            <div
                                style="
                                    margin-top:10px;
                                    font-size:14px;
                                "
                            >

                                <?php if (
                                    $item['color'] !== ''
                                ): ?>

                                    <div>
                                        <strong>
                                            Χρώμα:
                                        </strong>

                                        <?= e(
                                            $item['color']
                                        ) ?>
                                    </div>

                                <?php endif; ?>


                                <?php if (
                                    $item['size'] !== ''
                                ): ?>

                                    <div>
                                        <strong>
                                            Νούμερο:
                                        </strong>

                                        <?= e(
                                            $item['size']
                                        ) ?>
                                    </div>

                                <?php endif; ?>

                            </div>


                            <strong class="cart-item-price">

                                <?= number_format(
                                    (float) $item['price'],
                                    2,
                                    ',',
                                    '.'
                                ) ?>

                                €

                            </strong>

                        </div>


                        <!-- QUANTITY -->

                        <form
                            method="POST"
                            class="cart-quantity-form"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(
                                    csrf_token()
                                ) ?>"
                            >


                            <input
                                type="hidden"
                                name="action"
                                value="update"
                            >


                            <input
                                type="hidden"
                                name="product_id"
                                value="<?= (int) $item['product_id'] ?>"
                            >


                            <input
                                type="hidden"
                                name="variant_id"
                                value="<?= (int) $item['variant_id'] ?>"
                            >


                            <label>
                                Ποσότητα
                            </label>


                            <input
                                type="number"
                                name="quantity"
                                min="0"
                                max="<?= (int) $item['stock'] ?>"
                                value="<?= (int) $item['quantity'] ?>"
                                onchange="this.form.submit()"
                            >

                        </form>


                        <!-- TOTAL -->

                        <div class="cart-item-total">


                            <strong>

                                <?= number_format(
                                    (float) $item['price']
                                    * (int) $item['quantity'],
                                    2,
                                    ',',
                                    '.'
                                ) ?>

                                €

                            </strong>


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


                                <input
                                    type="hidden"
                                    name="action"
                                    value="remove"
                                >


                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int) $item['product_id'] ?>"
                                >


                                <input
                                    type="hidden"
                                    name="variant_id"
                                    value="<?= (int) $item['variant_id'] ?>"
                                >


                                <button
                                    type="submit"
                                    class="cart-remove"
                                >
                                    Αφαίρεση
                                </button>

                            </form>

                        </div>


                    </article>


                <?php endforeach; ?>


                <!-- CLEAR -->

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(
                            csrf_token()
                        ) ?>"
                    >


                    <input
                        type="hidden"
                        name="action"
                        value="clear"
                    >


                    <button
                        type="submit"
                        class="cart-clear"
                    >
                        Άδειασμα καλαθιού
                    </button>

                </form>


            </section>


            <!-- =================================================
                 SUMMARY
            ================================================== -->

            <aside class="cart-summary">


                <h2>
                    Σύνοψη
                </h2>


                <div class="cart-summary-row">

                    <span>
                        Προϊόντα
                    </span>

                    <strong>
                        <?= $totalItems ?>
                    </strong>

                </div>


                <div class="cart-summary-row">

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


                <div class="cart-summary-row">

                    <span>
                        Μεταφορικά
                    </span>

                    <strong>
                        Δωρεάν
                    </strong>

                </div>


                <div class="cart-summary-total">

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
                    href="checkout.php"
                    class="btn dark full"
                >
                    Προχωρήστε στην πληρωμή
                </a>


            </aside>


        </div>


    <?php endif; ?>


</main>


</body>

</html>