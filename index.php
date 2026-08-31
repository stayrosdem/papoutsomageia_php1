<?php

require_once __DIR__ . '/config.php';

$pdo = db();

$products = $pdo->query(
    "SELECT
        p.*,
        c.name AS category_name
     FROM products p
     LEFT JOIN categories c
        ON c.id = p.category_id
     WHERE p.active = 1
     ORDER BY p.created_at DESC
     LIMIT 12"
)->fetchAll();

?>
<!DOCTYPE html>

<html lang="el">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
    >

    <title>
        Παπουτσομαγεία | Κουτουλάκη - Μεταξά Ο.Ε.
    </title>

    <meta
        name="description"
        content="Παπουτσομαγεία – Κουτουλάκη - Μεταξά Ο.Ε. στη Νεάπολη Λασιθίου."
    >

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

    <style>

        /* =====================================================
           MAIN CATEGORY UI
        ===================================================== */

        .main-categories {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-top: 40px;
        }


        .main-category {
            position: relative;
            display: block;

            height: 360px;

            overflow: hidden;

            background: #f3f3f3;

            text-decoration: none;

            border-radius: 4px;
        }


        .main-category img {
            width: 100%;
            height: 100%;

            object-fit: cover;

            transition:
                transform 0.4s ease;
        }


        .main-category:hover img {
            transform: scale(1.04);
        }


        .main-category-overlay {
            position: absolute;

            left: 0;
            right: 0;
            bottom: 0;

            padding: 35px 30px 30px;

            background:
                linear-gradient(
                    transparent,
                    rgba(0, 0, 0, 0.75)
                );

            color: #fff;
        }


        .main-category-title {
            font-size: 28px;
            font-weight: 700;

            letter-spacing: .04em;

            margin: 0;
        }


        .main-category-subtitle {
            margin-top: 7px;

            font-size: 13px;

            opacity: .9;
        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 700px) {

            .main-categories {
                grid-template-columns: 1fr;
                gap: 16px;
            }


            .main-category {
                height: 280px;
            }


            .main-category-title {
                font-size: 24px;
            }

        }

    </style>

</head>


<body>


<!-- =========================================================
     TOP
========================================================= -->

<div class="top">

    Νεάπολη Λασιθίου ·
    Παπούτσια & Δερμάτινα είδη

</div>


<!-- =========================================================
     NAVIGATION
========================================================= -->

<nav>

    <a
        class="logo"
        href="index.php"
    >

        <img
            src="assets/images/logo.jpg"
            alt="Παπουτσομαγεία"
        >

    </a>


    <div class="navlinks">

        <a href="#categories">
            ΚΑΤΗΓΟΡΙΕΣ
        </a>

        <a href="#new">
            ΝΕΕΣ ΑΦΙΞΕΙΣ
        </a>

        <a href="#about">
            ΤΟ ΚΑΤΑΣΤΗΜΑ
        </a>

        <a href="#contact">
            ΕΠΙΚΟΙΝΩΝΙΑ
        </a>

    </div>


    <div class="navright">

        <a
            class="circle"
            href="tel:2841031900"
        >
            ☎
        </a>


        <a
            class="circle"
            href="https://www.facebook.com/p/%CE%A0%CE%B1%CF%80%CE%BF%CF%85%CF%84%CF%83%CE%BF%CE%BC%CE%B1%CE%B3%CE%B5%CE%AF%CE%B1-%CE%9A%CE%BF%CF%85%CF%84%CE%BF%CF%85%CE%BB%CE%AC%CE%BA%CE%B7-%CE%9C%CE%B5%CF%84%CE%B1%CE%BE%CE%AC-100040569470961/"
            target="_blank"
        >
            f
        </a>


        <?php if (current_user()): ?>

            <a
                class="btn dark"
                href="account.php"
            >
                Ο λογαριασμός μου
            </a>


            <a
                class="btn"
                href="logout.php"
            >
                Έξοδος
            </a>


        <?php else: ?>


            <a
                class="btn dark"
                href="login.php"
            >
                Σύνδεση
            </a>


        <?php endif; ?>

    </div>

</nav>


<!-- =========================================================
     HERO
========================================================= -->

