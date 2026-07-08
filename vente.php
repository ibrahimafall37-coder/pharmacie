<?php
session_start();
require_once 'db.php';

// Sécurité : Seuls les utilisateurs connectés ont accès
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

// On récupère les médicaments qui ont du stock pour les proposer à la vente
$stmt = $pdo->query("SELECT id, nom, quantite, prix_unitaire FROM medicaments WHERE quantite > 0 ORDER BY nom ASC");
$medicaments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>EFFECTUER UNE VENTE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h2>⚡ SORTIE DE STOCK / VENTE RAPIDE</h2>
    <p><a href="dashboard.php"><- RETOUR AU TABLEAU DE BORD</a></p>

    <div id="status-box" class="notif" style="display: none;"></div>

    <div style="max-width: 500px; border: 3px solid #000000; padding: 20px;">
        <form id="form-vente">
            <label><b>SÉLECTIONNER LE MÉDICAMENT :</b></label><br>
            <select id="med-id" name="id" style="width: 100%;" required>
                <option value="">-- Choisir un produit --</option>
                <?php foreach ($medicaments as $med): ?>
                    <option value="<?php echo $med['id']; ?>" data-max="<?php echo $med['quantite']; ?>">
                        <?php echo htmlspecialchars($med['nom']); ?> (En stock : <?php echo $med['quantite']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label><b>QUANTITÉ À VENDRE :</b></label><br>
            <input type="number" id="quantite-vente" name="quantite" value="1" min="1" style="width: 100%;" required>

            <br><br>
            <button type="submit" style="width: 100%; padding: 12px;">VALIDER LA VENTE</button>
        </form>
    </div>

    <script>
    document.getElementById('form-vente').addEventListener('submit', function(e) {
        e.preventDefault(); // Empêche la page de se recharger

        const medSelect = document.getElementById('med-id');
        const id = medSelect.value;
        const quantite = parseInt(document.getElementById('quantite-vente').value);
        const statusBox = document.getElementById('status-box');

        if(!id) return;

        // Récupérer la quantité max disponible via l'attribut data-max de l'option sélectionnée
        const selectedOption = medSelect.options[medSelect.selectedIndex];
        const maxDispo = parseInt(selectedOption.getAttribute('data-max'));

        // Vérification de sécurité côté client en JS
        if (quantite > maxDispo) {
            statusBox.style.display = 'block';
            statusBox.innerHTML = "[!] ERREUR : Stock insuffisant ! Il ne reste que " + maxDispo + " boîte(s).";
            return;
        }

        // Préparation des données à envoyer à PHP
        const formData = new FormData();
        formData.append('id', id);
        formData.append('quantite', quantite);

        // Envoi de la requête en arrière-plan (AJAX via Fetch)
        fetch('traiter_vente.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            statusBox.style.display = 'block';
            if(data.success) {
                statusBox.innerHTML = "[✓] VENTE EFFECTUÉE AVEC SUCCÈS !";
                // Petite astuce de rafraîchissement rapide du select pour mettre à jour les chiffres
                setTimeout(() => { location.reload(); }, 1000);
            } else {
                statusBox.innerHTML = "[!] ERREUR : " + data.message;
            }
        })
        .catch(error => {
            statusBox.style.display = 'block';
            statusBox.innerHTML = "[!] UNE ERREUR TECHNIQUE EST SURVENUE.";
        });
    });
    </script>

</body>
</html>