-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost:3306
-- Généré le : mer. 24 sep. 2025 à 18:42
-- Version du serveur : 10.11.13-MariaDB-cll-lve
-- Version de PHP : 8.3.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `c2586884c_grh`
--

-- --------------------------------------------------------

--
-- Structure de la table `scheduler_configurations`
--

CREATE TABLE `scheduler_configurations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tache_name` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `heure_execution` time NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `scheduler_configurations`
--

INSERT INTO `scheduler_configurations` (`id`, `tache_name`, `description`, `heure_execution`, `active`, `created_at`, `updated_at`) VALUES
(1, 'traiter-emails', 'Traitement des emails de pointage', '16:33:00', 1, '2025-05-07 05:36:12', '2025-09-24 14:31:22'),
(2, 'initialiser-mapping', 'Initialisation et traitement du mapping', '16:35:00', 1, '2025-05-07 05:36:12', '2025-09-24 14:31:39'),
(3, 'echeance-courrier', 'Vérification des échéances de courriers', '16:37:00', 1, '2025-05-07 05:36:12', '2025-09-24 14:32:03');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `scheduler_configurations`
--
ALTER TABLE `scheduler_configurations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `scheduler_configurations_tache_name_unique` (`tache_name`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `scheduler_configurations`
--
ALTER TABLE `scheduler_configurations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
