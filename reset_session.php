<?php

session_start();

$_SESSION = [];

session_destroy();

echo '<h1>Το session καθαρίστηκε!</h1>';
echo '<p>Τώρα μπορείς να πας στο register.php</p>';