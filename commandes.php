<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user'])) { header('Location: index.php'); exit; }

$notif = "";

// Réceptionner une commande (Met à jour le stock et crée une ENTREE)
if (isset($_GET['action']) && $_GET['action'] === 'recevoir') {
    $cmd_id = intval($_GET['id']);
    
    $stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = ? AND statut = 'EN_ATTENTE'");
    $stmt->execute([$cmd_id]);
    $cmd = $stmt->fetch();
    
    if ($cmd) {
        $pdo->beginTransaction();
        
        // 1. Passer le statut de la commande à RECU
        $upCmd = $pdo->prepare("UPDATE commandes SET statut = 'RECU' WHERE id = ?");
        $upCmd->execute([$cmd_id]);
        
        // 2. Augmenter le stock du produit
        $upStock = $pdo->prepare("UPDATE medicaments SET quantite = quantite + ? WHERE id = ?");
        $upStock->execute([$cmd['quantite_commandee'], $cmd['medicament_id']]);
        
        // 3. Tracer l'entrée de stock
        $mouv = $pdo->prepare("INSERT INTO mouvements_stock (medicament_id, type_mouvement, quantite, motif) VALUES (?, 'ENTREE', ?, 'RÉCEPTION COMMANDE FOURNISSEUR')");
        $mouv->execute([$cmd['medicament_id'], $cmd['quantite_commandee']]);
        
        $pdo->commit();
        $notif = "[✓] Commande réceptionnée. Le stock a été mis à jour automatiquement !";
    }
}

// Passer une nouvelle commande
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $med_id = intval($_POST['medicament_id']);
    $quantite = intval($_POST['quantite']);
    
    if ($med_id > 0 && $quantite > 0) {
        $ins = $pdo->prepare("INSERT INTO commandes (medicament_id, quantite_commandee) VALUES (?, ?)");
        $ins->execute([$med_id, $quantite]);
        $notif = "[✓] Commande fournisseur enregistrée avec succès !";
    }
}

$medicaments = $pdo->query("SELECT id, nom FROM medicaments ORDER BY nom ASC")->fetchAll();
$commandes = $pdo->query("SELECT c.*, m.nom FROM commandes c JOIN medicaments m ON c.medicament_id = m.id ORDER BY c.date_commande DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Commandes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav-bar">
        <a href="dashboard.php" class="btn-nav">← Retour au Stock</a>
    </div>

    <h2>🛒 Carnet des Commandes Fournisseurs</h2>
    <?php if(!empty($notif)): ?> <div class="notif"><?php echo $notif; ?></div> <?php endif; ?>

    <form action="commandes.php" method="POST" style="max-width: 500px; margin-bottom: 30px;">
        <h3>[+] Émettre un bon de commande</h3>
        <label>Produit à commander :</label>
        <select name="medicament_id" required>
            <?php foreach($medicaments as $m): ?>
                <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['nom']); ?></option>
            <?php endforeach; ?>
        </select>
        <label>Quantité à commander (Boîtes) :</label>
        <input type="number" name="quantite" min="1" required>
        <button type="submit">Valider la commande</button>
    </form>

    <h3>Suivi des commandes émises</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Produit</th>
                <th>Quantité</th>
                <th>Statut</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($commandes as $c): ?>
                <tr>
                    <td><?php echo $c['date_commande']; ?></td>
                    <td><b><?php echo htmlspecialchars($c['nom']); ?></b></td>
                    <td><?php echo $c['quantite_commandee']; ?> u</td>
                    <td>
                        <span style="padding:4px 8px; border-radius:4px; font-weight:700; font-size:9pt; background: <?php echo $c['statut']=='RECU' ? '#e6f4ea; color:#137333;' : '#fef3c7; color:#d97706;'; ?>">
                            <?php echo $c['statut'] == 'EN_ATTENTE' ? '⏱ En Attente' : '✓ Reçu'; ?>
                        </span>
                    </td>
                    <td>
                        <?php if($c['statut'] == 'EN_ATTENTE'): ?>
                            <a href="commandes.php?action=recevoir&id=<?php echo $c['id']; ?>" style="font-weight:700; color:#0f172a;">[Valider la Réception]</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>