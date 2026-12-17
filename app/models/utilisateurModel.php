
<?php

// Recherche d'un utilisateur par son adresse e-mail
function rechercherUtilisateurParEmail(PDO $pdo, string $email): ?array
{
    $sql = "SELECT id_utilisateur,
                   id_groupe,
                   nom,
                   prenom,
                   email,
                   mot_de_passe,
                   role
            FROM utilisateurs
            WHERE email = :email";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "email" => $email
    ]);

    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

    return $utilisateur !== false ? $utilisateur : null;
}

// Recherche d'un groupe par son identifiant
function rechercherGroupeParId(PDO $pdo, int $idGroupe): ?array
{
    $sql = "SELECT id_groupe,
                   nom_groupe
            FROM groupes
            WHERE id_groupe = :id_groupe";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe
    ]);

    $groupe = $requete->fetch(PDO::FETCH_ASSOC);

    return $groupe !== false ? $groupe : null;
}

/**
 * Récupère la liste de tous les groupes
 * par ordre alphabétique.
 */
function recupererGroupes(PDO $pdo): array
{
    $sql = "
        SELECT
            id_groupe,
            nom_groupe
        FROM groupes
        ORDER BY
            nom_groupe ASC,
            id_groupe ASC
    ";

    $requete = $pdo->prepare($sql);
    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}