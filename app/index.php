<?php

// Démarrage de la session
session_start();


// Connexion à la base de données
require_once __DIR__ . "/config/connexion.php";


// Liste des routes autorisées
$routes = [
    "accueil"    => "accueilController.php",
    "catalogue"  => "catalogueController.php",
    "panier"     => "panierController.php",
    "commande"   => "commandeController.php",
    "mes_commandes" => "mesCommandesController.php",
    "login"      => "authController.php",
    "logout"     => "authController.php"
];


// Récupération de la page demandée
$page = $_GET["page"] ?? "accueil";


// Les anciens liens vers l'historique du client renvoient à Mes commandes.
// Aucune page ni aucun contrôleur Historique n'est chargé.
if (
    $page === "historique" &&
    ($_SESSION["utilisateur"]["role"] ?? null) === "CLIENT" &&
    ($_SERVER["REQUEST_METHOD"] ?? "") === "GET"
) {
    header("Location: index.php?page=mes_commandes", true, 303);
    exit;
}

// Vérification de la route
if (!is_string($page) || !isset($routes[$page])) {
    $page = "accueil";
}

// Génération du jeton de sécurité de la session
if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Protection des pages
if (!isset($_SESSION["utilisateur"]) && $page !== "login") {

    header("Location: index.php?page=login");
    exit;

}

// Initialisation du panier pour les clients connectés.
if (
    isset($_SESSION["utilisateur"]) &&
    $_SESSION["utilisateur"]["role"] === "CLIENT"
) {
    require_once __DIR__ . "/models/panierModel.php";

    initialiserPanier();
}


// Interdiction d'accéder au formulaire si déjà connecté
if (isset($_SESSION["utilisateur"]) && $page === "login") {

    header("Location: index.php?page=accueil");
    exit;

}


// Détermination du contrôleur
$controleur = __DIR__ . "/controllers/" . $routes[$page];


// Chargement du contrôleur
if (is_file($controleur)) {

    require_once $controleur;

} else {

    http_response_code(503);
    echo "Contrôleur en cours de développement.";

}
