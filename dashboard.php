<?php
session_start();
require_once 'db.php';

// Sécurité
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

// 1. Récupération des médicaments
$stmt = $pdo->query("SELECT * FROM medicaments ORDER BY nom ASC");
$medicaments = $stmt->fetchAll();

// 2. CALCULS POUR LES BLOCS DE KPI (En FCFA)
$total_articles = count($medicaments);
$valeur_totale_stock = 0;
$alertes_rupture = 0;
$produits_expires = 0;
$date_actuelle = date('Y-m-d');

foreach ($medicaments as $med) {
    $valeur_totale_stock += ($med['quantite'] * $med['prix_unitaire']);
    
    // Alerte stock faible
    if ($med['quantite'] <= $med['seuil_alerte']) {
        $alertes_rupture++;
    }
    
    // Suivi des produits expirés
    if ($med['date_peremption'] < $date_actuelle) {
        $produits_expires++;
    }
}

// 3. HISTORIQUE DES OPÉRATIONS (Flux récents)
$query_flux = "SELECT m_s.*, med.nom as nom_produit 
               FROM mouvements_stock m_s 
               JOIN medicaments med ON m_s.medicament_id = med.id 
               ORDER BY m_s.date_mouvement DESC LIMIT 10";
$flux_recents = $pdo->query($query_flux)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>PharmaciePro - Gestion de Stock</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="nav-bar" style="display: flex; justify-content: space-between; align-items: center;">
        <div style="font-weight: 700; font-size: 16pt; letter-spacing: -0.5px;">🧬 PharmaciePro</div>
        <div>
            <a href="dashboard.php" class="btn-nav active">🏠 Stock</a>
            <a href="ajouter.php" class="btn-nav">[+] Nouveau Produit</a>
            <a href="vente.php" class="btn-nav">⚡ Vente Comptoir</a>
            <a href="inventaire.php" class="btn-nav">📦 Inventaire</a>
            <a href="commandes.php" class="btn-nav">🛒 Commandes</a>
            <a href="fournisseurs.php" class="btn-nav">🤝 Tarifs Labos</a>
            <a href="historique.php" class="btn-nav">📊 Rapports / CA</a>
            <a href="logout.php" style="margin-left: 15px; font-size: 10pt; color: #ef4444;">[Déconnexion]</a>
        </div>
    </div>

    <div class="kpi-container">
        <div class="kpi-card">
            <span class="kpi-label">Articles Référencés</span>
            <div class="kpi-value"><?php echo $total_articles; ?></div>
        </div>
        
        <div class="kpi-card">
            <span class="kpi-label">Valeur du Stock</span>
            <div class="kpi-value"><?php echo number_format($valeur_totale_stock, 0, ',', ' '); ?> FCFA</div>
        </div>
        
        <div class="kpi-card <?php echo ($alertes_rupture > 0 || $produits_expires > 0) ? 'alert' : ''; ?>">
            <span class="kpi-label">Alertes (Faible: <?php echo $alertes_rupture; ?> | Périmé: <?php echo $produits_expires; ?>)</span>
            <div class="kpi-value">
                <?php echo ($alertes_rupture + $produits_expires); ?> ⚠️
            </div>
        </div>
    </div>

    <div style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print();" class="btn-action" style="background-color: #64748b; padding: 8px 16px; font-size: 10pt;">🖨️ Imprimer le Rapport Rapide (PDF)</button>
    </div>

    <h2>État du Stock & Catégories</h2>

    <table>
        <thead>
            <tr>
                <th>N° Lot</th>
                <th>Désignation</th>
                <th>Catégorie de produit</th>
                <th>Emplacement</th>
                <th>Prix d'Achat Unitaire</th>
                <th>Stock Actuel</th>
                <th>Date Péremption</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($medicaments as $med): ?>
                <?php 
                $est_faible = ($med['quantite'] <= $med['seuil_alerte']); 
                $est_perime = ($med['date_peremption'] < $date_actuelle);
                ?>
                <tr>
                    <td style="color: var(--text-muted); font-size: 10pt;">#<?php echo htmlspecialchars($med['num_lot']); ?></td>
                    <td><b><?php echo htmlspecialchars($med['nom']); ?></b></td>
                    <td><span style="background: #f1f5f9; padding: 3px 8px; border-radius: 4px; font-size: 9pt; font-weight:600;"><?php echo htmlspecialchars($med['categorie'] ?: 'Générique'); ?></span></td>
                    <td><?php echo htmlspecialchars($med['emplacement'] ?: '-'); ?></td>
                    <td><b><?php echo number_format($med['prix_unitaire'], 0, ',', ' '); ?> FCFA</b></td>
                    <td>
                        <span class="badge-stock <?php echo $est_faible ? 'danger' : 'ok'; ?>">
                            <?php echo $med['quantite']; ?>
                        </span>
                    </td>
                    <td style="color: var(--text-muted);"><?php echo $med['date_peremption']; ?></td>
                    <td>
                        <?php if($est_perime): ?>
                            <span style="color: #ef4444; font-weight: 700;">❌ EXPIRÉ</span>
                        <?php elseif($est_faible): ?>
                            <span style="color: #f59e0b; font-weight: 700;">⚠️ STOCK FAIBLE</span>
                        <?php else: ?>
                            <span style="color: #10b981; font-weight: 700;">✓ Correct</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>🔄 Historique Général des Opérations (Entrées / Sorties)</h2>
    <table>
        <thead>
            <tr>
                <th>Date / Heure</th>
                <th>Produit concerné</th>
                <th>Nature de l'opération</th>
                <th>Quantité</th>
                <th>Motif / Justification</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($flux_recents as $flux): ?>
                <tr>
                    <td style="color: var(--text-muted);"><?php echo $flux['date_mouvement']; ?></td>
                    <td><b><?php echo htmlspecialchars($flux['nom_produit']); ?></b></td>
                    <td>
                        <?php if ($flux['type_mouvement'] === 'ENTREE'): ?>
                            <span style="background-color: #e6f4ea; color: #137333; padding: 4px 10px; border-radius: 4px; font-size: 9pt; font-weight: 700;">⬇ ENTRÉE DE STOCK</span>
                        <?php else: ?>
                            <span style="background-color: #fce8e6; color: #c5221f; padding: 4px 10px; border-radius: 4px; font-size: 9pt; font-weight: 700;">⬆ SORTIE DE STOCK</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight: 700; color: <?php echo $flux['type_mouvement'] === 'ENTREE' ? '#137333' : '#c5221f'; ?>;">
                        <?php echo $flux['type_mouvement'] === 'ENTREE' ? '+' : '-'; ?> <?php echo $flux['quantite']; ?>
                    </td>
                    <td style="color: var(--text-muted); font-size: 10pt;"><?php echo htmlspecialchars($flux['motif']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>