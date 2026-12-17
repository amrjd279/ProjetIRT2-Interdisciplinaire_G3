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
/**
 * Récupère les statistiques globales des commandes
 * de l'ensemble des groupes.
 */
function recupererStatistiquesGlobalesCommandes(PDO $pdo): array
{
    $sql = "
        SELECT
            COUNT(*) AS total_commandes,

            COUNT(CASE
                WHEN s.etat = 'EN_ATTENTE_MAGASINIER'
                THEN 1
            END) AS commandes_attente_magasinier,

            COUNT(CASE
                WHEN s.etat = 'EN_ATTENTE_CLIENT'
                THEN 1
            END) AS commandes_attente_client,

            COUNT(CASE
                WHEN s.etat = 'ACCEPTEE'
                THEN 1
            END) AS commandes_attente_retrait

        FROM commandes c

        INNER JOIN statuts s
            ON c.id_statut = s.id_statut
    ";

    $requete = $pdo->prepare($sql);
    $requete->execute();

    $statistiques = $requete->fetch(PDO::FETCH_ASSOC);

    return [
        "total_commandes" => (int) $statistiques["total_commandes"],
        "commandes_attente_magasinier" => (int) $statistiques["commandes_attente_magasinier"],
        "commandes_attente_client" => (int) $statistiques["commandes_attente_client"],
        "commandes_attente_retrait" => (int) $statistiques["commandes_attente_retrait"]
    ];
}
/**
 * Récupère les commandes en attente de traitement
 * par le magasinier, tous groupes confondus.
 */
function recupererCommandesATraiter(PDO $pdo, int $limite = 5): array
{
    $sql = "
        SELECT
            c.id_commande,
            c.id_groupe,
            g.nom_groupe,
            c.date_creation,
            c.date_modification,
            s.etat

        FROM commandes c

        INNER JOIN groupes g
            ON c.id_groupe = g.id_groupe

        INNER JOIN statuts s
            ON c.id_statut = s.id_statut

        WHERE s.etat = 'EN_ATTENTE_MAGASINIER'

        ORDER BY
            c.date_creation ASC,
            c.id_commande ASC

        LIMIT :limite
    ";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":limite",
        $limite,
        PDO::PARAM_INT
    );

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Récupère les commandes acceptées en attente
 * de retrait, tous groupes confondus.
 */
function recupererCommandesEnAttenteRetrait(
    PDO $pdo,
    int $limite = 5
): array {
    $sql = "
        SELECT
            c.id_commande,
            c.id_groupe,
            g.nom_groupe,
            c.date_creation,
            c.date_modification,
            s.etat,
            h.date_acceptation

        FROM commandes c

        INNER JOIN groupes g
            ON c.id_groupe = g.id_groupe

        INNER JOIN statuts s
            ON c.id_statut = s.id_statut

        LEFT JOIN (
            SELECT
                id_commande,
                MAX(date_action) AS date_acceptation

            FROM historique_commandes

            WHERE action IN (
                'ACCEPTATION_MAGASINIER',
                'ACCEPTATION_CLIENT'
            )

            GROUP BY id_commande
        ) h
            ON c.id_commande = h.id_commande

        WHERE s.etat = 'ACCEPTEE'

        ORDER BY
            h.date_acceptation IS NULL ASC,
            h.date_acceptation ASC,
            c.id_commande ASC

        LIMIT :limite
    ";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":limite",
        $limite,
        PDO::PARAM_INT
    );

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Récupère la liste de tous les statuts des commandes
 * par ordre croissant d'identifiant.
 */
function recupererStatuts(PDO $pdo): array
{
    $sql = "
        SELECT
            id_statut,
            etat
        FROM statuts
        ORDER BY id_statut ASC
    ";

    $requete = $pdo->prepare($sql);
    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Construit les conditions SQL et les paramètres
 * nécessaires au filtrage des commandes.
 */
function construireCriteresCommandes(
    int $numeroCommande = 0,
    int $idGroupe = 0,
    int $idStatut = 0
): array {
    $conditions = [];
    $parametres = [];

    // Recherche par numéro de commande.
    if ($numeroCommande > 0) {
        $conditions[] = "c.id_commande = :id_commande";
        $parametres["id_commande"] = $numeroCommande;
    }

    // Filtrage par groupe.
    if ($idGroupe > 0) {
        $conditions[] = "c.id_groupe = :id_groupe";
        $parametres["id_groupe"] = $idGroupe;
    }

    // Filtrage par statut.
    if ($idStatut > 0) {
        $conditions[] = "c.id_statut = :id_statut";
        $parametres["id_statut"] = $idStatut;
    }

    // Construction de la clause WHERE.
    $clauseWhere = "";

    if (!empty($conditions)) {
        $clauseWhere = " WHERE " . implode(" AND ", $conditions);
    }

    return [
        "clause_where" => $clauseWhere,
        "parametres" => $parametres
    ];
}
/**
 * Compte les commandes correspondant aux critères
 * de recherche et de filtrage.
 */
function compterCommandesFiltrees(
    PDO $pdo,
    int $numeroCommande = 0,
    int $idGroupe = 0,
    int $idStatut = 0
): int {
    // Construction des critères de filtrage.
    $criteres = construireCriteresCommandes(
        $numeroCommande,
        $idGroupe,
        $idStatut
    );

    // Construction de la requête SQL.
    $sql = "
        SELECT COUNT(*)
        FROM commandes c
    " . $criteres["clause_where"];

    $requete = $pdo->prepare($sql);

    // Association des paramètres à la requête.
    foreach ($criteres["parametres"] as $nom => $valeur) {
        $requete->bindValue(
            ":" . $nom,
            $valeur,
            PDO::PARAM_INT
        );
    }

    $requete->execute();

    return (int) $requete->fetchColumn();
}
/**
 * Récupère les commandes correspondant aux critères
 * de recherche avec tri et pagination.
 */
function recupererCommandesFiltrees(
    PDO $pdo,
    int $numeroCommande = 0,
    int $idGroupe = 0,
    int $idStatut = 0,
    string $tri = "recent",
    int $limite = 20,
    int $decalage = 0
): array {
    // Vérification des paramètres de pagination.
    if ($limite <= 0 || $decalage < 0) {
        throw new InvalidArgumentException(
            "Les paramètres de pagination sont invalides."
        );
    }

    // Construction des critères de filtrage.
    $criteres = construireCriteresCommandes(
        $numeroCommande,
        $idGroupe,
        $idStatut
    );

    // Détermination du sens du tri.
    $ordre = ($tri === "ancien") ? "ASC" : "DESC";

    // Construction de la requête SQL.
    $sql = "
        SELECT
            c.id_commande,
            c.id_groupe,
            g.nom_groupe,
            c.id_statut,
            s.etat,
            c.date_creation,
            c.date_modification
        FROM commandes c
        INNER JOIN groupes g
            ON c.id_groupe = g.id_groupe
        INNER JOIN statuts s
            ON c.id_statut = s.id_statut
    " . $criteres["clause_where"] . "
        ORDER BY
            c.date_creation $ordre,
            c.id_commande $ordre
        LIMIT :limite
        OFFSET :decalage
    ";

    $requete = $pdo->prepare($sql);

    // Association des critères de filtrage.
    foreach ($criteres["parametres"] as $nom => $valeur) {
        $requete->bindValue(
            ":" . $nom,
            $valeur,
            PDO::PARAM_INT
        );
    }

    // Association des paramètres de pagination.
    $requete->bindValue(
        ":limite",
        $limite,
        PDO::PARAM_INT
    );

    $requete->bindValue(
        ":decalage",
        $decalage,
        PDO::PARAM_INT
    );

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Recherche les informations générales d'une commande.
 *
 * Retourne null si la commande n'existe pas.
 */
function rechercherCommandeParId(
    PDO $pdo,
    int $idCommande
): ?array {
    $sql = "
        SELECT
            c.id_commande,
            c.id_groupe,
            g.nom_groupe,
            c.id_utilisateur_createur,
            u.nom AS nom_createur,
            u.prenom AS prenom_createur,
            c.id_statut,
            s.etat,
            c.date_creation,
            c.date_modification,
            c.date_reception,
            (
                SELECT MAX(h.date_action)
                FROM historique_commandes h
                WHERE h.id_commande = c.id_commande
                AND h.action IN (
                    'ACCEPTATION_MAGASINIER',
                    'ACCEPTATION_CLIENT'
                )
            ) AS date_acceptation
        FROM commandes c
        INNER JOIN groupes g
            ON c.id_groupe = g.id_groupe
        INNER JOIN utilisateurs u
            ON c.id_utilisateur_createur = u.id_utilisateur
        INNER JOIN statuts s
            ON c.id_statut = s.id_statut
        WHERE c.id_commande = :id_commande
    ";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":id_commande",
        $idCommande,
        PDO::PARAM_INT
    );

    $requete->execute();

    $commande = $requete->fetch(PDO::FETCH_ASSOC);

    return $commande !== false ? $commande : null;
}
/**
 * Récupère toutes les versions d'une commande,
 * classées par numéro de version croissant.
 */
function recupererVersionsCommande(
    PDO $pdo,
    int $idCommande
): array {
    $sql = "
        SELECT
            v.id_version,
            v.id_commande,
            v.numero_version,
            v.id_auteur,
            u.nom AS nom_auteur,
            u.prenom AS prenom_auteur,
            u.role AS role_auteur,
            v.date_creation
        FROM versions_commande v
        INNER JOIN utilisateurs u
            ON v.id_auteur = u.id_utilisateur
        WHERE v.id_commande = :id_commande
        ORDER BY v.numero_version ASC
    ";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":id_commande",
        $idCommande,
        PDO::PARAM_INT
    );

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Recherche une version dans les versions
 * précédemment récupérées d'une commande.
 */
function rechercherVersionParNumero(
    array $versions,
    int $numeroVersion
): ?array {
    foreach ($versions as $version) {
        if ((int) $version["numero_version"] === $numeroVersion) {
            return $version;
        }
    }

    return null;
}
/**
 * Identifie le numéro de la version acceptée
 * à partir des réservations de la commande.
 */
function rechercherNumeroVersionAcceptee(
    PDO $pdo,
    int $idCommande
): ?int {
    $sql = "
        SELECT DISTINCT
            v.numero_version
        FROM versions_commande v
        INNER JOIN lignes_commande l
            ON v.id_version = l.id_version
        INNER JOIN reservations r
            ON l.id_ligne = r.id_ligne
        WHERE v.id_commande = :id_commande
    ";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":id_commande",
        $idCommande,
        PDO::PARAM_INT
    );

    $requete->execute();

    $versions = $requete->fetchAll(PDO::FETCH_COLUMN);

    if (empty($versions)) {
        return null;
    }

    if (count($versions) > 1) {
        throw new RuntimeException(
            "Plusieurs versions acceptées ont été détectées."
        );
    }

    return (int) $versions[0];
}
/**
 * Détermine la version active d'une commande
 * en fonction de son statut.
 */
