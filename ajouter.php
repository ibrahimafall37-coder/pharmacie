<?php
session_start();
require_once 'db.php';

// Sécurité : Seuls les utilisateurs connectés ont accès
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$notification = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $num_lot = trim($_POST['num_lot']);
    $categorie = trim($_POST['categorie']);
    $quantite = intval($_POST['quantite']);
    $seuil_alerte = intval($_POST['seuil_alerte']);
    $prix_unitaire = floatval($_POST['prix_unitaire']);
    $emplacement = trim($_POST['emplacement']);
    $date_peremption = $_POST['date_peremption'];

    // Validation rapide des champs obligatoires
    if (!empty($nom) && !empty($num_lot) && !empty($date_peremption)) {
        try {
            // Début de la transaction pour sécuriser l'écriture simultanée du produit et de son mouvement
            $pdo->beginTransaction();

            // 1. Insertion du médicament en base de données
            $stmt = $pdo->prepare("INSERT INTO medicaments (nom, num_lot, categorie, quantite, seuil_alerte, prix_unitaire, emplacement, date_peremption) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $num_lot, $categorie, $quantite, $seuil_alerte, $prix_unitaire, $emplacement, $date_peremption]);
            
            // Récupération de l'ID généré automatiquement pour ce médicament
            $dernier_id = $pdo->lastInsertId();

            // 2. Si le stock de départ est supérieur à 0, on trace un mouvement d'ENTREE
            if ($quantite > 0) {
                $mouv = $pdo->prepare("INSERT INTO mouvements_stock (medicament_id, type_mouvement, quantite, motif) VALUES (?, 'ENTREE', ?, 'STOCK INITIAL / ARRIVAGE')");
                $mouv->execute([$dernier_id, $quantite]);
            }

            // Validation définitive de la transaction
            $pdo->commit();

            // Redirection immédiate vers le tableau de bord pour observer le produit inséré
            header('Location: dashboard.php');
            exit;
        } catch (Exception $e) {
            // Annulation complète en cas d'échec d'une opération
            $pdo->rollBack();
            $notification = "ERREUR LORS DE L'AJOUT : " . $e->getMessage();
        }
    } else {
        $notification = "VEUILLEZ REMPLIR LES CHAMPS OBLIGATOIRES (*).";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un Médicament</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="nav-bar" style="display: flex; justify-content: space-between; align-items: center;">
        <div style="font-weight: 700; font-size: 16pt; letter-spacing: -0.5px;">🧬 PharmaciePro</div>
        <div>
            <a href="dashboard.php" class="btn-nav">🏠 Stock</a>
            <a href="ajouter.php" class="btn-nav active">[+] Nouveau Produit</a>
            <a href="vente.php" class="btn-nav">⚡ Vente Comptoir</a>
            <a href="inventaire.php" class="btn-nav">📦 Inventaire</a>
            <a href="commandes.php" class="btn-nav">🛒 Commandes</a>
            <a href="fournisseurs.php" class="btn-nav">🤝 Tarifs Labos</a>
            <a href="historique.php" class="btn-nav">📊 Rapports / CA</a>
            <a href="logout.php" style="margin-left: 15px; font-size: 10pt; color: #ef4444;">[Déconnexion]</a>
        </div>
    </div>

    <h2>[+] Enregistrer un Nouveau Médicament</h2>

    <?php if (!empty($notification)): ?>
        <div class="notif">[!] <?php echo $notification; ?></div>
    <?php endif; ?>

    <form action="ajouter.php" method="POST" style="max-width: 700px; margin-top: 20px;">
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <label>Nom du Médicament * :</label>
                <input type="text" name="nom" required placeholder="Ex: Paracétamol">
            </div>
            <div>
                <label>N° de Lot * :</label>
                <input type="text" name="num_lot" required placeholder="Ex: LOT-2026-X">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <label>Catégorie :</label>
                <input type="text" name="categorie" placeholder="Ex: Analgésique, Antibiotique">
            </div>
            <div>
                <label>Emplacement :</label>
                <input type="text" name="emplacement" placeholder="Ex: Rayon B, Étagère 2">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <label>Quantité Initiale :</label>
                <input type="number" name="quantite" value="0" min="0">
            </div>
            <div>
                <label>Seuil d'Alerte :</label>
                <input type="number" name="seuil_alerte" value="5" min="0">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <label>Prix Unitaire (FCFA) :</label>
                <input type="number" name="prix_unitaire" value="0" min="0">
            </div>
            <div>
                <label>Date de Péremption * :</label>
                <input type="date" name="date_peremption" required>
            </div>
        </div>

        <br>
        <button type="submit" style="width: 100%;">Valider et Enregistrer</button>
    </form>

</body>
</html>