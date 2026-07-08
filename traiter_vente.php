<?php
session_start();
require_once 'db.php';

// On prépare une réponse au format JSON pour le JavaScript
header('Content-Type: application/json');

// Sécurité : Vérifier si l'utilisateur est bien connecté
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $quantite_vendue = intval($_POST['quantite']);

    if ($id > 0 && $quantite_vendue > 0) {
        // 1. Vérifier si le médicament existe, récupérer sa quantité et son prix unitaire
        $stmt = $pdo->prepare("SELECT nom, quantite, prix_unitaire FROM medicaments WHERE id = ?");
        $stmt->execute([$id]);
        $med = $stmt->fetch();

        if ($med) {
            $nouveau_stock = $med['quantite'] - $quantite_vendue;

            // Vérifier s'il y a assez de boîtes disponibles
            if ($nouveau_stock >= 0) {
                try {
                    // Débuter une transaction SQL pour s'assurer que toutes les opérations réussissent ensemble
                    $pdo->beginTransaction();

                    // 2. Mettre à jour le stock du médicament
                    $update = $pdo->prepare("UPDATE medicaments SET quantite = ? WHERE id = ?");
                    $update->execute([$nouveau_stock, $id]);

                    // 3. Calculer le prix total de la vente
                    $prix_total = $med['prix_unitaire'] * $quantite_vendue;

                    // 4. Enregistrer la vente dans l'historique financier
                    $historique = $pdo->prepare("INSERT INTO ventes (medicament_id, quantite_vendue, prix_total) VALUES (?, ?, ?)");
                    $historique->execute([$id, $quantite_vendue, $prix_total]);

                    // 5. Enregistrer le flux logistique dans le journal général des mouvements (SORTIE)
                    $mouvement = $pdo->prepare("INSERT INTO mouvements_stock (medicament_id, type_mouvement, quantite, motif) VALUES (?, 'SORTIE', ?, 'VENTE COMPTOIR')");
                    $mouvement->execute([$id, $quantite_vendue]);

                    // Confirmer les changements globaux en base de données
                    $pdo->commit();

                    echo json_encode(['success' => true]);
                    exit;
                } catch (Exception $e) {
                    // En cas d'erreur sur l'une des tables, on annule tout pour éviter les décalages
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Erreur technique lors de l\'enregistrement : ' . $e->getMessage()]);
                    exit;
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Stock insuffisant en base de données.']);
                exit;
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Médicament introuvable.']);
            exit;
        }
    }
}

echo json_encode(['success' => false, 'message' => 'Requête invalide.']);