# Projet Interdisciplinaire IRT2 - Groupe n°3
## La Boîte à Composants - Magasin éléctronique du campus

Réalisé dans le cadre du bachelier **INFORMATIQUE** en **orientation réseaux & télécommunications** :
- Deux développeurs
- Deux sécurités

## Table des matières

- [Présentation](#présentation)
- [Contexte](#contexte)
- [Fonctionnalités](#fonctionnalités)
- [Architecture technique](#architecture-technique)
- [Équipe et contributions](#équipe-et-contributions)
  - [Groupe n°3](#groupe-n3)
- [Prérequis](#prérequis)
  - [Application web](#application-web)
  - [Infrastructure](#infrastructure)
- [Installation](#installation)
  - [1. Cloner le dépôt](#1-cloner-le-dépôt)
  - [2. Préparer les dépendances](#2-préparer-les-dépendances)
  - [3. Importer la base de données](#3-importer-la-base-de-données)
  - [4. Configurer l'application](#4-configurer-lapplication)
  - [5. Déployer les fichiers](#5-déployer-les-fichiers)
  - [6. Lancer l'application](#6-lancer-lapplication)
- [Démarrage rapide](#démarrage-rapide)
- [Documentation](#documentation)
- [Licence](#licence)

## Présentation

La Boîte à Composants est une application web destinée à gérer le magasin électronique du campus. Elle permet de consulter le catalogue de composants, de préparer des commandes, de suivre leur historique et de gérer les réservations et les retraits.

Le projet vise à mettre en relation les besoins métier du magasinier avec une application simple, sécurisée et accessible depuis le réseau du campus.

## Contexte

Cette réalisation couvre à la fois le développement d'une application web et la mise en place de son infrastructure.

- **Application :** PHP avec architecture MVC
- **Base de données :** MariaDB / MySQL
- **Serveur web :** Linux Debian avec Apache
- **Infrastructure Microsoft :** Windows Server
- **Réseau :** configuration de VLAN, adressage IP et switch Alcatel
- **Modélisation :** MCD, MLD, diagramme de cas d'utilisation et séquence
- **Livrables :** documentation technique, scripts SQL, scripts réseau et bon de commande PDF

## Fonctionnalités

- Authentification des utilisateurs
- Consultation du catalogue de composants
- Gestion du panier
- Création et suivi des commandes
- Consultation de l'historique des commandes
- Réservation des composants lors de la validation
- Génération d'un bon de commande au format PDF
- Gestion du stock et des emplacements

## Architecture technique

```text
ProjetIRT2-Interdisciplinaire_G3/
├── app/
│   ├── index.php
│   ├── assets/
│   │   └── css/
│   ├── config/
│   ├── controllers/
│   ├── models/
│   └── views/
├── analyse/
│   ├── mcd/
│   ├── mld/
│   └── uml/
├── BD/
│   └── gestion_stock.sql
├── donnees/
│   └── sources/
├── docs/
│   ├── CDC/
│   └── reunions/
├── infra/
│   ├── Windows-Server/
│   ├── reseau/
│   │   ├── AD/
│   │   ├── Linux/
│   │   ├── Switch/
│   │   └── PlanLogique.png
│   └── ...
└── README.md

```

> L'application suit une séparation entre les contrôleurs, les modèles et les vues afin de faciliter la maintenance, l'évolution des fonctionnalités et la compréhension du code.

## Équipe et contributions

### Groupe n°3

| Rôle | Membre | Responsabilités principales |
|---|---|---|
| DEV n°2 | JADDAD Amr | Conception des diagrammes MCD, MLD, du diagramme de cas d'utilisation et séquence, participation à la conception de la base de données et aide au développement du code selon l'architecture MVC procédural |
| DEV n°2 | WALLET Olivier | Conception et gestion de la base de données, développement de la majorité des fonctionnalités applicatives en architecture MVC procédural |
| SECU n°2 | DELMETZ Giuliano | Installation et configuration du serveur Linux, notamment les services web, réseau et sécurisation |
| SECU n°1 | STEELANDT Bryan | Installation et configuration de Windows Server et configuration du switch Alcatel |

> Chaque membre contribue à un axe complémentaire du projet : développement applicatif, exploitation des données, sécurité système et infrastructure réseau.

## Prérequis

### Application web

- PHP 8.2 ou supérieur
- Serveur web Apache ou équivalent
- MariaDB ou MySQL
- Extension PHP PDO MySQL
- Navigateur web récent

### Infrastructure

- Serveur Linux Debian pour les services web et de base de données
- Windows Server pour les services Microsoft du réseau
- Accès administrateur aux équipements réseau
- Configuration DNS permettant d'utiliser le nom `projetinter.local`

## Installation

Les instructions suivantes décrivent une installation locale ou sur un serveur Linux Debian.

### 1. Cloner le dépôt

```bash
git clone <URL_DU_DEPOT>
cd ProjetIRT2-Interdisciplinaire_G3
```

### 2. Préparer les dépendances

```bash
sudo apt update
sudo apt install apache2 mariadb-server mariadb-client php php-mysql php-mbstring
```

Activer Apache si nécessaire :

```bash
sudo systemctl enable apache2
sudo systemctl start apache2
```

### 3. Importer la base de données

Créer la base et importer le script fourni :

```bash
mysql -u root -p
```

Puis dans MariaDB/MySQL :

```sql
CREATE DATABASE gestion_stock
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
EXIT;
```

Importer le fichier SQL :

```bash
mysql -u root -p gestion_stock < BD/gestion_stock.sql
```

### 4. Configurer l'application

Modifier [app/config/connexion.php](app/config/connexion.php) avec les paramètres correspondant à votre environnement :

```php
$host = "projetinter.local";
$port = "3307";
$dbname = "gestion_stock";
$username = "root";
$password = "";
```

Pour une installation locale avec MariaDB sur le port 3306, adaptez également `$port` :

```php
$port = "3306";
```

### 5. Déployer les fichiers

Copier le dossier `app` dans le répertoire servi par Apache, par exemple :

```bash
sudo cp -R app /var/www/html/boite-a-composants
sudo chown -R www-data:www-data /var/www/html/boite-a-composants
```

### 6. Lancer l'application

Accéder à l'application depuis un navigateur :

```text
http://<adresse-du-serveur>/boite-a-composants/
```

Si l'application est installée directement dans le dossier racine du serveur web, elle peut être ouverte à partir de son URL locale correspondante.

## Démarrage rapide

```bash
sudo systemctl status apache2
sudo systemctl status mariadb
mysql -u root -p -e "USE gestion_stock; SHOW TABLES;"
```

## Documentation

La documentation technique du projet est disponible dans les dossiers suivants :

- `analyse/` : modèles de données et diagrammes UML
- `BD/` : script d'installation de la base de données
- `docs/` : cahier des charges et comptes rendus
- `infra/` : documentation des serveurs Linux, Windows Server, VLAN et switch

## Licence

Ce projet est réalisé dans un cadre pédagogique. Aucune licence open source n'est encore définie.

Avant toute diffusion publique, toute redistribution ou toute réutilisation commerciale, une licence devra être ajoutée et validée par l'équipe du projet.
