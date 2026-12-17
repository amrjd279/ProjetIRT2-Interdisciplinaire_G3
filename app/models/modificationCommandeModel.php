<?php

require_once __DIR__ . "/commandeModel.php";
require_once __DIR__ . "/composantModel.php";

/* ==================================================
   BROUILLONS DE MODIFICATION DES COMMANDES EN SESSION
   ================================================== */

/**
 * Les brouillons sont indépendants pour chaque commande.
 * La session ne contient que les identifiants de remplacement :
 * les quantités et les informations du catalogue sont relues côté serveur.
 */
function verifierSessionModificationCommande(int $idUtilisateur): void
{
    if ($idUtilisateur <= 0 ||
        ($_SESSION["utilisateur"]["role"] ?? null) !== "MAGASINIER" ||
        (int) ($_SESSION["utilisateur"]["id_utilisateur"] ?? 0) !== $idUtilisateur) {
        throw new DomainException("Seuls les magasiniers peuvent modifier les commandes.");
    }
}

/** Récupère le contexte actuel de la commande pour la préparation du brouillon. */
function recupererContexteModificationCommande(PDO $pdo, int $idCommande): array
{
    if ($idCommande <= 0) {
        throw new DomainException("Identifiant de commande invalide.");
    }

    $commande = rechercherCommandeParId($pdo, $idCommande);
    if ($commande === null) {
        throw new DomainException("Cette commande n'existe pas.");
    }

    if ($commande["etat"] !== "EN_ATTENTE_MAGASINIER") {
        throw new DomainException("Cette commande ne peut plus être modifiée.");
    }

    $versions = recupererVersionsPourModification($pdo, $idCommande);
    $lignesInitiales = recupererLignesInitialesModification(
        $pdo, $versions["id_version_initiale"]
    );

    if (empty($lignesInitiales)) {
        throw new DomainException("La commande ne contient aucune ligne.");
    }

    return [
        "commande" => $commande,
        "id_version_initiale" => $versions["id_version_initiale"],
        "numero_derniere_version" => $versions["numero_derniere_version"],
        "lignes_initiales" => $lignesInitiales
    ];
}

/** Récupère le brouillon de l'utilisateur pour une commande donnée. */
function recupererModificationCommande(int $idUtilisateur, int $idCommande): ?array
{
    verifierSessionModificationCommande($idUtilisateur);

    $modification = $_SESSION["modifications_commandes"][$idCommande] ?? null;

    if ($modification === null ||
        $modification["id_utilisateur"] !== $idUtilisateur) {
        return null;
    }

    return $modification;
}

/** Vérifie que le brouillon se rapporte toujours à la demande initiale active. */
function verifierContexteBrouillonCommande(array $modification, array $contexte): void
{
    if ($modification["id_version_initiale"] !== $contexte["id_version_initiale"] ||
        $modification["numero_derniere_version"] !== $contexte["numero_derniere_version"]) {
        throw new DomainException(
            "La commande a évolué. Annulez ce brouillon et recommencez depuis la demande initiale."
        );
    }
}

/** Crée un brouillon ou récupère le brouillon existant sans l'écraser. */
function initialiserModificationCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande
): array {
    verifierSessionModificationCommande($idUtilisateur);
    $contexte = recupererContexteModificationCommande($pdo, $idCommande);

    $modification = recupererModificationCommande($idUtilisateur, $idCommande);

    if ($modification !== null) {
        verifierContexteBrouillonCommande($modification, $contexte);
        return $modification;
    }

    $modification = [
        "id_commande" => $idCommande,
        "id_utilisateur" => $idUtilisateur,
        "id_version_initiale" => $contexte["id_version_initiale"],
        "numero_derniere_version" => $contexte["numero_derniere_version"],
        "remplacements" => [],
        "confirmation" => null
    ];

    $_SESSION["modifications_commandes"][$idCommande] = $modification;

    return $modification;
}

/** Supprime uniquement le brouillon de cette commande. */
function supprimerModificationCommande(int $idUtilisateur, int $idCommande): void
{
    if (recupererModificationCommande($idUtilisateur, $idCommande) !== null) {
        unset($_SESSION["modifications_commandes"][$idCommande]);
    }

    if (empty($_SESSION["modifications_commandes"])) {
        unset($_SESSION["modifications_commandes"]);
    }
}

