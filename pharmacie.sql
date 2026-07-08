-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 05 juil. 2026 à 00:55
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `pharmacie`
--

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `taux_prise_en_charge` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

CREATE TABLE `commandes` (
  `id` int(11) NOT NULL,
  `medicament_id` int(11) NOT NULL,
  `quantite_commandee` int(11) NOT NULL,
  `statut` enum('EN_ATTENTE','RECU') DEFAULT 'EN_ATTENTE',
  `date_commande` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`id`, `medicament_id`, `quantite_commandee`, `statut`, `date_commande`) VALUES
(1, 2, 2, 'RECU', '2026-06-13 12:55:49'),
(2, 1, 8, 'RECU', '2026-06-13 12:58:02');

-- --------------------------------------------------------

--
-- Structure de la table `inventaires`
--

CREATE TABLE `inventaires` (
  `id` int(11) NOT NULL,
  `medicament_id` int(11) NOT NULL,
  `quantite_theorique` int(11) NOT NULL,
  `quantite_reelle` int(11) NOT NULL,
  `ecart` int(11) NOT NULL,
  `date_inventaire` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `inventaires`
--

INSERT INTO `inventaires` (`id`, `medicament_id`, `quantite_theorique`, `quantite_reelle`, `ecart`, `date_inventaire`) VALUES
(1, 2, 14, 12, -2, '2026-06-13 12:51:59');

-- --------------------------------------------------------

--
-- Structure de la table `medicaments`
--

CREATE TABLE `medicaments` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `num_lot` varchar(50) NOT NULL,
  `categorie` varchar(50) DEFAULT NULL,
  `quantite` int(11) NOT NULL DEFAULT 0,
  `seuil_alerte` int(11) NOT NULL DEFAULT 5,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `emplacement` varchar(50) DEFAULT NULL,
  `date_peremption` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `medicaments`
--

INSERT INTO `medicaments` (`id`, `nom`, `num_lot`, `categorie`, `quantite`, `seuil_alerte`, `prix_unitaire`, `emplacement`, `date_peremption`) VALUES
(1, 'paracetamol', 'Lot 23A12', 'medicament', 16, 5, 0.99, 'etagere2', '2026-06-18'),
(2, 'genforte', 'Lot 23A45', 'analgésique', 14, 5, 400.00, 'rayon A', '2026-06-30');

-- --------------------------------------------------------

--
-- Structure de la table `mouvements_stock`
--

CREATE TABLE `mouvements_stock` (
  `id` int(11) NOT NULL,
  `medicament_id` int(11) NOT NULL,
  `type_mouvement` enum('ENTREE','SORTIE','AJUSTEMENT_INVENTAIRE') NOT NULL,
  `quantite` int(11) NOT NULL,
  `motif` varchar(255) NOT NULL,
  `date_mouvement` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `mouvements_stock`
--

INSERT INTO `mouvements_stock` (`id`, `medicament_id`, `type_mouvement`, `quantite`, `motif`, `date_mouvement`) VALUES
(1, 2, 'ENTREE', 18, 'STOCK INITIAL / ARRIVAGE', '2026-06-13 12:49:19'),
(2, 2, 'SORTIE', 4, 'VENTE COMPTOIR', '2026-06-13 12:49:36'),
(3, 2, 'SORTIE', 2, 'RÉGULARISATION APRES INVENTAIRE (Écart de -2)', '2026-06-13 12:51:59'),
(4, 2, 'ENTREE', 2, 'RÉCEPTION COMMANDE FOURNISSEUR', '2026-06-13 12:56:08'),
(5, 1, 'ENTREE', 8, 'RÉCEPTION COMMANDE FOURNISSEUR', '2026-06-13 12:59:11');

-- --------------------------------------------------------

--
-- Structure de la table `tarifs_fournisseurs`
--

CREATE TABLE `tarifs_fournisseurs` (
  `id` int(11) NOT NULL,
  `nom_fournisseur` varchar(100) NOT NULL,
  `nom_medicament` varchar(100) NOT NULL,
  `prix_propose` decimal(10,2) NOT NULL,
  `delai_livraison_jours` int(11) NOT NULL,
  `date_mise_a_jour` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `tarifs_fournisseurs`
--

INSERT INTO `tarifs_fournisseurs` (`id`, `nom_fournisseur`, `nom_medicament`, `prix_propose`, `delai_livraison_jours`, `date_mise_a_jour`) VALUES
(1, 'Laboratoire Biogaran', 'Paracétamol 500mg', 1.20, 1, '2026-06-03 21:11:21'),
(2, 'Laboratoire Sanofi', 'Paracétamol 500mg', 1.45, 2, '2026-06-03 21:11:21'),
(3, 'Grossiste PharmaPlus', 'Paracétamol 500mg', 1.15, 3, '2026-06-03 21:11:21'),
(4, 'Laboratoire Biogaran', 'Amoxicilline 1g', 3.50, 1, '2026-06-03 21:11:21'),
(5, 'Grossiste PharmaPlus', 'Amoxicilline 1g', 3.10, 4, '2026-06-03 21:11:21');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `username`, `password`) VALUES
(2, 'admin', '$2y$10$PdwyDNteqjDBXlEjI8MIqeXMvaPI6m.FDy1S920TY6Ifqf0Ot.7U.');

-- --------------------------------------------------------

--
-- Structure de la table `ventes`
--

CREATE TABLE `ventes` (
  `id` int(11) NOT NULL,
  `medicament_id` int(11) NOT NULL,
  `quantite_vendue` int(11) NOT NULL,
  `prix_total` decimal(10,2) NOT NULL,
  `date_vente` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `ventes`
--

INSERT INTO `ventes` (`id`, `medicament_id`, `quantite_vendue`, `prix_total`, `date_vente`) VALUES
(1, 2, 4, 1600.00, '2026-06-13 12:49:36');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medicament_id` (`medicament_id`);

--
-- Index pour la table `inventaires`
--
ALTER TABLE `inventaires`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medicament_id` (`medicament_id`);

--
-- Index pour la table `medicaments`
--
ALTER TABLE `medicaments`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `mouvements_stock`
--
ALTER TABLE `mouvements_stock`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medicament_id` (`medicament_id`);

--
-- Index pour la table `tarifs_fournisseurs`
--
ALTER TABLE `tarifs_fournisseurs`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `ventes`
--
ALTER TABLE `ventes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `medicament_id` (`medicament_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `commandes`
--
ALTER TABLE `commandes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `inventaires`
--
ALTER TABLE `inventaires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `medicaments`
--
ALTER TABLE `medicaments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `mouvements_stock`
--
ALTER TABLE `mouvements_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `tarifs_fournisseurs`
--
ALTER TABLE `tarifs_fournisseurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `ventes`
--
ALTER TABLE `ventes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `commandes_ibfk_1` FOREIGN KEY (`medicament_id`) REFERENCES `medicaments` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `inventaires`
--
ALTER TABLE `inventaires`
  ADD CONSTRAINT `inventaires_ibfk_1` FOREIGN KEY (`medicament_id`) REFERENCES `medicaments` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `mouvements_stock`
--
ALTER TABLE `mouvements_stock`
  ADD CONSTRAINT `mouvements_stock_ibfk_1` FOREIGN KEY (`medicament_id`) REFERENCES `medicaments` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ventes`
--
ALTER TABLE `ventes`
  ADD CONSTRAINT `ventes_ibfk_1` FOREIGN KEY (`medicament_id`) REFERENCES `medicaments` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
