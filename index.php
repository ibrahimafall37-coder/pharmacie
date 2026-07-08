<?php
session_start();
require_once 'db.php';

// Si l'utilisateur est déjà connecté, on le redirige vers le tableau de bord
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user['username'];
            header('Location: dashboard.php');
            exit;
        } else {
            $erreur = "IDENTIFIANTS INCORRECTS.";
        }
    } else {
        $erreur = "VEUILLEZ REMPLIR TOUS LES CHAMPS.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>CONNEXION - GESTION PHARMACIE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div style="max-width: 400px; margin: 100px auto; border: 4px solid #000000; padding: 30px;">
        <h2>ACCÈS SYSTÈME</h2>
        
        <?php if (!empty($erreur)): ?>
            <div class="notif">[!] <?php echo $erreur; ?></div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">UTILISATEUR :</label>
                <input type="text" name="username" required style="width: 100%;">
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">MOT DE PASSE :</label>
                <input type="password" name="password" required style="width: 100%;">
            </div>
            
            <button type="submit" style="width: 100%;">SE CONNECTER</button>
        </form>
    </div>
</body>
</html>