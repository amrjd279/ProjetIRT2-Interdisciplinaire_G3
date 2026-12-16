<?php

/**
 * Initialise le panier dans la session s'il n'existe pas.
 */
function initialiserPanier(): void
{
    if (!isset($_SESSION["panier"])) {
        $_SESSION["panier"] = [];
    }
}

/**
 * Récupère le contenu du panier.
 */
function recupererPanier(): array
{
    initialiserPanier();

    return $_SESSION["panier"];
}

/**
 * Vérifie si le panier est vide.
 */
function panierEstVide(): bool
{
    return empty(recupererPanier());
}
/**
 * Enregistre les lignes d'une sélection dans le panier.
 */
function ajouterLignesAuPanier(array $lignes): void
{
    if (empty($lignes)) {
        return;
    }

    initialiserPanier();

    $reference = $lignes[0]["reference_composant"];
    $nouvellesLignes = [];

    foreach ($lignes as $ligne) {
        $typeDemande = $ligne["type_demande"];
        $nouvellesLignes[$typeDemande] = $ligne;
    }

    // Vérification d'une modification effective.
    $anciennesLignes = $_SESSION["panier"][$reference] ?? [];

    if ($anciennesLignes === $nouvellesLignes) {
        return;
    }

    $_SESSION["panier"][$reference] = $nouvellesLignes;

    // Invalidation de la confirmation.
    supprimerConfirmationCommande();
}
/**
 * Recherche une ligne précise dans le panier.
 */
function rechercherLignePanier(
    string $reference,
    string $typeDemande
): ?array
{
    initialiserPanier();

    return $_SESSION["panier"][$reference][$typeDemande] ?? null;
}
/**
 * Modifie la quantité d'une ligne existante du panier.
 */
function modifierQuantiteLignePanier(
    string $reference,
    string $typeDemande,
    int $quantite
): bool {
    initialiserPanier();

    if ($quantite < 1 || $quantite > 2147483647) {
        return false;
    }

    if (!in_array(
        $typeDemande,
        ["STANDARD", "REMPLACEMENT"],
        true
    )) {
        return false;
    }

    if (!isset($_SESSION["panier"][$reference][$typeDemande])) {
        return false;
    }

    // Aucune modification si la quantité est identique.
    if (
        $_SESSION["panier"][$reference][$typeDemande]["quantite"]
        === $quantite
    ) {
        return true;
    }

    $_SESSION["panier"][$reference][$typeDemande]["quantite"] = $quantite;

    // Invalidation de la confirmation.
    supprimerConfirmationCommande();

    return true;
}
/**
 * Supprime une ligne précise du panier.
 */
function supprimerLignePanier(
    string $reference,
    string $typeDemande
): bool {
    initialiserPanier();

    if (!in_array(
        $typeDemande,
        ["STANDARD", "REMPLACEMENT"],
        true
    )) {
        return false;
    }

    if (!isset($_SESSION["panier"][$reference][$typeDemande])) {
        return false;
    }

    unset($_SESSION["panier"][$reference][$typeDemande]);

    // Suppression de la référence si elle ne contient plus de lignes.
    if (empty($_SESSION["panier"][$reference])) {
        unset($_SESSION["panier"][$reference]);
    }

    // Invalidation de la confirmation.
    supprimerConfirmationCommande();

    return true;
}
/**
 * Supprime toutes les lignes du panier.
 */
function viderPanier(): void
{
    $_SESSION["panier"] = [];

    // Suppression de toute confirmation restante.
    supprimerConfirmationCommande();
}
/**
 * Vérifie la validité de toutes les lignes du panier.
 *
 * Retourne les erreurs classées par référence et type de demande.
 * Un tableau vide signifie que toutes les lignes sont valides.
 */