function determinerVersionActiveCommande(
    PDO $pdo,
    array $commande,
    array $versions
): array {
    if (empty($versions)) {
        throw new RuntimeException(
            "La commande ne possède aucune version."
        );
    }

    $etat = $commande["etat"];

    switch ($etat) {
        case "EN_ATTENTE_MAGASINIER":
        case "REFUSEE":
            $numeroVersion = 1;
            break;

        case "EN_ATTENTE_CLIENT":
            $numeroVersion = max(
                array_map(
                    "intval",
                    array_column($versions, "numero_version")
                )
            );

            if ($numeroVersion <= 1) {
                throw new RuntimeException(
                    "Aucune proposition de modification n'existe."
                );
            }

            break;

        case "ACCEPTEE":
        case "RECEPTIONNEE":
            $numeroVersion = rechercherNumeroVersionAcceptee(
                $pdo,
                (int) $commande["id_commande"]
            );

            if ($numeroVersion === null) {
                throw new RuntimeException(
                    "La version acceptée est introuvable."
                );
            }

            break;

        default:
            throw new RuntimeException(
                "Le statut de la commande est inconnu."
            );
    }

    $versionActive = rechercherVersionParNumero(
        $versions,
        $numeroVersion
    );

    if ($versionActive === null) {
        throw new RuntimeException(
            "La version active de la commande est introuvable."
        );
    }

    return $versionActive;
}
/**
 * Récupère les lignes d'une version de commande,
 * les informations de stock et les réservations associées.
 */
function recupererLignesVersionCommande(
    PDO $pdo,
    int $idVersion
): array {
    $sql = "
        SELECT
            l.id_ligne,
            l.id_version,
            l.id_composant,
            l.reference_composant,
            l.libelle_composant,
            l.quantite,
            l.type_demande,
            l.id_ligne_remplacee,

            c.famille,
            c.emplacement,
            c.quantite_stock,
            c.quantite_reservee,
            (
                c.quantite_stock - c.quantite_reservee
            ) AS quantite_disponible,

            COALESCE(
                r.quantite_reservee_ligne,
                0
            ) AS quantite_reservee_ligne,

            COALESCE(
                r.quantite_liberee_ligne,
                0
            ) AS quantite_liberee_ligne

        FROM lignes_commande l

        INNER JOIN composants c
            ON l.id_composant = c.id_composant

        LEFT JOIN (
            SELECT
                id_ligne,

                SUM(
                    CASE
                        WHEN date_liberation IS NULL
                        THEN quantite
                        ELSE 0
                    END
                ) AS quantite_reservee_ligne,

                SUM(
                    CASE
                        WHEN date_liberation IS NOT NULL
                        THEN quantite
                        ELSE 0
                    END
                ) AS quantite_liberee_ligne

            FROM reservations
            GROUP BY id_ligne
        ) r ON l.id_ligne = r.id_ligne

        WHERE l.id_version = :id_version

        ORDER BY l.id_ligne ASC
    ";

    $requete = $pdo->prepare($sql);

    $requete->bindValue(
        ":id_version",
        $idVersion,
        PDO::PARAM_INT
    );

    $requete->execute();

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Vérifie si les lignes d'une version de commande
 * permettent son acceptation.
 *
 * Cette fonction ne modifie ni le stock,
 * ni les réservations, ni le statut de la commande.
 */
function verifierDisponibiliteCommande(
    array $lignes
): array {
    $resultat = [
        "peut_accepter" => false,
        "contient_remplacements" => false,
        "stock_insuffisant" => false,
        "erreurs" => [],
        "erreurs_lignes" => [],
        "composants" => []
    ];

    if (empty($lignes)) {
        $resultat["erreurs"][] =
            "La commande ne contient aucune ligne.";

        return $resultat;
    }

    // Vérification individuelle des lignes.
    foreach ($lignes as $ligne) {
        $idLigne = (int) $ligne["id_ligne"];
        $idComposant = $ligne["id_composant"];
        $reference = $ligne["reference_composant"];
        $typeDemande = $ligne["type_demande"];

        $quantite = filter_var(
            $ligne["quantite"],
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 2147483647
                ]
            ]
        );

        $quantiteDisponible = max(
            0,
            (int) $ligne["quantite_disponible"]
        );

        // Vérification de la quantité demandée.
        if ($quantite === false) {
            $resultat["erreurs_lignes"][$idLigne][] =
                "La quantité demandée est invalide.";

            continue;
        }

        // Détection des demandes de remplacement.
        if ($typeDemande === "REMPLACEMENT") {
            $resultat["contient_remplacements"] = true;

            $resultat["erreurs_lignes"][$idLigne][] =
                "Cette ligne nécessite un remplacement.";

            continue;
        }

        // Vérification du type de demande.
        if ($typeDemande !== "STANDARD") {
            $resultat["erreurs_lignes"][$idLigne][] =
                "Le type de demande est invalide.";

            continue;
        }

        // Initialisation du regroupement par composant.
        if (!isset($resultat["composants"][$idComposant])) {
            $resultat["composants"][$idComposant] = [
                "id_composant" => $idComposant,
                "reference_composant" => $reference,
                "quantite_demandee" => 0,
                "quantite_disponible" => $quantiteDisponible,
                "quantite_manquante" => 0,
                "stock_suffisant" => true,
                "id_lignes" => []
            ];
        }

        // Cumul des quantités pour un même composant.
        $resultat["composants"][$idComposant]
            ["quantite_demandee"] += $quantite;

        $resultat["composants"][$idComposant]
            ["id_lignes"][] = $idLigne;
    }

    // Vérification des quantités cumulées.
    foreach ($resultat["composants"] as $idComposant => $composant) {
        $quantiteManquante = max(
            0,
            $composant["quantite_demandee"]
                - $composant["quantite_disponible"]
        );

        $resultat["composants"][$idComposant]
            ["quantite_manquante"] = $quantiteManquante;

        $resultat["composants"][$idComposant]
            ["stock_suffisant"] = ($quantiteManquante === 0);

        if ($quantiteManquante > 0) {
            $resultat["stock_insuffisant"] = true;

            $message = sprintf(
                "Stock insuffisant pour la référence %s. "
                . "Quantité totale demandée : %d. "
                . "Quantité disponible : %d. "
                . "Quantité manquante : %d.",
                $composant["reference_composant"],
                $composant["quantite_demandee"],
                $composant["quantite_disponible"],
                $quantiteManquante
            );

            foreach ($composant["id_lignes"] as $idLigne) {
                $resultat["erreurs_lignes"][$idLigne][] =
                    $message;
            }
        }
    }

    // Construction des messages généraux.
    if ($resultat["contient_remplacements"]) {
        $resultat["erreurs"][] =
            "La commande contient des demandes de remplacement.";
    }

    if ($resultat["stock_insuffisant"]) {
        $resultat["erreurs"][] =
            "Le stock disponible est insuffisant "
            . "pour certains composants.";
    }

    // Détermination du résultat final.
    $resultat["peut_accepter"] =
        empty($resultat["erreurs"])
        && empty($resultat["erreurs_lignes"]);

    return $resultat;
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
/**
 * Vérifie que l'utilisateur peut créer une commande
 * et verrouille son enregistrement pendant la transaction.
 */