<header class="hero">

    <div class="hero-content">

        <div class="eyebrow">
            Υπόδηση · Νεάπολη Λασιθίου
        </div>


        <h1>
            Βρες αυτό που σου ταιριάζει.
        </h1>


        <p>
            Παπούτσια, ρούχα, τσάντες και αξεσουάρ
            για κάθε περίσταση.
        </p>


        <a
            class="btn"
            href="#categories"
        >
            Εξερεύνησε τις συλλογές
        </a>


        <a
            class="btn outline"
            href="#contact"
        >
            Επικοινωνία
        </a>

    </div>

</header>


<!-- =========================================================
     MAIN CATEGORIES
========================================================= -->

<section id="categories">

    <div class="sectionhead">

        <div>

            <div class="eyebrow">
                Οι συλλογές μας
            </div>


            <h2>
                Βρες τη δική σου κατηγορία.
            </h2>

        </div>


        <p>
            Επιλεγμένα προϊόντα για γυναίκες και άνδρες,
            από παπούτσια και ρούχα μέχρι τσάντες και αξεσουάρ.
        </p>

    </div>


    <div class="main-categories">


        <!-- =================================================
             ΠΑΠΟΥΤΣΙΑ
        ================================================== -->

        <a
            class="main-category"
            href="category.php?type=shoes"
        >

            <img
                src="assets/images/categories/shoes.jpg"
                onerror="this.src='assets/placeholder.jpg'"
                alt="Παπούτσια"
            >


            <div class="main-category-overlay">

                <h3 class="main-category-title">
                    ΠΑΠΟΥΤΣΙΑ
                </h3>


                <div class="main-category-subtitle">
                    Ανδρικά · Γυναικεία
                </div>

            </div>

        </a>


        <!-- =================================================
             ΡΟΥΧΑ
        ================================================== -->

        <a
            class="main-category"
            href="category.php?type=clothes"
        >

            <img
                src="assets/images/categories/clothes.jpg"
                onerror="this.src='assets/placeholder.jpg'"
                alt="Ρούχα"
            >


            <div class="main-category-overlay">

                <h3 class="main-category-title">
                    ΡΟΥΧΑ
                </h3>


                <div class="main-category-subtitle">
                    Γυναικεία
                </div>

            </div>

        </a>


        <!-- =================================================
             ΤΣΑΝΤΕΣ
        ================================================== -->

        <a
            class="main-category"
            href="category.php?type=bags"
        >

            <img
                src="assets/images/categories/bags.jpg"
                onerror="this.src='assets/placeholder.jpg'"
                alt="Τσάντες"
            >


            <div class="main-category-overlay">

                <h3 class="main-category-title">
                    ΤΣΑΝΤΕΣ
                </h3>


                <div class="main-category-subtitle">
                    Χειρός · Ώμου · Πορτοφόλια
                </div>

            </div>

        </a>


        <!-- =================================================
             ΑΞΕΣΟΥΑΡ
        ================================================== -->

        <a
            class="main-category"
            href="category.php?type=accessories"
        >

            <img
                src="assets/images/categories/accessories.jpg"
                onerror="this.src='assets/placeholder.jpg'"
                alt="Αξεσουάρ"
            >


            <div class="main-category-overlay">

                <h3 class="main-category-title">
                    ΑΞΕΣΟΥΑΡ
                </h3>


                <div class="main-category-subtitle">
                    Σκουλαρίκια · Δαχτυλίδια · Βραχιόλια
                </div>

            </div>

        </a>


    </div>

</section>


<!-- =========================================================
     STORE
========================================================= -->

<section
    class="feature"
    id="about"
>

    <img
        src="assets/store.jpg"
        onerror="this.src='https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=1200&q=85'"
        alt="Παπουτσομαγεία"
    >


    <div>

        <div class="eyebrow">
            Παπουτσομαγεία
        </div>


        <h2>
            Το σωστό προϊόν αλλάζει όλο το look.
        </h2>


        <p>
            Στο κατάστημά μας στη Νεάπολη Λασιθίου
            θα βρεις επιλογές για την καθημερινότητα,
            τη δουλειά, τη βόλτα και τις ξεχωριστές στιγμές.
        </p>


        <a
            class="btn dark"
            href="tel:2841031900"
        >
            Κάλεσέ μας
        </a>

    </div>

</section>


<!-- =========================================================
     NEW PRODUCTS
========================================================= -->

