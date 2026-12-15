<?php

// Dossier où sont enregistrés les bons de commande
const DOSSIER_BONS = __DIR__ . "/../documents/bons";


// Recherche des bons de commande d'un groupe
function rechercherBonsParGroupe(PDO $pdo, int $idGroupe): array
{
    $sql = "SELECT d.id_document,
                   d.id_commande,
                   d.nom_fichier,
                   d.date_generation,
                   g.nom_groupe
            FROM documents_commande d
            INNER JOIN commandes c
                ON d.id_commande = c.id_commande
            INNER JOIN groupes g
                ON c.id_groupe = g.id_groupe
            WHERE c.id_groupe = :id_groupe
            AND d.type_document = 'BON_COMMANDE'
            ORDER BY d.date_generation DESC";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe
    ]);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


// Recherche de tous les bons de commande (magasinier)
function rechercherTousLesBons(PDO $pdo): array
{
    $sql = "SELECT d.id_document,
                   d.id_commande,
                   d.nom_fichier,
                   d.date_generation,
                   g.nom_groupe
            FROM documents_commande d
            INNER JOIN commandes c
                ON d.id_commande = c.id_commande
            INNER JOIN groupes g
                ON c.id_groupe = g.id_groupe
            WHERE d.type_document = 'BON_COMMANDE'
            ORDER BY d.date_generation DESC";

    $requete = $pdo->query($sql);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


// Recherche d'un bon par son identifiant (avec le groupe de la commande)
function rechercherBonParId(PDO $pdo, int $idDocument): ?array
{
    $sql = "SELECT d.id_document,
                   d.id_commande,
                   d.nom_fichier,
                   d.chemin_fichier,
                   c.id_groupe
            FROM documents_commande d
            INNER JOIN commandes c
                ON d.id_commande = c.id_commande
            WHERE d.id_document = :id_document";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_document" => $idDocument
    ]);

    $bon = $requete->fetch(PDO::FETCH_ASSOC);

    return $bon !== false ? $bon : null;
}


// Commandes acceptées qui n'ont pas encore de bon (magasinier)
function rechercherCommandesSansBon(PDO $pdo): array
{
    $sql = "SELECT c.id_commande,
                   c.date_creation,
                   g.nom_groupe
            FROM commandes c
            INNER JOIN statuts s
                ON c.id_statut = s.id_statut
            INNER JOIN groupes g
                ON c.id_groupe = g.id_groupe
            WHERE s.etat = 'ACCEPTEE'
            AND NOT EXISTS (
                SELECT 1
                FROM documents_commande d
                WHERE d.id_commande = c.id_commande
                AND d.type_document = 'BON_COMMANDE'
            )
            ORDER BY c.date_creation ASC";

    $requete = $pdo->query($sql);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


// Informations d'une commande pour le bon
function rechercherCommandePourBon(PDO $pdo, int $idCommande): ?array
{
    $sql = "SELECT c.id_commande,
                   c.date_creation,
                   g.nom_groupe,
                   u.nom,
                   u.prenom,
                   s.etat
            FROM commandes c
            INNER JOIN groupes g
                ON c.id_groupe = g.id_groupe
            INNER JOIN utilisateurs u
                ON c.id_utilisateur_createur = u.id_utilisateur
            INNER JOIN statuts s
                ON c.id_statut = s.id_statut
            WHERE c.id_commande = :id_commande";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_commande" => $idCommande
    ]);

    $commande = $requete->fetch(PDO::FETCH_ASSOC);

    return $commande !== false ? $commande : null;
}


// Lignes de la dernière version d'une commande
function rechercherLignesDerniereVersion(PDO $pdo, int $idCommande): array
{
    $sql = "SELECT l.reference_composant,
                   l.libelle_composant,
                   l.quantite,
                   co.emplacement
            FROM lignes_commande l
            INNER JOIN composants co
                ON l.id_composant = co.id_composant
            WHERE l.id_version = (
                SELECT v.id_version
                FROM versions_commande v
                WHERE v.id_commande = :id_commande
                ORDER BY v.numero_version DESC
                LIMIT 1
            )
            ORDER BY l.id_ligne";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_commande" => $idCommande
    ]);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


// Enregistrement du bon dans la table documents_commande
function enregistrerBon(PDO $pdo, int $idCommande, string $nomFichier, string $chemin): void
{
    $sql = "INSERT INTO documents_commande
                (id_commande, nom_fichier, chemin_fichier, type_document)
            VALUES
                (:id_commande, :nom_fichier, :chemin_fichier, 'BON_COMMANDE')";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_commande"    => $idCommande,
        "nom_fichier"    => $nomFichier,
        "chemin_fichier" => $chemin
    ]);
}


// Génération complète d'un bon : PDF sur le disque + ligne en base
// (à rappeler plus tard quand le magasinier accepte une commande)
function genererBonCommande(PDO $pdo, int $idCommande): bool
{
    require_once __DIR__ . "/pdfModel.php";

    $commande = rechercherCommandePourBon($pdo, $idCommande);

    if ($commande === null) {
        return false;
    }

    $lignes = rechercherLignesDerniereVersion($pdo, $idCommande);

    $pdf = creerPdfBonCommande($commande, $lignes);

    // Création du dossier si nécessaire
    if (!is_dir(DOSSIER_BONS)) {
        mkdir(DOSSIER_BONS, 0775, true);
    }

    $nomFichier = "bon_commande_" . $idCommande . "_" . date("Ymd_His") . ".pdf";
    $chemin = "documents/bons/" . $nomFichier;

    if (file_put_contents(DOSSIER_BONS . "/" . $nomFichier, $pdf) === false) {
        return false;
    }

    enregistrerBon($pdo, $idCommande, $nomFichier, $chemin);

    return true;
}