# Magasin électronique « La Boîte à Composants »

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MariaDB](https://img.shields.io/badge/MariaDB-11.4-003545?logo=mariadb&logoColor=white)](https://mariadb.org/)
[![HTML](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)](https://developer.mozilla.org/docs/Web/HTML)
[![CSS](https://img.shields.io/badge/CSS3-1572B6?logo=css&logoColor=white)](https://developer.mozilla.org/docs/Web/CSS)

Application web de gestion des demandes de composants électroniques destinée aux groupes de clients d’un magasin universitaire.

Ce projet interdisciplinaire IRT2 couvre :

- l’étude des besoins et la modélisation ;
- une application web PHP structurée en MVC ;
- une base de données MariaDB ;
- les serveurs Linux et Windows Server ;
- Active Directory, les GPO, DNS, DHCP et les partages réseau ;
- les VLAN et la configuration d’un switch ;
- la sauvegarde et la sécurisation des services.

---

## Sommaire

- [Objectifs](#objectifs)
- [Fonctionnalités](#fonctionnalités)
- [Utilisateurs et rôles](#utilisateurs-et-rôles)
- [Parcours fonctionnels](#parcours-fonctionnels)
- [Architecture](#architecture)
- [Stack technique](#stack-technique)
- [Structure du dépôt](#structure-du-dépôt)
- [Modèle de données](#modèle-de-données)
- [Routes de l’application](#routes-de-lapplication)
- [Infrastructure réseau](#infrastructure-réseau)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Configuration](#configuration)
- [Démarrage](#démarrage)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Sauvegarde](#sauvegarde)
- [Diagrammes et documents](#diagrammes-et-documents)
- [Équipe](#équipe)
- [Sécurité](#sécurité)
- [Tests et validation](#tests-et-validation)
- [Dépannage](#dépannage)
- [Conventions](#conventions)
- [Évolutions envisagées](#évolutions-envisagées)

---

## Objectifs

« La Boîte à Composants » vise à remplacer les demandes informelles de composants par un processus numérique traçable.

Les objectifs principaux sont :

- rechercher rapidement les composants disponibles ;
- déposer une demande depuis un panier ;
- gérer les quantités en stock, réservées et disponibles ;
- proposer une solution de remplacement lorsqu’un stock est insuffisant ;
- limiter le nombre de commandes simultanées d’un groupe ;
- suivre les décisions du magasinier ;
- conserver l’historique des opérations ;
- centraliser les utilisateurs, les groupes, les composants et les documents ;
- intégrer l’application à une infrastructure Active Directory et réseau.

## Fonctionnalités

### Application web

- authentification par adresse électronique et mot de passe ;
- gestion des sessions PHP ;
- redirection automatique des utilisateurs non connectés ;
- régénération de l’identifiant de session après connexion ;
- jeton CSRF pour les opérations sensibles ;
- contrôle d’accès par rôle ;
- catalogue des composants ;
- recherche par référence ou libellé ;
- filtre par famille ;
- affichage du stock disponible ;
- panier géré en session ;
- ajout, modification, suppression et vidage du panier ;
- demande standard ;
- demande de remplacement total ;
- demande de remplacement partiel ;
- vérification du stock au moment de l’ajout et de la validation ;
- création transactionnelle des commandes ;
- verrouillage des utilisateurs, groupes et composants ;
- limite de cinq commandes actives par groupe ;
- suivi des états de commande ;
- tableau de bord avec statistiques ;
- historique des commandes ;
- journal des actions ;
- versions successives des commandes ;
- pages réservées aux clients ;
- gestion des erreurs et des confirmations.

### Base de données

- clés primaires et étrangères ;
- données UTF-8 ;
- tables séparées pour les utilisateurs, groupes, composants, commandes et statuts ;
- références et libellés enregistrés dans les lignes de commande ;
- suivi des réservations ;
- stockage des documents associés ;
- gestion des versions de commande ;
- journalisation des actions ;
- contraintes d’unicité sur les adresses électroniques et les références.

### Infrastructure

- domaine Active Directory `projet.lan` ;
- arborescence d’unités d’organisation ;
- comptes, groupes globaux et groupes locaux de domaine ;
- modèle de droits AGDLP ;
- lecteurs réseau ;
- dossiers personnels ;
- GPO selon les services ;
- restrictions RDP ;
- DNS, DHCP, DNSSEC et NTP ;
- serveur d’impression ;
- VLAN de 10 à 50 ;
- configuration SSH avec authentification locale ;
- pare-feu Linux ;
- sauvegarde des données applicatives ;
- partage Linux/Windows via Samba/CIFS.

## Utilisateurs et rôles

### Client

Le client représente un étudiant ou un membre d’un groupe demandeur.

Il peut :

- consulter le catalogue ;
- ajouter des composants au panier ;
- demander un remplacement ;
- valider une commande ;
- consulter les commandes de son groupe ;
- suivre les statistiques et l’historique ;
- gérer uniquement les données liées à son profil et à son groupe.

### Magasinier

Le magasinier représente le personnel chargé de la réserve.

Il dispose des droits applicatifs associés à son rôle, dont :

- consultation des demandes ;
- préparation des composants ;
- traitement des propositions ;
- validation ou refus des demandes ;
- réception effective des retraits ;
- mise à jour des réservations.

> La logique métier conserve les rôles `CLIENT` et `MAGASINIER` dans la table `utilisateurs`. Les permissions Windows complémentaires sont décrites dans la documentation Active Directory du dossier `infra/`.

## Parcours fonctionnels

### Connexion

1. L’utilisateur saisit son adresse électronique et son mot de passe.
2. L’application recherche l’utilisateur via une requête préparée.
3. Le mot de passe est vérifié avec `password_verify()`.
4. La session est régénérée.
5. Les informations essentielles de l’utilisateur sont enregistrées en session.
6. L’utilisateur est redirigé vers la page d’accueil.

### Création d’une demande

1. Le client consulte le catalogue.
2. Il recherche une référence ou sélectionne une famille.
3. Il indique la quantité souhaitée.
4. L’application vérifie les droits, le CSRF et le stock disponible.
5. Si le stock est suffisant, une ligne standard est créée.
6. Si le stock est insuffisant :
   - une demande totale peut remplacer intégralement la référence ;
   - une demande partielle peut combiner une quantité disponible et une quantité remplacée ;
   - une demande sans quantité disponible n’est pas proposée en remplacement partiel.
7. Le panier est mis à jour en session.
8. Le client vérifie son panier.
9. L’application confirme les identifiants, le groupe, le contenu et le stock.
10. Une transaction SQL verrouille les données concernées.
11. La commande, sa première version, ses lignes et son historique sont enregistrés.
12. La commande est créée dans l’état `EN_ATTENTE_MAGASINIER`.
13. Les modifications sont validées ou annulées en cas d’erreur.

### Suivi d’une commande

La commande progresse parmi les états suivants :

| État | Signification |
|---|---|
| `EN_ATTENTE_MAGASINIER` | La demande attend le traitement du magasinier |
| `EN_ATTENTE_CLIENT` | Une modification ou une proposition attend une réponse du client |
| `ACCEPTEE` | La demande a été acceptée |
| `REFUSEE` | La demande a été refusée |
| `RECEPTIONNEE` | Le retrait effectif a été enregistré |

Un groupe ne peut pas dépasser cinq commandes dont le statut est `EN_ATTENTE_MAGASINIER`, `EN_ATTENTE_CLIENT` ou `ACCEPTEE`.

## Architecture

### Vue d’ensemble

```text
Navigateur
   │
   ▼
index.php
Routeur et contrôle de session
   │
   ├── Contrôleurs ──► Validation HTTP / CSRF / droits
   │        │
   │        └────────► Modèles ──► PDO ──► MariaDB
   │
   └── Vues PHP ──► HTML / CSS
```

### Point d’entrée

[app/index.php](app/index.php) constitue le point d’entrée unique.

Ses responsabilités sont :

- démarrer la session ;
- charger la connexion PDO ;
- déclarer les routes autorisées ;
- récupérer la page demandée ;
- empêcher les routes inconnues ;
- générer un jeton CSRF ;
- protéger les pages privées ;
- initialiser le panier des clients ;
- charger le contrôleur correspondant.

### Contrôleurs

Les contrôleurs se trouvent dans [app/controllers/](app/controllers/).

| Contrôleur | Responsabilité |
|---|---|
| `authController.php` | Connexion et déconnexion |
| `accueilController.php` | Tableau de bord et statistiques |
| `catalogueController.php` | Recherche et demandes de composants |
| `panierController.php` | Gestion du panier et confirmation |
| `commandeController.php` | Affichage des commandes |
| `historiqueController.php` | Affichage de l’historique |

### Modèles

Les modèles se trouvent dans [app/models/](app/models/).

| Modèle | Responsabilité |
|---|---|
| `utilisateurModel.php` | Recherche des utilisateurs et des groupes |
| `composantModel.php` | Catalogue, familles, références et stocks |
| `panierModel.php` | Panier, confirmations et validations |
| `commandeModel.php` | Règles métier, transactions, versions et historique |

### Vues

Les vues se trouvent dans [app/views/](app/views/).

Chaque vue gère l’affichage des données préparées par son contrôleur. [app/views/layoutView.php](app/views/layoutView.php) fournit l’enveloppe commune contenant l’en-tête, la navigation et le contenu principal.

## Stack technique

### Développement

| Composant | Technologie |
|---|---|
| Langage | PHP |
| Base de données | MariaDB / MySQL |
| Accès SQL | PDO |
| Interface | HTML5, CSS3 |
| Serveur web | Apache, Nginx ou PHP built-in |
| Architecture | MVC |
| Format des données | SQL, CSV |

### Infrastructure

| Domaine | Éléments |
|---|---|
| Serveur système | Linux |
| Serveur Windows | Windows Server |
| Annuaire | Active Directory |
| Groupes et droits | GPO, AGDLP, NTFS |
| Réseau | VLAN, DHCP, DNS, NTP |
| Switch | Alcatel-Lucent / mode réseau documentaire |
| Pare-feu | `firewalld` |
| Serveur web Linux | Apache HTTP Server |
| Base Linux | MariaDB |
| Sauvegarde | `tar`, montage disque, `cron` |
| Interopérabilité | Samba/CIFS |

## Structure du dépôt

```text
.
├── analyse/
│   ├── mcd/                         # Modèle Conceptuel des Données
│   ├── mld/                         # Modèle Logique des Données
│   └── uml/                         # Diagramme de cas d’utilisation
├── app/
│   ├── assets/css/                  # Feuilles de styles
│   ├── config/connexion.php         # Configuration PDO
│   ├── controllers/                 # Contrôleurs MVC
│   ├── models/                      # Accès aux données et règles métier
│   ├── views/                       # Vues HTML/PHP
│   └── index.php                    # Routeur et point d’entrée
├── BD/
│   └── gestion_stock.sql            # Schéma et données MariaDB
├── donnees/
│   └── sources/
│       ├── composants.csv
│       ├── employes.csv
│       └── materiel.csv
├── docs/
│   ├── CDC/                         # Cahier des charges
│   └── reunions/                    # Comptes rendus
├── infra/
│   ├── reseau/
│   │   ├── AD/                      # Configuration Active Directory
│   │   ├── Linux/                   # Apache, base, firewall, sauvegardes
│   │   └── Switch/                  # Commandes de configuration
│   └── Windows-Server/              # Configuration Windows Server
└── README.md
```

## Modèle de données

Le script [BD/gestion_stock.sql](BD/gestion_stock.sql) crée la base `gestion_stock`, ses données de démonstration et ses contraintes.

### Tables principales

| Table | Rôle |
|---|---|
| `utilisateurs` | Comptes, rôles et appartenances aux groupes |
| `groupes` | Groupes demandeurs |
| `composants` | Catalogue, stocks et emplacements |
| `commandes` | Commandes et statuts courants |
| `statuts` | États possibles des commandes |
| `versions_commande` | Versions successives d’une commande |
| `lignes_commande` | Composants, références, quantités et types |
| `reservations` | Réservations liées aux lignes |
| `historique_commandes` | Journal des actions |
| `documents_commande` | Liens vers les documents associés |

### Relations principales

```text
groupes 1 ─── * utilisateurs
groupes 1 ─── * commandes
utilisateurs 1 ─── * commandes
statuts 1 ─── * commandes
commandes 1 ─── * versions_commande
versions_commande 1 ─── * lignes_commande
composants 1 ─── * lignes_commande
lignes_commande 1 ─── * reservations
commandes 1 ─── * documents_commande
commandes 1 ─── * historique_commandes
```

### Stocks

Chaque composant possède :

- un identifiant technique ;
- une référence unique ;
- un libellé ;
- une famille ;
- une quantité physique ;
- une quantité réservée ;
- un emplacement.

La quantité disponible est calculée en appliquant cette règle :

```text
quantité disponible = quantité en stock - quantité réservée
```

Les demandes standards utilisent uniquement les quantités disponibles. Les lignes de remplacement représentent une proposition ou une solution alternative enregistrée dans la commande.

## Routes de l’application

Toutes les routes passent par `index.php?page=...`.

| Page | Route | Contrôleur | Accès |
|---|---|---|---|
| Accueil | `index.php?page=accueil` | `accueilController.php` | Tous les utilisateurs connectés |
| Catalogue | `index.php?page=catalogue` | `catalogueController.php` | Tous les utilisateurs connectés |
| Panier | `index.php?page=panier` | `panierController.php` | Rôle `CLIENT` |
| Commandes | `index.php?page=commande` | `commandeController.php` | Tous les utilisateurs connectés |
| Historique | `index.php?page=historique` | `historiqueController.php` | Tous les utilisateurs connectés |
| Connexion | `index.php?page=login` | `authController.php` | Utilisateur déconnecté |
| Déconnexion | `index.php?page=logout` | `authController.php` | Utilisateur connecté |

Toute page inconnue est ramenée à la page d’accueil. Toute page privée redirige vers la connexion si aucune session utilisateur n’existe.

## Infrastructure réseau

### Domaine Windows

La documentation utilise les éléments suivants :

- domaine : `projet.lan` ;
- NetBIOS : `PROJET` ;
- serveur principal : `SERVEUR-PROJET` ;
- partage de stockage : `\\SERVEUR-PROJET\Stockage` ;
- partage des dossiers personnels : `\\SERVEUR-PROJET\Compte\<login>` ;
- lettre réseau commune : `G:` ;
- lettre des dossiers personnels : `H:`.

Les utilisateurs sont regroupés selon les services GUI, RES et TEC. Les permissions sont organisées selon le modèle AGDLP :

```text
Compte → Groupe global → Groupe local de domaine → Permission
```

Exemples de groupes :

- `GG_GUI` : personnel du guichet ;
- `GG_RES` : personnel de la réserve ;
- `GG_TEC` : techniciens ;
- groupes locaux pour la lecture, la modification et les commentaires internes.

### VLAN

La configuration disponible dans le dépôt répartit les équipements en cinq VLAN :

| VLAN | Réseau | Objectif documentaire |
|---|---|---|
| 10 | `192.168.10.0/24` | Infrastructure / DHCP / DNS |
| 20 | `192.168.20.0/24` | Service GUI |
| 30 | `192.168.30.0/24` | Réseau du magasin |
| 40 | `192.168.40.0/24` | Service TEC |
| 50 | `192.168.50.0/24` | VLAN réseau complémentaire |

L’adresse du routeur configurée sur chaque VLAN est `192.168.<id>.254`.

### Pare-feu Linux

Les accès documentés sont :

| Service | Port | Protocole |
|---|---|---|
| HTTP | 80 | TCP |
| HTTPS | 443 | TCP |
| SSH | 22 | TCP |
| DNS | 53 | TCP/UDP |
| NTP | 123 | UDP |
| MariaDB | 3306 | TCP |
| DHCP client | 68 | UDP |

Les services non nécessaires doivent rester désactivés ou bloqués. MariaDB ne doit pas être exposé directement à Internet.

## Prérequis

### Pour l’application

- PHP 8.2 ou supérieur ;
- extension PHP `pdo_mysql` ;
- MariaDB 11 ou équivalent MySQL ;
- Apache 2.4, Nginx ou serveur PHP intégré ;
- navigateur web moderne ;
- accès réseau au serveur MariaDB.

### Pour l’infrastructure

- Windows Server avec rôle Active Directory Domain Services ;
- postes Windows configurés pour rejoindre le domaine ;
- Linux avec Apache, PHP, MariaDB, `firewalld` et Samba selon les rôles ;
- switch compatible avec les commandes VLAN du dépôt ;
- stockage supplémentaire pour les sauvegardes ;
- droits administrateur sur les services concernés.

## Installation

### 1. Cloner le dépôt

```bash
git clone https://github.com/amrjd279/ProjetIRT2-Interdisciplinaire_G3.git
cd ProjetIRT2-Interdisciplinaire_G3
```

### 2. Préparer PHP

#### Linux

Pour une distribution Red Hat/Fedora compatible :

```bash
sudo dnf install httpd mariadb-server php php-fpm php-mysqlnd php-mbstring php-xml php-gd php-curl php-zip -y
```

Activez Apache et MariaDB :

```bash
sudo systemctl enable --now httpd
sudo systemctl enable --now mariadb
sudo systemctl enable --now php-fpm
```

Vérifiez PDO :

```bash
php -m | grep -i pdo
php -m | grep -i mysql
```

#### Windows

Installez PHP et Apache/MariaDB via l’environnement retenu pour le projet, puis vérifiez que :

- `pdo_mysql` est activé ;
- Apache peut servir le dossier `app/` ;
- MariaDB est accessible ;
- PHP autorise les sessions ;
- les fichiers sont accessibles en lecture.

### 3. Déployer l’application

Pour le serveur PHP intégré :

```bash
php -S 0.0.0.0:8000 -t app
```

Pour Apache sous Linux, copiez ou liez le contenu de [app/](app/) dans l’emplacement web autorisé :

```bash
sudo mkdir -p /var/www/html/boite-composants
sudo cp -a app/. /var/www/html/boite-composants/
sudo chown -R apache:apache /var/www/html/boite-composants
```

Avec Apache, testez aussi les permissions PHP sur les dossiers temporaires et les paramètres de session.

### 4. Créer la base

Créez une base UTF-8 :

```sql
CREATE DATABASE gestion_stock
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Importez le script SQL :

```bash
mysql -h 127.0.0.1 -P 3307 -u root -p gestion_stock < BD/gestion_stock.sql
```

Le script contient également des données de démonstration pour permettre les premiers essais.

### 5. Créer un utilisateur SQL dédié

En environnement local ou de formation, un compte SQL limité est préférable à `root`.

```sql
CREATE USER 'stock_user'@'localhost'
IDENTIFIED BY 'mot_de_passe_a_definir';

GRANT SELECT, INSERT, UPDATE, DELETE
ON gestion_stock.*
TO 'stock_user'@'localhost';

FLUSH PRIVILEGES;
```

En production, adaptez les privilèges selon les opérations réellement nécessaires.

## Configuration

### Connexion PDO

Le fichier [app/config/connexion.php](app/config/connexion.php) contient actuellement :

```php
$host = "projetinter.local";
$port = "3307";
$dbname = "gestion_stock";
$username = "root";
$password = "";
```

Ces valeurs correspondent à l’environnement du projet mais ne doivent pas être utilisées telles quelles en production.

Pour une machine locale :

```php
$host = "127.0.0.1";
$port = "3307";
$dbname = "gestion_stock";
$username = "stock_user";
$password = "mot_de_passe_a_definir";
```

La résolution du nom `projetinter.local` doit être assurée par DNS ou dans le fichier hosts du poste.

### Configuration PHP recommandée

Vérifiez au minimum :

```text
session.use_cookies = 1
session.use_strict_mode = 1
session.cookie_httponly = 1
session.cookie_secure = 1
```

Activez HTTPS avant de valider `session.cookie_secure = 1`.

### Configuration Apache

Les règles Apache doivent autoriser :

- HTTP sur le port 80 ;
- HTTPS sur le port 443 ;
- PHP via `php-fpm` ou le module PHP ;
- l’accès au dossier public ;
- l’interdiction des accès directs aux fichiers de configuration si nécessaire.

### Configuration DNS

Associez le serveur au domaine prévu et ajoutez les enregistrements nécessaires pour :

- le serveur applicatif ;
- `SERVEUR-PROJET` ;
- les services Active Directory ;
- le serveur de base de données.

### Configuration du switch

Les commandes documentées dans [infra/reseau/Switch/Commande_switch.txt](infra/reseau/Switch/Commande_switch.txt) montrent :

- la création des VLAN 10, 20, 30, 40 et 50 ;
- les adresses des interfaces VLAN ;
- SSH local ;
- les délais de session ;
- la désactivation de FTP, Telnet, HTTP et SNMP ;
- le port-security ;
- DHCP snooping ;
- le relais DHCP ;
- NTP ;
- la sauvegarde de la configuration.

À appliquer seulement sur le matériel correspondant et après vérification des ports physiques.

## Démarrage

### Serveur PHP intégré

Depuis la racine du dépôt :

```bash
php -S localhost:8000 -t app
```

Ouvrez :

```text
http://localhost:8000
```

### Apache

Placez [app/](app/) comme document root ou définissez un virtual host vers ce dossier.

Exemple conceptuel :

```text
DocumentRoot=/var/www/html/boite-composants
ServerName=projetinter.local
```

Redémarrez Apache après modification :

```bash
sudo systemctl restart httpd
```

## Comptes de démonstration

Le fichier SQL contient deux comptes de démonstration :

| Rôle | Groupe | Adresse |
|---|---|---|
| Client | Groupe 01 | `client@test.local` |
| Magasinier | Aucun | `magasinier@test.local` |

Le mot de passe initial n’est pas reproduit ici afin d’éviter de publier un secret inutilement exploitable.

Avant toute démonstration ou mise en production :

1. changez ou réinitialisez les mots de passe ;
2. supprimez les comptes inutilisés ;
3. créez les comptes réels ;
4. remplacez les adresses de test ;
5. n’utilisez pas les exemples comme compte administrateur.

## Sauvegarde

### Sauvegarde des fichiers web

Le script Linux prévoit une archive quotidienne de `/var/www/intranet` et `/var/www/extranet`.

Le script est prévu pour :

- vérifier le montage du disque de sauvegarde ;
- vérifier l’existence des sources ;
- créer une archive `tar.gz` horodatée ;
- écrire le résultat dans un journal ;
- supprimer une archive incomplète en cas d’échec.

Pour l’activer :

```bash
sudo chmod +x /chemin/vers/Script_backup
sudo crontab -e
```

Puis planifiez :

```text
0 2 * * * /chemin/vers/Script_backup
```

### Sauvegarde de MariaDB

Export manuel recommandé :

```bash
mysqldump -h 127.0.0.1 -P 3307 -u root -p gestion_stock \
  > gestion_stock_$(date +%Y-%m-%d).sql
```

La sauvegarde doit être stockée sur un volume séparé des données, protégée par des droits restreints et testée régulièrement par restauration.

### Sauvegarde des fichiers Windows

Les dossiers personnels et le stockage commun sont situés sur le serveur Windows. Ils doivent être inclus dans la stratégie de sauvegarde du serveur, notamment :

- `C:\Stockage` ;
- `C:\Compte` ;
- les documents liés aux bons de commande ;
- les dossiers Active Directory pertinents ;
- la base de données MariaDB si elle reste sur Linux.

## Diagrammes et documents

### Conception

- [Modèle Conceptuel des Données](analyse/mcd/MCD-ProjetInterdisciplinaire_G3-01%20-%20MCD.drawio.png)
- [Modèle Logique des Données](analyse/mld/MLD-ProjetInterdisciplinaire_G3-02%20-%20MLD.drawio.png)
- [Diagramme de cas d’utilisation](analyse/uml/UseCase-ProjetInterdisciplinaire_G3-03%20-%20Use%20Case.drawio.png)

### Réseau

- [Plan logique](infra/reseau/PlanLogique.png)
- [Plan d’adressage IP](infra/reseau/Plan_adressage_ip.png)
- [Plan d’adressage VLAN](infra/reseau/Plan_Adressage_VLAN.xlsx)
- [Configuration des switches](infra/reseau/Switch/Commande_switch.txt)
- [Schéma réseau Draw.io](infra/reseau/La%20Bo%C3%AEte%20%C3%A0%20Composants.drawio)

### Systèmes

- [Configuration Windows Server](infra/Windows-Server/plan_de_configuration_windows_server_la_bo_te_composants.md)
- [Commandes Linux](infra/reseau/Linux/ListeCommande)
- [Configuration du pare-feu Linux](infra/reseau/Linux/Securisation/Firewall%20Configuration%20linxu)
- [Sauvegarde Linux](infra/reseau/Linux/Backups/commands%20backup)
- [Script de sauvegarde](infra/reseau/Linux/Backups/Script_backup)
- [Documentation Active Directory](infra/reseau/AD/Documentation_Configuration_AD_BoiteAComposants-v2.docx)

### Projet

- [Cahier des charges](docs/CDC/CDC-ProjetInterdisciplinaire_G3.pdf)
- [Compte rendu de réunion](docs/reunions/2026-12-14-reunion1.md)

## Équipe

### Groupe 3 – Développement

| Élève | Contributions principales |
|---|---|
| Jaddad Amr | MCD, MLD, diagramme de cas d’utilisation, participation au développement MVC et à la base de données |
| Wallet Olivier | Base de données et majorité du développement MVC |
| Delmetz Giuliano | Configuration Linux |
| Steelandt Bryan | Windows Server, configuration des switches et fonctions PHP |

## Sécurité

### Mesures présentes

- mots de passe hachés dans la base ;
- vérification avec `password_verify()` ;
- requêtes préparées avec PDO ;
- jeton CSRF ;
- vérification des méthodes HTTP ;
- régénération de l’identifiant de session ;
- destruction de la session à la déconnexion ;
- contrôle des rôles ;
- validation des quantités et des paramètres ;
- échappement HTML ;
- transactions SQL ;
- verrouillage des utilisateurs, groupes et composants ;
- clés étrangères MariaDB ;
- limites sur les quantités entières ;
- gestion des routes inconnues.

### Mesures requises avant déploiement

- supprimer les identifiants et mots de passe exposés dans les fichiers de configuration ;
- utiliser des mots de passe uniques ;
- créer un utilisateur MariaDB dédié ;
- appliquer le principe du moindre privilège ;
- activer HTTPS ;
- sécuriser les cookies de session ;
- limiter l’exposition de MariaDB ;
- fermer les services réseau inutiles ;
- renouveler les secrets de l’environnement ;
- mettre en place les sauvegardes ;
- tester les restaurations ;
- ajouter des journaux applicatifs ;
- retirer les données de démonstration ;
- réaliser une revue des droits NTFS et Active Directory ;
- appliquer les mises à jour système ;
- restreindre les accès SSH ;
- protéger les fichiers hors du document root.

> Certains fichiers d’infrastructure contiennent des données de laboratoire ou des mots de passe historiques. Ils ne doivent pas être utilisés en production. Tous les secrets contenus dans un dépôt doivent être remplacés si le dépôt est partagé.

## Tests et validation

Le dépôt ne contient pas encore de suite de tests automatisés ni de fichier de dépendances PHP.

### Vérifications minimales

Avant chaque livraison :

1. vérifier le démarrage PHP ;
2. tester la connexion à MariaDB ;
3. importer le script SQL depuis une base vide ;
4. tester la connexion client ;
5. tester la connexion magasinier ;
6. tester la connexion invalide ;
7. tester la déconnexion ;
8. rechercher un composant ;
9. filtrer les familles ;
10. ajouter une ligne standard ;
11. ajouter une demande de remplacement ;
12. modifier une quantité ;
13. supprimer une ligne ;
14. vider le panier ;
15. valider une commande ;
16. dépasser la limite des cinq commandes ;
17. vérifier l’annulation d’une transaction ;
18. vérifier les contraintes des clés étrangères ;
19. vérifier les statuts ;
20. vérifier les sauvegardes et restaurations.

### Points à automatiser plus tard

- tests unitaires des modèles ;
- tests d’intégration MariaDB ;
- tests de parcours HTTP ;
- tests CSRF ;
- tests de contrôle des rôles ;
- tests de concurrence sur les stocks ;
- tests de restauration ;
- tests des GPO ;
- tests des règles firewall ;
- tests de disponibilité du serveur.

## Dépannage

### Erreur de connexion à MariaDB

Vérifiez :

```bash
mysql -h 127.0.0.1 -P 3307 -u stock_user -p
```

Contrôlez ensuite :

- le nom d’hôte ;
- le port ;
- le nom de la base ;
- l’utilisateur ;
- le mot de passe ;
- les droits du compte SQL ;
- l’état du service MariaDB ;
- le firewall.

### Nom `projetinter.local` introuvable

Remplacez temporairement `$host` par `127.0.0.1` ou configurez correctement le DNS interne.

### Extension MySQL absente

Vérifiez :

```bash
php -m
```

Puis installez/activez `pdo_mysql`.

### Page blanche

Activez les erreurs PHP pour les essais locaux :

```ini
display_errors=On
error_reporting=E_ALL
```

Après les essais, désactivez l’affichage des erreurs sur une installation publique.

### Refus d’accès au panier

Seuls les utilisateurs dont le rôle est `CLIENT` peuvent accéder au panier. Vérifiez également que la session contient bien l’utilisateur.

### Stock insuffisant

Une demande standard est refusée si la quantité demandée dépasse la quantité disponible. Utilisez une demande de remplacement ou attendez une mise à jour du stock.

### Port 3307 indisponible

Le script SQL mentionne MariaDB sur `127.0.0.1:3307`. Vérifiez le port réel du serveur et harmonisez [app/config/connexion.php](app/config/connexion.php).

## Conventions

- PHP : programmation procédurale organisée en MVC ;
- variables et noms métier : français ;
- tables SQL : français ;
- identifiants techniques : `id_*` ;
- données SQL : requêtes préparées ;
- affichage : échappement HTML ;
- formulaires : jeton CSRF ;
- commandes : méthode POST ;
- redirections : méthode 303 lorsque approprié ;
- transactions : annulation complète en cas d’erreur ;
- statuts : noms techniques en majuscules ;
- rôles : `CLIENT` ou `MAGASINIER`.

## Évolutions envisagées

- interface administrateur complète ;
- génération effective des bons de commande au format PDF ;
- pièces jointes et documents associés ;
- journalisation centralisée ;
- notifications ;
- gestion avancée des réservations ;
- API REST ;
- authentification centralisée avec Active Directory ;
- tests automatisés ;
- conteneurisation ;
- CI/CD ;
- variables d’environnement pour tous les secrets ;
- tableaux de bord détaillés ;
- gestion des remplacements approuvés ;
- sauvegardes MariaDB automatisées ;
- audit des performances SQL.
