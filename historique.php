<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user'])) { 
    header('Location: index.php'); 
    exit; 
}

// Récupération des ventes avec le nom du médicament grâce à une jointure SQL
$query = "SELECT v.*, m.nom as nom_medicament 
          FROM ventes v 
          JOIN medicaments m ON v.medicament_id = m.id 
          ORDER BY v.date_vente DESC";
$ventes = $pdo->query($query)->fetchAll();

// Calcul du Chiffre d'Affaires global
$total_ca = 0;
foreach ($ventes as $v) { 
    $total_ca += $v['prix_total']; 
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique des Ventes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="nav-bar" style="display: flex; justify-content: space-between; align-items: center;">
        <div style="font-weight: 700; font-size: 16pt; letter-spacing: -0.5px;">🧬 PharmaciePro</div>
        <div>
            <a href="dashboard.php" class="btn-nav">🏠 Stock</a>
            <a href="ajouter.php" class="btn-nav">[+] Nouveau Produit</a>
            <a href="vente.php" class="btn-nav">⚡ Vente Comptoir</a>
            <a href="inventaire.php" class="btn-nav">📦 Inventaire</a>
            <a href="commandes.php" class="btn-nav">🛒 Commandes</a>
            <a href="fournisseurs.php" class="btn-nav">🤝 Tarifs Labos</a>
            <a href="historique.php" class="btn-nav active">📊 Rapports / CA</a>
            <a href="logout.php" style="margin-left: 15px; font-size: 10pt; color: #ef4444;">[Déconnexion]</a>
        </div>
    </div>

    <h2>📊 Journal des Ventes & CA</h2>

    <div class="kpi-container" style="margin-bottom: 25px;">
        <div class="kpi-card" style="width: 100%;">
            <span class="kpi-label">Chiffre d'Affaires Global Cumulé</span>
            <div class="kpi-value" style="color: #10b981;"><?php echo number_format($total_ca, 0, ',', ' '); ?> FCFA</div>
        </div>
    </div>

    <h3>Transactions Effectuées</h3>
    
    <table>
        <thead>
            <tr>
                <th>Date / Heure</th>
                <th>Médicament Vendu</th>
                <th>Quantité</th>
                <th>Total Encaissé</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($ventes)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 30px;">
                        Aucune vente enregistrée pour le moment.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($ventes as $v): ?>
                    <tr>
                        <td style="color: var(--text-muted);"><?php echo $v['date_vente']; ?></td>
                        <td><b><?php echo htmlspecialchars($v['nom_medicament']); ?></b></td>
                        <td><span style="background: #f1f5f9; padding: 3px 8px; border-radius: 4px; font-weight: 600;"><?php echo $v['quantite_vendue']; ?> u</span></td>
                        <td><b style="color: #0f172a;"><?php echo number_format($v['prix_total'], 0, ',', ' '); ?> FCFA</b></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>