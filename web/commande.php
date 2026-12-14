<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

session_start();
exigerClient();

rediriger('panier.php');