function verifierClientPourCommande(
    PDO $pdo,
    int $idUtilisateur
): array {
    $sql = "
        SELECT
            id_utilisateur,
            id_groupe,
            role
        FROM utilisateurs
        WHERE id_utilisateur = :id_utilisateur
        FOR UPDATE
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_utilisateur" => $idUtilisateur
    ]);

    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

    // Vérification de l'existence de l'utilisateur.
    if ($utilisateur === false) {
        throw new DomainException(
            "Cet utilisateur n'existe pas."
        );
    }

    // Vérification du rôle.
    if ($utilisateur["role"] !== "CLIENT") {
        throw new DomainException(
            "Seuls les clients peuvent créer une commande."
        );
    }

    // Vérification de l'appartenance à un groupe.
    if ($utilisateur["id_groupe"] === null) {
        throw new DomainException(
            "Vous devez appartenir à un groupe pour créer une commande."
        );
    }

    return $utilisateur;
}
/**
 * Vérifie l'existence du groupe et verrouille son
 * enregistrement pendant la transaction.
 */
function verrouillerGroupe(PDO $pdo, int $idGroupe): void
{
    $sql = "
        SELECT id_groupe
        FROM groupes
        WHERE id_groupe = :id_groupe
        FOR UPDATE
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe
    ]);

    $groupe = $requete->fetch(PDO::FETCH_ASSOC);

    if ($groupe === false) {
        throw new DomainException(
            "Le groupe associé à votre compte n'existe pas."
        );
    }
}
/**
 * Compte les commandes en cours d'un groupe
 * à l'intérieur d'une transaction.
 */
function compterCommandesEnCoursVerrouillees(
    PDO $pdo,
    int $idGroupe
): int {
    $sql = "
        SELECT c.id_commande
        FROM commandes c
        INNER JOIN statuts s
            ON c.id_statut = s.id_statut
        WHERE c.id_groupe = :id_groupe
        AND s.etat IN (
            'EN_ATTENTE_MAGASINIER',
            'EN_ATTENTE_CLIENT',
            'ACCEPTEE'
        )
        FOR UPDATE
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe
    ]);

    $commandes = $requete->fetchAll(PDO::FETCH_COLUMN);

    return count($commandes);
}
/**
 * Vérifie les composants du panier et verrouille
 * leurs enregistrements pendant la transaction.
 *
 * Retourne les lignes vérifiées avec les informations
 * actuelles provenant de la base de données.
 */
function verifierComposantsCommande(
    PDO $pdo,
    array $panier
): array {
    if (empty($panier)) {
        throw new DomainException(
            "Votre panier est vide."
        );
    }

    $lignesVerifiees = [];
    $identifiantsComposants = [];
    $composantsVerrouilles = [];

    // Récupération des identifiants des composants.
    foreach ($panier as $lignes) {
        foreach ($lignes as $ligne) {
            $identifiantsComposants[] = $ligne["id_composant"];
        }
    }

    // Suppression des doublons et tri des identifiants.
    $identifiantsComposants = array_unique(
        $identifiantsComposants
    );

    sort($identifiantsComposants, SORT_STRING);

    $sql = "
        SELECT
            id_composant,
            reference,
            libelle,
            quantite_stock,
            quantite_reservee,
            quantite_stock - quantite_reservee
                AS quantite_disponible
        FROM composants
        WHERE id_composant = :id_composant
        FOR UPDATE
    ";

    $requete = $pdo->prepare($sql);

    // Verrouillage des composants dans un ordre déterminé.
    foreach ($identifiantsComposants as $idComposant) {
        $requete->execute([
            "id_composant" => $idComposant
        ]);

        $composant = $requete->fetch(PDO::FETCH_ASSOC);

        $requete->closeCursor();

        if ($composant === false) {
            throw new DomainException(
                "Un composant du panier n'existe plus."
            );
        }

        $composantsVerrouilles[$idComposant] = $composant;
    }

    // Vérification des différentes lignes du panier.
    foreach ($panier as $reference => $lignes) {
        foreach ($lignes as $typeDemande => $ligne) {
            $composant = $composantsVerrouilles[
                $ligne["id_composant"]
            ];

            // Vérification de la référence.
            if (
                $composant["reference"] !== $reference ||
                $ligne["reference_composant"] !== $reference
            ) {
                throw new DomainException(
                    "Une référence du panier n'est plus valide."
                );
            }

            // Vérification du type de demande.
            if (
                !in_array(
                    $typeDemande,
                    ["STANDARD", "REMPLACEMENT"],
                    true
                ) ||
                $ligne["type_demande"] !== $typeDemande
            ) {
                throw new DomainException(
                    "Un type de demande est invalide."
                );
            }

            // Vérification de la quantité.
            $quantite = filter_var(
                $ligne["quantite"],
                FILTER_VALIDATE_INT,
                [
                    "options" => [
                        "min_range" => 1,
                        "max_range" => 2147483647
                    ]
                ]
            );

            if ($quantite === false) {
                throw new DomainException(
                    "Quantité invalide pour la référence "
                    . $reference . "."
                );
            }

            $quantiteDisponible = max(
                0,
                (int) $composant["quantite_disponible"]
            );

            // Vérification du stock pour les lignes standard.
            if (
                $typeDemande === "STANDARD" &&
                $quantite > $quantiteDisponible
            ) {
                throw new DomainException(
                    "Stock insuffisant pour la référence "
                    . $reference
                    . ". Quantité disponible : "
                    . $quantiteDisponible . "."
                );
            }

            // Construction de la ligne à enregistrer.
            $lignesVerifiees[] = construireLigneDemande(
                $composant,
                $quantite,
                $typeDemande
            );
        }
    }
    // Vérification de la présence de lignes valides.
    if (empty($lignesVerifiees)) {
        throw new DomainException(
            "Votre panier ne contient aucune ligne valide."
        );
    }

    return $lignesVerifiees;
}
/**
 * Récupère l'identifiant d'un statut à partir de son état.
 */
function rechercherIdStatut(PDO $pdo, string $etat): int
{
    $sql = "
        SELECT id_statut
        FROM statuts
        WHERE etat = :etat
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "etat" => $etat
    ]);

    $idStatut = $requete->fetchColumn();

    if ($idStatut === false) {
        throw new RuntimeException(
            "Le statut " . $etat . " est introuvable."
        );
    }

    return (int) $idStatut;
}
/**
 * Insère une nouvelle commande dans la base de données
 * et retourne son identifiant.
 */
function insererCommande(
    PDO $pdo,
    int $idGroupe,
    int $idUtilisateur,
    int $idStatut
): int {
    $sql = "
        INSERT INTO commandes (
            id_groupe,
            id_utilisateur_createur,
            id_statut
        )
        VALUES (
            :id_groupe,
            :id_utilisateur,
            :id_statut
        )
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_groupe" => $idGroupe,
        "id_utilisateur" => $idUtilisateur,
        "id_statut" => $idStatut
    ]);

    return (int) $pdo->lastInsertId();
}
/**
 * Insère une nouvelle version d'une commande
 * et retourne son identifiant.
 */
function insererVersionCommande(
    PDO $pdo,
    int $idCommande,
    int $numeroVersion,
    int $idAuteur
): int {
    $sql = "
        INSERT INTO versions_commande (
            id_commande,
            numero_version,
            id_auteur
        )
        VALUES (
            :id_commande,
            :numero_version,
            :id_auteur
        )
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_commande" => $idCommande,
        "numero_version" => $numeroVersion,
        "id_auteur" => $idAuteur
    ]);

    return (int) $pdo->lastInsertId();
}
/**
 * Insère une ligne dans une version de commande
 * et retourne son identifiant.
 */
