<?php

require_once __DIR__ . "/../models/panierModel.php";
require_once __DIR__ . "/../models/composantModel.php";
require_once __DIR__ . "/../models/commandeModel.php";

// Vérification du rôle de l'utilisateur.
if (($_SESSION["utilisateur"]["role"] ?? null) !== "CLIENT") {
    http_response_code(403);
    exit("Accès non autorisé.");
}

// Initialisation des messages.
$erreurs = [];
$erreursLignes = [];
$message = $_SESSION["message_panier"] ?? "";
$confirmationVidage = false;

unset($_SESSION["message_panier"]);

// Traitement des requêtes POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données communes.
    $csrfToken = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";

    // Vérification du jeton CSRF.
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION["csrf_token"], $csrfToken)
    ) {
        http_response_code(403);
        exit("Demande invalide.");
    }

    // Vérification de l'action.
    if (!in_array(
        $action,
        [
            "modifier_quantite",
            "supprimer_ligne",
            "demander_vidage",
            "vider_panier",
            "valider_panier"
        ],
        true
    )) {
        $erreurs[] = "Action non autorisée.";
    }

    // Annulation d'une ancienne confirmation.
    if ($action !== "vider_panier") {
        unset($_SESSION["confirmation_vidage_panier"]);
    }

    // Validation des actions concernant une ligne individuelle.
    if (
        empty($erreurs) &&
        in_array(
            $action,
            ["modifier_quantite", "supprimer_ligne"],
            true
        )
    ) {

        $reference = $_POST["reference"] ?? "";
        $typeDemande = $_POST["type_demande"] ?? "";

        // Vérification de la référence.
        if (!is_string($reference) || trim($reference) === "") {
            $erreurs[] = "La référence du composant est invalide.";
        } else {
            $reference = trim($reference);
        }

        // Vérification du type de demande.
        if (!in_array(
            $typeDemande,
            ["STANDARD", "REMPLACEMENT"],
            true
        )) {
            $erreurs[] = "Le type de demande est invalide.";
        }

        // Vérification de l'existence de la ligne.
        if (empty($erreurs)) {

            $ligne = rechercherLignePanier(
                $reference,
                $typeDemande
            );

            if ($ligne === null) {
                $erreurs[] =
                    "Cette ligne n'existe pas dans le panier.";
            }
        }
    }

    // Modification d'une quantité.
    if (empty($erreurs) && $action === "modifier_quantite") {

        $quantite = filter_var(
            $_POST["quantite"] ?? null,
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 2147483647
                ]
            ]
        );

        // Vérification de la quantité.
        if ($quantite === false) {
            $erreurs[] =
                "Veuillez saisir une quantité entière positive valide.";
        }

        // Recherche du composant.
        if (empty($erreurs)) {

            $composant = rechercherComposantParReference(
                $pdo,
                $reference
            );

            if ($composant === null) {
                $erreurs[] =
                    "Ce composant n'existe plus dans le catalogue.";
            }
        }

        // Vérification du stock pour une demande standard.
        if (empty($erreurs) && $typeDemande === "STANDARD") {

            $quantiteDisponible = max(
                0,
                (int) $composant["quantite_disponible"]
            );

            if ($quantite > $quantiteDisponible) {

                $erreurs[] =
                    "Stock insuffisant pour " . $reference . ". " .
                    "Quantité disponible : " . $quantiteDisponible . ". " .
                    "Retournez dans le catalogue pour effectuer " .
                    "une demande de remplacement.";
            }
        }

        // Modification de la quantité.
        if (empty($erreurs)) {

            $modificationEffectuee = modifierQuantiteLignePanier(
                $reference,
                $typeDemande,
                $quantite
            );

            if ($modificationEffectuee) {

                $_SESSION["message_panier"] =
                    "Quantité de " . $reference .
                    " modifiée avec succès.";

                header("Location: index.php?page=panier", true, 303);
                exit;

            } else {
                $erreurs[] = "Impossible de modifier la quantité.";
            }
        }
    }

    // Suppression individuelle d'une ligne.
    if (empty($erreurs) && $action === "supprimer_ligne") {

        $suppressionEffectuee = supprimerLignePanier(
            $reference,
            $typeDemande
        );

        if ($suppressionEffectuee) {

            $libelleTypeDemande = $typeDemande === "STANDARD"
                ? "standard"
                : "remplacement";

            $_SESSION["message_panier"] =
                "La ligne " . $reference .
                " (" . $libelleTypeDemande . ")" .
                " a été supprimée du panier.";

            header("Location: index.php?page=panier", true, 303);
            exit;

        } else {
            $erreurs[] = "Impossible de supprimer cette ligne.";
        }
    }

    // Demande de confirmation du vidage.
    if (empty($erreurs) && $action === "demander_vidage") {

        if (panierEstVide()) {

            $erreurs[] = "Votre panier est déjà vide.";

        } else {

            // Enregistrement du contenu actuel du panier.
            $_SESSION["confirmation_vidage_panier"] =
                recupererPanier();

            $confirmationVidage = true;
        }
    }

    // Confirmation du vidage complet.
    if (empty($erreurs) && $action === "vider_panier") {

        $panierAConfirmer =
            $_SESSION["confirmation_vidage_panier"] ?? null;

        // La confirmation ne peut être utilisée qu'une seule fois.
        unset($_SESSION["confirmation_vidage_panier"]);

        // Vérification de la confirmation préalable.
        if ($panierAConfirmer === null) {

            $erreurs[] =
                "Veuillez d'abord confirmer le vidage du panier.";

        } elseif (panierEstVide()) {

            $erreurs[] = "Votre panier est déjà vide.";

        } elseif ($panierAConfirmer !== recupererPanier()) {

            $erreurs[] =
                "Le contenu du panier a changé. " .
                "Veuillez renouveler votre demande de vidage.";

        } else {

            // Vidage complet du panier.
            viderPanier();

            $_SESSION["message_panier"] =
                "Votre panier a été vidé avec succès.";

            header("Location: index.php?page=panier", true, 303);
            exit;
        }
    }