/** Annule la confirmation sans perdre les remplacements en cours. */
function annulerConfirmationModificationCommande(int $idUtilisateur, int $idCommande): void
{
    if (recupererModificationCommande($idUtilisateur, $idCommande) !== null) {
        $_SESSION["modifications_commandes"][$idCommande]["confirmation"] = null;
    }
}

/** Charge un brouillon existant et contrôle la version et le statut actuels. */
function chargerModificationCommande(PDO $pdo, int $idUtilisateur, int $idCommande): array
{
    $modification = recupererModificationCommande($idUtilisateur, $idCommande);

    if ($modification === null) {
        throw new DomainException("Veuillez d'abord commencer la modification de la commande.");
    }

    $contexte = recupererContexteModificationCommande($pdo, $idCommande);
    verifierContexteBrouillonCommande($modification, $contexte);

    return [
        "modification" => $modification,
        "contexte" => $contexte
    ];
}

/** Reconstruit l'état de la proposition pour la future vue de modification. */
function construireEtatModificationCommande(
    PDO $pdo,
    array $contexte,
    array $modification
): array {
    $lignes = recupererLignesProposition(
        $pdo, $contexte["lignes_initiales"], $modification["remplacements"]
    );

    $verification = verifierPropositionModification($lignes, $modification["remplacements"]);

    return [
        "commande" => $contexte["commande"],
        "modification" => $modification,
        "lignes_initiales" => $contexte["lignes_initiales"],
        "lignes_proposition" => $lignes,
        "verification" => $verification,
        "peut_transmettre" => $verification["peut_transmettre"]
    ];
}

/** Récupère toutes les données nécessaires à l'affichage du brouillon. */
function recupererPropositionCommande(PDO $pdo, int $idUtilisateur, int $idCommande): array
{
    $donnees = chargerModificationCommande($pdo, $idUtilisateur, $idCommande);

    return construireEtatModificationCommande(
        $pdo, $donnees["contexte"], $donnees["modification"]
    );
}

/** Recherche une ligne appartenant à la version initiale. */
function rechercherLigneInitialeModification(array $lignesInitiales, int $idLigne): array
{
    foreach ($lignesInitiales as $ligne) {
        if ((int) $ligne["id_ligne"] === $idLigne) {
            return $ligne;
        }
    }

    throw new DomainException("Cette ligne n'appartient pas à la demande initiale.");
}

/**
 * Quantités déjà attribuées aux autres lignes STANDARD.
 * La ligne à modifier est exclue, pour pouvoir changer un remplacement.
 */
function calculerQuantitesAutresLignes(array $lignes, int $idLigne): array
{
    $quantites = [];

    foreach ($lignes as $ligne) {
        if ((int) $ligne["id_ligne"] === $idLigne || $ligne["type_demande"] !== "STANDARD") {
            continue;
        }

        $idComposant = (string) $ligne["id_composant"];
        $quantites[$idComposant] = ($quantites[$idComposant] ?? 0) + (int) $ligne["quantite"];
    }

    return $quantites;
}

/**
 * Recherche les références pouvant remplacer la ligne sélectionnée.
 * Toutes les familles sont autorisées, et le stock cumulé est pris en compte.
 */
function rechercherRemplacementsDisponibles(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idLigne,
    string $recherche = "",
    string $famille = ""
): array {
    $etat = recupererPropositionCommande($pdo, $idUtilisateur, $idCommande);
    $ligne = rechercherLigneInitialeModification($etat["lignes_initiales"], $idLigne);
    $quantites = calculerQuantitesAutresLignes($etat["lignes_proposition"], $idLigne);

    $resultats = [];
    foreach (recupererComposants($pdo, $recherche, $famille) as $composant) {
        $idComposant = (string) $composant["id_composant"];

        if ($idComposant === (string) $ligne["id_composant"] ||
            strcasecmp((string) $composant["reference"], (string) $ligne["reference_composant"]) === 0) {
            continue;
        }

        $stock = (int) $composant["quantite_stock"];
        $reserve = (int) $composant["quantite_reservee"];
        if ($reserve < 0 || $stock < $reserve) {
            continue;
        }

        $quantiteDisponible = max(0, $stock - $reserve - ($quantites[$idComposant] ?? 0));
        if ($quantiteDisponible < (int) $ligne["quantite"]) {
            continue;
        }

        $composant["quantite_disponible_proposition"] = $quantiteDisponible;
        $resultats[] = $composant;
    }

    return $resultats;
}