function insererLigneCommande(
    PDO $pdo,
    int $idVersion,
    array $ligne,
    ?int $idLigneRemplacee = null
): int {
    $sql = "
        INSERT INTO lignes_commande (
            id_version,
            id_composant,
            reference_composant,
            libelle_composant,
            quantite,
            type_demande,
            id_ligne_remplacee
        )
        VALUES (
            :id_version,
            :id_composant,
            :reference_composant,
            :libelle_composant,
            :quantite,
            :type_demande,
            :id_ligne_remplacee
        )
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_version" => $idVersion,
        "id_composant" => $ligne["id_composant"],
        "reference_composant" => $ligne["reference_composant"],
        "libelle_composant" => $ligne["libelle_composant"],
        "quantite" => $ligne["quantite"],
        "type_demande" => $ligne["type_demande"],
        "id_ligne_remplacee" => $idLigneRemplacee
    ]);

    return (int) $pdo->lastInsertId();
}
/**
 * Enregistre une action dans l'historique d'une commande.
 */
function enregistrerHistoriqueCommande(
    PDO $pdo,
    int $idCommande,
    ?int $idUtilisateur,
    string $action,
    ?string $commentaire = null
): void {
    $sql = "
        INSERT INTO historique_commandes (
            id_commande,
            id_utilisateur,
            action,
            commentaire
        )
        VALUES (
            :id_commande,
            :id_utilisateur,
            :action,
            :commentaire
        )
    ";

    $requete = $pdo->prepare($sql);

    $requete->execute([
        "id_commande" => $idCommande,
        "id_utilisateur" => $idUtilisateur,
        "action" => $action,
        "commentaire" => $commentaire
    ]);
}
/**
 * Crée une commande complète dans une transaction SQL.
 *
 * Vérifie les règles métier, enregistre la commande,
 * sa première version, ses lignes et son historique.
 *
 * Retourne l'identifiant de la commande créée.
 */
function creerCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idGroupeAttendu,
    array $panier
): int {
    // La fonction doit gérer sa propre transaction.
    if ($pdo->inTransaction()) {
        throw new LogicException(
            "Une transaction est déjà en cours."
        );
    }

    $pdo->beginTransaction();

    try {
        // 1. Vérification du compte client.
        $utilisateur = verifierClientPourCommande(
            $pdo,
            $idUtilisateur
        );

        $idGroupe = (int) $utilisateur["id_groupe"];
        // Vérification du groupe associé à la confirmation.
        if ($idGroupe !== $idGroupeAttendu) {
            throw new DomainException(
                "Votre groupe a changé depuis la validation du panier. " .
                "Veuillez vous reconnecter avant de passer commande."
            );
        }
        // 2. Verrouillage du groupe.
        verrouillerGroupe(
            $pdo,
            $idGroupe
        );

        // 3. Vérification de la limite de commandes.
        $nombreCommandesEnCours =
            compterCommandesEnCoursVerrouillees(
                $pdo,
                $idGroupe
            );

        if ($nombreCommandesEnCours >= MAX_COMMANDES_EN_COURS) {
            throw new DomainException(
                "Votre groupe a atteint la limite de commandes en cours."
            );
        }

        // 4. Vérification et verrouillage des composants.
        $lignesVerifiees = verifierComposantsCommande(
            $pdo,
            $panier
        );

        // 5. Récupération du statut initial.
        $idStatut = rechercherIdStatut(
            $pdo,
            "EN_ATTENTE_MAGASINIER"
        );

        // 6. Insertion de la commande.
        $idCommande = insererCommande(
            $pdo,
            $idGroupe,
            $idUtilisateur,
            $idStatut
        );

        // 7. Insertion de la première version.
        $idVersion = insererVersionCommande(
            $pdo,
            $idCommande,
            1,
            $idUtilisateur
        );

        // 8. Insertion des lignes de commande.
        foreach ($lignesVerifiees as $ligne) {
            insererLigneCommande(
                $pdo,
                $idVersion,
                $ligne
            );
        }

        // 9. Enregistrement du log de création.
        enregistrerHistoriqueCommande(
            $pdo,
            $idCommande,
            $idUtilisateur,
            "CREATION",
            "Commande créée par le client."
        );

        // 10. Validation définitive de la transaction.
        $pdo->commit();

        return $idCommande;

    } catch (Throwable $exception) {
        // Annulation de la transaction en cas d'erreur.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Transmission de l'erreur au contrôleur.
        throw $exception;
    }
}

/* ==================================================
   ACCEPTATION ET RESERVATION DES COMMANDES
   ================================================== */

