
<?php

// Récupération des composants du catalogue
function recupererComposants(
    PDO $pdo,
    string $recherche = "",
    string $famille = ""
): array
{
    $sql = "SELECT id_composant,
                   reference,
                   libelle,
                   famille,
                   quantite_stock,
                   quantite_reservee,
                   (
                       quantite_stock - quantite_reservee
                   ) AS quantite_disponible
            FROM composants";

    $conditions = [];
    $parametres = [];


    // Application de la recherche
    if ($recherche !== "") {

        $conditions[] = "(
            reference LIKE :recherche_reference
            OR libelle LIKE :recherche_libelle
        )";

        $parametres["recherche_reference"] = "%" . $recherche . "%";
        $parametres["recherche_libelle"] = "%" . $recherche . "%";

    }


    // Application du filtre par famille
    if ($famille !== "") {

        $conditions[] = "famille = :famille";

        $parametres["famille"] = $famille;

    }


    // Construction des conditions SQL
    if (!empty($conditions)) {

        $sql .= " WHERE " . implode(" AND ", $conditions);

    }


    // Classement des composants
    $sql .= " ORDER BY reference ASC";


    // Exécution de la requête
    $requete = $pdo->prepare($sql);

    $requete->execute($parametres);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


// Récupération des familles de composants
function recupererFamilles(PDO $pdo): array
{
    $sql = "SELECT DISTINCT famille
            FROM composants
            ORDER BY famille ASC";

    $requete = $pdo->prepare($sql);

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_COLUMN);
}


// Recherche d'un composant par sa référence
function rechercherComposantParReference(
    PDO $pdo,
    string $reference
): ?array
{
    $sql = "SELECT id_composant,
                   reference,
                   libelle,
                   famille,
                   quantite_stock,
                   quantite_reservee,
                   (
                       quantite_stock - quantite_reservee
                   ) AS quantite_disponible
            FROM composants
            WHERE reference = :reference";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "reference" => $reference
    ]);

    $composant = $requete->fetch(PDO::FETCH_ASSOC);

    return $composant !== false ? $composant : null;
}
