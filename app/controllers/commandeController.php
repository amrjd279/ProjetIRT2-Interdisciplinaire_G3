<?php

// Chargement des modèles nécessaires.
require_once __DIR__ . "/../models/utilisateurModel.php";
require_once __DIR__ . "/../models/commandeModel.php";
require_once __DIR__ . "/../models/modificationCommandeModel.php";
require_once __DIR__ . "/../models/documentCommandeModel.php";


// Vérification de l'authentification.
if (!isset($_SESSION["utilisateur"])) {
    header("Location: index.php?page=login");
    exit;
}


// Récupération de l'utilisateur connecté.
$utilisateur = $_SESSION["utilisateur"];
$role = $utilisateur["role"];


// Vérification du rôle.
if (!in_array($role, ["CLIENT", "MAGASINIER"], true)) {
    http_response_code(403);
    exit("Accès interdit.");
}


// Correspondance des statuts pour l'affichage.
$statutsAffichage = [
    "EN_ATTENTE_MAGASINIER" => [
        "libelle" => "En attente du magasinier",
        "classe" => "statut-attente-magasinier"
    ],
    "EN_ATTENTE_CLIENT" => [
        "libelle" => "En attente du client",
        "classe" => "statut-attente-client"
    ],
    "ACCEPTEE" => [
        "libelle" => "Acceptée",
        "classe" => "statut-acceptee"
    ],
    "REFUSEE" => [
        "libelle" => "Refusée",
        "classe" => "statut-refusee"
    ],
    "RECEPTIONNEE" => [
        "libelle" => "Réceptionnée",
        "classe" => "statut-receptionnee"
    ]
];

