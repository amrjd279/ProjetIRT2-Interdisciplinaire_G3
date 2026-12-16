# Architecture et Configuration Windows Server
**Projet :** La Boîte à Composants (Magasin électronique du campus)  
**Domaine Active Directory :** `projet.lan` (`PROJET`)  
**Serveur principal :** `SERVEUR-PROJET`

---

## 1. Structure Active Directory (OU & Comptes)

L'annuaire est segmenté par département métier afin de faciliter l'administration, la délégation et l'application ciblée des stratégies de groupe (GPO).

### Arborescence des Unités d'Organisation (OU)
* `projet.lan`
  * `BoiteAComposants`
    * **`Groupes`** : Groupes globaux et locaux de domaine (modèle AGDLP).
    * **`Ordinateurs`** :
      * `GUI` *(Guichet)* : `Fixes`, `Partages`, `Portables`
      * `RES` *(Réserve)* : `Fixes`, `Partages`, `Portables`
      * `TEC` *(Techniciens)* : `Fixes`, `Partages`, `Portables`
    * **`Utilisateurs`** :
      * `GUI` *(Personnel du guichet)*
      * `RES` *(Magasiniers / Réserve)*
      * `TEC` *(Techniciens du bureau)*

### Sécurisation des accès physiques
* **Comptes nominatifs :** Chaque membre du personnel dispose de son propre compte utilisateur, même lorsqu'il travaille sur un poste partagé (traçabilité des actions).
* **Restriction de station (`LogonWorkstations`) :** Chaque utilisateur est limité aux postes de son propre service (fixes, partagés et portables de son département). Un utilisateur `GUI` ne peut pas ouvrir de session sur un poste `RES` ou `TEC`.

---

## 2. Gestion des Droits (Modèle AGDLP)

Pour garantir la maintenabilité et la sécurité, les permissions suivent la méthodologie **AGDLP** (*Account $\rightarrow$ Global Group $\rightarrow$ Domain Local Group $\rightarrow$ Permission*) :

1. **Comptes (`A`) $\rightarrow$ Groupes Globaux (`GG`) :**
   * `GG_GUI` : Utilisateurs du guichet
   * `GG_RES` : Utilisateurs de la réserve
   * `GG_TEC` : Utilisateurs techniciens
2. **Groupes Globaux (`GG`) $\rightarrow$ Groupes Locaux de Domaine (`GL`) :**
   * `GL_Dossiers_Lecture` (contient `GG_TEC`, `GG_RES`)
   * `GL_Dossiers_Modification` (contient `GG_GUI`)
   * `GL_Stock_Commentaires_Internes` (contient uniquement le personnel interne : `GG_GUI`, `GG_RES`, `GG_TEC`)
3. **Groupes Locaux (`GL`) $\rightarrow$ Permissions NTFS :** Appliquées directement sur les dossiers du serveur de fichiers.

---

## 3. Serveur de Fichiers et Partages Réseau

### A. Stockage Commun (`G:`)
* **Chemin local :** `C:\Stockage` | **Partage SMB :** `\\SERVEUR-PROJET\Stockage`
* **Montage :** Automatique via GPO sur la lettre **`G:`** pour `GG_GUI`, `GG_RES` et `GG_TEC`.
* **Arborescence et permissions NTFS :**
  * `C:\Stockage` *(Racine)* : Lecture / Parcours pour les groupes autorisés afin de traverser l'arborescence.
  * `C:\Stockage\Dossiers` :
    * `GL_Dossiers_Modification` : **Modification** (création/gestion des dossiers et bons).
    * `GL_Dossiers_Lecture` : **Lecture et exécution** (consultation des demandes depuis le bureau ou la réserve).
  * `C:\Stockage\Commentaires` :
    * `GL_Stock_Commentaires_Internes` : **Modification / Lecture** selon le rôle interne. **Héritage désactivé** et strictement interdit aux demandeurs/étudiants (confidentialité des notes internes sur le stock et les fournisseurs).

### B. Dossiers Personnels (`H:`)
* **Chemin local :** `C:\Compte\<login>` | **Partage SMB :** `\\SERVEUR-PROJET\Compte\<login>`
* **Configuration :** Attribué via l'attribut Active Directory `HomeDirectory` et `HomeDrive` (`H:`) par script PowerShell.
* **Sécurité NTFS :** Héritage coupé sur chaque dossier personnel. Seuls l'utilisateur concerné (`Modify`), `Administrators` (`FullControl`) et `SYSTEM` (`FullControl`) ont accès au dossier.

---

## 4. Stratégies de Groupe (GPO)

* **`GPO_Environnement_Metier` :**
  * Mappage automatique du lecteur réseau **`G:`** (`\\SERVEUR-PROJET\Stockage`) avec ciblage au niveau de l'élément (*Item-Level Targeting*) sur les groupes `GG_GUI`, `GG_RES` et `GG_TEC`.
* **`GPO_BUREAU` :**
  * Restriction de l'accès Bureau à distance (**RDP**) : refus d'ouverture de session à distance pour les utilisateurs standards, accès réservé aux administrateurs.
* **GPO par département (`GPO_PC_GUI`, `GPO_PC_RES`, `GPO_PC_TEC`) :**
  * Configuration et sécurisation des postes clients selon leur service d'appartenance.

---

## 5. Réseau, DHCP, DNS et Impression

* **DHCP :**
  * Étendues réseau distinctes par service (ex. `192.168.20.0` pour `GUI_Reseau`, `192.168.40.0` pour `TEC`, etc.).
  * Réservations d'adresses IP fixes pour les équipements critiques (ex. `[192.168.40.20] Imprimante_TEC`).
* **DNS :**
  * Zone directe `projet.lan` intégrée à Active Directory et sécurisation par **DNSSEC**.
* **Serveur d'impression (`Print and Document Services`) :**
  * Gestion centralisée via **Print Management** sur `SERVEUR-PROJET`.
  * **Isolation par service :** Sur chaque imprimante partagée (ex. `Imprimante_GUI`), suppression du droit *Print* pour `Everyone` et attribution exclusive du droit **Print (Allow)** au groupe du service concerné (`GG_GUI`).

---

## 6. Préparation à l'intégration de la Base de Données Linux

L'infrastructure Windows Server est prête à cohabiter avec le futur serveur de base de données sous Linux :
* **Continuité de service :** Les données et dossiers étant centralisés sur le réseau, un poste en panne au magasin peut être remplacé par un poste du bureau sans perte d'information.
* **Séparation des rôles applicatifs (SQL) :**
  * `gui` : Consultation de la disponibilité réelle des stocks, suivi des dossiers et édition des bons de sortie.
  * `res` : Consultation des préparations à effectuer, mise à jour des réservations et validation des retraits effectifs.
  * `tec` : Consultation des demandes et proposition de références alternatives.
  * `demandeur` : Consultation restreinte à ses propres demandes et validation des propositions alternatives.