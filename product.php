<?php

require_once __DIR__ . '/config.php';

$pdo = db();

$id = (int) (
    $_GET['id'] ?? 0
);


/*
|--------------------------------------------------------------------------
| Product
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT
        p.*,
        c.name AS category_name
     FROM products p
     LEFT JOIN categories c
        ON c.id = p.category_id
     WHERE p.id = ?
       AND p.active = 1
     LIMIT 1"
);

$stmt->execute([
    $id
]);

$p = $stmt->fetch();


if (!$p) {

    http_response_code(404);

    exit(
        'Το προϊόν δεν βρέθηκε.'
    );
}


/*
|--------------------------------------------------------------------------
| Product variants
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    "SELECT *
     FROM product_variants
     WHERE product_id = ?
     ORDER BY id ASC"
);

$stmt->execute([
    $id
]);

$variants = $stmt->fetchAll();


/*
|--------------------------------------------------------------------------
| Product type
|--------------------------------------------------------------------------
*/

$productType =
    $p['product_type'] ?? 'shoe';


/*
|--------------------------------------------------------------------------
| Size label
|--------------------------------------------------------------------------
*/

$sizeLabel = 'Μέγεθος / Νούμερο';

if ($productType === 'shoe') {

    $sizeLabel = 'Νούμερο';

} elseif ($productType === 'clothing') {

    $sizeLabel = 'Μέγεθος';
}


/*
|--------------------------------------------------------------------------
| Colors
|--------------------------------------------------------------------------
*/

$colors = [];

foreach ($variants as $variant) {

    $color = trim(
        $variant['color'] ?? ''
    );

    if (
        $color !== '' &&
        !in_array(
            $color,
            $colors,
            true
        )
    ) {

        $colors[] = $color;
    }
}


/*
|--------------------------------------------------------------------------
| Has size
|--------------------------------------------------------------------------
*/

$hasSize = false;

foreach ($variants as $variant) {

    if (
        trim(
            $variant['size'] ?? ''
        ) !== ''
    ) {

        $hasSize = true;

        break;
    }
}


/*
|--------------------------------------------------------------------------
| Is user logged in?
|--------------------------------------------------------------------------
*/

$isLoggedIn =
    function_exists('current_user')
    && current_user();

?>

<!doctype html>

<html lang="el">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
    >

    <title>
        <?= e($p['name']) ?>
        | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >


    <style>

        /* =====================================================
           VARIANT BUTTONS
        ===================================================== */

        .variant-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }


        .variant-size {
            min-width: 52px;
            height: 46px;
            padding: 0 14px;

            border: 1.5px solid #7b3f98;
            border-radius: 9px;

            background: #ffffff;
            color: #7b3f98;

            font-size: 15px;
            font-weight: 600;

            cursor: pointer;

            transition:
                background 0.18s ease,
                color 0.18s ease,
                border-color 0.18s ease,
                transform 0.18s ease,
                opacity 0.18s ease;
        }


        .variant-size:hover:not(:disabled) {
            background: #7b3f98;
            color: #ffffff;
            transform: translateY(-1px);
        }


        .variant-size.selected {
            background: #7b3f98;
            color: #ffffff;
            border-color: #7b3f98;
        }


        .variant-size:disabled {
            background: #eeeeee;
            color: #999999;

            border-color: #d4d4d4;

            cursor: not-allowed;

            opacity: 0.75;

            text-decoration: line-through;
        }


        /* =====================================================
           COLOR BUTTONS
        ===================================================== */

        .variant-color {
            padding: 10px 17px;

            border: 1.5px solid #7b3f98;
            border-radius: 9px;

            background: #ffffff;
            color: #7b3f98;

            font-size: 15px;
            font-weight: 600;

            cursor: pointer;

            transition:
                background 0.18s ease,
                color 0.18s ease,
                transform 0.18s ease;
        }


        .variant-color:hover {
            background: #7b3f98;
            color: #ffffff;
            transform: translateY(-1px);
        }


        .variant-color.selected {
            background: #7b3f98;
            color: #ffffff;
        }


        /* =====================================================
           STATUS
        ===================================================== */

        #variant-stock-message {
            margin-top: 18px;
            font-weight: 600;
        }


        /* =====================================================
           ADD TO CART
        ===================================================== */

        #add-to-cart-button {
            min-width: 220px;
        }


        #add-to-cart-button:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

    </style>