// Traitement des décisions du client et des actions du magasinier.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $jeton = $_POST["csrf_token"] ?? null;
    $jetonSession = $_SESSION["csrf_token"] ?? null;

    if (!is_string($jeton) || !is_string($jetonSession)
        || $jetonSession === "" || !hash_equals($jetonSession, $jeton)) {
        http_response_code(403);
        exit("Jeton de sécurité invalide.");
    }

    $actionPost = $_POST["action"] ?? null;
    $actionsTraitement = ["confirmer_acceptation", "confirmer_refus", "confirmer_retrait"];
    $actionsModification = [
        "commencer_modification",
        "enregistrer_remplacement",
        "annuler_remplacement",
        "annuler_modification",
        "demander_confirmation_modification",
        "annuler_confirmation_modification",
        "confirmer_modification"
    ];

    $actionsClient = [
        "confirmer_acceptation_proposition",
        "confirmer_refus_proposition"
    ];
    $actionsMagasinier = array_merge($actionsTraitement, $actionsModification);
    $actionsCommunes = ["generer_bon_commande"];

    if (!in_array($actionPost, array_merge($actionsMagasinier, $actionsClient, $actionsCommunes), true)) {
        http_response_code(400);
        exit("Action invalide.");
    }

    // Interdiction de traiter une action appartenant à l'autre rôle.
    if (($role === "CLIENT" && !in_array($actionPost, array_merge($actionsClient, $actionsCommunes), true))
        || ($role === "MAGASINIER" && !in_array($actionPost, array_merge($actionsMagasinier, $actionsCommunes), true))) {
        http_response_code(403);
        exit("Accès interdit.");
    }

    $optionsIdentifiant = [
        "options" => ["min_range" => 1, "max_range" => 2147483647]
    ];

    $idCommande = filter_var(
        $_POST["id_commande"] ?? null,
        FILTER_VALIDATE_INT,
        $optionsIdentifiant
    );
    $idUtilisateur = filter_var(
        $utilisateur["id_utilisateur"] ?? null,
        FILTER_VALIDATE_INT,
        $optionsIdentifiant
    );

    if ($idCommande === false || $idUtilisateur === false) {
        http_response_code(400);
        exit("Identifiants invalides.");
    }

    $urlCommande = "index.php?page=commande&id_commande=" . $idCommande;
    $urlModification = $urlCommande . "&action=modifier";
    $urlRedirection = $urlCommande;

    // Seules les actions liées à une version affichée reçoivent son identifiant.
    if (in_array($actionPost, array_merge($actionsTraitement, $actionsClient), true)
        || $actionPost === "commencer_modification") {
        $idVersionAttendue = filter_var(
            $_POST["id_version"] ?? null,
            FILTER_VALIDATE_INT,
            $optionsIdentifiant
        );

        if ($idVersionAttendue === false) {
            http_response_code(400);
            exit("Identifiant de version invalide.");
        }
    }

    // Les identifiants de ligne et de composant sont validés avant leur utilisation.
    if (in_array($actionPost, ["enregistrer_remplacement", "annuler_remplacement"], true)) {
        $idLigne = filter_var(
            $_POST["id_ligne"] ?? null,
            FILTER_VALIDATE_INT,
            $optionsIdentifiant
        );

        if ($idLigne === false) {
            http_response_code(400);
            exit("Identifiant de ligne invalide.");
        }
    }

    if ($actionPost === "enregistrer_remplacement") {
        $idComposant = $_POST["id_composant"] ?? null;

        // Les identifiants des composants sont des chaînes (ex. COM-01).
        if (!is_string($idComposant) || trim($idComposant) === ""
            || strlen($idComposant) > 255) {
            http_response_code(400);
            exit("Identifiant de composant invalide.");
        }
    }

    unset($_SESSION["message_commande"], $_SESSION["erreur_commande"]);

    // Nouvelle tentative de génération, sans modifier la commande ni le stock.
    if ($actionPost === "generer_bon_commande") {
        try {
            genererBonCommandePourCommande($pdo, $idUtilisateur, $idCommande);
            $_SESSION["message_commande"] = "Le bon de commande PDF est disponible.";
        } catch (DomainException $exception) {
            $_SESSION["erreur_commande"] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log("[Génération bon PDF] " . $exception->getMessage());
            $_SESSION["erreur_commande"] =
                "Le bon PDF n'a pas pu être généré. Veuillez réessayer.";
        }

        header("Location: " . $urlCommande, true, 303);
        exit;
    }

    // Décision du client : seul le modèle contrôle et verrouille
    // le groupe propriétaire, la version active et le statut réel.
    if (in_array($actionPost, $actionsClient, true)) {
        try {
            if ($actionPost === "confirmer_acceptation_proposition") {
                accepterPropositionClient($pdo, $idUtilisateur, $idCommande, $idVersionAttendue);

                $_SESSION["message_commande"] =
                    "La proposition a été acceptée. Votre commande est en attente de retrait.";
            } else {
                refuserPropositionClient($pdo, $idUtilisateur, $idCommande, $idVersionAttendue);

                $_SESSION["message_commande"] =
                    "La proposition a été refusée. Votre demande initiale a été renvoyée au magasinier.";
            }
        } catch (DomainException $exception) {
            $_SESSION["erreur_commande"] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log("[Décision proposition client] " . $exception->getMessage());
            $_SESSION["erreur_commande"] =
                "Une erreur est survenue lors du traitement de votre réponse.";
        }

        // Après un refus : V1 redevient active. Après acceptation :
        // la version réservée devient active. Aucun numéro imposé dans l'URL.
        header("Location: " . $urlCommande, true, 303);
        exit;
    }

    // Confirmation définitive du retrait par le magasinier.
    if ($actionPost === "confirmer_retrait") {
        try {
            confirmerRetraitCommande($pdo, $idUtilisateur, $idCommande, $idVersionAttendue);

            $_SESSION["message_commande"] =
                "Le retrait a été confirmé. La commande est réceptionnée.";

            // Le retrait est déjà validé en base. Un échec du PDF ne doit
            // jamais annuler le retrait ou déclencher une seconde sortie de stock.
            try {
                genererBonCommandePourCommande(
                    $pdo, $idUtilisateur, $idCommande, $idVersionAttendue
                );
                $_SESSION["message_commande"] .= " Le bon de commande est disponible.";
            } catch (Throwable $exceptionPdf) {
                error_log("[Bon PDF après retrait] " . $exceptionPdf->getMessage());
                $_SESSION["erreur_commande"] =
                    "Le retrait est enregistré, mais le bon PDF n'a pas pu être généré. "
                    . "Vous pouvez réessayer depuis la commande.";
            }

        } catch (DomainException $exception) {
            $_SESSION["erreur_commande"] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log("[Confirmation retrait] " . $exception->getMessage());
            $_SESSION["erreur_commande"] =
                "Une erreur est survenue lors de la confirmation du retrait.";
        }

        header("Location: " . $urlCommande, true, 303);
        exit;
    }

    if (in_array($actionPost, $actionsModification, true)) {
        // En cas d'erreur, conserver le brouillon et revenir à son éditeur.
        $urlRedirection = $urlModification;

        if ($actionPost === "annuler_modification") {
            $urlRedirection = $urlCommande;
        }

        try {
            switch ($actionPost) {
                case "commencer_modification":
                    $contexte = recupererContexteModificationCommande($pdo, $idCommande);
                    if ($contexte["id_version_initiale"] !== $idVersionAttendue) {
                        throw new DomainException("Seule la version initiale peut être modifiée.");
                    }

                    initialiserModificationCommande($pdo, $idUtilisateur, $idCommande);
                    break;

                case "enregistrer_remplacement":
                    // Le modèle contrôle la ligne, le stock cumulé et la référence.
                    enregistrerRemplacementCommande(
                        $pdo, $idUtilisateur, $idCommande, $idLigne, $idComposant
                    );

                    $_SESSION["message_commande"] = "Le remplacement a été enregistré dans le brouillon.";
                    break;

                case "annuler_remplacement":
                    annulerRemplacementCommande($pdo, $idUtilisateur, $idCommande, $idLigne);

                    $_SESSION["message_commande"] = "La demande initiale de cette ligne a été restaurée.";
                    break;

                case "annuler_modification":
                    supprimerModificationCommande($idUtilisateur, $idCommande);

                    $_SESSION["message_commande"] = "La modification de la commande a été annulée.";
                    break;

                case "demander_confirmation_modification":
                    preparerConfirmationModificationCommande($pdo, $idUtilisateur, $idCommande);

                    $urlRedirection = $urlCommande . "&action=confirmer_modification";
                    break;

                case "annuler_confirmation_modification":
                    annulerConfirmationModificationCommande($idUtilisateur, $idCommande);
                    break;

                case "confirmer_modification":
                    // Relit et verrouille les données dans la transaction du modèle.
                    transmettreModificationCommande($pdo, $idUtilisateur, $idCommande);

                    $_SESSION["message_commande"] = "La proposition de modification a été transmise au client.";
                    $urlRedirection = $urlCommande;
                    break;
            }
        } catch (DomainException $exception) {
            $_SESSION["erreur_commande"] = $exception->getMessage();

            // Après un choix refusé, revenir à la recherche de la même ligne.
            if ($actionPost === "enregistrer_remplacement") {
                $urlRedirection = $urlModification . "&id_ligne=" . $idLigne;
            }
        } catch (Throwable $exception) {
            error_log("[Modification commande] " . $exception->getMessage());
            $_SESSION["erreur_commande"] =
                "Une erreur est survenue lors de la modification de la commande.";
        }

        header("Location: " . $urlRedirection, true, 303);
        exit;
    }

    // Acceptation et refus : traitements précédemment validés.
    try {
        if ($actionPost === "confirmer_refus") {
            refuserCommandeMagasinier($pdo, $idUtilisateur, $idCommande, $idVersionAttendue);
            $_SESSION["message_commande"] = "La commande a été refusée.";
        } else {
            accepterCommandeMagasinier(
                $pdo,
                $idUtilisateur,
                $idCommande,
                $idVersionAttendue
            );

            $_SESSION["message_commande"] =
                "La commande a été acceptée et les composants ont été réservés.";
        }

        // Il n'existe plus de modification possible après acceptation ou refus.
        supprimerModificationCommande($idUtilisateur, $idCommande);
    } catch (DomainException $exception) {
        $_SESSION["erreur_commande"] = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log("[Traitement commande] " . $exception->getMessage());
        $_SESSION["erreur_commande"] =
            $actionPost === "confirmer_refus"
                ? "Une erreur est survenue lors du refus de la commande."
                : "Une erreur est survenue lors de l'acceptation de la commande.";
    }

    header("Location: " . $urlCommande, true, 303);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET, POST");
    http_response_code(405);
    exit("Méthode non autorisée.");
}

