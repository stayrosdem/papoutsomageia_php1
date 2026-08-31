<?php

require_once __DIR__ . '/auth.php';

require_login();

$pdo = db();

$id = (int) ($_GET['id'] ?? 0);


/*
|--------------------------------------------------------------------------
| Default product
|--------------------------------------------------------------------------
*/

$p = [
    'name' => '',
    'category_id' => '',
    'product_type' => 'shoe',
    'price' => '',
    'description' => '',
    'image_url' => '',
    'badge' => '',
    'stock' => 0,
    'active' => 1
];


/*
|--------------------------------------------------------------------------
| Variants
|--------------------------------------------------------------------------
*/

$variants = [];


/*
|--------------------------------------------------------------------------
| Load existing product
|--------------------------------------------------------------------------
*/

if ($id) {

    $stmt = $pdo->prepare(
        'SELECT *
         FROM products
         WHERE id = ?'
    );

    $stmt->execute([$id]);

    $p = $stmt->fetch();

    if (!$p) {
        exit('Το προϊόν δεν βρέθηκε.');
    }


    /*
    |--------------------------------------------------------------------------
    | Load variants
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'SELECT *
         FROM product_variants
         WHERE product_id = ?
         ORDER BY id ASC'
    );

    $stmt->execute([$id]);

    $variants = $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| Categories
|--------------------------------------------------------------------------
*/

$cats = $pdo->query(
    'SELECT *
     FROM categories
     ORDER BY name'
)->fetchAll();


/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();


    $name = trim(
        $_POST['name'] ?? ''
    );


    $categoryId = (int) (
        $_POST['category_id'] ?? 0
    );


    /*
    |--------------------------------------------------------------------------
    | Product type
    |--------------------------------------------------------------------------
    */

    $productType = $_POST['product_type'] ?? 'shoe';

    $allowedProductTypes = [
        'shoe',
        'clothing',
        'accessory',
        'other'
    ];

    if (!in_array(
        $productType,
        $allowedProductTypes,
        true
    )) {
        exit('Μη έγκυρος τύπος προϊόντος.');
    }


    $price = $_POST['price'] ?? '';

    $price = $price !== ''
        ? str_replace(',', '.', $price)
        : null;


    $description = trim(
        $_POST['description'] ?? ''
    );


    $imageUrl = trim(
        $_POST['image_url'] ?? ''
    );


    $badge = trim(
        $_POST['badge'] ?? ''
    );


    $stock = max(
        0,
        (int) ($_POST['stock'] ?? 0)
    );


    $active = isset(
        $_POST['active']
    ) ? 1 : 0;


    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    if ($name === '') {
        exit(
            'Το όνομα του προϊόντος είναι υποχρεωτικό.'
        );
    }


    if ($categoryId <= 0) {
        exit(
            'Πρέπει να επιλέξεις κατηγορία.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Variants
    |--------------------------------------------------------------------------
    */

    $variantColors = $_POST['variant_color'] ?? [];
    $variantSizes = $_POST['variant_size'] ?? [];
    $variantSkus = $_POST['variant_sku'] ?? [];
    $variantStocks = $_POST['variant_stock'] ?? [];


    $newVariants = [];

    $totalVariantStock = 0;

    $usedVariants = [];


    $variantCount = max(
        count($variantColors),
        count($variantSizes),
        count($variantSkus),
        count($variantStocks)
    );


    for ($i = 0; $i < $variantCount; $i++) {

        $color = trim(
            $variantColors[$i] ?? ''
        );


        $size = trim(
            $variantSizes[$i] ?? ''
        );


        $sku = trim(
            $variantSkus[$i] ?? ''
        );


        $variantStock = max(
            0,
            (int) (
                $variantStocks[$i] ?? 0
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Ignore empty rows
        |--------------------------------------------------------------------------
        */

        if (
            $color === '' &&
            $size === '' &&
            $sku === '' &&
            $variantStock === 0
        ) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Required fields
        |--------------------------------------------------------------------------
        */

        if ($color === '') {
            exit(
                'Κάθε παραλλαγή πρέπει να έχει χρώμα.'
            );
        }


        if (
            $productType !== 'accessory' &&
            $size === ''
        ) {
            exit(
                'Κάθε παραλλαγή πρέπει να έχει μέγεθος ή νούμερο.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Duplicate variant
        |--------------------------------------------------------------------------
        */

        $variantKey = mb_strtolower(
            $color . '|' . $size
        );


        if (isset(
            $usedVariants[$variantKey]
        )) {

            exit(
                'Υπάρχει διπλή παραλλαγή με ίδιο χρώμα και μέγεθος.'
            );
        }


        $usedVariants[$variantKey] = true;


        $newVariants[] = [
            'color' => $color,
            'size' => $size,
            'sku' => $sku !== ''
                ? $sku
                : null,
            'stock' => $variantStock
        ];


        $totalVariantStock += $variantStock;
    }


    /*
    |--------------------------------------------------------------------------
    | Variant stock becomes product stock
    |--------------------------------------------------------------------------
    */

    if (count($newVariants) > 0) {

        $stock = $totalVariantStock;
    }


    /*
    |--------------------------------------------------------------------------
    | Transaction
    |--------------------------------------------------------------------------
    */

    $pdo->beginTransaction();


    try {


        /*
        |--------------------------------------------------------------------------
        | Update
        |--------------------------------------------------------------------------
        */

        if ($id) {

            $stmt = $pdo->prepare(
                'UPDATE products
                 SET
                    name = ?,
                    category_id = ?,
                    product_type = ?,
                    price = ?,
                    description = ?,
                    image_url = ?,
                    badge = ?,
                    stock = ?,
                    active = ?
                 WHERE id = ?'
            );


            $stmt->execute([
                $name,
                $categoryId,
                $productType,
                $price,
                $description,
                $imageUrl,
                $badge,
                $stock,
                $active,
                $id
            ]);

        }


        /*
        |--------------------------------------------------------------------------
        | Insert
        |--------------------------------------------------------------------------
        */

        else {

            $stmt = $pdo->prepare(
                'INSERT INTO products
                (
                    name,
                    category_id,
                    product_type,
                    price,
                    description,
                    image_url,
                    badge,
                    stock,
                    active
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
                    ?
                )'
            );


            $stmt->execute([
                $name,
                $categoryId,
                $productType,
                $price,
                $description,
                $imageUrl,
                $badge,
                $stock,
                $active
            ]);


            $id = (int) $pdo->lastInsertId();
        }


        /*
        |--------------------------------------------------------------------------
        | Delete old variants
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare(
            'DELETE FROM product_variants
             WHERE product_id = ?'
        );

        $stmt->execute([
            $id
        ]);


        /*
        |--------------------------------------------------------------------------
        | Insert variants
        |--------------------------------------------------------------------------
        */

        if (count($newVariants) > 0) {

            $stmt = $pdo->prepare(
                'INSERT INTO product_variants
                (
                    product_id,
                    color,
                    size,
                    sku,
                    stock
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )'
            );


            foreach ($newVariants as $variant) {

                $stmt->execute([
                    $id,
                    $variant['color'],
                    $variant['size'],
                    $variant['sku'],
                    $variant['stock']
                ]);
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Commit
        |--------------------------------------------------------------------------
        */

        $pdo->commit();


        header(
            'Location: index.php'
        );

        exit;


    } catch (Throwable $e) {

        $pdo->rollBack();

        exit(
            'Σφάλμα κατά την αποθήκευση: ' .
            e($e->getMessage())
        );
    }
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
        <?= $id
            ? 'Επεξεργασία προϊόντος'
            : 'Νέο προϊόν'
        ?>
        | Admin
    </title>

    <link
        rel="stylesheet"
        href="../assets/style.css"
    >

</head>


<body class="admin">


<div class="admin-wrap">

    <div class="panel">


        <h1>

            <?= $id
                ? 'Επεξεργασία προϊόντος'
                : 'Νέο προϊόν'
            ?>

        </h1>


        <form method="POST">


            <!-- CSRF -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(
                    csrf_token()
                ) ?>"
            >


            <!-- NAME -->

            <label for="name">
                Όνομα προϊόντος
            </label>

            <input
                class="input"
                id="name"
                name="name"
                value="<?= e(
                    $p['name']
                ) ?>"
                required
            >


            <!-- CATEGORY -->

            <label for="category_id">
                Κατηγορία
            </label>

            <select
                class="input"
                id="category_id"
                name="category_id"
                required
            >

                <option value="">
                    -- Επιλογή κατηγορίας --
                </option>


                <?php foreach ($cats as $c): ?>

                    <option
                        value="<?= (int) $c['id'] ?>"
                        <?= (int) $p['category_id']
                            === (int) $c['id']
                            ? 'selected'
                            : ''
                        ?>
                    >

                        <?= e(
                            $c['name']
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <!-- PRODUCT TYPE -->

            <label for="product_type">
                Τύπος προϊόντος
            </label>

            <select
                class="input"
                id="product_type"
                name="product_type"
                required
            >

                <option
                    value="shoe"
                    <?= ($p['product_type'] ?? 'shoe') === 'shoe'
                        ? 'selected'
                        : ''
                    ?>
                >
                    👟 Παπούτσι
                </option>


                <option
                    value="clothing"
                    <?= ($p['product_type'] ?? '') === 'clothing'
                        ? 'selected'
                        : ''
                    ?>
                >
                    👕 Ρούχο
                </option>


                <option
                    value="accessory"
                    <?= ($p['product_type'] ?? '') === 'accessory'
                        ? 'selected'
                        : ''
                    ?>
                >
                    👜 Αξεσουάρ
                </option>


                <option
                    value="other"
                    <?= ($p['product_type'] ?? '') === 'other'
                        ? 'selected'
                        : ''
                    ?>
                >
                    📦 Άλλο
                </option>

            </select>


            <!-- PRICE / STOCK -->

            <div class="grid2">


                <div>

                    <label for="price">
                        Τιμή (€)
                    </label>

                    <input
                        class="input"
                        id="price"
                        name="price"
                        type="text"
                        value="<?= e(
                            $p['price']
                        ) ?>"
                        placeholder="89,90"
                    >

                </div>


                <div>

                    <label for="stock">
                        Συνολικό απόθεμα
                    </label>

                    <input
                        class="input"
                        id="stock"
                        name="stock"
                        type="number"
                        min="0"
                        value="<?= (int) $p['stock'] ?>"
                    >

                    <small>
                        Αν υπάρχουν παραλλαγές,
                        υπολογίζεται αυτόματα.
                    </small>

                </div>

            </div>


            <!-- BADGE -->

            <label for="badge">
                Badge
            </label>

            <input
                class="input"
                id="badge"
                name="badge"
                value="<?= e(
                    $p['badge']
                ) ?>"
                placeholder="New / Kids / Sale"
            >


            <!-- IMAGE -->

            <label for="image_url">
                URL φωτογραφίας
            </label>

            <input
                class="input"
                id="image_url"
                name="image_url"
                value="<?= e(
                    $p['image_url']
                ) ?>"
                placeholder="https://..."
            >


            <!-- DESCRIPTION -->

            <label for="description">
                Περιγραφή
            </label>

            <textarea
                class="input"
                id="description"
                name="description"
                rows="6"
            ><?= e(
                $p['description']
            ) ?></textarea>


            <!-- ACTIVE -->

            <label>

                <input
                    type="checkbox"
                    name="active"
                    <?= $p['active']
                        ? 'checked'
                        : ''
                    ?>
                >

                Ενεργό προϊόν

            </label>


            <!-- =================================================
                 VARIANTS
            ================================================== -->

            <div
                class="variants-section"
                style="margin-top:35px;"
            >

                <h2>
                    Παραλλαγές προϊόντος
                </h2>

                <p>
                    Πρόσθεσε χρώμα, μέγεθος/νούμερο,
                    SKU και απόθεμα.
                </p>


                <div
                    id="variants-container"
                >


                    <?php if (count($variants) > 0): ?>


                        <?php foreach ($variants as $variant): ?>

                            <div
                                class="variant-row"
                            >

                                <div>

                                    <label>
                                        Χρώμα
                                    </label>

                                    <input
                                        class="input"
                                        type="text"
                                        name="variant_color[]"
                                        value="<?= e(
                                            $variant['color']
                                        ) ?>"
                                        placeholder="Λευκό"
                                    >

                                </div>


                                <div>

                                    <label>
                                        Μέγεθος / Νούμερο
                                    </label>

                                    <input
                                        class="input"
                                        type="text"
                                        name="variant_size[]"
                                        value="<?= e(
                                            $variant['size']
                                        ) ?>"
                                        placeholder="42 ή M"
                                    >

                                </div>


                                <div>

                                    <label>
                                        SKU
                                    </label>

                                    <input
                                        class="input"
                                        type="text"
                                        name="variant_sku[]"
                                        value="<?= e(
                                            $variant['sku']
                                        ) ?>"
                                        placeholder="ZA451051-100"
                                    >

                                </div>


                                <div>

                                    <label>
                                        Απόθεμα
                                    </label>

                                    <input
                                        class="input variant-stock"
                                        type="number"
                                        min="0"
                                        name="variant_stock[]"
                                        value="<?= (int)
                                            $variant['stock']
                                        ?>"
                                    >

                                </div>


                                <button
                                    type="button"
                                    class="btn remove-variant"
                                >
                                    Διαγραφή
                                </button>

                            </div>

                        <?php endforeach; ?>


                    <?php else: ?>


                        <div
                            class="variant-row"
                        >

                            <div>

                                <label>
                                    Χρώμα
                                </label>

                                <input
                                    class="input"
                                    type="text"
                                    name="variant_color[]"
                                    placeholder="Λευκό"
                                >

                            </div>


                            <div>

                                <label>
                                    Μέγεθος / Νούμερο
                                </label>

                                <input
                                    class="input"
                                    type="text"
                                    name="variant_size[]"
                                    placeholder="42 ή M"
                                >

                            </div>


                            <div>

                                <label>
                                    SKU
                                </label>

                                <input
                                    class="input"
                                    type="text"
                                    name="variant_sku[]"
                                    placeholder="ZA451051-100"
                                >

                            </div>


                            <div>

                                <label>
                                    Απόθεμα
                                </label>

                                <input
                                    class="input variant-stock"
                                    type="number"
                                    min="0"
                                    name="variant_stock[]"
                                    value="0"
                                >

                            </div>


                            <button
                                type="button"
                                class="btn remove-variant"
                            >
                                Διαγραφή
                            </button>

                        </div>


                    <?php endif; ?>


                </div>


                <button
                    type="button"
                    class="btn dark"
                    id="add-variant"
                    style="margin-top:10px;"
                >
                    + Προσθήκη παραλλαγής
                </button>


                <div
                    style="
                        margin-top:20px;
                        font-weight:bold;
                    "
                >

                    Συνολικό απόθεμα παραλλαγών:

                    <span id="variant-total-stock">
                        0
                    </span>

                </div>


            </div>


            <br>


            <!-- BUTTONS -->

            <button
                class="btn dark"
                type="submit"
            >
                Αποθήκευση
            </button>


            <a
                class="btn"
                href="index.php"
            >
                Ακύρωση
            </a>


        </form>


    </div>

</div>


<style>

.variant-row {
    display: grid;
    grid-template-columns:
        1.2fr
        0.8fr
        1.2fr
        0.8fr
        auto;

    gap: 10px;
    align-items: end;
    margin-bottom: 12px;
}

@media (max-width: 800px) {

    .variant-row {
        grid-template-columns: 1fr;
    }

}

</style>


<script>

/*
|--------------------------------------------------------------------------
| Add variant
|--------------------------------------------------------------------------
*/

document
    .getElementById('add-variant')
    .addEventListener('click', function () {

        const container =
            document.getElementById(
                'variants-container'
            );


        const row =
            document.createElement('div');


        row.className =
            'variant-row';


        row.innerHTML = `

            <div>

                <label>
                    Χρώμα
                </label>

                <input
                    class="input"
                    type="text"
                    name="variant_color[]"
                    placeholder="Λευκό"
                >

            </div>


            <div>

                <label>
                    Μέγεθος / Νούμερο
                </label>

                <input
                    class="input"
                    type="text"
                    name="variant_size[]"
                    placeholder="42 ή M"
                >

            </div>


            <div>

                <label>
                    SKU
                </label>

                <input
                    class="input"
                    type="text"
                    name="variant_sku[]"
                    placeholder="ZA451051-100"
                >

            </div>


            <div>

                <label>
                    Απόθεμα
                </label>

                <input
                    class="input variant-stock"
                    type="number"
                    min="0"
                    name="variant_stock[]"
                    value="0"
                >

            </div>


            <button
                type="button"
                class="btn remove-variant"
            >
                Διαγραφή
            </button>

        `;


        container.appendChild(row);

        updateTotalStock();

    });


/*
|--------------------------------------------------------------------------
| Remove variant
|--------------------------------------------------------------------------
*/

document.addEventListener(
    'click',
    function (event) {

        if (
            !event.target.classList.contains(
                'remove-variant'
            )
        ) {
            return;
        }


        const row =
            event.target.closest(
                '.variant-row'
            );


        if (row) {
            row.remove();
        }


        updateTotalStock();

    }
);


/*
|--------------------------------------------------------------------------
| Calculate total stock
|--------------------------------------------------------------------------
*/

function updateTotalStock() {

    const stocks =
        document.querySelectorAll(
            '.variant-stock'
        );


    let total = 0;


    stocks.forEach(
        function (input) {

            total += parseInt(
                input.value
            ) || 0;

        }
    );


    document
        .getElementById(
            'variant-total-stock'
        )
        .textContent = total;


    const productStock =
        document.getElementById(
            'stock'
        );


    if (stocks.length > 0) {

        productStock.value = total;

    }

}


/*
|--------------------------------------------------------------------------
| Update stock
|--------------------------------------------------------------------------
*/

document.addEventListener(
    'input',
    function (event) {

        if (
            event.target.classList.contains(
                'variant-stock'
            )
        ) {

            updateTotalStock();

        }

    }
);


/*
|--------------------------------------------------------------------------
| Initial calculation
|--------------------------------------------------------------------------
*/

updateTotalStock();

</script>


</body>

</html>