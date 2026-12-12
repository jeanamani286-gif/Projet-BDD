<?php
declare(strict_types=1);

session_start();

// On vide la session puis on la supprime
$_SESSION = [];
session_destroy();

header('Location: connexion.php');
exit;
