<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/auth.php';

require_login();

$pdo = db();

$orders = $pdo->query(
    "SELECT
        o.*,
        u.first_name,
        u.last_name,
        u.email
     FROM orders o
     LEFT JOIN users u
        ON u.id = o.user_id
     ORDER BY o.id DESC"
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
        Παραγγελίες | Admin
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

        <?= e($_SESSION['admin_user'] ?? '') ?>

        ·

        <a href="logout.php">
            Έξοδος
        </a>

    </span>

</div>


<div class="admin-wrap">

    <h1>
        Παραγγελίες
    </h1>


    <div class="panel">

        <a
            class="btn"
            href="index.php"
        >
            ← Dashboard
        </a>

    </div>


    <div class="panel">

        <h2>
            Όλες οι παραγγελίες
        </h2>


        <table class="table">

            <tr>

                <th>
                    #
                </th>

                <th>
                    Πελάτης
                </th>

                <th>
                    Email
                </th>

                <th>
                    Ημερομηνία
                </th>

                <th>
                    Κατάσταση
                </th>

                <th>
                    Σύνολο
                </th>

            </tr>


            <?php foreach ($orders as $order): ?>

                <tr>

                   <td>

    <a
        class="btn"
        href="order.php?id=<?= (int) $order['id'] ?>"
    >
        Προβολή #<?= (int) $order['id'] ?>
    </a>

</td>

                    <td>

                        <?= e(
                            trim(
                                ($order['first_name'] ?? '') .
                                ' ' .
                                ($order['last_name'] ?? '')
                            )
                        ) ?>

                    </td>


                    <td>

                        <?= e(
                            $order['email'] ?? ''
                        ) ?>

                    </td>


                    <td>

                        <?= e(
                            $order['created_at'] ?? ''
                        ) ?>

                    </td>


                    <td>

                        <?= e(
                            $order['status'] ?? ''
                        ) ?>

                    </td>


                    <td>

                        <?= $order['total'] !== null
                            ? number_format(
                                (float) $order['total'],
                                2,
                                ',',
                                '.'
                            ) . ' €'
                            : '—'
                        ?>

                    </td>

                </tr>

            <?php endforeach; ?>


        </table>

    </div>


</div>


</body>

</html>