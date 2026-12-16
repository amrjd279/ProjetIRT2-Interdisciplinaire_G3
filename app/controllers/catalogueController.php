
<?php

<<<<<<< Updated upstream
// Définition de la vue du catalogue
=======
// Chargement des modèles
require_once __DIR__ . "/../models/composantModel.php";
require_once __DIR__ . "/../models/commandeModel.php";
require_once __DIR__ . "/../models/panierModel.php";

// Récupération de l'utilisateur connecté
$utilisateur = $_SESSION["utilisateur"];


// Initialisation des variables
$erreurs = [];
$message = "";
$demandeRemplacement = null;
$lignesDemande = [];
$peutCreerCommande = false;


// Vérification du droit de créer une commande
if (
    $utilisateur["role"] === "CLIENT" &&
    $utilisateur["id_groupe"] !== null
) {

    $commandesEnCours = rechercherCommandesEnCours(
        $pdo,
        (int) $utilisateur["id_groupe"]
    );

    $peutCreerCommande =
        count($commandesEnCours) < MAX_COMMANDES_EN_COURS;

}


// Récupération des critères de recherche
$recherche = $_GET["recherche"] ?? "";
$famille = $_GET["famille"] ?? "";


// Validation des critères de recherche
$recherche = is_string($recherche)
    ? trim($recherche)
    : "";

$famille = is_string($famille)
    ? trim($famille)
    : "";


// Récupération des familles disponibles
$familles = recupererFamilles($pdo);


// Vérification de la famille sélectionnée
if (!in_array($famille, $familles, true)) {

    $famille = "";

}


// Traitement des formulaires
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données
    $jeton = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";
    $reference = $_POST["reference"] ?? "";
    $quantite = $_POST["quantite"] ?? "";
    $typeRemplacement = $_POST["type_remplacement"] ?? "";
    $quantiteDisponibleAffichee = filter_var(
        $_POST["quantite_disponible_affichee"] ?? "",
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 0
            ]
        ]
    );

    // Vérification du jeton de sécurité
    if (
        !is_string($jeton) ||
        !hash_equals($_SESSION["csrf_token"], $jeton)
    ) {

        http_response_code(403);
        exit("Demande invalide.");

    }


    // Vérification du droit de commander
    if (!$peutCreerCommande) {

        $erreurs[] = "Vous ne pouvez pas créer de nouvelle commande.";

    }


    // Vérification de l'action demandée
    if (!in_array(
        $action,
        ["selectionner", "confirmer_remplacement"],
        true
    )) {

        $erreurs[] = "L'action demandée est invalide.";

    }


    // Vérification de la référence
    if (!is_string($reference) || trim($reference) === "") {

        $erreurs[] = "La référence du composant est invalide.";

    } else {

        $reference = trim($reference);

    }


    // Vérification de la quantité
    $quantite = filter_var(
        $quantite,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1,
                "max_range" => 2147483647
            ]
        ]
    );

    if ($quantite === false) {

        $erreurs[] = "Veuillez saisir une quantité entière positive valide.";

    }


    // Vérification du type de remplacement
    if (
        $action === "confirmer_remplacement" &&
        !in_array($typeRemplacement, ["TOTAL", "PARTIEL"], true)
    ) {

        $erreurs[] = "Veuillez sélectionner un type de remplacement valide.";

    }


    // Recherche du composant sélectionné
    if (empty($erreurs)) {

        $composantSelectionne = rechercherComposantParReference(
            $pdo,
            $reference
        );

        if ($composantSelectionne === null) {

            $erreurs[] = "Ce composant n'existe pas.";

        }

    }



// Traitement de la demande
if (empty($erreurs)) {

    // Calcul du stock disponible actuel
    $quantiteDisponible = max(
        0,
        (int) $composantSelectionne["quantite_disponible"]
    );


    // Sélection initiale d'un composant
    if ($action === "selectionner") {

        // Stock suffisant
        if ($quantite <= $quantiteDisponible) {

            $lignesDemande = construireLignesDemande(
                $composantSelectionne,
                $quantite
            );

            ajouterLignesAuPanier($lignesDemande);

            $message = "Sélection standard validée.";

        } else {

            // Préparation de la demande de remplacement
            $demandeRemplacement = [
                "reference" =>
                    $composantSelectionne["reference"],

                "quantite_demandee" =>
                    $quantite,

                "quantite_disponible" =>
                    $quantiteDisponible,

                "quantite_manquante" =>
                    $quantite - $quantiteDisponible
            ];

        }

    }


    // Confirmation d'une demande de remplacement
    elseif ($action === "confirmer_remplacement") {

        // Vérification du stock actuel
        if ($quantite <= $quantiteDisponible) {

            $erreurs[] = "Le stock est désormais suffisant. " .
                "Veuillez sélectionner à nouveau le composant.";

        } elseif (
            $quantiteDisponibleAffichee === false ||
            $quantiteDisponibleAffichee !== $quantiteDisponible ||
            (
                $typeRemplacement === "PARTIEL" &&
                $quantiteDisponible === 0
            )
        ) {

            // Demande d'une nouvelle confirmation
            $erreurs[] = "Le stock a changé ou la proposition " .
                "n'est plus valide. Veuillez confirmer " .
                "la nouvelle proposition.";

            $demandeRemplacement = [
                "reference" =>
                    $composantSelectionne["reference"],

                "quantite_demandee" =>
                    $quantite,

                "quantite_disponible" =>
                    $quantiteDisponible,

                "quantite_manquante" =>
                    $quantite - $quantiteDisponible
            ];

        } else {

            // Construction des lignes de demande
            $lignesDemande = construireLignesDemande(
                $composantSelectionne,
                $quantite,
                $typeRemplacement
            );

            ajouterLignesAuPanier($lignesDemande);

            $message = "Demande de remplacement validée.";

        }

    }

}


}


// Récupération des composants du catalogue

$composants = recupererComposants(
    $pdo,
    $recherche,
    $famille
);


// Définition de la vue à afficher
>>>>>>> Stashed changes
$vue = __DIR__ . "/../views/catalogueView.php";


// Chargement du layout principal
require __DIR__ . "/../views/layoutView.php";
