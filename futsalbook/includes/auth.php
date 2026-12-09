
<?php

require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {

    header('Location: /futsalbook/auth/login.php');

    exit;

}
