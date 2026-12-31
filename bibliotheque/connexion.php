
<?php
$conn = new mysqli("localhost", "root", "", "bibliotheque");
// Vérification de la connexion
if ($conn->connect_error) {
    die("Échec de la connexion : " . $conn->connect_error);
}

?>
