<?php

// Vérification de l'authentification.
if (!isset($_SESSION["utilisateur"])) {
    header("Location: index.php?page=login");
    exit;
}

// Seul un client peut accéder à cette page.
$utilisateur = $_SESSION["utilisateur"];
$role = $utilisateur["role"] ?? null;

if ($role !== "CLIENT") {
    http_response_code(403);
    exit("Accès non autorisé.");
}

// Cette page est exclusivement destinée à la consultation.
if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    header("Allow: GET");
    http_response_code(405);
    exit("Méthode non autorisée.");
}

// L'identité du client provient de la session.
$idUtilisateur = filter_var(
    $utilisateur["id_utilisateur"] ?? null,
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1,
            "max_range" => 2147483647
        ]
    ]
);

if ($idUtilisateur === false) {
    http_response_code(403);
    exit("Accès non autorisé.");
}

// Chargement du modèle de consultation des commandes du client.
require_once __DIR__ . "/../models/mesCommandesModel.php";

// Validation des critères de recherche.
$optionsFiltre = [
    "options" => [
        "min_range" => 0,
        "max_range" => 2147483647
    ]
];

// Recherche exacte par numéro de commande.
$numeroCommande = filter_var(
    $_GET["numero_commande"] ?? 0,
    FILTER_VALIDATE_INT,
    $optionsFiltre
);

if ($numeroCommande === false) {
    $numeroCommande = 0;
}

// Filtre par statut (0 signifie tous les statuts).
$idStatut = filter_var(
    $_GET["statut"] ?? 0,
    FILTER_VALIDATE_INT,
    $optionsFiltre
);

if ($idStatut === false) {
    $idStatut = 0;
}

// Tri chronologique.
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

// Initialisation des variables utilisées par la vue.
$erreurMesCommandes = null;
$idGroupe = null;
$statuts = [];
$commandes = [];
$limite = 20;
$nombreCommandes = 0;
$nombrePages = 0;
$decalage = 0;
$premiereCommande = 0;
$derniereCommande = 0;

// Correspondance des statuts : mêmes libellés et classes CSS que
// le tableau de bord et la liste des commandes du magasinier.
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

// Récupération des commandes du groupe du client.
// Le modèle vérifie le rôle actuel et détermine le groupe en base.
// Aucun paramètre de groupe fourni par le navigateur n'est utilisé.
try {
    $resultat = recupererMesCommandes(
        $pdo,
        $idUtilisateur,
        $numeroCommande,
        $idStatut,
        $tri,
        $pageActuelle
    );

    $idGroupe = $resultat["id_groupe"];
    $statuts = $resultat["statuts"];
    $commandes = $resultat["commandes"];

    // Récupération des critères normalisés par le modèle.
    $numeroCommande = $resultat["numero_commande"];
    $idStatut = $resultat["id_statut"];
    $tri = $resultat["tri"];

    // Récupération des informations de pagination.
    $limite = $resultat["limite"];
    $pageActuelle = $resultat["page_actuelle"];
    $nombreCommandes = $resultat["nombre_commandes"];
    $nombrePages = $resultat["nombre_pages"];
    $decalage = $resultat["decalage"];
    $premiereCommande = $resultat["premiere_commande"];
    $derniereCommande = $resultat["derniere_commande"];
} catch (DomainException $exception) {
    http_response_code(403);
    exit("Accès non autorisé.");
} catch (Throwable $exception) {
    // Ne jamais afficher les détails techniques de la base au client.
    error_log("[Mes commandes] " . $exception->getMessage());

    http_response_code(500);
    $erreurMesCommandes = "Impossible de charger vos commandes pour le moment.";
    $pageActuelle = 1;
}

// Définition de la vue du client.
$vue = __DIR__ . "/../views/mesCommandesView.php";

// Chargement du layout principal.
require __DIR__ . "/../views/layoutView.php";
