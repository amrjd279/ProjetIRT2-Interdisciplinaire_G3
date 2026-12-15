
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
