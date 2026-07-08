<?php
session_start();
require_once 'db.php';

// Sécurité : Accès réservé
if (!isset($_SESSION['user'])) { 
    header('Location: index.php'); 
    exit; 
}

$recherche = isset($_GET['search']) ? trim($_GET['search']) : '';
$tarifs = [];

if (!empty($recherche)) {
    // Recherche des prix des fournisseurs triés par le moins cher d'abord (LIKE permet de trouver même si on tape juste une partie du nom)
    $stmt = $pdo->prepare("SELECT * FROM tarifs_fournisseurs WHERE nom_medicament LIKE ? ORDER BY prix_propose ASC");
    $stmt->execute(["%$recherche%"]);
    $tarifs = $stmt->fetchAll();
} else {
    // Par défaut, si aucune recherche n'est faite, on affiche tout le catalogue disponible
    $tarifs = $pdo->query("SELECT * FROM tarifs_fournisseurs ORDER BY nom_medicament ASC, prix_propose ASC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>COMPARATEUR FOURNISSEURS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h2>🤝 OPTIMISATION DES ACHATS & TARIFS LABOS</h2>
    <p><a href="dashboard.php"><- RETOUR AU TABLEAU DE BORD</a></p>

    <form action="fournisseurs.php" method="GET" style="margin-bottom: 25px; max-width: 600px; border: 2px solid #000; padding: 15px;">
        <label><b>RECHERCHER UN MÉDICAMENT OU UNE MOLÉCULE :</b></label><br>
        <input type="text" name="search" placeholder="Ex: Paracétamol" value="<?php echo htmlspecialchars($recherche); ?>" style="width: 70%; margin-bottom: 0;">
        <button type="submit" style="width: 28%; padding: 10px; margin-bottom: 0;">RECHERCHER</button>
        <?php if(!empty($recherche)): ?> 
            <br><br><a href="fournisseurs.php">[X] Effacer la recherche et tout réafficher</a> 
        <?php endif; ?>
    </form>

    <h3>CATALOGUE DES OFFRES RÉPERTORIÉES</h3>
    <p style="font-size: 0.9em; font-style: italic;">Les résultats sont automatiquement classés du prix le plus bas au plus élevé.</p>
    
    <table>
        <thead>
            <tr>
                <th>MÉDICAMENT / MOLÉCULE</th>
                <th>FOURNISSEUR / LABORATOIRE</th>
                <th>PRIX UNITAIRE ACHAT</th>
                <th>DÉLAI DE LIVRAISON</th>
                <th>INDICATION LOGICIEL</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($tarifs)): ?>
                <tr><td colspan="5">Aucun tarif référencé ne correspond à votre recherche actuelle.</td></tr>
            <?php else: ?>
                <?php 
                // Petite logique pour mettre une étoile seulement sur le premier prix de chaque médicament différent
                $dernier_med_affiche = "";
                foreach($tarifs as $t): 
                    $est_le_moins_cher = ($dernier_med_affiche !== $t['nom_medicament']);
                    if ($est_le_moins_cher) {
                        $dernier_med_affiche = $t['nom_medicament'];
                    }
                ?>
                    <tr style="<?php echo $est_le_moins_cher ? 'font-weight: bold;' : ''; ?>">
                        <td><b><?php echo htmlspecialchars($t['nom_medicament']); ?></b></td>
                        <td><?php echo htmlspecialchars($t['nom_fournisseur']); ?></td>
                        <td><u><?php echo number_format($t['prix_propose'], 2); ?> €</u></td>
                        <td><?php echo $t['delai_livraison_jours']; ?> jour(s)</td>
                        <td>
                            <?php if($est_le_moins_cher): ?>
                                <span style="background-color:#000000; color:#ffffff; padding:3px 8px; font-size:0.85em; text-transform:uppercase;">★ Meilleur Tarif</span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>