function verifierPanier(PDO $pdo): array
{
    $panier = recupererPanier();
    $erreursLignes = [];

    foreach ($panier as $reference => $lignes) {

        // Récupération du composant et de son stock actuel.
        $composant = rechercherComposantParReference(
            $pdo,
            $reference
        );

        foreach ($lignes as $typeDemande => $ligne) {

            // Vérification du type de demande.
            if (!in_array(
                $typeDemande,
                ["STANDARD", "REMPLACEMENT"],
                true
            )) {
                $erreursLignes[$reference][$typeDemande] =
                    "Type de demande invalide.";

                continue;
            }

            // Vérification de la quantité.
            $quantite = filter_var(
                $ligne["quantite"] ?? null,
                FILTER_VALIDATE_INT,
                [
                    "options" => [
                        "min_range" => 1,
                        "max_range" => 2147483647
                    ]
                ]
            );

            if ($quantite === false) {

                $erreursLignes[$reference][$typeDemande] =
                    "La quantité doit être un entier positif.";

                continue;
            }

            // Vérification de l'existence du composant.
            if ($composant === null) {

                $erreursLignes[$reference][$typeDemande] =
                    "Ce composant n'existe plus dans le catalogue.";

                continue;
            }

            // Vérification de l'identité du composant.
            if ($ligne["id_composant"] !== $composant["id_composant"]) {

                $erreursLignes[$reference][$typeDemande] =
                    "Le composant a changé. Veuillez le sélectionner à nouveau.";

                continue;
            }

            // Vérification du stock pour les demandes standard.
            if ($typeDemande === "STANDARD") {

                $quantiteDisponible = max(
                    0,
                    (int) $composant["quantite_disponible"]
                );

                if ($quantite > $quantiteDisponible) {

                    $erreursLignes[$reference][$typeDemande] =
                        "Stock insuffisant. " .
                        "Quantité disponible : " .
                        $quantiteDisponible . ".";
                }
            }
        }
    }

    return $erreursLignes;
}

/**
 * Crée une confirmation à partir du panier actuel.
 */
function creerConfirmationCommande(
    int $idUtilisateur,
    int $idGroupe
): array {
    $panier = recupererPanier();

    if (empty($panier)) {
        throw new DomainException(
            "Impossible de confirmer un panier vide."
        );
    }

    if ($idUtilisateur <= 0 || $idGroupe <= 0) {
        throw new InvalidArgumentException(
            "L'utilisateur ou le groupe est invalide."
        );
    }

    $_SESSION["confirmation_commande"] = [
        "panier" => $panier,
        "id_utilisateur" => $idUtilisateur,
        "id_groupe" => $idGroupe
    ];

    return $_SESSION["confirmation_commande"];
}
/**
 * Récupère la confirmation actuellement enregistrée.
 */
function recupererConfirmationCommande(): ?array
{
    return $_SESSION["confirmation_commande"] ?? null;
}
/**
 * Vérifie si une confirmation existe en session.
 */
function confirmationCommandeExiste(): bool
{
    return recupererConfirmationCommande() !== null;
}
/**
 * Supprime la confirmation de commande en session.
 */
function supprimerConfirmationCommande(): void
{
    unset($_SESSION["confirmation_commande"]);
}
/**
 * Vérifie que la confirmation correspond toujours
 * à l'utilisateur, au groupe et au panier actuel.
 */
function verifierConfirmationCommande(
    int $idUtilisateur,
    int $idGroupe
): bool {
    $confirmation = recupererConfirmationCommande();

    // Vérification de l'existence de la confirmation.
    if ($confirmation === null) {
        return false;
    }

    // Vérification des identifiants.
    if ($idUtilisateur <= 0 || $idGroupe <= 0) {
        return false;
    }

    // Vérification de l'utilisateur.
    if ($confirmation["id_utilisateur"] !== $idUtilisateur) {
        return false;
    }

    // Vérification du groupe.
    if ($confirmation["id_groupe"] !== $idGroupe) {
        return false;
    }

    // Récupération du panier actuel.
    $panier = recupererPanier();

    // Vérification que le panier n'est pas vide.
    if (empty($panier)) {
        return false;
    }

    // Comparaison stricte avec le panier validé.
    if ($confirmation["panier"] !== $panier) {
        return false;
    }

    return true;
}
