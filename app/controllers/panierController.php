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

unset($_SESSION["message_panier"]);

// Récupération des identifiants de l'utilisateur.
$idUtilisateur = (int) $_SESSION["utilisateur"]["id_utilisateur"];

$idGroupe = isset($_SESSION["utilisateur"]["id_groupe"])
    ? (int) $_SESSION["utilisateur"]["id_groupe"]
    : null;

// Initialisation des confirmations.
$confirmationVidage = false;
$confirmationCommande = null;
$modeConfirmation = false;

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
            "valider_panier",
            "annuler_confirmation",
            "confirmer_commande"
        ],
        true
    )) {
        $erreurs[] = "Action non autorisée.";
    }

    // Annulation d'une ancienne confirmation de vidage.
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

    // Vidage complet du panier après confirmation.
    if (empty($erreurs) && $action === "vider_panier") {

        // Récupération du contenu précédemment confirmé.
        $panierConfirme =
            $_SESSION["confirmation_vidage_panier"] ?? null;

        // Suppression de la confirmation de vidage.
        unset($_SESSION["confirmation_vidage_panier"]);

        // Vérification de l'existence de la confirmation.
        if ($panierConfirme === null) {

            $erreurs[] =
                "La confirmation du vidage n'est plus valide.";

        } elseif (panierEstVide()) {

            $erreurs[] = "Votre panier est déjà vide.";

        } elseif ($panierConfirme !== recupererPanier()) {

            $erreurs[] =
                "Le contenu de votre panier a changé. " .
                "Veuillez confirmer à nouveau son vidage.";

        } else {

            // Vidage complet du panier.
            viderPanier();

            // Enregistrement du message de réussite.
            $_SESSION["message_panier"] =
                "Votre panier a été vidé avec succès.";

            // Redirection vers le panier.
            header("Location: index.php?page=panier", true, 303);
            exit;
        }
    }

    // Validation du contenu du panier.
    if (empty($erreurs) && $action === "valider_panier") {

        // Suppression d'une éventuelle ancienne confirmation.
        supprimerConfirmationCommande();

        // Vérification du contenu du panier.
        if (panierEstVide()) {

            $erreurs[] = "Votre panier est vide.";
        }

        // Vérification de l'appartenance à un groupe.
        if ($idGroupe === null || $idGroupe <= 0) {

            $erreurs[] =
                "Vous devez appartenir à un groupe pour passer commande.";
        }

        // Vérification de l'autorisation de créer une commande.
        if ($idGroupe !== null && $idGroupe > 0) {

            $commandesEnCours = rechercherCommandesEnCours(
                $pdo,
                $idGroupe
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

        // Création de la confirmation de commande.
        if (empty($erreurs)) {

            creerConfirmationCommande(
                $idUtilisateur,
                $idGroupe
            );

            header(
                "Location: index.php?page=panier&confirmation=1",
                true,
                303
            );
            exit;
        }
    }

    // Annulation de la confirmation de commande.
    if (empty($erreurs) && $action === "annuler_confirmation") {

        supprimerConfirmationCommande();

        header("Location: index.php?page=panier", true, 303);
        exit;
    }

    // Confirmation définitive de la commande.
    if (empty($erreurs) && $action === "confirmer_commande") {

        // Vérification de la confirmation enregistrée.
        if (
            $idGroupe === null ||
            $idGroupe <= 0 ||
            !verifierConfirmationCommande(
                $idUtilisateur,
                $idGroupe
            )
        ) {
            supprimerConfirmationCommande();

            $erreurs[] =
                "La confirmation de votre commande n'est plus valide. " .
                "Veuillez valider à nouveau votre panier.";
        }

        // Création de la commande.
        if (empty($erreurs)) {

            // Récupération des données de la confirmation.
            $confirmationCommande = recupererConfirmationCommande();

            // Suppression de la confirmation en session.
            supprimerConfirmationCommande();

            // Enregistrement de la commande dans la base de données.
            try {
                $idCommande = creerCommande(
                    $pdo,
                    $confirmationCommande["id_utilisateur"],
                    $confirmationCommande["id_groupe"],
                    $confirmationCommande["panier"]
                );

            } catch (DomainException $exception) {

                // Affichage de l'erreur métier.
                $erreurs[] = $exception->getMessage();

            } catch (PDOException $exception) {

                // Enregistrement de l'erreur SQL dans les logs PHP.
                error_log(
                    "[Création commande - SQL] " .
                    "Utilisateur : " . $idUtilisateur . " | " .
                    "Groupe : " . $idGroupe . " | " .
                    $exception->getMessage()
                );

                $erreurs[] =
                    "Une erreur est survenue lors de l'enregistrement de votre commande. " .
                    "Veuillez réessayer ultérieurement.";

            } catch (Throwable $exception) {

                // Enregistrement de l'erreur technique dans les logs PHP.
                error_log(
                    "[Création commande - Technique] " .
                    "Utilisateur : " . $idUtilisateur . " | " .
                    "Groupe : " . $idGroupe . " | " .
                    $exception->getMessage()
                );

                $erreurs[] =
                    "Une erreur inattendue est survenue. " .
                    "Veuillez réessayer ultérieurement.";
            }

            // Traitement de la réussite de la création.
            if (empty($erreurs)) {

                // Vidage du panier après validation de la transaction.
                viderPanier();

                // Enregistrement du message de réussite.
                $_SESSION["message_commande"] =
                    "Votre commande a été créée avec succès.";

                // Redirection vers la commande créée.
                header(
                    "Location: index.php?page=commande&id_commande=" . $idCommande,
                    true,
                    303
                );
                exit;
            }
        }
    }

} else {

    // Annulation de la confirmation de vidage.
    unset($_SESSION["confirmation_vidage_panier"]);

    // Récupération du mode d'affichage demandé.
    $confirmationDemandee = $_GET["confirmation"] ?? "";

    // Vérification du mode confirmation.
    if ($confirmationDemandee === "1") {

        // Vérification de la confirmation enregistrée.
        if (
            $idGroupe !== null &&
            $idGroupe > 0 &&
            verifierConfirmationCommande(
                $idUtilisateur,
                $idGroupe
            )
        ) {

            // Récupération des données de la confirmation.
            $confirmationCommande =
                recupererConfirmationCommande();

            // Activation du mode confirmation.
            $modeConfirmation = true;

        } else {

            // Suppression de la confirmation invalide.
            supprimerConfirmationCommande();

            $erreurs[] =
                "La confirmation de votre commande n'est plus valide. " .
                "Veuillez valider à nouveau votre panier.";
        }

    } else {

        // Annulation de la confirmation lors du retour au panier.
        supprimerConfirmationCommande();
    }
}

// Récupération du contenu du panier.
$panier = recupererPanier();
$panierVide = panierEstVide();

// Chargement de la vue du panier.
$vue = __DIR__ . "/../views/panierView.php";

require __DIR__ . "/../views/layoutView.php";