</head>


<body>


<!-- =========================================================
     NAVIGATION
========================================================= -->

<nav>

    <a
        class="logo"
        href="index.php"
    >

        ΠΑΠΟΥΤΣΟΜΑΓΕΙΑ

        <small>
            Κουτουλάκη - Μεταξά Ο.Ε.
        </small>

    </a>


    <div
        style="
            display:flex;
            gap:10px;
            align-items:center;
        "
    >

        <a
            class="btn"
            href="index.php"
        >
            Αρχική
        </a>


        <?php if ($isLoggedIn): ?>

            <a
                class="btn"
                href="cart.php"
            >
                🛒 Καλάθι
            </a>

        <?php else: ?>

            <a
                class="btn"
                href="login.php"
            >
                Σύνδεση
            </a>

        <?php endif; ?>

    </div>

</nav>


<!-- =========================================================
     PRODUCT
========================================================= -->

<section class="feature">


    <!-- IMAGE -->

    <img
        src="<?= e(
            $p['image_url']
            ?: 'assets/placeholder.jpg'
        ) ?>"
        alt="<?= e(
            $p['name']
        ) ?>"
    >


    <!-- INFORMATION -->

    <div>

        <div class="eyebrow">

            <?= e(
                $p['category_name']
                ?? ''
            ) ?>

        </div>


        <h2>

            <?= e(
                $p['name']
            ) ?>

        </h2>


        <?php if ($p['price'] !== null): ?>

            <h3>

                <?= number_format(
                    (float) $p['price'],
                    2,
                    ',',
                    '.'
                ) ?>

                €

            </h3>

        <?php endif; ?>


        <p>

            <?= nl2br(
                e(
                    $p['description']
                )
            ) ?>

        </p>


        <!-- =================================================
             VARIANTS
        ================================================== -->

        <?php if (count($variants) > 0): ?>


            <div
                class="product-variants"
                style="margin-top:30px;"
            >


                <!-- =================================================
                     COLOR
                ================================================== -->

                <?php if (count($colors) > 0): ?>

                    <div
                        style="
                            margin-bottom:25px;
                        "
                    >

                        <strong>
                            Χρώμα
                        </strong>


                        <div
                            id="color-options"
                            class="variant-options"
                        >

                            <?php foreach (
                                $colors
                                as $index => $color
                            ): ?>

                                <button
                                    type="button"
                                    class="variant-color <?= $index === 0
                                        ? 'selected'
                                        : ''
                                    ?>"
                                    data-color="<?= e(
                                        $color
                                    ) ?>"
                                >

                                    <?= e(
                                        $color
                                    ) ?>

                                </button>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     SIZE
                ================================================== -->

                <?php if ($hasSize): ?>

                    <div>

                        <strong>

                            <?= e(
                                $sizeLabel
                            ) ?>

                        </strong>


                        <div
                            id="size-options"
                            class="variant-options"
                        >

                            <?php foreach (
                                $variants
                                as $variant
                            ): ?>

                                <?php

                                $variantSize =
                                    trim(
                                        $variant['size']
                                        ?? ''
                                    );

                                if (
                                    $variantSize === ''
                                ) {
                                    continue;
                                }

                                ?>


                                <button
                                    type="button"
                                    class="variant-size"
                                    data-color="<?= e(
                                        $variant['color']
                                    ) ?>"
                                    data-size="<?= e(
                                        $variantSize
                                    ) ?>"
                                    data-variant-id="<?= (int)
                                        $variant['id']
                                    ?>"
                                    data-stock="<?= (int)
                                        $variant['stock']
                                    ?>"
                                >

                                    <?= e(
                                        $variantSize
                                    ) ?>

                                </button>


                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     STATUS
                ================================================== -->

                <div
                    id="variant-stock-message"
                >
                    Επιλέξτε παραλλαγή.
                </div>


                <!-- =================================================
                     ADD TO CART
                ================================================== -->

                <?php if ($isLoggedIn): ?>

                    <form
                        method="POST"
                        action="cart.php"
                        id="add-to-cart-form"
                        style="margin-top:22px;"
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
                            value="add"
                        >


                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)
                                $p['id']
                            ?>"
                        >


                        <input
                            type="hidden"
                            name="variant_id"
                            id="selected-variant-id"
                            value=""
                        >


                        <button
                            type="submit"
                            class="add-to-cart-btn"
                            id="add-to-cart-button"
                            disabled
                        >

                            🛒 Προσθήκη στο καλάθι

                        </button>

                    </form>


                <?php else: ?>


                    <a
                        href="login.php"
                        class="add-to-cart-btn"
                        style="
                            display:inline-block;
                            margin-top:22px;
                        "
                    >

                        🛒 Συνδέσου για αγορά

                    </a>


                <?php endif; ?>


            </div>


        <?php else: ?>


            <!-- =================================================
                 NO VARIANTS
            ================================================== -->

            <div
                style="
                    margin-top:25px;
                    font-weight:bold;
                "
            >

                <?php if (
                    (int) $p['stock'] > 0
                ): ?>

                    Διαθέσιμο

                <?php else: ?>

                    Εξαντλήθηκε

                <?php endif; ?>

            </div>


            <?php if (
                (int) $p['stock'] > 0
            ): ?>


                <?php if ($isLoggedIn): ?>

                    <form
                        method="POST"
                        action="cart.php"
                        style="margin-top:22px;"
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
                            value="add"
                        >


                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= (int)
                                $p['id']
                            ?>"
                        >


                        <input
                            type="hidden"
                            name="variant_id"
                            value=""
                        >


                        <button
                            type="submit"
                            class="add-to-cart-btn"
                        >

                            🛒 Προσθήκη στο καλάθι

                        </button>

                    </form>


                <?php else: ?>

                    <a
                        href="login.php"
                        class="add-to-cart-btn"
                        style="
                            display:inline-block;
                            margin-top:22px;
                        "
                    >

                        🛒 Συνδέσου για αγορά

                    </a>

                <?php endif; ?>


            <?php endif; ?>


        <?php endif; ?>


    </div>

