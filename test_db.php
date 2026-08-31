<?php

require_once 'config.php';

try {

    $pdo = db();

    echo '<h1>Η σύνδεση πέτυχε!</h1>';

    echo '<p>Η βάση <strong>' .
         e(DB_NAME) .
         '</strong> λειτουργεί κανονικά.</p>';

} catch (PDOException $e) {

    echo '<h1>Αποτυχία σύνδεσης</h1>';

    echo '<p>' .
         e($e->getMessage()) .
         '</p>';
}