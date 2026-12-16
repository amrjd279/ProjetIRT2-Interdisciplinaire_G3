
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