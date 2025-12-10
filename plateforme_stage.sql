-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mar. 09 déc. 2025 à 21:12
-- Version du serveur : 9.1.0
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `plateforme_stage`
--

-- --------------------------------------------------------

--
-- Structure de la table `documents`
--

DROP TABLE IF EXISTS `documents`;
CREATE TABLE IF NOT EXISTS `documents` (
  `id_doc` int NOT NULL AUTO_INCREMENT,
  `id_stage` int NOT NULL,
  `nom_fichier` varchar(255) NOT NULL,
  `type` enum('cv','lettre','convention','rapport') NOT NULL,
  `date_upload` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_doc`),
  KEY `fk_doc_stage` (`id_stage`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `documents`
--

INSERT INTO `documents` (`id_doc`, `id_stage`, `nom_fichier`, `type`, `date_upload`) VALUES
(1, 1, 'doc_693755f9c17a43.12491218.pdf', 'lettre', '2025-12-08 23:49:29');

-- --------------------------------------------------------

--
-- Structure de la table `entreprises`
--

DROP TABLE IF EXISTS `entreprises`;
CREATE TABLE IF NOT EXISTS `entreprises` (
  `id_ent` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(150) NOT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telephone` varchar(50) DEFAULT NULL,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_ent`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `entreprises`
--

INSERT INTO `entreprises` (`id_ent`, `nom`, `adresse`, `email`, `telephone`, `date_creation`) VALUES
(1, 'gaskia', 'zinder', 'gaskia@gmail.com', '98675658', '0000-00-00 00:00:00'),
(2, 'RTN', 'Zinder', 'RTN@gmail.com', '90909090', '2025-12-08 23:24:38'),
(3, 'RTN', 'DIFFA', 'RTNDIFFA@gmail.com', '80808080', '2025-12-08 23:24:38');

-- --------------------------------------------------------

--
-- Structure de la table `evaluations`
--

DROP TABLE IF EXISTS `evaluations`;
CREATE TABLE IF NOT EXISTS `evaluations` (
  `id_eval` int NOT NULL AUTO_INCREMENT,
  `id_stage` int NOT NULL,
  `note` int DEFAULT NULL,
  `commentaire` text,
  `date_eval` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_eval`),
  KEY `fk_eval_stage` (`id_stage`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `logs_connexions`
--

DROP TABLE IF EXISTS `logs_connexions`;
CREATE TABLE IF NOT EXISTS `logs_connexions` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `date_connexion` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `fk_log_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id_notif` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `message` varchar(255) NOT NULL,
  `lu` tinyint(1) DEFAULT '0',
  `date_notif` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notif`),
  KEY `fk_notif_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `stages`
--

DROP TABLE IF EXISTS `stages`;
CREATE TABLE IF NOT EXISTS `stages` (
  `id_stage` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `id_ent` int NOT NULL,
  `tuteur` varchar(150) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `objectifs` text,
  `annee_univ` varchar(9) DEFAULT NULL,
  `etat` enum('en_attente','valide','refuse') DEFAULT 'en_attente',
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
  `commentaire_enseignant` text,
  `id_enseignant` int DEFAULT NULL,
  `date_demande` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_decision` datetime DEFAULT NULL,
  `relance_envoyee` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id_stage`),
  KEY `fk_stage_user` (`id_user`),
  KEY `fk_stage_ent` (`id_ent`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `stages`
--

INSERT INTO `stages` (`id_stage`, `id_user`, `id_ent`, `tuteur`, `date_debut`, `date_fin`, `objectifs`, `annee_univ`, `etat`, `date_creation`, `statut`, `commentaire_enseignant`, `id_enseignant`, `date_demande`, `date_decision`, `relance_envoyee`) VALUES
(1, 5, 2, 'NASSER', '2025-12-17', '2025-12-25', 'Demande de stage', '2025-2026', 'en_attente', '2025-12-08 23:45:21', 'accepte', 'BIEN', 2, '2025-12-08 23:45:21', '2025-12-09 00:15:57', 0);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `filiere` varchar(100) DEFAULT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('etudiant','entreprise','enseignant') NOT NULL,
  `date_inscription` datetime DEFAULT CURRENT_TIMESTAMP,
  `photo` varchar(255) DEFAULT NULL,
  `matricule` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `activation_token` varchar(255) DEFAULT NULL,
  `phone_verified` tinyint(1) NOT NULL DEFAULT '0',
  `phone_otp` varchar(10) DEFAULT NULL,
  `phone_otp_expires` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expire` datetime DEFAULT NULL,
  `nif` varchar(50) DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `annee_univ` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id_user`, `nom`, `prenom`, `email`, `telephone`, `filiere`, `mot_de_passe`, `role`, `date_inscription`, `photo`, `matricule`, `is_active`, `activation_token`, `phone_verified`, `phone_otp`, `phone_otp_expires`, `created_at`, `reset_token`, `reset_expire`, `nif`, `ville`, `annee_univ`) VALUES
(1, 'issa', 'issa', 'ma@gmail.com', NULL, NULL, '$2y$10$f6kfmuoYLcJ66i5Ft0maEenvyZ3Gs9oDQIS4hiUfuPPJJNR6/8LG2', 'etudiant', '2025-12-06 15:31:27', NULL, NULL, 0, NULL, 0, NULL, NULL, '2025-12-06 20:23:17', NULL, NULL, NULL, NULL, NULL),
(2, 'mossi', 'garba', 'mossi@gmail.com', NULL, NULL, '$2y$10$oaRM7NEH92ExMg33CseJ5uedB1HqjF1Pr7KjCXsbGXN82koMNSpUO', 'enseignant', '2025-12-06 15:56:27', NULL, NULL, 0, NULL, 0, NULL, NULL, '2025-12-06 20:23:17', NULL, NULL, NULL, NULL, NULL),
(3, 'gaskia', 'tv', 'gaskia@gmail.com', NULL, NULL, '$2y$10$ifTTf14lblB2GhQHdn5NOuf6ujgGtd1j/tqhmXl7KuKuNfowpWdeq', 'entreprise', '2025-12-06 15:58:14', NULL, NULL, 0, NULL, 0, NULL, NULL, '2025-12-06 20:23:17', NULL, NULL, NULL, NULL, NULL),
(4, 'sani', 'ali', 'saniali@gmail.com', NULL, NULL, '$2y$10$7GElo.j.Y3QJfwHY2/emtuiqJw01TdKL8mMYAtG/WKtkkBQbT.waG', 'etudiant', '2025-12-06 16:08:27', NULL, NULL, 0, NULL, 0, NULL, NULL, '2025-12-06 20:23:17', NULL, NULL, NULL, NULL, NULL),
(5, 'issa', 'issaka', 'kakasto9859@gmail.com', '98675659', 'MMI', '$2y$10$ZSMOt4T2qvcsmw5gmFwXTu11lMKGCcvZ68w3V9eabKRnhhx.riECK', 'etudiant', '2025-12-06 17:58:55', NULL, NULL, 0, NULL, 0, NULL, NULL, '2025-12-06 20:23:17', 'a929f5d99e771fb4d2e310112471d0d40ad94e958e88de06d715c0d2f2af1118', '2025-12-08 14:00:48', NULL, NULL, NULL),
(6, 'sani', 'issaka', 'sani1@gmail.com', '98675659', 'info', '$2y$10$Bsey7aRqC/x6AN/nCUM2x.ez6H94d6YctHmroaiLg/oepHBvvsKqW', 'enseignant', '2025-12-06 18:27:55', NULL, NULL, 0, NULL, 0, NULL, NULL, '2025-12-06 20:23:17', NULL, NULL, NULL, NULL, NULL),
(7, 'Admin', 'Principal', 'admin@univ-dosso.ne', '00000000', 'ADMIN', '$2y$10$EXEMPLE_DE_HASH', '', '2025-12-06 20:43:16', NULL, NULL, 1, NULL, 1, NULL, NULL, '2025-12-06 20:43:16', NULL, NULL, NULL, NULL, NULL),
(8, 'ali', 'ousman', 'ali@gmail.com', '88218813', 'MEN', '$2y$10$ecz0h92I2kjbX1HIBJCdyO/B2hN8QO2Fm..I8h/xoQwBFycb28c1W', 'etudiant', '2025-12-06 22:23:40', 'profil_69349edc84729.jpg', NULL, 0, 'f6761d6ee34218a0c9459e4a16146573d1ec9809eec4684ebf78b7201aa27b2d', 0, '167138', '2025-12-06 21:38:40', '2025-12-06 22:23:40', NULL, NULL, NULL, NULL, NULL),
(9, 'RTN', '', 'rtn@gmail.com', '97000077', '', '$2y$10$C4lrjjVXtDPwHc4GwN15Yuw857.5VwCg/jxffiJZpYnT8bvmFz9p2', 'entreprise', '2025-12-07 07:19:08', '69351c5c6249d.png', '', 0, NULL, 0, NULL, NULL, '2025-12-07 07:19:08', 'a49cddb9f0f5418cdfa14f72b8db009a291002ea26b630c1cfccb2b031303e23', '2025-12-07 07:19:57', 'NIF024', 'ZINDER', NULL),
(10, 'RTN', '', 'rtn2025@gmail.com', '97000077', '', '$2y$10$9NZnWPKLJxnwCIFWl8wK3Oz/DgCQwnR1sI8FO8v613yyuoaWgoPxu', 'entreprise', '2025-12-07 07:29:57', '69351ee4f1f87.png', '', 0, NULL, 0, NULL, NULL, '2025-12-07 07:29:57', NULL, NULL, 'NIF024', 'ZINDER', NULL),
(11, 'issaka', 'site1', 'issaka@gmail.com', '96941366', 'MMI', '$2y$10$zLe0.C/tU7CgR0O4Nf1.s.SQk0WVTr32iNSTkuY9HixQpMHyBGmjS', 'etudiant', '2025-12-07 08:15:50', '693529a6455e6.png', 'UDO24001231', 0, NULL, 0, NULL, NULL, '2025-12-07 08:15:50', NULL, NULL, '', '', NULL),
(12, 'midou', 'moussa', 'midou@gmail.com', '90999988', NULL, '$2y$10$Gr5uBhv7QR5eIaaYJSNE9O02PocZZhsd8CW8g127HqkiYkFee.3pO', 'enseignant', '2025-12-09 11:08:41', 'p_6937f528b1575.png', NULL, 0, '5dadcd8f56cea067f735fc203bca99a312c2b5a9c2442ffe4f6303c21024cf88', 0, '411493', '2025-12-09 10:23:41', '2025-12-09 11:08:41', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `user_logs`
--

DROP TABLE IF EXISTS `user_logs`;
CREATE TABLE IF NOT EXISTS `user_logs` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_log`),
  KEY `id_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