// Validation du contenu du panier.
if (empty($erreurs) && $action === "valider_panier") {

    // Vérification du contenu du panier.
    if (panierEstVide()) {

        $erreurs[] = "Votre panier est vide.";
    }

    // Récupération du groupe de l'utilisateur.
    $idGroupe = $_SESSION["utilisateur"]["id_groupe"] ?? null;

    // Vérification de l'appartenance à un groupe.
    if ($idGroupe === null) {

        $erreurs[] =
            "Vous devez appartenir à un groupe pour passer commande.";
    }

    // Vérification de l'autorisation de créer une commande.
    if ($idGroupe !== null) {

        $commandesEnCours = rechercherCommandesEnCours(
            $pdo,
            (int) $idGroupe
        );

        if (count($commandesEnCours) >= MAX_COMMANDES_EN_COURS) {

            $erreurs[] =
                "Votre groupe a atteint la limite de " .
                MAX_COMMANDES_EN_COURS .
                " commandes en cours.";
        }
    }

    // Vérification de toutes les lignes du panier.
    if (!panierEstVide()) {

        $erreursLignes = verifierPanier($pdo);

        if (!empty($erreursLignes)) {

            $erreurs[] =
                "Certaines lignes de votre panier ne sont plus valides. " .
                "Veuillez les corriger avant de poursuivre.";
        }
    }

    // Confirmation de la validité du panier.
    if (empty($erreurs)) {

        $_SESSION["message_panier"] =
            "Le contenu de votre panier est valide.";

        header("Location: index.php?page=panier", true, 303);
        exit;
    }
}
} else {

    // Annulation de la confirmation lors du retour au panier.
    unset($_SESSION["confirmation_vidage_panier"]);
}

// Récupération du contenu du panier.
$panier = recupererPanier();
$panierVide = panierEstVide();

// Chargement de la vue du panier.
$vue = __DIR__ . "/../views/panierView.php";

require __DIR__ . "/../views/layoutView.php";