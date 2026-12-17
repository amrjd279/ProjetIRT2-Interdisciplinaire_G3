
<?php

// Chargement des modèles
require_once __DIR__ . "/../models/utilisateurModel.php";
require_once __DIR__ . "/../models/commandeModel.php";


// Récupération de l'utilisateur connecté
$utilisateur = $_SESSION["utilisateur"];
$role = $utilisateur["role"];


// Vérification du rôle de l'utilisateur
if (!in_array($role, ["CLIENT", "MAGASINIER"], true)) {

    http_response_code(403);
    exit("Accès interdit.");

}


// Initialisation des variables du tableau de bord client
$groupe = null;
$commandesEnCours = [];
$statistiques = null;

$nombreCommandesEnCours = 0;
$nombreCommandesMaximum = MAX_COMMANDES_EN_COURS;
$nombrePlacesDisponibles = 0;

$peutCreerCommande = false;

$dernieresCommandes = [];


// Initialisation des variables du tableau de bord magasinier
$statistiquesGlobales = null;
$commandesATraiter = [];
$commandesEnAttenteRetrait = [];


// Récupération des données du tableau de bord client
if ($role === "CLIENT") {

    // Récupération des informations du groupe
    if ($utilisateur["id_groupe"] !== null) {

        $idGroupe = (int) $utilisateur["id_groupe"];

        $groupe = rechercherGroupeParId($pdo, $idGroupe);

        if ($groupe !== null) {

            $commandesEnCours = rechercherCommandesEnCours(
                $pdo,
                $idGroupe
            );

            $statistiques = recupererStatistiquesCommandes(
                $pdo,
                $idGroupe
            );

            $dernieresCommandes = recupererDernieresCommandes(
                $pdo,
                $idGroupe
            );


            // Calcul du nombre de commandes en cours
            $nombreCommandesEnCours = count($commandesEnCours);


            // Calcul du nombre de places disponibles
            $nombrePlacesDisponibles = max(
                0,
                $nombreCommandesMaximum - $nombreCommandesEnCours
            );


            // Vérification de la possibilité de créer une commande
            $peutCreerCommande =
                $nombreCommandesEnCours < $nombreCommandesMaximum;

        }

    }

}


// Récupération des données du tableau de bord magasinier
elseif ($role === "MAGASINIER") {

    // Récupération des statistiques globales
    $statistiquesGlobales = recupererStatistiquesGlobalesCommandes(
        $pdo
    );


    // Récupération des commandes à traiter
    $commandesATraiter = recupererCommandesATraiter(
        $pdo
    );


    // Récupération des commandes en attente de retrait
    $commandesEnAttenteRetrait = recupererCommandesEnAttenteRetrait(
        $pdo
    );

}


// Informations d'affichage des statuts
$statutsAffichage = [

    "EN_ATTENTE_MAGASINIER" => [
        "libelle" => "En attente du magasinier",
        "classe"  => "statut-attente-magasinier"
    ],

    "EN_ATTENTE_CLIENT" => [
        "libelle" => "En attente du client",
        "classe"  => "statut-attente-client"
    ],

    "ACCEPTEE" => [
        "libelle" => "Acceptée",
        "classe"  => "statut-acceptee"
    ],

    "REFUSEE" => [
        "libelle" => "Refusée",
        "classe"  => "statut-refusee"
    ],

    "RECEPTIONNEE" => [
        "libelle" => "Réceptionnée",
        "classe"  => "statut-receptionnee"
    ]

];


// Définition de la vue à afficher
$vue = __DIR__ . "/../views/accueilView.php";


// Chargement du layout principal
require __DIR__ . "/../views/layoutView.php";
