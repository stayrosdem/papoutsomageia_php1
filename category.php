<?php

require_once __DIR__ . '/config.php';

$pdo = db();

$type = $_GET['type'] ?? '';

$categories = [

    'shoes' => [
        'title' => 'Παπούτσια',
        'items' => [
            [
                'name' => 'Ανδρικά',
                'type' => 'men-shoes',
                'image' => 'assets/images/categories/men-shoes.jpg'
            ],
            [
                'name' => 'Γυναικεία',
                'type' => 'women-shoes',
                'image' => 'assets/images/categories/women-shoes.jpg'
            ]
        ]
    ],

    'clothes' => [
        'title' => 'Ρούχα',
        'items' => [
            [
                'name' => 'Γυναικεία',
                'type' => 'women-clothes',
                'image' => 'assets/images/categories/women-clothes.jpg'
            ]
        ]
    ],

    'bags' => [
        'title' => 'Τσάντες',
        'items' => [
            [
                'name' => 'Χειρός',
                'type' => 'hand-bags',
                'image' => 'assets/images/categories/hand-bags.jpg'
            ],
            [
                'name' => 'Ώμου',
                'type' => 'shoulder-bags',
                'image' => 'assets/images/categories/shoulder-bags.jpg'
            ],
            [
                'name' => 'Πορτοφόλια',
                'type' => 'wallets',
                'image' => 'assets/images/categories/wallets.jpg'
            ]
        ]
    ],

    'accessories' => [
        'title' => 'Αξεσουάρ',
        'items' => [
            [
                'name' => 'Σκουλαρίκια',
                'type' => 'earrings',
                'image' => 'assets/images/categories/earrings.jpg'
            ],
            [
                'name' => 'Δαχτυλίδια',
                'type' => 'rings',
                'image' => 'assets/images/categories/rings.jpg'
            ],
            [
                'name' => 'Βραχιόλια',
                'type' => 'bracelets',
                'image' => 'assets/images/categories/bracelets.jpg'
            ]
        ]
    ]

];

if (!isset($categories[$type])) {
    http_response_code(404);
    exit('Η κατηγορία δεν βρέθηκε.');
}