/**
 * Ajoute ou change le remplacement d'une ligne, sans modifier sa quantité.
 * Le brouillon n'est enregistré que si le composant choisi dispose du stock
 * cumulé nécessaire dans la proposition.
 */
function enregistrerRemplacementCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idLigne,
    string $idComposant
): array {
    $donnees = chargerModificationCommande($pdo, $idUtilisateur, $idCommande);
    $contexte = $donnees["contexte"];
    $modification = $donnees["modification"];

    rechercherLigneInitialeModification($contexte["lignes_initiales"], $idLigne);

    $ancienComposant = $modification["remplacements"][$idLigne] ?? null;
    $modification["remplacements"][$idLigne] = $idComposant;
    ksort($modification["remplacements"], SORT_NUMERIC);

    $etat = construireEtatModificationCommande($pdo, $contexte, $modification);
    $composant = $etat["verification"]["composants"][$idComposant] ?? null;

    if ($composant === null || !$composant["stock_suffisant"] ||
        isset($etat["verification"]["erreurs_lignes"][$idLigne])) {
        throw new DomainException("Le stock disponible est insuffisant ou le remplacement est invalide.");
    }

    if ($ancienComposant !== $idComposant) {
        $modification["confirmation"] = null;
    }

    $_SESSION["modifications_commandes"][$idCommande] = $modification;
    $etat["modification"] = $modification;

    return $etat;
}

/** Restaure une ligne à sa demande initiale sans toucher aux autres lignes. */
function annulerRemplacementCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    int $idLigne
): array {
    $donnees = chargerModificationCommande($pdo, $idUtilisateur, $idCommande);
    $contexte = $donnees["contexte"];
    $modification = $donnees["modification"];

    rechercherLigneInitialeModification($contexte["lignes_initiales"], $idLigne);

    if (isset($modification["remplacements"][$idLigne])) {
        unset($modification["remplacements"][$idLigne]);
        $modification["confirmation"] = null;
        $_SESSION["modifications_commandes"][$idCommande] = $modification;
    }

    return construireEtatModificationCommande($pdo, $contexte, $modification);
}

/**
 * Prépare la confirmation en mémorisant les lignes effectivement présentées.
 * Le jeton CSRF standard de l'application sera contrôlé dans le contrôleur.
 */
function preparerConfirmationModificationCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande
): array {
    annulerConfirmationModificationCommande($idUtilisateur, $idCommande);
    $etat = recupererPropositionCommande($pdo, $idUtilisateur, $idCommande);

    if (!$etat["peut_transmettre"]) {
        throw new DomainException(implode(
            " ",
            $etat["verification"]["erreurs"] ?: ["Certaines lignes de la proposition sont invalides."]
        ));
    }

    $confirmation = [
        "remplacements" => $etat["modification"]["remplacements"],
        "lignes" => construireResumeProposition($etat["lignes_proposition"])
    ];

    $_SESSION["modifications_commandes"][$idCommande]["confirmation"] = $confirmation;
    $etat["modification"]["confirmation"] = $confirmation;

    return $etat;
}

/**
 * Transmet définitivement la proposition confirmée.
 * En cas d'échec, le brouillon demeure disponible ; il n'est supprimé
 * qu'après le succès de la transaction.
 */
function transmettreModificationCommande(PDO $pdo, int $idUtilisateur, int $idCommande): int
{
    $donnees = chargerModificationCommande($pdo, $idUtilisateur, $idCommande);
    $modification = $donnees["modification"];
    $confirmation = $modification["confirmation"] ?? null;

    if ($confirmation === null ||
        $confirmation["remplacements"] !== $modification["remplacements"]) {
        throw new DomainException("Veuillez d'abord confirmer la proposition de modification.");
    }

    $idNouvelleVersion = modifierCommandeMagasinier(
        $pdo,
        $idUtilisateur,
        $idCommande,
        $modification["id_version_initiale"],
        $modification["numero_derniere_version"],
        $modification["remplacements"],
        $confirmation["lignes"]
    );

    supprimerModificationCommande($idUtilisateur, $idCommande);

    return $idNouvelleVersion;
}