/** Vérifie le rôle actuel du magasinier dans la transaction. */
function verifierMagasinierPourCommande(PDO $pdo, int $idUtilisateur): void
{
    $requete = $pdo->prepare("
        SELECT role FROM utilisateurs
        WHERE id_utilisateur = :id_utilisateur
        FOR UPDATE
    ");
    $requete->execute(["id_utilisateur" => $idUtilisateur]);
    if ($requete->fetchColumn() !== "MAGASINIER") {
        throw new DomainException("Seuls les magasiniers peuvent traiter cette commande.");
    }
}

/** Verrouille la commande avant toute transition de statut. */
function verrouillerCommande(PDO $pdo, int $idCommande): array
{
    $requete = $pdo->prepare("
        SELECT id_commande, id_groupe, id_statut
        FROM commandes
        WHERE id_commande = :id_commande
        FOR UPDATE
    ");
    $requete->execute(["id_commande" => $idCommande]);
    $commande = $requete->fetch(PDO::FETCH_ASSOC);
    if ($commande === false) {
        throw new DomainException("Cette commande n'existe pas.");
    }
    return $commande;
}

/** Récupère et verrouille les lignes de la version à traiter. */
function verrouillerLignesVersionCommande(PDO $pdo, int $idVersion): array
{
    $requete = $pdo->prepare("
        SELECT id_ligne, id_composant, reference_composant,
               libelle_composant, quantite, type_demande
        FROM lignes_commande
        WHERE id_version = :id_version
        ORDER BY id_ligne ASC
        FOR UPDATE
    ");
    $requete->execute(["id_version" => $idVersion]);
    return $requete->fetchAll(PDO::FETCH_ASSOC);
}

/** Verrouille les composants par identifiant et relit leur stock réel. */
function verifierComposantsPourAcceptation(PDO $pdo, array $lignes): array
{
    $identifiants = array_unique(array_column($lignes, "id_composant"));
    sort($identifiants, SORT_STRING);
    $requete = $pdo->prepare("
        SELECT quantite_stock, quantite_reservee
        FROM composants
        WHERE id_composant = :id_composant
        FOR UPDATE
    ");
    $stocks = [];
    foreach ($identifiants as $idComposant) {
        $requete->execute(["id_composant" => $idComposant]);
        $stock = $requete->fetch(PDO::FETCH_ASSOC);
        $requete->closeCursor();
        if ($stock === false) {
            throw new DomainException("Un composant de la commande n'existe plus.");
        }
        $physique = (int) $stock["quantite_stock"];
        $reserve = (int) $stock["quantite_reservee"];
        if ($reserve < 0 || $physique < $reserve) {
            throw new RuntimeException("Stock incohérent pour le composant " . $idComposant);
        }
        $stocks[$idComposant] = $physique - $reserve;
    }
    foreach ($lignes as &$ligne) {
        $ligne["quantite_disponible"] = $stocks[$ligne["id_composant"]];
    }
    unset($ligne);
    $resultat = verifierDisponibiliteCommande($lignes);
    if (!$resultat["peut_accepter"]) {
        throw new DomainException(
            implode(" ", $resultat["erreurs"] ?: ["La commande contient des lignes invalides."])
        );
    }
    return $resultat["composants"];
}

/** Insère une réservation active pour une ligne. */
function insererReservationCommande(PDO $pdo, int $idLigne, int $quantite): void
{
    $requete = $pdo->prepare("
        INSERT INTO reservations (id_ligne, quantite, date_reservation, date_liberation)
        VALUES (:id_ligne, :quantite, CURRENT_TIMESTAMP, NULL)
    ");
    $requete->execute(["id_ligne" => $idLigne, "quantite" => $quantite]);
}

/** Augmente le stock réservé sans modifier le stock physique. */
function augmenterStockReserveCommande(PDO $pdo, string $idComposant, int $quantite): void
{
    if ($quantite <= 0) {
        throw new InvalidArgumentException("Quantité à réserver invalide.");
    }
    $requete = $pdo->prepare("
        UPDATE composants
        SET quantite_reservee = quantite_reservee + :quantite
        WHERE id_composant = :id_composant
        AND quantite_stock - quantite_reservee >= :quantite_minimale
    ");
    $requete->execute([
        "quantite" => $quantite,
        "id_composant" => $idComposant,
        "quantite_minimale" => $quantite
    ]);
    if ($requete->rowCount() !== 1) {
        throw new DomainException("Le stock disponible est insuffisant.");
    }
}

/** Accepte intégralement la version initiale et réserve ses composants. */
function accepterCommandeMagasinier(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue
): void {
    if ($pdo->inTransaction()) {
        throw new LogicException("Une transaction est déjà en cours.");
    }
    $pdo->beginTransaction();
    try {
        verifierMagasinierPourCommande($pdo, $idUtilisateur);
        $commande = verrouillerCommande($pdo, $idCommande);
        $idStatutInitial = rechercherIdStatut($pdo, "EN_ATTENTE_MAGASINIER");
        if ((int) $commande["id_statut"] !== $idStatutInitial) {
            throw new DomainException("Cette commande n'est plus en attente du magasinier.");
        }

        // La version active est toujours la version initiale dans cet état.
        $requete = $pdo->prepare("
            SELECT id_version FROM versions_commande
            WHERE id_commande = :id_commande AND numero_version = 1
            FOR UPDATE
        ");
        $requete->execute(["id_commande" => $idCommande]);
        $idVersion = $requete->fetchColumn();
        $requete->closeCursor();
        if ($idVersion === false || (int) $idVersion !== $idVersionAttendue) {
            throw new DomainException("La version à accepter est invalide.");
        }

        // Une commande en attente ne doit posséder aucune réservation,
        // même sur une ancienne version.
        $requete = $pdo->prepare("
            SELECT r.id_reservation
            FROM reservations r
            INNER JOIN lignes_commande l ON l.id_ligne = r.id_ligne
            INNER JOIN versions_commande v ON v.id_version = l.id_version
            WHERE v.id_commande = :id_commande
            LIMIT 1 FOR UPDATE
        ");
        $requete->execute(["id_commande" => $idCommande]);
        $reservationExistante = $requete->fetchColumn();
        $requete->closeCursor();
        if ($reservationExistante !== false) {
            throw new RuntimeException("La commande possède déjà une réservation.");
        }

        $lignes = verrouillerLignesVersionCommande($pdo, (int) $idVersion);
        $composants = verifierComposantsPourAcceptation($pdo, $lignes);
        ksort($composants, SORT_STRING);
        foreach ($composants as $composant) {
            augmenterStockReserveCommande(
                $pdo,
                $composant["id_composant"],
                $composant["quantite_demandee"]
            );
        }
        foreach ($lignes as $ligne) {
            insererReservationCommande($pdo, (int) $ligne["id_ligne"], (int) $ligne["quantite"]);
        }

        $idStatutAccepte = rechercherIdStatut($pdo, "ACCEPTEE");
        $requete = $pdo->prepare("
            UPDATE commandes
            SET id_statut = :id_statut, date_modification = CURRENT_TIMESTAMP
            WHERE id_commande = :id_commande AND id_statut = :id_statut_initial
        ");
        $requete->execute([
            "id_statut" => $idStatutAccepte,
            "id_commande" => $idCommande,
            "id_statut_initial" => $idStatutInitial
        ]);
        if ($requete->rowCount() !== 1) {
            throw new DomainException("Le statut de la commande a changé.");
        }
        enregistrerHistoriqueCommande(
            $pdo, $idCommande, $idUtilisateur,
            "ACCEPTATION_MAGASINIER", "Commande acceptée par le magasinier."
        );
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/** Refuse définitivement la commande sans modifier le stock. */
function refuserCommandeMagasinier(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue
): void {
    if ($pdo->inTransaction()) {
        throw new LogicException("Une transaction est déjà en cours.");
    }
    $pdo->beginTransaction();
    try {
        verifierMagasinierPourCommande($pdo, $idUtilisateur);
        $commande = verrouillerCommande($pdo, $idCommande);
        $idStatutInitial = rechercherIdStatut($pdo, "EN_ATTENTE_MAGASINIER");
        if ((int) $commande["id_statut"] !== $idStatutInitial) {
            throw new DomainException("Cette commande n'est plus en attente du magasinier.");
        }

        // La version active est toujours la version initiale dans cet état.
        $requete = $pdo->prepare("
            SELECT id_version FROM versions_commande
            WHERE id_commande = :id_commande AND numero_version = 1
            FOR UPDATE
        ");
        $requete->execute(["id_commande" => $idCommande]);
        $idVersion = $requete->fetchColumn();
        $requete->closeCursor();
        if ($idVersion === false || (int) $idVersion !== $idVersionAttendue) {
            throw new DomainException("La version à refuser est invalide.");
        }

        // Une commande en attente ne doit posséder aucune réservation,
        // même sur une ancienne version.
        $requete = $pdo->prepare("
            SELECT r.id_reservation
            FROM reservations r
            INNER JOIN lignes_commande l ON l.id_ligne = r.id_ligne
            INNER JOIN versions_commande v ON v.id_version = l.id_version
            WHERE v.id_commande = :id_commande
            LIMIT 1 FOR UPDATE
        ");
        $requete->execute(["id_commande" => $idCommande]);
        $reservationExistante = $requete->fetchColumn();
        $requete->closeCursor();
        if ($reservationExistante !== false) {
            throw new RuntimeException("La commande possède déjà une réservation.");
        }

        $idStatutRefuse = rechercherIdStatut($pdo, "REFUSEE");
        $requete = $pdo->prepare("
            UPDATE commandes
            SET id_statut = :id_statut, date_modification = CURRENT_TIMESTAMP
            WHERE id_commande = :id_commande AND id_statut = :id_statut_initial
        ");
        $requete->execute([
            "id_statut" => $idStatutRefuse,
            "id_commande" => $idCommande,
            "id_statut_initial" => $idStatutInitial
        ]);
        if ($requete->rowCount() !== 1) {
            throw new DomainException("Le statut de la commande a changé.");
        }
        enregistrerHistoriqueCommande(
            $pdo, $idCommande, $idUtilisateur,
            "REFUS_MAGASINIER", "Commande refusée par le magasinier."
        );
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/* ==================================================
   PROPOSITION DE MODIFICATION D'UNE COMMANDE
   ================================================== */

/**
 * Récupère la version initiale et le dernier numéro de version.
 * Les lectures verrouillées sont réservées à la transaction de transmission.
 */
function recupererVersionsPourModification(
    PDO $pdo,
    int $idCommande,
    bool $verrouiller = false
): array {
    $sql = "
        SELECT id_version, numero_version
        FROM versions_commande
        WHERE id_commande = :id_commande
        ORDER BY numero_version ASC
    ";
    if ($verrouiller) {
        $sql .= " FOR UPDATE";
    }

    $requete = $pdo->prepare($sql);
    $requete->execute(["id_commande" => $idCommande]);
    $versions = $requete->fetchAll(PDO::FETCH_ASSOC);
    $initiale = rechercherVersionParNumero($versions, 1);

    if ($initiale === null) {
        throw new RuntimeException("La version initiale de la commande est introuvable.");
    }

    return [
        "id_version_initiale" => (int) $initiale["id_version"],
        "numero_derniere_version" => max(array_map(
            "intval",
            array_column($versions, "numero_version")
        ))
    ];
}

/**
 * Récupère les lignes originales, sans les modifier ni les masquer
 * si un composant du catalogue est devenu indisponible.
 */
function recupererLignesInitialesModification(PDO $pdo, int $idVersion): array
{
    $requete = $pdo->prepare("
        SELECT id_ligne, id_composant, reference_composant,
               libelle_composant, quantite, type_demande
        FROM lignes_commande
        WHERE id_version = :id_version
        ORDER BY id_ligne ASC
    ");
    $requete->execute(["id_version" => $idVersion]);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Vérifie les identifiants des remplacements et détermine
 * les composants réellement demandés dans la proposition.
 */
function determinerComposantsProposition(
    array $lignesInitiales,
    array $remplacements
): array {
    if (empty($lignesInitiales)) {
        throw new DomainException("La commande ne contient aucune ligne.");
    }

    $lignesParId = [];
    foreach ($lignesInitiales as $ligne) {
        $lignesParId[(int) $ligne["id_ligne"]] = $ligne;
    }

    foreach ($remplacements as $idLigne => $idComposant) {
        if (!is_int($idLigne) || !isset($lignesParId[$idLigne])) {
            throw new DomainException("Une ligne à remplacer n'appartient pas à la demande initiale.");
        }

        if (!is_string($idComposant) || trim($idComposant) === "") {
            throw new DomainException("Le composant de remplacement est invalide.");
        }

        if ($idComposant === (string) $lignesParId[$idLigne]["id_composant"]) {
            throw new DomainException("Le remplacement doit utiliser un autre composant.");
        }
    }

    $identifiants = [];
    foreach ($lignesParId as $idLigne => $ligne) {
        $identifiants[] = $remplacements[$idLigne] ?? (string) $ligne["id_composant"];
    }

    $identifiants = array_values(array_unique($identifiants, SORT_STRING));
    sort($identifiants, SORT_STRING);

    return $identifiants;
}

/**
 * Relit les composants effectivement proposés, et leur stock disponible.
 * Le verrouillage se fait dans un ordre stable, comme pour l'acceptation.
 */
function recupererComposantsProposition(
    PDO $pdo,
    array $identifiants,
    bool $verrouiller = false
): array {
    $sql = "
        SELECT id_composant, reference, libelle, famille, emplacement,
               quantite_stock, quantite_reservee
        FROM composants
        WHERE id_composant = :id_composant
    ";
    if ($verrouiller) {
        $sql .= " FOR UPDATE";
    }

    $identifiants = array_values(array_unique($identifiants, SORT_STRING));
    sort($identifiants, SORT_STRING);
    $requete = $pdo->prepare($sql);
    $composants = [];

    foreach ($identifiants as $idComposant) {
        $requete->execute(["id_composant" => $idComposant]);
        $composant = $requete->fetch(PDO::FETCH_ASSOC);
        $requete->closeCursor();

        if ($composant === false ||
            (string) $composant["id_composant"] !== (string) $idComposant) {
            throw new DomainException("Un composant de la proposition n'existe plus ou est invalide.");
        }

        $stock = (int) $composant["quantite_stock"];
        $reserve = (int) $composant["quantite_reservee"];
        if ($reserve < 0 || $stock < $reserve) {
            throw new RuntimeException("Stock incohérent pour le composant " . $idComposant . ".");
        }

        $composant["quantite_disponible"] = $stock - $reserve;
        $composants[$idComposant] = $composant;
    }

    return $composants;
}

/**
 * Construit la proposition en conservant toutes les lignes et quantités de V1.
 * Seules les références effectivement remplacées sont modifiées.
 * id_ligne demeure l'identifiant de V1 pour les contrôles et l'affichage.
 */
function construireLignesProposition(
    array $lignesInitiales,
    array $remplacements,
    array $composants
): array {
    determinerComposantsProposition($lignesInitiales, $remplacements);
    $lignes = [];

    foreach ($lignesInitiales as $originale) {
        $idLigne = (int) $originale["id_ligne"];
        $estRemplacee = isset($remplacements[$idLigne]);
        $idComposant = $remplacements[$idLigne] ?? (string) $originale["id_composant"];
        $composant = $composants[$idComposant] ?? null;

        if ($composant === null) {
            throw new DomainException("Un composant de la proposition est introuvable.");
        }

        if ($estRemplacee &&
            strcasecmp((string) $composant["reference"], (string) $originale["reference_composant"]) === 0) {
            throw new DomainException("Le remplacement doit utiliser une autre référence.");
        }

        $ligne = $originale;
        $ligne["id_ligne"] = $idLigne;
        $ligne["id_ligne_remplacee"] = $estRemplacee ? $idLigne : null;
        $ligne["est_remplacee"] = $estRemplacee;
        $ligne["reference_initiale"] = $originale["reference_composant"];
        $ligne["libelle_initial"] = $originale["libelle_composant"];
        $ligne["type_demande_initial"] = $originale["type_demande"];

        if ($estRemplacee) {
            $ligne["id_composant"] = $idComposant;
            $ligne["reference_composant"] = $composant["reference"];
            $ligne["libelle_composant"] = $composant["libelle"];
            $ligne["type_demande"] = "STANDARD";
        }

        $ligne["famille"] = $composant["famille"];
        $ligne["emplacement"] = $composant["emplacement"];
        $ligne["quantite_stock"] = (int) $composant["quantite_stock"];
        $ligne["quantite_reservee"] = (int) $composant["quantite_reservee"];
        $ligne["quantite_disponible"] = (int) $composant["quantite_disponible"];
        $lignes[] = $ligne;
    }

    return $lignes;
}

/** Construit les lignes à partir du catalogue actuel et de la demande initiale. */
function recupererLignesProposition(
    PDO $pdo,
    array $lignesInitiales,
    array $remplacements,
    bool $verrouiller = false
): array {
    $identifiants = determinerComposantsProposition($lignesInitiales, $remplacements);
    $composants = recupererComposantsProposition($pdo, $identifiants, $verrouiller);

    return construireLignesProposition($lignesInitiales, $remplacements, $composants);
}

/**
 * Représentation stable des lignes confirmées.
 * Le stock est volontairement exclu : il est revérifié à la transmission.
 */
function construireResumeProposition(array $lignes): array
{
    $resume = [];
    foreach ($lignes as $ligne) {
        $resume[] = [
            "id_ligne" => (int) $ligne["id_ligne"],
            "id_composant" => (string) $ligne["id_composant"],
            "reference_composant" => (string) $ligne["reference_composant"],
            "libelle_composant" => (string) $ligne["libelle_composant"],
            "quantite" => (int) $ligne["quantite"],
            "type_demande" => (string) $ligne["type_demande"],
            "id_ligne_remplacee" => $ligne["id_ligne_remplacee"]
        ];
    }

    return $resume;
}

/** Vérifie qu'une proposition complète peut être envoyée au client. */
function verifierPropositionModification(array $lignes, array $remplacements): array
{
    $resultat = verifierDisponibiliteCommande($lignes);

    if (empty($remplacements)) {
        $resultat["erreurs"][] = "Au moins une référence doit être remplacée.";
    }

    $resultat["peut_transmettre"] =
        $resultat["peut_accepter"] && !empty($remplacements);

    return $resultat;
}

/**
 * Enregistre la proposition du magasinier dans une transaction.
 * Retourne l'identifiant de la nouvelle version.
 * Aucun stock ni aucune réservation ne sont modifiés.
 */
function modifierCommandeMagasinier(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionInitialeAttendue,
    int $numeroDerniereVersionAttendu,
    array $remplacements,
    array $resumeConfirme
): int {
    if ($pdo->inTransaction()) {
        throw new LogicException("Une transaction est déjà en cours.");
    }

    // Les fonctions d'insertion existantes utilisent le mode exception PDO.
    if ((int) $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
        throw new LogicException("Le mode exception PDO est requis pour la transaction.");
    }

    $pdo->beginTransaction();

    try {
        verifierMagasinierPourCommande($pdo, $idUtilisateur);
        $commande = verrouillerCommande($pdo, $idCommande);
        $idStatutInitial = rechercherIdStatut($pdo, "EN_ATTENTE_MAGASINIER");

        if ((int) $commande["id_statut"] !== $idStatutInitial) {
            throw new DomainException("Cette commande n'est plus en attente du magasinier.");
        }

        $versions = recupererVersionsPourModification($pdo, $idCommande, true);

        if ($versions["id_version_initiale"] !== $idVersionInitialeAttendue ||
            $versions["numero_derniere_version"] !== $numeroDerniereVersionAttendu) {
            throw new DomainException(
                "La commande a évolué depuis le début de la modification. Veuillez recommencer."
            );
        }

        // Aucune version de la commande ne doit déjà avoir été réservée.
        $requete = $pdo->prepare("
            SELECT r.id_reservation
            FROM reservations r
            INNER JOIN lignes_commande l ON l.id_ligne = r.id_ligne
            INNER JOIN versions_commande v ON v.id_version = l.id_version
            WHERE v.id_commande = :id_commande
            LIMIT 1 FOR UPDATE
        ");
        $requete->execute(["id_commande" => $idCommande]);
        $reservationExistante = $requete->fetchColumn();
        $requete->closeCursor();

        if ($reservationExistante !== false) {
            throw new RuntimeException("La commande possède déjà une réservation.");
        }

        $lignesInitiales = verrouillerLignesVersionCommande($pdo, $idVersionInitialeAttendue);
        $lignes = recupererLignesProposition($pdo, $lignesInitiales, $remplacements, true);
        $verification = verifierPropositionModification($lignes, $remplacements);

        if (!$verification["peut_transmettre"]) {
            throw new DomainException(implode(
                " ",
                $verification["erreurs"] ?: ["Certaines lignes de la proposition sont invalides."]
            ));
        }

        if (construireResumeProposition($lignes) !== $resumeConfirme) {
            throw new DomainException("La proposition a changé. Veuillez la confirmer de nouveau.");
        }

        $numeroNouvelleVersion = $versions["numero_derniere_version"] + 1;
        $idNouvelleVersion = insererVersionCommande(
            $pdo, $idCommande, $numeroNouvelleVersion, $idUtilisateur
        );

        foreach ($lignes as $ligne) {
            insererLigneCommande(
                $pdo, $idNouvelleVersion, $ligne, $ligne["id_ligne_remplacee"]
            );
        }

        $idStatutClient = rechercherIdStatut($pdo, "EN_ATTENTE_CLIENT");
        $requete = $pdo->prepare("
            UPDATE commandes
            SET id_statut = :id_statut, date_modification = CURRENT_TIMESTAMP
            WHERE id_commande = :id_commande AND id_statut = :id_statut_initial
        ");
        $requete->execute([
            "id_statut" => $idStatutClient,
            "id_commande" => $idCommande,
            "id_statut_initial" => $idStatutInitial
        ]);

        if ($requete->rowCount() !== 1) {
            throw new DomainException("Le statut de la commande a changé.");
        }

        enregistrerHistoriqueCommande(
            $pdo,
            $idCommande,
            $idUtilisateur,
            "MODIFICATION",
            "Proposition de modification V" . $numeroNouvelleVersion . " transmise au client."
        );

        $pdo->commit();

        return $idNouvelleVersion;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/* ==================================================
   ACCEPTATION ET REFUS D'UNE PROPOSITION PAR LE CLIENT
   ================================================== */

/**
 * Verrouille la commande et sa proposition active.
 *
 * Le compte client a été relu dans la transaction ; son groupe actuel
 * doit correspondre au groupe propriétaire de la commande.
 */
function verrouillerPropositionClient(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue
): array {
    $client = verifierClientPourCommande($pdo, $idUtilisateur);
    $commande = verrouillerCommande($pdo, $idCommande);

    if ((int) $client["id_groupe"] <= 0 ||
        (int) $client["id_groupe"] !== (int) $commande["id_groupe"]) {
        throw new DomainException("Vous n'avez pas accès à cette commande.");
    }

    $idStatutInitial = rechercherIdStatut($pdo, "EN_ATTENTE_CLIENT");

    if ((int) $commande["id_statut"] !== $idStatutInitial) {
        throw new DomainException("Cette commande n'est plus en attente de votre réponse.");
    }

    // En attente du client, seule la dernière proposition peut être traitée.
    // Toutes les versions sont relues sous verrou, après la commande.
    $requete = $pdo->prepare("
        SELECT id_version, numero_version
        FROM versions_commande
        WHERE id_commande = :id_commande
        ORDER BY numero_version DESC, id_version DESC
        FOR UPDATE
    ");
    $requete->execute(["id_commande" => $idCommande]);
    $versions = $requete->fetchAll(PDO::FETCH_ASSOC);
    $requete->closeCursor();

    $versionActive = $versions[0] ?? null;
    $versionInitiale = rechercherVersionParNumero($versions, 1);

    if ($versionInitiale === null || $versionActive === null ||
        (int) $versionActive["numero_version"] <= 1) {
        throw new RuntimeException("La commande ne possède pas de proposition valide.");
    }

    if ((int) $versionActive["id_version"] !== $idVersionAttendue) {
        throw new DomainException(
            "Cette proposition n'est plus active. Veuillez consulter la nouvelle proposition."
        );
    }

    $numeroVersion = (int) $versionActive["numero_version"];

    if (isset($versions[1]) &&
        (int) $versions[1]["numero_version"] === $numeroVersion) {
        throw new RuntimeException("Plusieurs versions actives ont été détectées.");
    }

    // Une proposition en attente du client ne doit jamais être réservée,
    // que ce soit sur sa version active ou sur une version précédente.
    $requete = $pdo->prepare("
        SELECT r.id_reservation
        FROM reservations r
        INNER JOIN lignes_commande l ON l.id_ligne = r.id_ligne
        INNER JOIN versions_commande v ON v.id_version = l.id_version
        WHERE v.id_commande = :id_commande
        LIMIT 1 FOR UPDATE
    ");
    $requete->execute(["id_commande" => $idCommande]);
    $reservationExistante = $requete->fetchColumn();
    $requete->closeCursor();

    if ($reservationExistante !== false) {
        throw new RuntimeException("La commande possède déjà une réservation.");
    }

    return [
        "id_statut_initial" => $idStatutInitial,
        "id_version" => (int) $versionActive["id_version"],
        "numero_version" => $numeroVersion
    ];
}

/**
 * Traite la décision du client dans une transaction unique.
 *
 * Acceptation : réserve toutes les lignes de la proposition active.
 * Refus : réactive V1 via le statut EN_ATTENTE_MAGASINIER,
 * sans modifier les versions existantes ni les stocks.
 */
function traiterPropositionClient(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue,
    bool $accepter
): void {
    if ($idUtilisateur <= 0 || $idCommande <= 0 || $idVersionAttendue <= 0) {
        throw new InvalidArgumentException("Identifiants de proposition invalides.");
    }

    if ($pdo->inTransaction()) {
        throw new LogicException("Une transaction est déjà en cours.");
    }

    if ((int) $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
        throw new LogicException("Le mode exception PDO est requis pour la transaction.");
    }

    $pdo->beginTransaction();

    try {
        $proposition = verrouillerPropositionClient(
            $pdo, $idUtilisateur, $idCommande, $idVersionAttendue
        );

        $numeroVersion = $proposition["numero_version"];

        if ($accepter) {
            // Les lignes et les composants sont relus et verrouillés.
            // Le contrôle du stock est effectué sur les quantités cumulées.
            $lignes = verrouillerLignesVersionCommande(
                $pdo, $proposition["id_version"]
            );

            $composants = verifierComposantsPourAcceptation($pdo, $lignes);
            ksort($composants, SORT_STRING);

            // Augmentation du stock réservé (sans décrément du stock physique).
            foreach ($composants as $composant) {
                augmenterStockReserveCommande(
                    $pdo,
                    (string) $composant["id_composant"],
                    (int) $composant["quantite_demandee"]
                );
            }

            // Une réservation pour chaque ligne de la version acceptée.
            foreach ($lignes as $ligne) {
                insererReservationCommande(
                    $pdo, (int) $ligne["id_ligne"], (int) $ligne["quantite"]
                );
            }

            $nouvelEtat = "ACCEPTEE";
            $actionHistorique = "ACCEPTATION_CLIENT";
            $commentaire = "Proposition V" . $numeroVersion . " acceptée par le client.";
        } else {
            // Le refus ne dépend pas de la disponibilité des composants.
            // Aucun stock ni aucune réservation ne sont modifiés.
            // Toutes les versions sont conservées et V1 redevient active
            // grâce à determinerVersionActiveCommande().
            $nouvelEtat = "EN_ATTENTE_MAGASINIER";
            $actionHistorique = "REFUS_CLIENT";
            $commentaire = "Proposition V" . $numeroVersion .
                " refusée par le client. Retour à la demande initiale.";
        }

        $idNouveauStatut = rechercherIdStatut($pdo, $nouvelEtat);

        $requete = $pdo->prepare("
            UPDATE commandes
            SET id_statut = :id_statut, date_modification = CURRENT_TIMESTAMP
            WHERE id_commande = :id_commande AND id_statut = :id_statut_initial
        ");
        $requete->execute([
            "id_statut" => $idNouveauStatut,
            "id_commande" => $idCommande,
            "id_statut_initial" => $proposition["id_statut_initial"]
        ]);

        if ($requete->rowCount() !== 1) {
            throw new DomainException("Le statut de la commande a changé.");
        }

        enregistrerHistoriqueCommande(
            $pdo,
            $idCommande,
            $idUtilisateur,
            $actionHistorique,
            $commentaire
        );

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/** Accepte la proposition active et réserve ses composants. */
function accepterPropositionClient(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue
): void {
    traiterPropositionClient($pdo, $idUtilisateur, $idCommande, $idVersionAttendue, true);
}

/** Refuse la proposition active et rend la demande initiale au magasinier. */
function refuserPropositionClient(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue
): void {
    traiterPropositionClient($pdo, $idUtilisateur, $idCommande, $idVersionAttendue, false);
}

/* ==================================================
   CONFIRMATION DU RETRAIT ET SORTIE DU STOCK
   ================================================== */

/**
 * Récupère les réservations de toutes les versions d'une commande.
 * Le retrait ne doit jamais concerner une version inactive.
 */
function recupererReservationsCommandePourRetrait(
    PDO $pdo,
    int $idCommande,
    bool $verrouiller = false
): array {
    $sql = "
        SELECT r.id_reservation, r.id_ligne, r.quantite,
               r.date_liberation, l.id_version
        FROM reservations r
        INNER JOIN lignes_commande l ON l.id_ligne = r.id_ligne
        INNER JOIN versions_commande v ON v.id_version = l.id_version
        WHERE v.id_commande = :id_commande
        ORDER BY r.id_reservation ASC
    ";

    if ($verrouiller) {
        $sql .= " FOR UPDATE";
    }

    $requete = $pdo->prepare($sql);
    $requete->execute(["id_commande" => $idCommande]);

    return $requete->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Vérifie que chaque ligne de la version acceptée est intégralement
 * réservée et qu'aucune réservation n'est déjà libérée ou inactive.
 *
 * Retourne les quantités à sortir, regroupées par composant.
 */
function verifierReservationsPourRetrait(
    array $lignes,
    array $reservations,
    int $idVersionAttendue
): array {
    if (empty($lignes) || empty($reservations)) {
        throw new DomainException("La commande ne possède pas de réservations valides.");
    }

    $lignesParId = [];
    $quantitesReservees = [];
    $composants = [];
    $idsReservations = [];

    foreach ($lignes as $ligne) {
        $idLigne = (int) $ligne["id_ligne"];
        $quantite = filter_var(
            $ligne["quantite"],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1, "max_range" => 2147483647]]
        );
        $idComposant = (string) $ligne["id_composant"];

        if ($idLigne <= 0 || isset($lignesParId[$idLigne]) ||
            $ligne["type_demande"] !== "STANDARD" ||
            $quantite === false || $idComposant === "") {
            throw new DomainException("Une ligne de la version acceptée est invalide.");
        }

        $lignesParId[$idLigne] = $quantite;
        $quantitesReservees[$idLigne] = 0;

        if (!isset($composants[$idComposant])) {
            $composants[$idComposant] = [
                "id_composant" => $idComposant,
                "reference_composant" => $ligne["reference_composant"],
                "quantite_a_sortir" => 0
            ];
        }

        $composants[$idComposant]["quantite_a_sortir"] += $quantite;
    }

    foreach ($reservations as $reservation) {
        $idReservation = (int) $reservation["id_reservation"];
        $idLigne = (int) $reservation["id_ligne"];
        $quantite = filter_var(
            $reservation["quantite"],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1, "max_range" => 2147483647]]
        );

        if ($idReservation <= 0 || isset($idsReservations[$idReservation]) ||
            $reservation["date_liberation"] !== null ||
            (int) $reservation["id_version"] !== $idVersionAttendue ||
            !isset($lignesParId[$idLigne]) || $quantite === false) {
            throw new DomainException(
                "Les réservations ne correspondent pas à la version acceptée ou ont déjà été libérées."
            );
        }

        $idsReservations[$idReservation] = true;
        $quantitesReservees[$idLigne] += $quantite;
    }

    foreach ($lignesParId as $idLigne => $quantite) {
        if ($quantitesReservees[$idLigne] !== $quantite) {
            throw new DomainException(
                "La quantité réservée d'une ligne ne correspond pas à la quantité acceptée."
            );
        }
    }

    // Ordre stable pour le verrouillage des composants.
    ksort($composants, SORT_STRING);

    return $composants;
}

/**
 * Vérifie le stock physique et le stock réservé avant la sortie.
 * Ne compare pas au stock disponible : les unités sont déjà réservées.
 */
function verifierStocksPourRetrait(
    PDO $pdo,
    array $composants,
    bool $verrouiller = false
): void {
    $sql = "
        SELECT quantite_stock, quantite_reservee
        FROM composants
        WHERE id_composant = :id_composant
    ";

    if ($verrouiller) {
        $sql .= " FOR UPDATE";
    }

    ksort($composants, SORT_STRING);
    $requete = $pdo->prepare($sql);

    foreach ($composants as $composant) {
        $requete->execute(["id_composant" => $composant["id_composant"]]);
        $stock = $requete->fetch(PDO::FETCH_ASSOC);
        $requete->closeCursor();

        if ($stock === false) {
            throw new DomainException("Un composant de la commande n'existe plus.");
        }

        $physique = (int) $stock["quantite_stock"];
        $reserve = (int) $stock["quantite_reservee"];
        $quantite = $composant["quantite_a_sortir"];

        if ($quantite <= 0 || $reserve < $quantite || $physique < $reserve) {
            throw new DomainException(
                "Le stock ou les réservations sont incohérents pour la référence "
                . $composant["reference_composant"] . "."
            );
        }
    }
}

/** Déduit des stocks physique et réservé les quantités effectivement retirées. */
function diminuerStocksPourRetrait(PDO $pdo, string $idComposant, int $quantite): void
{
    if ($quantite <= 0) {
        throw new InvalidArgumentException("La quantité à retirer est invalide.");
    }

    $requete = $pdo->prepare("
        UPDATE composants
        SET quantite_stock = quantite_stock - :quantite_stock,
            quantite_reservee = quantite_reservee - :quantite_reservee
        WHERE id_composant = :id_composant
          AND quantite_stock >= quantite_reservee
          AND quantite_stock >= :minimum_stock
          AND quantite_reservee >= :minimum_reserve
    ");

    $requete->execute([
        "quantite_stock" => $quantite,
        "quantite_reservee" => $quantite,
        "id_composant" => $idComposant,
        "minimum_stock" => $quantite,
        "minimum_reserve" => $quantite
    ]);

    if ($requete->rowCount() !== 1) {
        throw new DomainException("Impossible de retirer les quantités réservées.");
    }
}

/**
 * Libère les réservations sans les supprimer.
 * Leur conservation permet de retrouver la version réceptionnée.
 */
function libererReservationsPourRetrait(PDO $pdo, array $reservations): void
{
    $requete = $pdo->prepare("
        UPDATE reservations
        SET date_liberation = CURRENT_TIMESTAMP
        WHERE id_reservation = :id_reservation
          AND date_liberation IS NULL
    ");

    foreach ($reservations as $reservation) {
        $requete->execute(["id_reservation" => (int) $reservation["id_reservation"]]);

        if ($requete->rowCount() !== 1) {
            throw new DomainException("Une réservation n'a pas pu être libérée.");
        }
    }
}

/**
 * Confirme le retrait intégral d'une commande acceptée.
 * Aucune opération PDF n'est réalisée ici.
 *
 * Retourne après validation de la transaction ; toute erreur provoque
 * l'annulation des écritures de stock, de réservation et de statut.
 */
function confirmerRetraitCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idVersionAttendue
): void {
    if ($idUtilisateur <= 0 || $idCommande <= 0 || $idVersionAttendue <= 0) {
        throw new InvalidArgumentException("Les identifiants du retrait sont invalides.");
    }

    if ($pdo->inTransaction()) {
        throw new LogicException("Une transaction est déjà en cours.");
    }

    if ((int) $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
        throw new LogicException("Le mode exception PDO est requis pour la transaction.");
    }

    $pdo->beginTransaction();

    try {
        verifierMagasinierPourCommande($pdo, $idUtilisateur);
        $commande = verrouillerCommande($pdo, $idCommande);
        $idStatutAccepte = rechercherIdStatut($pdo, "ACCEPTEE");

        if ((int) $commande["id_statut"] !== $idStatutAccepte) {
            throw new DomainException("Cette commande n'est plus en attente de retrait.");
        }

        // Les réservations identifient la version réellement acceptée.
        $reservations = recupererReservationsCommandePourRetrait($pdo, $idCommande, true);

        if (empty($reservations) ||
            (int) $reservations[0]["id_version"] !== $idVersionAttendue) {
            throw new DomainException("La version à réceptionner n'est pas la version acceptée.");
        }

        // Les lignes sont relues côté serveur. Les quantités du formulaire
        // ne sont jamais utilisées pour les mouvements de stock.
        $lignes = verrouillerLignesVersionCommande($pdo, $idVersionAttendue);
        $composants = verifierReservationsPourRetrait(
            $lignes, $reservations, $idVersionAttendue
        );

        // Vérifier et verrouiller les stocks dans un ordre stable.
        verifierStocksPourRetrait($pdo, $composants, true);

        // Identifier le statut final avant toute écriture.
        $idStatutReceptionne = rechercherIdStatut($pdo, "RECEPTIONNEE");

        foreach ($composants as $composant) {
            diminuerStocksPourRetrait(
                $pdo,
                $composant["id_composant"],
                $composant["quantite_a_sortir"]
            );
        }

        libererReservationsPourRetrait($pdo, $reservations);

        // Clôturer la commande et dater sa réception.
        $requete = $pdo->prepare("
            UPDATE commandes
            SET id_statut = :id_statut,
                date_reception = CURRENT_TIMESTAMP,
                date_modification = CURRENT_TIMESTAMP
            WHERE id_commande = :id_commande
              AND id_statut = :id_statut_initial
              AND date_reception IS NULL
        ");
        $requete->execute([
            "id_statut" => $idStatutReceptionne,
            "id_commande" => $idCommande,
            "id_statut_initial" => $idStatutAccepte
        ]);

        if ($requete->rowCount() !== 1) {
            throw new DomainException("La commande a déjà été réceptionnée ou son statut a changé.");
        }

        enregistrerHistoriqueCommande(
            $pdo,
            $idCommande,
            $idUtilisateur,
            "RECEPTION_MAGASINIER",
            "Retrait confirmé par le magasinier."
        );

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