$current = $categories[$type];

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
        <?= e($current['title']) ?> |
        Παπουτσομαγεία
    </title>

    <link
        rel="stylesheet"
        href="assets/style.css"
    >

    <style>

        /* =====================================================
           CATEGORY OVERLAY
        ===================================================== */

        .category-overlay {

            position: fixed;

            inset: 0;

            z-index: 9999;

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 40px;

            overflow-y: auto;

            background:
                linear-gradient(
                    135deg,
                    rgba(193, 122, 222, 0.97),
                    rgba(254, 254, 254, 0.97)
                );

            animation:
                categoryOverlayIn .25s ease;

        }


        @keyframes categoryOverlayIn {

            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }

        }


        /* =====================================================
           MENU
        ===================================================== */

        .category-menu {

            width: min(900px, 100%);

            color: #fff;

            text-align: center;

        }


        .category-menu-logo {

            margin-bottom: 30px;

        }


        .category-menu-logo img {

            width: 155px;

            max-width: 55%;

            height: auto;

            border-radius: 4px;

        }


        .category-menu-eyebrow {

            margin-bottom: 8px;

            font-size: 12px;

            letter-spacing: .18em;

            text-transform: uppercase;

            opacity: .65;

        }


        .category-menu h1 {

            margin: 0 0 35px;

            font-size: clamp(36px, 5vw, 58px);

            font-weight: 600;

            letter-spacing: .03em;

        }


        /* =====================================================
           CATEGORY OPTIONS
        ===================================================== */

        .category-options {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 22px;

        }


        .category-option {

            position: relative;

            height: 260px;

            overflow: hidden;

            display: flex;

            align-items: flex-end;

            text-decoration: none;

            color: #fff;

            border-radius: 6px;

            background: #333;

        }


        .category-option img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center ;
    transition: transform .45s ease;
}
.category-option img[src*="wallet"] {
    object-position: center 15%;
}


        .category-option::after {

            content: "";

            position: absolute;

            inset: 0;

            background:
                linear-gradient(
                    to top,
                    rgba(0,0,0,.82),
                    rgba(0,0,0,.08)
                );

            transition:
                background .25s ease;

        }


        .category-option:hover img {

            transform: scale(1.06);

        }


        .category-option:hover::after {

            background:
                linear-gradient(
                    to top,
                    rgba(85,35,110,.88),
                    rgba(0,0,0,.12)
                );

        }


        .category-option-content {

            position: relative;

            z-index: 2;

            width: 100%;

            padding: 25px;

            text-align: left;

        }


        .category-option-title {

            display: flex;

            align-items: center;

            justify-content: space-between;

            font-size: 25px;

            font-weight: 700;

            letter-spacing: .05em;

            text-transform: uppercase;

        }


        .category-option-arrow {

            font-size: 28px;

            transition:
                transform .2s ease;

        }


        .category-option:hover
        .category-option-arrow {

            transform: translateX(7px);

        }


        /* =====================================================
           BACK
        ===================================================== */

        .category-back {

            position: fixed;

            top: 28px;

            left: 32px;

            z-index: 10;

            color: #fff;

            text-decoration: none;

            font-size: 13px;

            font-weight: 500;

            letter-spacing: .08em;

            opacity: .8;

            transition:
                color .2s ease,
                opacity .2s ease;

        }


        .category-back:hover {

            color: #c88cff;

            opacity: 1;

        }


        /* =====================================================
           CLOSE
        ===================================================== */

        .category-close {

            position: fixed;

            top: 24px;

            right: 28px;

            z-index: 10;

            width: 45px;

            height: 45px;

            display: flex;

            align-items: center;

            justify-content: center;

            color: #fff;

            text-decoration: none;

            border:
                1px solid rgba(255,255,255,.35);

            border-radius: 50%;

            font-size: 25px;

            transition:
                background .2s ease,
                border-color .2s ease,
                transform .2s ease;

        }


        .category-close:hover {

            background:
                rgba(255,255,255,.12);

            border-color: #c88cff;

            transform: rotate(90deg);

        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 700px) {

            .category-overlay {

                padding:
                    80px 18px 30px;

            }
            

            .category-menu-logo {

                margin-bottom: 22px;

            }


            .category-menu-logo img {

                width: 125px;

            }


            .category-menu h1 {

                margin-bottom: 25px;

            }


            .category-options {

                grid-template-columns: 1fr;

                gap: 14px;

            }


            .category-option {

                height: 220px;

            }


            .category-option-title {

                font-size: 21px;

            }


            .category-back {

                top: 20px;

                left: 18px;

            }


            .category-close {

                top: 16px;

                right: 18px;

            }

        }

    </style>

</head>


<body>


<div class="category-overlay">


    <!-- BACK -->

    <a
        class="category-back"
        href="index.php#categories"
    >
        ← ΚΑΤΗΓΟΡΙΕΣ
    </a>


    <!-- CLOSE -->

    <a
        class="category-close"
        href="index.php#categories"
        aria-label="Κλείσιμο"
    >
        ×
    </a>


    <div class="category-menu">


        <!-- LOGO -->

        <div class="category-menu-logo">

            <img
                src="assets/images/logo.jpg"
                alt="Παπουτσομαγεία"
            >

        </div>


        <div class="category-menu-eyebrow">
            Επιλογή
        </div>


        <h1>
            <?= e($current['title']) ?>
        </h1>


        <!-- OPTIONS -->

        <div class="category-options">


            <?php foreach (
                $current['items']
                as $item
            ): ?>


                <a
                    class="category-option"
                    href="category.php?type=<?= e(
                        $item['type']
                    ) ?>"
                >


                    <img
                        src="<?= e(
                            $item['image']
                        ) ?>"
                        onerror="this.src='assets/placeholder.jpg'"
                        alt="<?= e(
                            $item['name']
                        ) ?>"
                    >


                    <div
                        class="category-option-content"
                    >

                        <div
                            class="category-option-title"
                        >

                            <span>
                                <?= e(
                                    $item['name']
                                ) ?>
                            </span>


                            <span
                                class="category-option-arrow"
                            >
                                →
                            </span>

                        </div>

                    </div>


                </a>


            <?php endforeach; ?>


        </div>


    </div>


</div>


</body>

</html>