</section>


<script>

/*
|--------------------------------------------------------------------------
| Variants
|--------------------------------------------------------------------------
*/

const variants =
    <?= json_encode(
        $variants,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ) ?>;


let selectedColor =
    <?= count($colors) > 0
        ? json_encode(
            $colors[0],
            JSON_UNESCAPED_UNICODE
        )
        : 'null'
    ?>;


let selectedSize = null;

let selectedVariantId = null;


/*
|--------------------------------------------------------------------------
| Elements
|--------------------------------------------------------------------------
*/

const colorButtons =
    document.querySelectorAll(
        '.variant-color'
    );


const sizeButtons =
    document.querySelectorAll(
        '.variant-size'
    );


const stockMessage =
    document.getElementById(
        'variant-stock-message'
    );


const variantInput =
    document.getElementById(
        'selected-variant-id'
    );


const addButton =
    document.getElementById(
        'add-to-cart-button'
    );


/*
|--------------------------------------------------------------------------
| Update colors
|--------------------------------------------------------------------------
*/

function updateColorButtons() {

    colorButtons.forEach(
        function (button) {

            const active =
                button.dataset.color ===
                selectedColor;


            button.classList.toggle(
                'selected',
                active
            );

        }
    );

}


/*
|--------------------------------------------------------------------------
| Update sizes
|--------------------------------------------------------------------------
*/

