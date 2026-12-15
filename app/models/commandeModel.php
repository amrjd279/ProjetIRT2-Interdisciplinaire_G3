
<?php

// Nombre maximal de commandes en cours par groupe
const MAX_COMMANDES_EN_COURS = 5;


// Recherche des commandes en cours d'un groupe
function rechercherCommandesEnCours(PDO $pdo, int $idGroupe): array
{
    $sql = "SELECT c.id_commande,
                   c.id_groupe,
                   c.id_statut,
                   c.date_creation,
                   c.date_modification,
                   s.etat
            FROM commandes c
            INNER JOIN statuts s
                ON c.id_statut = s.id_statut
            WHERE c.id_groupe = :id_groupe
            AND s.etat IN (
                'EN_ATTENTE_MAGASINIER',
                'EN_ATTENTE_CLIENT',
                'ACCEPTEE'
            )
            ORDER BY c.date_creation DESC, c.id_commande DESC";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe
    ]);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}


// Récupération des statistiques des commandes d'un groupe
function recupererStatistiquesCommandes(PDO $pdo, int $idGroupe): array
{
    $sql = "SELECT
                COUNT(*) AS total,

                COUNT(CASE
                    WHEN s.etat IN (
                        'EN_ATTENTE_MAGASINIER',
                        'EN_ATTENTE_CLIENT',
                        'ACCEPTEE'
                    )
                    THEN 1
                END) AS en_cours,

                COUNT(CASE
                    WHEN s.etat = 'RECEPTIONNEE'
                    THEN 1
                END) AS receptionnees,

                COUNT(CASE
                    WHEN s.etat = 'REFUSEE'
                    THEN 1
                END) AS refusees

            FROM commandes c

            INNER JOIN statuts s
                ON c.id_statut = s.id_statut

            WHERE c.id_groupe = :id_groupe";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe
    ]);

    return $requete->fetch(PDO::FETCH_ASSOC);
}

// Récupération des dernières commandes d'un groupe
function recupererDernieresCommandes(
    PDO $pdo,
    int $idGroupe,
    int $limite = 5
): array
{
    $sql = "SELECT c.id_commande,
                   c.date_creation,
                   c.date_modification,
                   c.date_reception,
                   s.etat
            FROM commandes c
            INNER JOIN statuts s
                ON c.id_statut = s.id_statut
            WHERE c.id_groupe = :id_groupe
            ORDER BY c.date_creation DESC, c.id_commande DESC
            LIMIT :limite";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":id_groupe",
        $idGroupe,
        PDO::PARAM_INT
    );

    $requete->bindValue(
        ":limite",
        $limite,
        PDO::PARAM_INT
    );

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
// Construction d'une ligne de demande
function construireLigneDemande(
    array $composant,
    int $quantite,
    string $typeDemande
): array
{
    if (
        $quantite <= 0 ||
        $quantite > 2147483647 ||
        !in_array($typeDemande, ["STANDARD", "REMPLACEMENT"], true)
    ) {

        throw new InvalidArgumentException(
            "Les données de la ligne sont invalides."
        );

    }

    return [
        "id_composant" => $composant["id_composant"],
        "reference_composant" => $composant["reference"],
        "libelle_composant" => $composant["libelle"],
        "quantite" => $quantite,
        "type_demande" => $typeDemande
    ];
}
// Construction des lignes selon le type de remplacement
function construireLignesDemande(
    array $composant,
    int $quantite,
    string $typeRemplacement = ""
): array
{
    $lignes = [];

    $quantiteDisponible = max(
        0,
        (int) $composant["quantite_disponible"]
    );


    // Vérification de la quantité demandée
    if ($quantite <= 0 || $quantite > 2147483647) {

        throw new InvalidArgumentException(
            "La quantité demandée est invalide."
        );

    }


    // Commande standard
    if ($typeRemplacement === "") {

        if ($quantite > $quantiteDisponible) {

            throw new InvalidArgumentException(
                "Le stock disponible est insuffisant."
            );

        }

        $lignes[] = construireLigneDemande(
            $composant,
            $quantite,
            "STANDARD"
        );

    }


    // Remplacement total
    elseif (
        $typeRemplacement === "TOTAL" &&
        $quantite > $quantiteDisponible
    ) {

        $lignes[] = construireLigneDemande(
            $composant,
            $quantite,
            "REMPLACEMENT"
        );

    }


    // Remplacement partiel
    elseif (
        $typeRemplacement === "PARTIEL" &&
        $quantiteDisponible > 0 &&
        $quantite > $quantiteDisponible
    ) {

        $quantiteManquante =
            $quantite - $quantiteDisponible;


        // Ligne correspondant au stock disponible
        $lignes[] = construireLigneDemande(
            $composant,
            $quantiteDisponible,
            "STANDARD"
        );


        // Ligne correspondant au stock manquant
        $lignes[] = construireLigneDemande(
            $composant,
            $quantiteManquante,
            "REMPLACEMENT"
        );

    }


    // Demande invalide
    else {

        throw new InvalidArgumentException(
            "Le type de remplacement est invalide ou incompatible avec le stock."
        );

    }

    return $lignes;
}