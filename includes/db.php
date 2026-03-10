<?php
// Fichier : includes/db.php

define('DB_SERVER', 'localhost'); // Adresse du serveur MySQL
define('DB_USERNAME', 'root');      // Nom d'utilisateur de la base de données
define('DB_PASSWORD', '');          // Mot de passe de la base de données
define('DB_NAME', 'gestion_scolaire'); // Nom de la base de données

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("ERREUR : La connexion à la base de données a échoué. " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>
