<?php
session_start();
require_once 'db.php';

// Sécurité
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$notification = "";

// 1. Charger les données du médicament sélectionné
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM medicaments WHERE id = ?");
    $stmt->execute([$id]);
    $med = $stmt->fetch();

    if (!$med) {
        header('Location: dashboard.php');
        exit;
    }
} else {
    header('Location: dashboard.php');
    exit;
}

// 2. Traiter la mise à jour (Formulaire soumis)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update'])) {
    $nom = trim($_POST['nom']);
    $num_lot = trim($_POST['num_lot']);
    $categorie = trim($_POST['categorie']);
    $quantite = intval($_POST['quantite']);
    $seuil_alerte = intval($_POST['seuil_alerte']);
    $prix_unitaire = floatval($_POST['prix_unitaire']);
    $emplacement = trim($_POST['emplacement']);
    $date_peremption = $_POST['date_peremption'];

    if (!empty($nom) && !empty($num_lot)) {
        $stmt = $pdo->prepare("UPDATE medicaments SET nom=?, num_lot=?, categorie=?, quantite=?, seuil_alerte=?, prix_unitaire=?, emplacement=?, date_peremption=? WHERE id=?");
        $stmt->execute([$nom, $num_lot, $categorie, $quantite, $seuil_alerte, $prix_unitaire, $emplacement, $date_peremption, $id]);
        
        header('Location: dashboard.php');
        exit;
    } else {
        $notification = "LES CHAMPS NOM ET LOT SONT OBLIGATOIRES.";
    }
}

// 3. Traiter la suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_delete'])) {
    $stmt = $pdo->prepare("DELETE FROM medicaments WHERE id = ?");
    $stmt->execute([$id]);
    
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>MODIFIER / SUPPRIMER</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h2>[*] MODIFIER LA FICHE PRODUIT</h2>
    <p><a href="dashboard.php"><- RETOUR AU TABLEAU DE BORD</a></p>

    <?php if (!empty($notification)): ?>
        <div class="notif">[!] <?php echo $notification; ?></div>
    <?php endif; ?>

    <form action="modifier.php?id=<?php echo $id; ?>" method="POST" style="max-width: 600px; border: 3px solid #000000; padding: 20px;">
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div>
                <label><b>NOM DU MÉDICAMENT :</b></label><br>
                <input type="text" name="nom" value="<?php echo htmlspecialchars($med['nom']); ?>" required style="width: 100%;">
            </div>
            <div>
                <label><b>N° DE LOT :</b></label><br>
                <input type="text" name="num_lot" value="<?php echo htmlspecialchars($med['num_lot']); ?>" required style="width: 100%;">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div>
                <label>CATÉGORIE :</label><br>
                <input type="text" name="categorie" value="<?php echo htmlspecialchars($med['categorie']); ?>" style="width: 100%;">
            </div>
            <div>
                <label>EMPLACEMENT :</label><br>
                <input type="text" name="emplacement" value="<?php echo htmlspecialchars($med['emplacement']); ?>" style="width: 100%;">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div>
                <label>QUANTITÉ EN STOCK :</label><br>
                <input type="number" name="quantite" value="<?php echo $med['quantite']; ?>" min="0" style="width: 100%;">
            </div>
            <div>
                <label>SEUIL D'ALERTE :</label><br>
                <input type="number" name="seuil_alerte" value="<?php echo $med['seuil_alerte']; ?>" min="0" style="width: 100%;">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div>
                <label>PRIX UNITAIRE (€) :</label><br>
                <input type="number" step="0.01" name="prix_unitaire" value="<?php echo $med['prix_unitaire']; ?>" min="0" style="width: 100%;">
            </div>
            <div>
                <label><b>DATE DE PÉREMPTION :</b></label><br>
                <input type="date" name="date_peremption" value="<?php echo $med['date_peremption']; ?>" required style="width: 100%;">
            </div>
        </div>

        <br>
        <button type="submit" name="action_update" style="width: 100%; padding: 12px; background-color: #000000; color: #ffffff;">ENREGISTRER LES MODIFICATIONS</button>
        
        <br><br>
        <button type="submit" name="action_delete" onclick="return confirm('ATTENTION : Voulez-vous vraiment supprimer définitivement ce médicament ?');" style="width: 100%; padding: 10px; background-color: #ffffff; color: #000000; border: 2px dashed #000000;">[!] SUPPRIMER CE MÉDICAMENT</button>
    </form>

</body>
</html>