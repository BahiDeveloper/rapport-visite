-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 05 déc. 2025 à 21:50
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
-- Base de données : `rapport_visite`
--

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `libelle`, `code`, `created_at`, `updated_at`) VALUES
(15, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'REPP', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(16, 'ELECTRICITE', 'ELEC', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(17, 'REVETEMENT DE PROTECTION DE SOL', 'REPS', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(18, 'ACCESSOIRE', 'ACC', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(19, 'MATERIELS FERREUX', 'MAFE', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(20, 'DIVERS', 'DIV', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(21, 'EQUIPEMENT DE PROTECTION INDIVIDUEL', 'EDPI', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(22, 'OUTILS ET ACCESSOIRES DE SOUDURE', 'OACS', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(23, 'MATERIELS DE PLOMBERIE', 'PLOM', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(24, 'BOULONS, VIS ET ECROUS', 'BOVE', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(25, 'OUTILS DE MEULAGE, DE DECOUPE ET PRAISSAGE', 'OMDP', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(26, 'OUTILLAGES ET OUTILS MECANIQUE', 'MATO', '2024-11-21 12:32:03', '2025-05-02 09:11:18');

-- --------------------------------------------------------

--
-- Structure de la table `clients1`
--

CREATE TABLE `clients1` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nom` varchar(255) NOT NULL,
  `telephone` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `localisation` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `en_chantier` tinyint(1) DEFAULT 0,
  `habitation` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `devis`
--

CREATE TABLE `devis` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `rapport_id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `code_devis` varchar(50) NOT NULL,
  `date_devis` date NOT NULL,
  `statut` enum('Brouillon','En cours','Validé','Archivé') DEFAULT 'Brouillon',
  `sous_total_ht` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tva_taux` decimal(5,2) NOT NULL DEFAULT 20.00,
  `montant_tva` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ttc` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `devis_lignes`
--

CREATE TABLE `devis_lignes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `devis_id` bigint(20) UNSIGNED NOT NULL,
  `ouvrage_id` bigint(20) UNSIGNED NOT NULL,
  `quantite` int(11) NOT NULL DEFAULT 1,
  `prix_unitaire` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_ligne` decimal(10,2) NOT NULL DEFAULT 0.00,
  `specifications` text DEFAULT NULL,
  `dimensions` varchar(255) DEFAULT NULL,
  `type_ouvrage` varchar(255) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `devis_ligne_produits`
--

CREATE TABLE `devis_ligne_produits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `devis_ligne_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantite_utilisee` decimal(10,2) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `total_produit` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `devis_ligne_produits_tmp`
--

CREATE TABLE `devis_ligne_produits_tmp` (
  `id` int(11) NOT NULL,
  `ouvrage_id` varchar(255) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `designation` varchar(255) NOT NULL,
  `quantite_utilisee` decimal(10,2) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `total_produit` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `gabarits`
--

CREATE TABLE `gabarits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nom` varchar(255) NOT NULL,
  `type_ouvrage` varchar(255) DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `dimensions` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `gabarit_produits`
--

CREATE TABLE `gabarit_produits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `gabarit_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantite_defaut` decimal(10,2) NOT NULL,
  `prix_moyen` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ordre` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `galerie_dossiers`
--

CREATE TABLE `galerie_dossiers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `rapport_id` bigint(20) UNSIGNED DEFAULT NULL,
  `titre` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `couleur` varchar(12) DEFAULT NULL,
  `icone` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `galerie_dossier_items`
--

CREATE TABLE `galerie_dossier_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `dossier_id` bigint(20) UNSIGNED NOT NULL,
  `media_type` enum('media','photo') NOT NULL,
  `media_id` bigint(20) UNSIGNED DEFAULT NULL,
  `photo_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ordre` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `medias`
--

CREATE TABLE `medias` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `rapport_id` bigint(20) UNSIGNED NOT NULL,
  `chemin_fichier` text NOT NULL,
  `type_mime` varchar(255) NOT NULL,
  `nom_original` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `statut` enum('Non lu','Lu') DEFAULT 'Non lu',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `ouvrages`
--

CREATE TABLE `ouvrages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `rapport_id` bigint(20) UNSIGNED NOT NULL,
  `type_ouvrage` varchar(255) NOT NULL,
  `designation_ouvrage` text NOT NULL,
  `nombre` int(11) NOT NULL,
  `longueur` decimal(10,2) NOT NULL,
  `largeur` decimal(10,2) NOT NULL,
  `hauteur` decimal(10,2) NOT NULL,
  `observation` text NOT NULL,
  `croquis` blob DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `photos`
--

CREATE TABLE `photos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ouvrage_id` bigint(20) UNSIGNED NOT NULL,
  `chemin_fichier` text NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `barcode` varchar(255) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` decimal(10,2) DEFAULT 0.00,
  `quantity_reserved` float DEFAULT NULL,
  `unit` varchar(255) DEFAULT 'unité',
  `unit_price` decimal(10,2) DEFAULT 0.00,
  `prix_moyen` decimal(10,2) DEFAULT NULL,
  `category` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `product_image` varchar(255) DEFAULT NULL COMMENT 'Chemin vers l''image du produit',
  `supplier_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `quantity_dymmain` float DEFAULT NULL COMMENT 'Quantité pour zone DYM ANGRE',
  `quantity_reserved_dymmain` float DEFAULT NULL COMMENT 'Quantité réservée pour zone DYM ANGRE',
  `quantity_dymbing` float DEFAULT NULL COMMENT 'Quantité pour zone DYM BINGERVILLE',
  `quantity_reserved_dymbing` float DEFAULT NULL COMMENT 'Quantité réservée pour zone DYM BINGERVILLE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `products`
--

INSERT INTO `products` (`id`, `barcode`, `product_name`, `quantity`, `quantity_reserved`, `unit`, `unit_price`, `prix_moyen`, `category`, `created_at`, `updated_at`, `product_image`, `supplier_id`, `notes`, `quantity_dymmain`, `quantity_reserved_dymmain`, `quantity_dymbing`, `quantity_reserved_dymbing`) VALUES
(85, 'MAFE-00074', 'Tube Carré Noir 30x30x15/10 mm', 30.00, 211.5, 'Barre', 4825.50, 2000.00, 19, '2024-11-28 14:33:54', '2025-09-03 10:20:26', '/public/uploads/products/product_85_1752072493.jpeg', NULL, NULL, 0, 0, 0, 0),
(861, 'BOVE-00013', 'Vis a bois en or 6', 0.00, 7291, 'Pièce', 40.00, 40.00, 24, '2024-11-28 14:33:55', '2025-08-26 18:50:15', '/public/uploads/products/product_861_1753282715.jpg', NULL, NULL, 40, 0, 0, 0),
(865, 'BOVE-00017', 'Vis auto foreuse 6.3 x 7', 302.00, 707, 'Pièce', 76.19, 77.71, 24, '2024-11-28 14:33:55', '2025-08-26 17:10:17', '/public/uploads/products/product_865_1752219980.jpg', NULL, NULL, 0, 0, 0, 0),
(922, 'BOVE-00070', 'Tirefond 8 x 100', 600.00, 230, 'Pièce', 3200.00, 1500.00, 24, '2024-11-28 14:33:55', '2025-09-03 09:22:59', '/public/uploads/products/product_922_1751011896.jpg', NULL, NULL, 623, 0, 0, 0),
(993, 'EDPI-00008', 'Gant a souder', 5.00, 194, 'Pièce', 2800.00, 2394.35, 21, '2024-11-28 14:33:55', '2025-08-18 10:58:00', '/public/uploads/products/product_993_1751646966.jpg', NULL, NULL, 0, 34, 0, 0),
(994, 'EDPI-00009', 'Gant de manutention', 20.00, 158, 'Pièce', 461.02, 472.20, 21, '2024-11-28 14:33:55', '2025-08-26 18:13:38', NULL, NULL, NULL, 0, 0, 0, 0),
(1101, 'BOVE-00118', 'Boulon à Tête Plate M8 x 40', 0.00, 14456, 'Pièce', 80.00, 80.00, 24, '2024-11-28 14:33:55', '2025-06-26 12:24:02', NULL, NULL, NULL, 0, 0, 0, 0),
(1271, 'BOVE-00242', 'Cheville metalique M12', 41.00, 180, 'pièce', 300.00, 300.00, 24, '2024-11-28 14:33:55', '2025-08-19 08:48:46', '/public/uploads/products/product_1271_1751438377.jpg', NULL, NULL, 0, 0, 0, 0),
(1329, 'OMDP-00090', 'Disque à Meuler ø115x22.2x6.0mm', 49.00, 202, 'Pièce', 605.00, 750.00, 25, '2024-11-28 14:33:55', '2025-08-29 13:49:38', '/public/uploads/products/product_1329_1751460451.jpg', NULL, NULL, 2, 25, 0, 0),
(1357, 'ACC-00126', 'Electrode  Ordinaire 2,5 x 300 mm', 157.50, 2243, 'Paquet', 2000.00, 2157.71, 18, '2024-11-28 14:33:55', '2025-08-29 13:52:12', '/public/uploads/products/product_1357_1754133623.png', NULL, NULL, 31, 988, 0, 0),
(1818, 'OACS-00846', 'Disque à Tronçonneuse 355x2.8X25.4mm', 20.00, 765, 'unité', 400.00, 2583.33, 22, '2025-01-21 10:46:42', '2025-07-18 17:19:05', '/public/uploads/products/product_1818_1751474365.jpeg', NULL, NULL, 17, 0, 0, 0),
(1829, 'REPP-00862', 'Diluant Special 7', 25.00, 637.5, 'litre', 2050.77, 2368.55, 15, '2025-01-28 19:31:15', '2025-08-28 17:14:54', '/public/uploads/products/product_1829_1752054124.jpg', NULL, NULL, 53, 0, 0, 0),
(1874, 'MAFE-00843', 'Tube Rectangulaire Noir 40x20x20/10 mm', 6.00, 847, 'Barre', 6270.00, 6517.50, 19, '2025-02-04 11:50:25', '2025-07-23 15:57:57', '/public/uploads/products/product_1874_1751355933.jpeg', NULL, NULL, 0, 668, 0, 0),
(1957, 'OMDP-00906', 'Disque à Meuler inc-co ø230x6x22.22mm', 4.00, 341, 'Pièce', 1000.00, 1500.00, 25, '2025-03-14 14:29:03', '2025-08-27 17:54:00', '/public/uploads/products/product_1957_1751903498.jpg', NULL, NULL, 0, 0, 0, 0),
(1959, 'OMDP-00908', 'Disque à Poncer ø115x22 mm', 15.00, 136, 'Pièce', 1000.00, 723.08, 25, '2025-03-14 14:29:03', '2025-08-29 13:36:34', '/public/uploads/products/product_1959_1752132151.jpg', NULL, NULL, 0, 0, 0, 0),
(2012, 'ACC-00916', 'Cheville Plastique Rouge N°10', 340.00, 150, 'Pièce', 20.00, 20.00, 18, '2025-03-15 11:56:16', '2025-07-25 17:01:12', '/public/uploads/products/product_2012_1752221204.jpg', NULL, NULL, 0, 0, 0, 0),
(2108, 'MAFE-00967', 'Tube Rectangulaire Noir 50x30x20/10 mm', 0.00, 531, 'Barre', 8416.00, 11000.00, 19, '2025-03-23 22:05:06', '2025-07-23 16:07:12', '/public/uploads/products/product_2108_1751024607.jpg', NULL, NULL, 235, 311, 0, 0),
(2156, 'ACC-01007', 'Bouchon Carre Mâle 30x30 - Plastique', 3400.00, 13040, 'Pièce', 250.00, 125.00, 18, '2025-04-02 12:16:08', '2025-08-26 16:49:54', '/public/uploads/products/product_2156_1753101618.jpg', NULL, NULL, 0, 0, 0, 0),
(2243, 'DIV-01070', 'Sable de sablage - Verre angulaire [120?m,200?m]', 250.00, 250, 'Kg', 1417.00, 1417.00, 20, '2025-04-12 11:30:37', '2025-06-27 17:01:46', '/public/uploads/products/product_2243_1751043706.jpeg', NULL, NULL, 0, 0, 0, 0),
(2244, 'DIV-01071', 'Gravier ', 0.00, 500, 'Kg', 500.00, 600.00, 20, '2025-04-12 11:30:37', '2025-09-03 09:52:10', NULL, NULL, NULL, 0, 0, 0, 0),
(2245, 'REPP-01072', 'Peinture autolac mate', 20.00, 659, 'Kg', 2500.00, 9000.00, 15, '2025-04-12 11:30:37', '2025-08-25 16:14:54', '/public/uploads/products/product_2245_1753790199.jpg', NULL, NULL, 0, 0, 0, 0),
(2348, 'BOVE-01101', 'Vis auto foreuse 5x80', 0.00, 300, 'Pièce', 25.00, 90.00, 24, '2025-05-02 16:27:19', '2025-08-26 09:34:17', NULL, NULL, NULL, 0, 0, 0, 0),
(2420, 'REPP-01101', 'Peinture Mat Gris Ral 7032', 0.00, 1060, 'Kg', 2500.00, 2475.00, 15, '2025-05-13 11:08:37', '2025-08-12 16:24:15', '/public/uploads/products/product_2420_1753115602.jpg', NULL, NULL, 0, 0, 0, 0),
(2534, 'DIV-01143', 'Cache Nez', 50.00, 161, 'Pièce', 700.00, 390.80, 20, '2025-05-30 09:00:46', '2025-08-26 17:13:30', '/public/uploads/products/product_2534_1753115123.png', NULL, NULL, 7, 51, 0, 0),
(2583, 'MAFE-01148', 'Cavalier alu tôle bac prélaquée', 0.00, 1125, 'Pièce', 60.00, 60.00, 19, '2025-06-14 10:50:44', '2025-07-23 14:07:46', '/public/uploads/products/product_2583_1753279377.jpg', NULL, NULL, NULL, NULL, NULL, NULL),
(2585, 'DIV-01181', 'Assise en bois 600x320x30', 0.00, 1806, 'Pièce', 0.00, 0.00, 20, '2025-06-14 12:24:43', '2025-06-26 12:24:02', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2586, 'DIV-01179', 'Table inclus caissière en bois 800x400x30', 0.00, 1806, 'Pièce', 0.00, 0.00, 20, '2025-06-14 12:24:43', '2025-06-26 12:24:02', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2587, 'DIV-01180', 'Dossier en bois 600x300x30', 0.00, 1806, 'Pièce', 0.00, 0.00, 20, '2025-06-14 12:24:43', '2025-06-26 12:24:02', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2589, 'BOVE-01194', 'Vis autoforeuse M6-20', 0.00, 7224, 'Pièce', 20.00, 20.00, 24, '2025-06-14 12:39:37', '2025-08-14 11:00:15', '/public/uploads/products/product_2589_1753898078.png', NULL, NULL, NULL, NULL, NULL, NULL),
(2619, 'REPP-01195', 'Bombe Galva', 0.00, 500, 'mL', NULL, NULL, 15, '2025-06-24 11:20:32', '2025-06-25 17:00:51', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `rapports`
--

CREATE TABLE `rapports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code_projet` varchar(255) DEFAULT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `pdf_file_path` varchar(255) DEFAULT NULL,
  `numero_rapport` int(11) DEFAULT NULL,
  `mois` varchar(255) DEFAULT NULL,
  `annee` varchar(255) DEFAULT NULL,
  `version_visite` int(11) NOT NULL,
  `niveau_projet` char(11) DEFAULT 'M',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'bureau_etude', 'Bureau d\'étude', '2025-04-26 10:16:20', '2025-04-26 10:16:20'),
(2, 'facturation', 'Service Facturation', '2025-04-26 10:16:20', '2025-04-26 10:16:20'),
(3, 'admin', 'Administrateur', '2025-04-26 10:16:20', '2025-04-26 10:16:20');

-- --------------------------------------------------------

--
-- Structure de la table `rp_acteurs`
--

CREATE TABLE `rp_acteurs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `fonction` varchar(100) DEFAULT NULL,
  `entreprise` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `rp_rapport_acteurs`
--

CREATE TABLE `rp_rapport_acteurs` (
  `rapport_id` bigint(20) UNSIGNED NOT NULL,
  `acteur_id` bigint(20) UNSIGNED NOT NULL,
  `role` enum('Principal','Secondaire','Observateur') DEFAULT 'Principal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `types_ouvrages`
--

CREATE TABLE `types_ouvrages` (
  `id` int(11) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `password`, `phone`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 3, 'Administrateur', 'admin@gmail.com', '$2y$10$LzNuQsVhGycjqo8VczJlMuzBBr3zG2LEWc/4TNwGBjr0edBKEkwbW', NULL, 1, '2025-10-24 08:56:59', '2025-04-26 10:15:57', '2025-10-24 08:56:59');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `clients1`
--
ALTER TABLE `clients1`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `devis`
--
ALTER TABLE `devis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_devis` (`code_devis`),
  ADD KEY `rapport_id` (`rapport_id`),
  ADD KEY `client_id` (`client_id`);

--
-- Index pour la table `devis_lignes`
--
ALTER TABLE `devis_lignes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `devis_id` (`devis_id`),
  ADD KEY `ouvrage_id` (`ouvrage_id`);

--
-- Index pour la table `devis_ligne_produits`
--
ALTER TABLE `devis_ligne_produits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_devis_ligne_id` (`devis_ligne_id`),
  ADD KEY `fk_product_id` (`product_id`);

--
-- Index pour la table `devis_ligne_produits_tmp`
--
ALTER TABLE `devis_ligne_produits_tmp`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `gabarits`
--
ALTER TABLE `gabarits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Index pour la table `gabarit_produits`
--
ALTER TABLE `gabarit_produits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gabarit_id` (`gabarit_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Index pour la table `galerie_dossiers`
--
ALTER TABLE `galerie_dossiers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `galerie_dossiers_client_id_index` (`client_id`),
  ADD KEY `galerie_dossiers_rapport_id_index` (`rapport_id`);

--
-- Index pour la table `galerie_dossier_items`
--
ALTER TABLE `galerie_dossier_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `galerie_dossier_items_dossier_id_index` (`dossier_id`),
  ADD KEY `galerie_dossier_items_media_index` (`media_id`),
  ADD KEY `galerie_dossier_items_photo_index` (`photo_id`);

--
-- Index pour la table `medias`
--
ALTER TABLE `medias`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `ouvrages`
--
ALTER TABLE `ouvrages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ouvrages_rapport_id_foreign` (`rapport_id`);

--
-- Index pour la table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `photos_ouvrage_id_foreign` (`ouvrage_id`);

--
-- Index pour la table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quantity_dymmain` (`quantity_dymmain`),
  ADD KEY `idx_quantity_reserved_dymmain` (`quantity_reserved_dymmain`),
  ADD KEY `idx_products_category_name` (`category`,`product_name`),
  ADD KEY `idx_products_name_search` (`product_name`,`quantity`,`quantity_reserved`);

--
-- Index pour la table `rapports`
--
ALTER TABLE `rapports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rapports_code_projet_unique` (`code_projet`),
  ADD KEY `rapports_client_id_foreign` (`client_id`);

--
-- Index pour la table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rp_acteurs`
--
ALTER TABLE `rp_acteurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_acteur` (`nom`,`prenom`,`email`);

--
-- Index pour la table `rp_rapport_acteurs`
--
ALTER TABLE `rp_rapport_acteurs`
  ADD PRIMARY KEY (`rapport_id`,`acteur_id`),
  ADD KEY `acteur_id` (`acteur_id`);

--
-- Index pour la table `types_ouvrages`
--
ALTER TABLE `types_ouvrages`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT pour la table `clients1`
--
ALTER TABLE `clients1`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=140;

--
-- AUTO_INCREMENT pour la table `devis`
--
ALTER TABLE `devis`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `devis_lignes`
--
ALTER TABLE `devis_lignes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `devis_ligne_produits`
--
ALTER TABLE `devis_ligne_produits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `devis_ligne_produits_tmp`
--
ALTER TABLE `devis_ligne_produits_tmp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT pour la table `gabarits`
--
ALTER TABLE `gabarits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `gabarit_produits`
--
ALTER TABLE `gabarit_produits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `galerie_dossiers`
--
ALTER TABLE `galerie_dossiers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `galerie_dossier_items`
--
ALTER TABLE `galerie_dossier_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT pour la table `medias`
--
ALTER TABLE `medias`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `ouvrages`
--
ALTER TABLE `ouvrages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=168;

--
-- AUTO_INCREMENT pour la table `photos`
--
ALTER TABLE `photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT pour la table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2620;

--
-- AUTO_INCREMENT pour la table `rapports`
--
ALTER TABLE `rapports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `rp_acteurs`
--
ALTER TABLE `rp_acteurs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT pour la table `rp_rapport_acteurs`
--
ALTER TABLE `rp_rapport_acteurs`
  MODIFY `rapport_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `types_ouvrages`
--
ALTER TABLE `types_ouvrages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `gabarit_produits`
--
ALTER TABLE `gabarit_produits`
  ADD CONSTRAINT `gabarit_produits_ibfk_1` FOREIGN KEY (`gabarit_id`) REFERENCES `gabarits` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ouvrages`
--
ALTER TABLE `ouvrages`
  ADD CONSTRAINT `ouvrages_rapport_id_foreign` FOREIGN KEY (`rapport_id`) REFERENCES `rapports` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
