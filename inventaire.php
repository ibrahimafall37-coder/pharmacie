<?php
session_start();
require_once 'db.php';

// Sécurité : Accès restreint aux utilisateurs connectés
if (!isset($_SESSION['user'])) { 
    header('Location: index.php'); 
    exit; 
}

$notif = "";

// Traitement de la validation d'un re-comptage d'inventaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $med_id = intval($_POST['medicament_id']);
    $quantite_reelle = intval($_POST['quantite_reelle']);

    // Récupérer le stock actuel (théorique) avant modification
    $stmt = $pdo->prepare("SELECT quantite, nom FROM medicaments WHERE id = ?");
    $stmt->execute([$med_id]);
    $med = $stmt->fetch();

    if ($med) {
        $quantite_theorique = $med['quantite'];
        $ecart = $quantite_reelle - $quantite_theorique;

        try {
            // Début de la transaction pour lier l'inventaire, la correction du stock et le mouvement
            $pdo->beginTransaction();

            // 1. Enregistrer la session d'inventaire dans l'historique
            $ins = $pdo->prepare("INSERT INTO inventaires (medicament_id, quantite_theorique, quantite_reelle, ecart) VALUES (?, ?, ?, ?)");
            $ins->execute([$med_id, $quantite_theorique, $quantite_reelle, $ecart]);

            // 2. Mettre à jour la fiche du médicament avec la vraie quantité physique
            $up = $pdo->prepare("UPDATE medicaments SET quantite = ? WHERE id = ?");
            $up->execute([$quantite_reelle, $med_id]);

            // 3. Si un écart existe, on l'enregistre dans le journal général des mouvements
            if ($ecart !== 0) {
                // Déterminer s'il s'agit d'une entrée (surplus) ou sortie (perte)
                $type_mouv = $ecart > 0 ? 'ENTREE' : 'SORTIE';
                $motif = "RÉGULARISATION APRES INVENTAIRE (Écart de " . $ecart . ")";
                
                $mouv = $pdo->prepare("INSERT INTO mouvements_stock (medicament_id, type_mouvement, quantite, motif) VALUES (?, ?, ?, ?)");
                $mouv->execute([$med_id, $type_mouv, abs($ecart), $motif]);
            }

            $pdo->commit();
            
            if ($ecart === 0) {
                $notif = "[✓] INVENTAIRE TERMINÉ : Aucun écart détecté pour le " . htmlspecialchars($med['nom']) . ". Le stock est parfaitement juste !";
            } else {
                $notif = "[✓] INVENTAIRE VALIDÉ : Le stock du médicament " . htmlspecialchars($med['nom']) . " a été corrigé. Écart enregistré : " . ($ecart > 0 ? "+".$ecart : $ecart) . " boîte(s).";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $notif = "[!] ERREUR TECHNIQUE LORS DE L'AJUSTEMENT : " . $e->getMessage();
        }
    }
}

// Récupérer la liste de tous les médicaments pour le menu déroulant
$medicaments = $pdo->query("SELECT id, nom, quantite FROM medicaments ORDER BY nom ASC")->fetchAll();

// Récupérer l'historique de tous les inventaires passés
$query_hist = "SELECT i.*, m.nom as nom_medicament 
               FROM inventaires i 
               JOIN medicaments m ON i.medicament_id = m.id 
               ORDER BY i.date_inventaire DESC";
$historique_inv = $pdo->query($query_hist)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>INVENTAIRE DE STOCK</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h2>📦 SYSTÈME D'INVENTAIRE & LOGISTIQUE</h2>
    <p><a href="dashboard.php"><- RETOUR AU TABLEAU DE BORD</a></p>

    <?php if(!empty($notif)): ?> 
        <div class="notif"><?php echo $notif; ?></div> 
    <?php endif; ?>

    <div style="border: 3px solid #000000; padding: 20px; max-width: 600px; margin-bottom: 40px;">
        <h3>[+] ENREGISTRER UN NOUVEAU COMPTAGE</h3>
        <p style="font-size: 0.9em; font-style: italic;">Sélectionne un produit après l'avoir recompté manuellement dans tes rayons.</p>
        
        <form action="inventaire.php" method="POST">
            <label><b>1. SÉLECTIONNER LE MÉDICAMENT CONCERNÉ :</b></label><br>
            <select name="medicament_id" style="width: 100%;" required>
                <option value="">-- Choisir un produit à auditer --</option>
                <?php foreach($medicaments as $m): ?>
                    <option value="<?php echo $m['id']; ?>">
                        <?php echo htmlspecialchars($m['nom']); ?> (Stock Logique actuel : <?php echo $m['quantite']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <br><br>

            <label><b>2. QUANTITÉ COMPTÉE PHYSIQUEMENT SUR L'ÉTAGÈRE :</b></label><br>
            <input type="number" name="quantite_reelle" min="0" required style="width: 100%;" placeholder="Ex: 12">
            
            <br><br>
            <button type="submit" style="width: 100%; padding: 12px;">VALIDER ET AJUSTER LE STOCK LOGICIEL</button>
        </form>
    </div>

    <h3>HISTORIQUE DES AUDITS & ÉCARTS CONSTATÉS</h3>
    <table>
        <thead>
            <tr>
                <th>DATE DE L'AUDIT</th>
                <th>MÉDICAMENT ÉVALUÉ</th>
                <th>STOCK INFORMATIQUE BEFORE</th>
                <th>STOCK PHYSIQUE CONSTATÉ</th>
                <th>ÉCART DE SÉCURITÉ</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($historique_inv)): ?> 
                <tr><td colspan="5">Aucun inventaire n'a été effectué pour le moment.</td></tr> 
            <?php else: ?>
                <?php foreach($historique_inv as $h): ?>
                    <tr style="<?php echo $h['ecart'] != 0 ? 'border: 2px dashed #000000; font-weight: bold;' : ''; ?>">
                        <td><?php echo $h['date_inventaire']; ?></td>
                        <td><b><?php echo htmlspecialchars($h['nom_medicament']); ?></b></td>
                        <td><?php echo $h['quantite_theorique']; ?> boîtes</td>
                        <td><?php echo $h['quantite_reelle']; ?> boîtes</td>
                        <td>
                            <?php 
                            if ($h['ecart'] > 0) {
                                echo "+" . $h['ecart'] . " (Surplus)";
                            } elseif ($h['ecart'] < 0) {
                                echo $h['ecart'] . " (Perte/Manquant)";
                            } else {
                                echo "0 (Parfait)";
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>