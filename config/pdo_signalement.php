<?php
// Connexion PDO utilisée par les pages de signalement.
// Si une connexion $pdo existe déjà (ajoutée par un collègue dans include.php par exemple), on la réutilise.
if (!isset($pdo)) {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->exec("set names utf8");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}