<section id="new">

    <div class="sectionhead">

        <div>

            <div class="eyebrow">
                Shop edit
            </div>


            <h2>
                Νέες αφίξεις
            </h2>

        </div>


        <p>
            Τα προϊόντα διαχειρίζονται από το admin panel.
        </p>

    </div>


    <div class="products">


        <?php foreach ($products as $p): ?>


            <article class="product">


                <a
                    href="product.php?id=<?= (int) $p['id'] ?>"
                >

                    <div class="pic">


                        <?php if ($p['badge']): ?>

                            <span class="tag">
                                <?= e(
                                    $p['badge']
                                ) ?>
                            </span>

                        <?php endif; ?>


                        <img
                            src="<?= e(
                                $p['image_url']
                                ?: 'assets/placeholder.jpg'
                            ) ?>"
                            alt="<?= e(
                                $p['name']
                            ) ?>"
                        >

                    </div>


                    <div class="product-info">

                        <h3>
                            <?= e(
                                $p['name']
                            ) ?>
                        </h3>


                        <p>

                            <?= e(
                                $p['category_name']
                                ?? ''
                            ) ?>


                            <?php if (
                                $p['price'] !== null
                            ): ?>

                                ·

                                <?= number_format(
                                    (float) $p['price'],
                                    2,
                                    ',',
                                    '.'
                                ) ?>

                                €

                            <?php endif; ?>

                        </p>

                    </div>

                </a>


                <?php if (
                    (int) $p['stock'] > 0
                ): ?>


                    <?php if (
                        current_user()
                    ): ?>

                        <form
                            method="POST"
                            action="cart.php"
                            class="add-to-cart-form"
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
                        >
                            🛒 Συνδέσου για αγορά
                        </a>


                    <?php endif; ?>


                <?php else: ?>


                    <div class="out-of-stock">
                        Εξαντλήθηκε
                    </div>


                <?php endif; ?>


            </article>


        <?php endforeach; ?>


    </div>

</section>


<!-- =========================================================
     BANNER
========================================================= -->

<div class="banner">

    <div class="eyebrow">
        Έλα να μας γνωρίσεις
    </div>


    <h2>
        Το επόμενο αγαπημένο σου προϊόν σε περιμένει.
    </h2>


    <p>
        Επισκέψου το κατάστημα στη Νεάπολη Λασιθίου.
    </p>


    <a
        class="btn"
        href="#contact"
    >
        Βρες μας
    </a>

</div>


<!-- =========================================================
     CONTACT
========================================================= -->

<section id="contact">

    <div class="contact">


        <div>

            <div class="eyebrow">
                Επικοινωνία
            </div>


            <h2>
                Πέρνα να τα πούμε από κοντά.
            </h2>


            <div class="details">


                <div class="detail">

                    📍

                    <div>

                        <b>
                            Διεύθυνση
                        </b>


                        <span>
                            Μπότη Σφακιανάκη 16<br>
                            724 00 Νεάπολη Λασιθίου
                        </span>

                    </div>

                </div>


                <div class="detail">

                    ☎

                    <div>

                        <b>
                            Τηλέφωνο
                        </b>


                        <span>

                            <a
                                href="tel:2841031900"
                            >
                                28410 31900
                            </a>

                        </span>

                    </div>

                </div>


            </div>

        </div>


        <div class="map">

            <div>

                <div
                    style="font-size:42px"
                >
                    📍
                </div>


                <h3>
                    Παπουτσομαγεία
                </h3>


                <p>
                    Μπότη Σφακιανάκη 16, Νεάπολη
                </p>


                <a
                    href="https://www.google.com/maps/search/?api=1&query=Μπότη+Σφακιανάκη+16,+Νεάπολη+Λασιθίου"
                    target="_blank"
                >
                    Άνοιγμα στους Χάρτες
                </a>

            </div>

        </div>


    </div>

</section>


<!-- =========================================================
     FOOTER
========================================================= -->

<footer>

    <div class="footerlogo">

        ΠΑΠΟΥΤΣΟΜΑΓΕΙΑ

        <small>
            ΚΟΥΤΟΥΛΑΚΗ - ΜΕΤΑΞΑ Ο.Ε.
        </small>

    </div>


    <div class="footright">

        Μπότη Σφακιανάκη 16 ·
        Νεάπολη Λασιθίου ·
        28410 31900

        <br>

        © <?= date('Y') ?>
        Παπουτσομαγεία

    </div>

</footer>


</body>

</html>