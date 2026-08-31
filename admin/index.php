<?php

require_once __DIR__ . '/../config.php';

require_once __DIR__ . '/auth.php';

require_login();

$pdo = db();


/*
|--------------------------------------------------------------------------
| Products
|--------------------------------------------------------------------------
*/

$products = $pdo->query(
    "SELECT
        p.*,
        c.name AS category_name
     FROM products p
     LEFT JOIN categories c
        ON c.id = p.category_id
     ORDER BY p.id DESC"
)->fetchAll();


/*
|--------------------------------------------------------------------------
| Categories
|--------------------------------------------------------------------------
*/

$cats = $pdo->query(
    "SELECT *
     FROM categories
     ORDER BY sort_order, name"
)->fetchAll();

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
        Admin | Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="../assets/style.css"
    >

</head>


<body class="admin">


<!-- =========================================================
     ADMIN NAVIGATION
========================================================= -->

<div class="admin-nav">

    <b>
        ΠΑΠΟΥΤΣΟΜΑΓΕΙΑ · ADMIN
    </b>

    <span>

        <?= e(
            $_SESSION['admin_user']
            ?? ''
        ) ?>

        ·

        <a href="logout.php">
            Έξοδος
        </a>

    </span>

</div>


<div class="admin-wrap">


    <h1>
        Dashboard
    </h1>


    <!-- =====================================================
         ACTIONS
    ====================================================== -->

    <div class="panel">

        <a
            class="btn dark"
            href="product_form.php"
        >
            + Νέο προϊόν
        </a>


        <a
            class="btn dark"
            href="category_form.php"
        >
            + Νέα κατηγορία
        </a>


        <a
            class="btn"
            href="../index.php"
            target="_blank"
        >
            Προβολή site
        </a>

    </div>


    <!-- =====================================================
         PRODUCTS
    ====================================================== -->

    <div class="panel">

        <h2>
            Προϊόντα
        </h2>


        <table class="table">

            <tr>

                <th>
                    Φωτογραφία
                </th>

                <th>
                    Προϊόν
                </th>

                <th>
                    Κατηγορία
                </th>

                <th>
                    Τιμή
                </th>

                <th>
                    Απόθεμα
                </th>

                <th>
                    Ενεργό
                </th>

                <th>
                    Ενέργειες
                </th>

            </tr>


            <?php foreach ($products as $p): ?>

                <tr>

                    <!-- IMAGE -->

                    <td>

                        <img
                            src="<?= e(
                                $p['image_url']
                                ?: '../assets/placeholder.jpg'
                            ) ?>"
                            alt="<?= e(
                                $p['name']
                            ) ?>"
                            style="
                                width:55px;
                                height:55px;
                                object-fit:cover;
                            "
                        >

                    </td>


                    <!-- NAME -->

                    <td>

                        <?= e(
                            $p['name']
                        ) ?>

                    </td>


                    <!-- CATEGORY -->

                    <td>

                        <?= e(
                            $p['category_name']
                            ?? ''
                        ) ?>

                    </td>


                    <!-- PRICE -->

                    <td>

                        <?= $p['price'] !== null
                            ? number_format(
                                (float) $p['price'],
                                2,
                                ',',
                                '.'
                            ) . ' €'
                            : '—'
                        ?>

                    </td>


                    <!-- STOCK -->

                    <td>

                        <?= (int) (
                            $p['stock']
                            ?? 0
                        ) ?>

                    </td>


                    <!-- ACTIVE -->

                    <td>

                        <?= $p['active']
                            ? 'Ναι'
                            : 'Όχι'
                        ?>

                    </td>


                    <!-- ACTIONS -->

                    <td>

                        <a
                            href="product_form.php?id=<?= (int) $p['id'] ?>"
                        >
                            Επεξεργασία
                        </a>

                        ·

                        <a
                            class="danger"
                            href="product_delete.php?id=<?= (int) $p['id'] ?>"
                            onclick="return confirm('Διαγραφή προϊόντος;')"
                        >
                            Διαγραφή
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>


    <!-- =====================================================
         CATEGORIES
    ====================================================== -->

    <div class="panel">

        <h2>
            Κατηγορίες
        </h2>


        <table class="table">

            <?php foreach ($cats as $c): ?>

                <tr>

                    <td>

                        <?= e(
                            $c['name']
                        ) ?>

                    </td>


                    <td>

                        <a
                            href="category_form.php?id=<?= (int) $c['id'] ?>"
                        >
                            Επεξεργασία
                        </a>

                        ·

                        <a
                            class="danger"
                            href="category_delete.php?id=<?= (int) $c['id'] ?>"
                            onclick="return confirm('Διαγραφή κατηγορίας;')"
                        >
                            Διαγραφή
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    </div>


</div>


</body>

</html>