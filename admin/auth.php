<?php

require_once __DIR__ . '/../config.php';


function require_login(): void
{
    /*
    |--------------------------------------------------------------------------
    | Check admin login
    |--------------------------------------------------------------------------
    */

    if (empty($_SESSION['admin_id'])) {

        header('Location: login.php');

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Verify admin still exists
    |--------------------------------------------------------------------------
    */

    $stmt = db()->prepare(
        'SELECT
            id,
            username
         FROM admins
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([
        (int) $_SESSION['admin_id']
    ]);

    $admin = $stmt->fetch();


    /*
    |--------------------------------------------------------------------------
    | Admin does not exist anymore
    |--------------------------------------------------------------------------
    */

    if (!$admin) {

        unset(
            $_SESSION['admin_id'],
            $_SESSION['admin_user']
        );

        header('Location: login.php');

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Keep admin information available
    |--------------------------------------------------------------------------
    */

    $_SESSION['admin_id'] =
        (int) $admin['id'];

    $_SESSION['admin_user'] =
        $admin['username'];
}