<?php

require_once __DIR__ . "/commandeModel.php";

/**
 * Recherche le groupe actuel d'un client connecté.
 *
 * Le groupe est déterminé en base, jamais à partir d'un paramètre GET.
 * Un client sans groupe obtient null.
 * Un utilisateur absent ou d'un autre rôle est refusé.
 */
function rechercherGroupeClientMesCommandes(
    PDO $pdo,
    int $idUtilisateur
): ?int {
    if ($idUtilisateur <= 0) {
        throw new DomainException("Accès non autorisé.");
    }

    $sql = "
        SELECT
            u.role,
            g.id_groupe
        FROM utilisateurs u
        LEFT JOIN groupes g
            ON g.id_groupe = u.id_groupe
        WHERE u.id_utilisateur = :id_utilisateur
    ";

    $requete = $pdo->prepare($sql);
    $requete->bindValue(
        ":id_utilisateur",
        $idUtilisateur,
        PDO::PARAM_INT
    );
    $requete->execute();

    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
    $requete->closeCursor();

    if (
        $utilisateur === false
        || $utilisateur["role"] !== "CLIENT"
    ) {
        throw new DomainException("Accès non autorisé.");
    }

    $idGroupe = (int) ($utilisateur["id_groupe"] ?? 0);

    return $idGroupe > 0 ? $idGroupe : null;
}

/**
 * Récupère la liste paginée de toutes les commandes du groupe
 * auquel appartient actuellement le client connecté.
 *
 * Les paramètres de recherche sont communs au modèle de commande.
 * Aucun identifiant de groupe n'est accepté en argument.
 * La liste est limitée à 20 commandes par page, sans limite globale.
 */
function recupererMesCommandes(
    PDO $pdo,
    int $idUtilisateur,
    int $numeroCommande = 0,
    int $idStatut = 0,
    string $tri = "recent",
    int $pageActuelle = 1
): array {
    // Contrôle de l'utilisateur et récupération de son groupe.
    $idGroupe = rechercherGroupeClientMesCommandes(
        $pdo,
        $idUtilisateur
    );

    // Contrôle des paramètres reçus du contrôleur.
    if (
        $numeroCommande < 0
        || $numeroCommande > 2147483647
        || $idStatut < 0
        || $idStatut > 2147483647
        || $pageActuelle < 1
        || !in_array($tri, ["recent", "ancien"], true)
    ) {
        throw new InvalidArgumentException(
            "Les critères de recherche sont invalides."
        );
    }

    // Récupération des statuts existants pour le formulaire.
    $statuts = recupererStatuts($pdo);

    // Un statut inexistant est assimilé à l'absence de filtre,
    // comme dans la liste des commandes du magasinier.
    $identifiantsStatuts = array_map(
        "intval",
        array_column($statuts, "id_statut")
    );

    if (
        $idStatut !== 0
        && !in_array($idStatut, $identifiantsStatuts, true)
    ) {
        $idStatut = 0;
    }

    $limite = 20;
    $resultat = [
        "id_groupe" => $idGroupe,
        "statuts" => $statuts,
        "numero_commande" => $numeroCommande,
        "id_statut" => $idStatut,
        "tri" => $tri,
        "commandes" => [],
        "limite" => $limite,
        "page_actuelle" => 1,
        "nombre_commandes" => 0,
        "nombre_pages" => 0,
        "decalage" => 0,
        "premiere_commande" => 0,
        "derniere_commande" => 0
    ];

    // IMPORTANT : le modèle commun traite 0 comme "tous les groupes".
    // Un client sans groupe ne doit donc jamais appeler ses fonctions
    // de comptage ou de recherche des commandes.
    if ($idGroupe === null) {
        return $resultat;
    }

    $nombreCommandes = compterCommandesFiltrees(
        $pdo,
        $numeroCommande,
        $idGroupe,
        $idStatut
    );

    $resultat["nombre_commandes"] = $nombreCommandes;

    if ($nombreCommandes === 0) {
        return $resultat;
    }

    // Calcul de la pagination, puis limitation de la page demandée
    // à la dernière page disponible.
    $nombrePages = (int) ceil($nombreCommandes / $limite);
    $pageActuelle = min($pageActuelle, $nombrePages);
    $decalage = ($pageActuelle - 1) * $limite;

    // Réutilisation de la recherche existante, avec le groupe imposé.
    // Les requêtes préparées et l'ordre du tri restent inchangés.
    $commandes = recupererCommandesFiltrees(
        $pdo,
        $numeroCommande,
        $idGroupe,
        $idStatut,
        $tri,
        $limite,
        $decalage
    );

    $resultat["commandes"] = $commandes;
    $resultat["page_actuelle"] = $pageActuelle;
    $resultat["nombre_pages"] = $nombrePages;
    $resultat["decalage"] = $decalage;

    if (!empty($commandes)) {
        $resultat["premiere_commande"] = $decalage + 1;
        $resultat["derniere_commande"] = $decalage + count($commandes);
    }

    return $resultat;
}
