<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Définition du fuseau horaire Afrique de l'Ouest (GMT+1)
date_default_timezone_set('Africa/Porto-Novo');

$host = 'localhost';
$dbname = 'systeme_gestion_scolaire';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => true
    ]);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>