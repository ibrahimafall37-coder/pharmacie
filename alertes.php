<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user'])) { header('Location: index.php'); exit; }

$date_actuelle = date('Y-m-to'); // Date du jour

// 1. Médicaments en rupture ou sous le seuil
$ruptures = $pdo->query("SELECT * FROM medicaments WHERE quantite <= seuil_alerte ORDER BY quantite ASC")->fetchAll();

// 2. Médicaments périmés ou qui périment dans les 3 prochaines semaines
$peremptions = $pdo->query("SELECT * FROM medicaments WHERE date_peremption <= NOW() + INTERVAL 30 DAY ORDER BY date_peremption ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>CENTRE D'ALERTES</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h2>⚠️ CENTRE DES ALERTES CRITIQUES</h2>
    <p><a href="dashboard.php"><- RETOUR AU TABLEAU DE BORD</a></p>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        
        <div>
            <h3>❌ RUPTURES ET STOCKS FAIBLES</h3>
            <?php if(empty($ruptures)): ?> <p>[✓] Aucun problème de stock.</p> <?php endif; ?>
            <?php foreach($ruptures as $r): ?>
                <div style="border: 2px solid #000000; padding: 10px; margin-bottom: 10px; background: #000; color: #fff;">
                    <b><?php echo htmlspecialchars($r['nom']); ?></b><br>
                    En stock : <?php echo $r['quantite']; ?> (Seuil : <?php echo $r['seuil_alerte']; ?>)<br>
                    <a href="modifier.php?id=<?php echo $r['id']; ?>" style="color: #fff;">[RÉAPPROVISIONNER]</a>
                </div>
            <?php endforeach; ?>
        </div>

        <div>
            <h3>📅 PÉREMPTIONS PROCHES / DÉPASSÉES</h3>
            <?php if(empty($peremptions)): ?> <p>[✓] Aucun produit proche de la péremption.</p> <?php endif; ?>
            <?php foreach($peremptions as $p): ?>
                <div style="border: 2px dashed #000000; padding: 10px; margin-bottom: 10px;">
                    <b><?php echo htmlspecialchars($p['nom']); ?></b> (Lot: <?php echo $p['num_lot']; ?>)<br>
                    Périme le : <span style="text-decoration: underline; font-weight: bold;"><?php echo $p['date_peremption']; ?></span><br>
                    <a href="modifier.php?id=<?php echo $p['id']; ?>">[RETIRER DU RAYON]</a>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

</body>
</html>