// La demande de confirmation ne modifie aucune donnée métier.
$action = $_GET["action"] ?? null;
$actionsMagasinierGET = [
    "demander_acceptation",
    "demander_refus",
    "modifier",
    "confirmer_modification",
    "demander_retrait"
];
$actionsClientGET = [
    "demander_acceptation_proposition",
    "demander_refus_proposition"
];
$actionsCommunesGET = ["telecharger_bon_commande"];

if ($action !== null && (
    !in_array($action, array_merge($actionsMagasinierGET, $actionsClientGET, $actionsCommunesGET), true)
    || !array_key_exists("id_commande", $_GET)
)) {
    http_response_code(400);
    exit("Action invalide.");
}

if ($action !== null && (
    ($role === "CLIENT" && !in_array($action, array_merge($actionsClientGET, $actionsCommunesGET), true))
    || ($role === "MAGASINIER" && !in_array($action, array_merge($actionsMagasinierGET, $actionsCommunesGET), true))
)) {
    http_response_code(403);
    exit("Accès interdit.");
}

// Consultation détaillée d'une commande.
if (array_key_exists("id_commande", $_GET)) {
    $idCommande = filter_var(
        $_GET["id_commande"],
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($idCommande === false) {
        http_response_code(400);
        exit("L'identifiant de la commande est invalide.");
    }

    // Téléchargement sécurisé du bon de la version réceptionnée.
    if ($action === "telecharger_bon_commande") {
        $idUtilisateurPdf = filter_var(
            $utilisateur["id_utilisateur"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1, "max_range" => 2147483647]]
        );

        if ($idUtilisateurPdf === false) {
            http_response_code(403);
            exit("Accès interdit.");
        }

        try {
            $document = recupererBonCommandeDisponible(
                $pdo, $idUtilisateurPdf, $idCommande
            );

            if ($document === null) {
                http_response_code(404);
                exit("Le bon de commande PDF n'est pas disponible.");
            }

            $flux = @fopen($document["chemin_fichier"], "rb");
            if ($flux === false) {
                http_response_code(404);
                exit("Le fichier PDF est introuvable.");
            }
        } catch (DomainException $exception) {
            http_response_code(403);
            exit("Accès au bon de commande interdit.");
        } catch (Throwable $exception) {
            error_log("[Téléchargement bon PDF] " . $exception->getMessage());
            http_response_code(500);
            exit("Impossible de télécharger le bon PDF.");
        }

        header("Content-Type: application/pdf");
        header('Content-Disposition: attachment; filename="' . $document["nom_fichier"] . '"');
        header("Cache-Control: private, no-store");
        header("X-Content-Type-Options: nosniff");
        fpassthru($flux);
        fclose($flux);
        exit;
    }

    // Validation du numéro de version demandé.
    $numeroVersion = null;

    if (array_key_exists("version", $_GET)) {
        $numeroVersion = filter_var(
            $_GET["version"],
            FILTER_VALIDATE_INT,
            [
                "options" => [
                    "min_range" => 1,
                    "max_range" => 2147483647
                ]
            ]
        );

        if ($numeroVersion === false) {
            http_response_code(400);
            exit("Le numéro de version est invalide.");
        }
    }

    try {
        // Récupération des informations générales.
        $commande = rechercherCommandeParId(
            $pdo,
            $idCommande
        );

        if ($commande === null) {
            http_response_code(404);
            exit("Cette commande n'existe pas.");
        }

        // Vérification des droits d'accès du client.
        if ($role === "CLIENT") {
            $idGroupeUtilisateur = (int) (
                $utilisateur["id_groupe"] ?? 0
            );

            if (
                $idGroupeUtilisateur <= 0
                || $idGroupeUtilisateur !== (int) $commande["id_groupe"]
            ) {
                http_response_code(403);
                exit("Vous n'avez pas accès à cette commande.");
            }
        }

        // Récupération des versions.
        $versions = recupererVersionsCommande(
            $pdo,
            $idCommande
        );

        // Identification de la version active.
        $versionActive = determinerVersionActiveCommande(
            $pdo,
            $commande,
            $versions
        );

        // Identification de la version consultée.
        if ($numeroVersion === null) {
            $versionConsultee = $versionActive;
        } else {
            $versionConsultee = rechercherVersionParNumero(
                $versions,
                $numeroVersion
            );

            if ($versionConsultee === null) {
                http_response_code(404);
                exit("Cette version de la commande n'existe pas.");
            }
        }

        // Vérification de la version consultée.
        $estVersionActive =
            (int) $versionConsultee["id_version"]
            === (int) $versionActive["id_version"];

        // Récupération des lignes de la version.
        $lignesCommande = recupererLignesVersionCommande(
            $pdo,
            (int) $versionConsultee["id_version"]
        );

        // Association des lignes remplacées à leur demande initiale.
        // On ne lit que les lignes de V1 de cette même commande.
        $lignesInitialesParId = [];
        if ((int) $versionConsultee["numero_version"] > 1) {
            $versionInitiale = rechercherVersionParNumero($versions, 1);

            if ($versionInitiale === null) {
                throw new RuntimeException("La demande initiale est introuvable.");
            }

            foreach (recupererLignesInitialesModification(
                $pdo, (int) $versionInitiale["id_version"]
            ) as $ligneInitiale) {
                $lignesInitialesParId[(int) $ligneInitiale["id_ligne"]] = $ligneInitiale;
            }
        }

        // Initialisation des informations de disponibilité.
        $disponibiliteCommande = null;

        // Initialisation des actions disponibles.
        $actionsDisponibles = [
            "accepter" => false,
            "modifier" => false,
            "refuser" => false,
            "confirmer_retrait" => false,
            "accepter_proposition" => false,
            "refuser_proposition" => false
        ];

        // Les actions sont limitées à la version active.
        if ($estVersionActive) {
            $etat = $commande["etat"];

            if ($role === "MAGASINIER") {
                if ($etat === "EN_ATTENTE_MAGASINIER") {
                    $disponibiliteCommande =
                        verifierDisponibiliteCommande(
                            $lignesCommande
                        );

                    $actionsDisponibles["accepter"] =
                        $disponibiliteCommande["peut_accepter"];

                    $actionsDisponibles["modifier"] = true;
                    $actionsDisponibles["refuser"] = true;
                }

                if ($etat === "ACCEPTEE") {
                    $actionsDisponibles["confirmer_retrait"] = true;
                }
            }

            if (
                $role === "CLIENT"
                && $etat === "EN_ATTENTE_CLIENT"
            ) {
                $disponibiliteCommande =
                    verifierDisponibiliteCommande(
                        $lignesCommande
                    );

                $actionsDisponibles["accepter_proposition"] =
                    $disponibiliteCommande["peut_accepter"];

                $actionsDisponibles["refuser_proposition"] = true;
            }
        }
    } catch (Throwable $exception) {
        error_log(
            "[Consultation commande] "
            . $exception->getMessage()
        );

        http_response_code(500);

        exit(
            "Une erreur est survenue lors de "
            . "la consultation de la commande."
        );
    }

    // Confirmation de la décision du client : GET en lecture seule.
    if (in_array($action, $actionsClientGET, true)) {
        $confirmerAcceptationProposition = $action === "demander_acceptation_proposition";

        $actionDisponible = $confirmerAcceptationProposition
            ? $actionsDisponibles["accepter_proposition"]
            : $actionsDisponibles["refuser_proposition"];

        if (!$estVersionActive || !$actionDisponible ||
            (int) $versionConsultee["numero_version"] <= 1) {
            $_SESSION["erreur_commande"] = $confirmerAcceptationProposition
                ? "Cette proposition ne peut pas être acceptée actuellement."
                : "Cette proposition ne peut plus être refusée.";

            header("Location: index.php?page=commande&id_commande=" . $idCommande, true, 303);
            exit;
        }

        $vue = __DIR__ . "/../views/confirmationPropositionView.php";
        require __DIR__ . "/../views/layoutView.php";
        return;
    }

    // Préparation de la confirmation en lecture seule.
    if ($action === "demander_retrait") {
        if (!$estVersionActive || !$actionsDisponibles["confirmer_retrait"]) {
            $_SESSION["erreur_commande"] =
                "Cette commande ne peut pas être réceptionnée actuellement.";

            header("Location: index.php?page=commande&id_commande=" . $idCommande, true, 303);
            exit;
        }

        $erreurRetrait = null;

        try {
            $reservationsRetrait = recupererReservationsCommandePourRetrait($pdo, $idCommande);
            // Contrôler aussi les lignes brutes, indépendamment du catalogue.
            $lignesRetrait = recupererLignesInitialesModification(
                $pdo, (int) $versionConsultee["id_version"]
            );
            $composantsRetrait = verifierReservationsPourRetrait(
                $lignesRetrait,
                $reservationsRetrait,
                (int) $versionConsultee["id_version"]
            );

            verifierStocksPourRetrait($pdo, $composantsRetrait);
        } catch (DomainException $exception) {
            $erreurRetrait = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log("[Préparation retrait] " . $exception->getMessage());
            $erreurRetrait = "Impossible de vérifier les réservations de cette commande.";
        }

        $vue = __DIR__ . "/../views/confirmationRetraitView.php";
        require __DIR__ . "/../views/layoutView.php";
        return;
    }

    // Affichage de la confirmation uniquement si la commande est acceptable.
    if ($action === "demander_acceptation") {
        if (!$estVersionActive || !$actionsDisponibles["accepter"]) {
            $_SESSION["erreur_commande"] =
                "Cette commande ne peut pas être acceptée actuellement.";

            header("Location: index.php?page=commande&id_commande=" . $idCommande, true, 303);
            exit;
        }

        $vue = __DIR__ . "/../views/confirmationAcceptationView.php";
        require __DIR__ . "/../views/layoutView.php";
        return;
    }

    // Confirmation du refus, indépendamment de la disponibilité du stock.
    if ($action === "demander_refus") {
        if (!$estVersionActive || !$actionsDisponibles["refuser"]) {
            $_SESSION["erreur_commande"] =
                "Cette commande ne peut pas être refusée actuellement.";
            header("Location: index.php?page=commande&id_commande=" . $idCommande, true, 303);
            exit;
        }

        $vue = __DIR__ . "/../views/confirmationRefusView.php";
        require __DIR__ . "/../views/layoutView.php";
        return;
    }

    // Consultation du brouillon ou de son récapitulatif de confirmation.
    // Les requêtes GET ne créent, ne suppriment et ne transmettent aucun brouillon.
    if (in_array($action, ["modifier", "confirmer_modification"], true)) {
        $urlCommande = "index.php?page=commande&id_commande=" . $idCommande;
        $urlModification = $urlCommande . "&action=modifier";

        if (!$estVersionActive || !$actionsDisponibles["modifier"]
            || (int) $versionConsultee["numero_version"] !== 1) {
            $_SESSION["erreur_commande"] =
                "Cette commande ne peut pas être modifiée actuellement.";

            header("Location: " . $urlCommande, true, 303);
            exit;
        }

        $idUtilisateur = filter_var(
            $utilisateur["id_utilisateur"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1, "max_range" => 2147483647]]
        );

        if ($idUtilisateur === false) {
            http_response_code(403);
            exit("Utilisateur invalide.");
        }

        // Initialisation de toutes les variables transmises à la vue.
        $modification = null;
        $lignesInitiales = [];
        $lignesProposition = [];
        $verificationProposition = null;
        $peutTransmettre = false;
        $modeConfirmationModification = $action === "confirmer_modification";
        $modificationIndisponible = false;

        $idLigneSelectionnee = null;
        $ligneSelectionnee = null;
        $recherche = "";
        $famille = "";
        $familles = [];
        $composantsRemplacement = [];

        $messageCommande = $_SESSION["message_commande"] ?? null;
        $erreurCommande = $_SESSION["erreur_commande"] ?? null;
        unset($_SESSION["message_commande"], $_SESSION["erreur_commande"]);

        try {
            $modification = recupererModificationCommande($idUtilisateur, $idCommande);

            if ($modification !== null) {
                $proposition = recupererPropositionCommande($pdo, $idUtilisateur, $idCommande);

                $modification = $proposition["modification"];
                $lignesInitiales = $proposition["lignes_initiales"];
                $lignesProposition = $proposition["lignes_proposition"];
                $verificationProposition = $proposition["verification"];
                $peutTransmettre = $proposition["peut_transmettre"];
            }

            // La confirmation n'est affichée que si elle a été préparée par POST.
            if ($modeConfirmationModification) {
                $confirmation = $modification["confirmation"] ?? null;

                if ($confirmation === null
                    || !$peutTransmettre
                    || $confirmation["remplacements"] !== $modification["remplacements"]
                    || $confirmation["lignes"] !== construireResumeProposition($lignesProposition)) {
                    $_SESSION["erreur_commande"] =
                        "La proposition n'est plus prête à être confirmée. Veuillez la vérifier de nouveau.";

                    header("Location: " . $urlModification, true, 303);
                    exit;
                }
            }

            // Sélection d'une ligne et recherche des composants de remplacement.
            if (!$modeConfirmationModification && array_key_exists("id_ligne", $_GET)) {
                if ($modification === null) {
                    throw new DomainException("Veuillez d'abord commencer la modification.");
                }

                $idLigneSelectionnee = filter_var(
                    $_GET["id_ligne"],
                    FILTER_VALIDATE_INT,
                    ["options" => ["min_range" => 1, "max_range" => 2147483647]]
                );

                if ($idLigneSelectionnee === false) {
                    http_response_code(400);
                    exit("Identifiant de ligne invalide.");
                }

                $ligneSelectionnee = rechercherLigneInitialeModification(
                    $lignesInitiales, $idLigneSelectionnee
                );

                $recherche = $_GET["recherche"] ?? "";
                $famille = $_GET["famille"] ?? "";

                if (!is_string($recherche) || !is_string($famille)
                    || strlen($recherche) > 255 || strlen($famille) > 255) {
                    http_response_code(400);
                    exit("Critères de recherche invalides.");
                }

                $recherche = trim($recherche);
                $famille = trim($famille);
                $familles = recupererFamilles($pdo);

                if ($famille !== "" && !in_array($famille, $familles, true)) {
                    $famille = "";
                }

                $composantsRemplacement = rechercherRemplacementsDisponibles(
                    $pdo,
                    $idUtilisateur,
                    $idCommande,
                    $idLigneSelectionnee,
                    $recherche,
                    $famille
                );
            }
        } catch (DomainException $exception) {
            if ($modeConfirmationModification || ($ligneSelectionnee === null && $idLigneSelectionnee !== null)) {
                $_SESSION["erreur_commande"] = $exception->getMessage();
                header("Location: " . $urlModification, true, 303);
                exit;
            }

            // Un brouillon périmé doit pouvoir être annulé depuis cette vue.
            $erreurCommande = $exception->getMessage();
            $modificationIndisponible = true;
        } catch (Throwable $exception) {
            error_log("[Consultation modification commande] " . $exception->getMessage());
            $erreurCommande = "Impossible de charger la modification de la commande.";
            $modificationIndisponible = true;
        }

        $vue = __DIR__ . "/../views/modificationCommandeView.php";
        require __DIR__ . "/../views/layoutView.php";
        return;
    }

    $erreurCommande = $_SESSION["erreur_commande"] ?? null;
    unset($_SESSION["erreur_commande"]);

    // Récupération du message de confirmation.
    $messageCommande = $_SESSION["message_commande"] ?? null;

    unset($_SESSION["message_commande"]);

    // Le bon PDF est accessible uniquement sur la version réceptionnée.
    $accesBonCommande = false;
    $bonCommandeDisponible = null;

    if ($estVersionActive && $commande["etat"] === "RECEPTIONNEE") {
        $idUtilisateurPdf = filter_var(
            $utilisateur["id_utilisateur"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1, "max_range" => 2147483647]]
        );

        if ($idUtilisateurPdf !== false) {
            try {
                verifierAccesBonCommande($pdo, $idUtilisateurPdf, $idCommande);
                $accesBonCommande = true;
                $bonCommandeDisponible = recupererBonCommandeDisponible(
                    $pdo, $idUtilisateurPdf, $idCommande
                );
            } catch (DomainException $exception) {
                $accesBonCommande = false;
            } catch (Throwable $exception) {
                error_log("[Consultation bon PDF] " . $exception->getMessage());
            }
        }
    }

    // Chargement de la vue détaillée.
    $vue = __DIR__ . "/../views/detailCommandeView.php";

    require __DIR__ . "/../views/layoutView.php";

    return;
}
// Initialisation des variables.
$groupes = [];
$statuts = [];
$commandes = [];