function updateSizeButtons() {

    sizeButtons.forEach(
        function (button) {

            const color =
                button.dataset.color;


            const stock =
                parseInt(
                    button.dataset.stock
                ) || 0;


            /*
            |--------------------------------------------------------------------------
            | Show all sizes
            |--------------------------------------------------------------------------
            */

            button.style.display =
                'inline-flex';


            /*
            |--------------------------------------------------------------------------
            | Only selected color is active
            |--------------------------------------------------------------------------
            */

            const belongsToColor =
                color === selectedColor;


            if (!belongsToColor) {

                button.disabled = true;

                button.style.opacity =
                    '0.35';

                button.style.cursor =
                    'not-allowed';

                button.style.textDecoration =
                    'line-through';

                return;
            }


            /*
            |--------------------------------------------------------------------------
            | Out of stock
            |--------------------------------------------------------------------------
            */

            if (stock <= 0) {

                button.disabled = true;

                button.style.opacity =
                    '0.55';

                button.style.cursor =
                    'not-allowed';

                button.style.textDecoration =
                    'line-through';

            } else {

                button.disabled = false;

                button.style.opacity =
                    '1';

                button.style.cursor =
                    'pointer';

                button.style.textDecoration =
                    'none';
            }


            /*
            |--------------------------------------------------------------------------
            | Selected
            |--------------------------------------------------------------------------
            */

            button.classList.toggle(
                'selected',
                button.dataset.size ===
                    selectedSize
            );

        }
    );

}


/*
|--------------------------------------------------------------------------
| Find selected variant
|--------------------------------------------------------------------------
*/

function findSelectedVariant() {

    return variants.find(
        function (variant) {

            return (
                variant.color ===
                    selectedColor &&

                (
                    !variant.size ||

                    variant.size ===
                        selectedSize
                )
            );

        }
    );

}


/*
|--------------------------------------------------------------------------
| Update selected variant
|--------------------------------------------------------------------------
*/

function updateSelectedVariant() {

    const variant =
        findSelectedVariant();


    selectedVariantId =
        variant
            ? parseInt(
                variant.id
            )
            : null;


    if (variantInput) {

        variantInput.value =
            selectedVariantId || '';

    }


    if (addButton) {

        addButton.disabled =
            !variant ||
            parseInt(
                variant.stock
            ) <= 0;

    }


    updateStockMessage();

}


/*
|--------------------------------------------------------------------------
| Update status
|--------------------------------------------------------------------------
*/

function updateStockMessage() {

    if (!stockMessage) {
        return;
    }


    const variant =
        findSelectedVariant();


    if (!variant) {

        stockMessage.textContent =
            'Επιλέξτε παραλλαγή.';

        return;
    }


    const stock =
        parseInt(
            variant.stock
        ) || 0;


    if (stock <= 0) {

        stockMessage.textContent =
            'Εξαντλήθηκε.';

    } else {

        stockMessage.textContent =
            'Διαθέσιμο';

    }

}


/*
|--------------------------------------------------------------------------
| Color click
|--------------------------------------------------------------------------
*/

colorButtons.forEach(
    function (button) {

        button.addEventListener(
            'click',
            function () {

                selectedColor =
                    this.dataset.color;


                selectedSize = null;


                updateColorButtons();

                updateSizeButtons();

                updateSelectedVariant();

            }
        );

    }
);


/*
|--------------------------------------------------------------------------
| Size click
|--------------------------------------------------------------------------
*/

sizeButtons.forEach(
    function (button) {

        button.addEventListener(
            'click',
            function () {

                if (
                    this.disabled
                ) {
                    return;
                }


                selectedSize =
                    this.dataset.size;


                updateSizeButtons();

                updateSelectedVariant();

            }
        );

    }
);


/*
|--------------------------------------------------------------------------
| Initial
|--------------------------------------------------------------------------
*/

updateColorButtons();

updateSizeButtons();

updateSelectedVariant();

</script>


</body>

</html>