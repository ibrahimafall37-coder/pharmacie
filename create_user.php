<?php
require_once 'db.php';

// On génère un mot de passe propre et haché proprement par PHP
$username = 'admin';
$password_clair = 'admin123';
$password_hache = password_hash($password_clair, PASSWORD_BCRYPT);

try {
    // On supprime l'ancien admin qui pose problème
    $pdo->exec("DELETE FROM utilisateurs WHERE username = 'admin'");
    
    // On insère le nouveau avec le bon mot de passe haché
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (username, password) VALUES (?, ?)");
    $stmt->execute([$username, $password_hache]);
    
    echo "L'utilisateur 'admin' a été recréé avec succès !<br>";
    echo "Identifiant : <b>admin</b><br>";
    echo "Mot de passe : <b>admin123</b><br><br>";
    echo "<a href='index.php'>Retourner à la page de connexion</a>";
} catch (Exception $e) {
    echo "Erreur lors de la création : " . $e->getMessage();
}
?>