$numeroCommande = 0;
$idGroupe = 0;
$idStatut = 0;
$tri = "recent";

$limite = 20;
$pageActuelle = 1;
$nombreCommandes = 0;
$nombrePages = 0;
$decalage = 0;

$premiereCommande = 0;
$derniereCommande = 0;


// Gestion de la liste des commandes du magasinier.
if ($role === "MAGASINIER") {

    // Récupération des groupes et des statuts.
    $groupes = recupererGroupes($pdo);
    $statuts = recupererStatuts($pdo);


    // Validation du numéro de commande.
    $numeroCommande = filter_var(
        $_GET["numero_commande"] ?? 0,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 0,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($numeroCommande === false) {
        $numeroCommande = 0;
    }


    // Validation du filtre par groupe.
    $idGroupe = filter_var(
        $_GET["groupe"] ?? 0,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 0,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($idGroupe === false) {
        $idGroupe = 0;
    }

    $identifiantsGroupes = array_map(
        "intval",
        array_column($groupes, "id_groupe")
    );

    if (
        $idGroupe !== 0
        && !in_array($idGroupe, $identifiantsGroupes, true)
    ) {
        $idGroupe = 0;
    }


    // Validation du filtre par statut.
    $idStatut = filter_var(
        $_GET["statut"] ?? 0,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 0,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($idStatut === false) {
        $idStatut = 0;
    }

    $identifiantsStatuts = array_map(
        "intval",
        array_column($statuts, "id_statut")
    );

    if (
        $idStatut !== 0
        && !in_array($idStatut, $identifiantsStatuts, true)
    ) {
        $idStatut = 0;
    }


    // Validation du tri.
    $tri = $_GET["tri"] ?? "recent";

    if (!in_array($tri, ["recent", "ancien"], true)) {
        $tri = "recent";
    }


    // Validation de la page demandée.
    $pageActuelle = filter_var(
        $_GET["pagination"] ?? 1,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($pageActuelle === false) {
        $pageActuelle = 1;
    }


    // Comptage des commandes correspondant aux critères.
    $nombreCommandes = compterCommandesFiltrees(
        $pdo,
        $numeroCommande,
        $idGroupe,
        $idStatut
    );


    // Calcul du nombre total de pages.
    $nombrePages = (int) ceil(
        $nombreCommandes / $limite
    );


    // Récupération des commandes si des résultats existent.
    if ($nombreCommandes > 0) {

        // Correction de la page si elle dépasse le maximum.
        $pageActuelle = min(
            $pageActuelle,
            $nombrePages
        );


        // Calcul du décalage.
        $decalage = ($pageActuelle - 1) * $limite;


        // Récupération des commandes de la page actuelle.
        $commandes = recupererCommandesFiltrees(
            $pdo,
            $numeroCommande,
            $idGroupe,
            $idStatut,
            $tri,
            $limite,
            $decalage
        );


        // Calcul des positions des résultats affichés.
        if (!empty($commandes)) {
            $premiereCommande = $decalage + 1;

            $derniereCommande = $decalage
                + count($commandes);
        }

    } else {
        $pageActuelle = 1;
    }
}


// Définition de la vue des commandes.
$vue = __DIR__ . "/../views/commandeView.php";


// Chargement du layout principal.
require __DIR__ . "/../views/layoutView.php";