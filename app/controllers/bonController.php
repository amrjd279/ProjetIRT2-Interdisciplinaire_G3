<?php

// Chargement du modèle
require_once __DIR__ . "/../models/bonModel.php";


// Récupération de l'utilisateur connecté
$utilisateur = $_SESSION["utilisateur"];
$estMagasinier = $utilisateur["role"] === "MAGASINIER";

$action = $_GET["action"] ?? "liste";


// ------------------------------------------------------------
// Action : télécharger un bon
// ------------------------------------------------------------
if ($action === "telecharger") {

    $idDocument = (int) ($_GET["id"] ?? 0);
    $bon = rechercherBonParId($pdo, $idDocument);

    // Le bon doit exister
    if ($bon === null) {
        http_response_code(404);
        exit("Bon de commande introuvable.");
    }

    // Un client ne peut télécharger que les bons de son groupe
    if (!$estMagasinier && (int) $bon["id_groupe"] !== (int) $utilisateur["id_groupe"]) {
        http_response_code(403);
        exit("Accès refusé.");
    }

    // On ne garde que le nom du fichier (sécurité)
    $fichier = DOSSIER_BONS . "/" . basename($bon["nom_fichier"]);

    if (!is_file($fichier)) {
        http_response_code(404);
        exit("Fichier PDF introuvable sur le serveur.");
    }

    // Envoi du PDF au navigateur
    header("Content-Type: application/pdf");
    header("Content-Disposition: inline; filename=\"" . basename($bon["nom_fichier"]) . "\"");
    header("Content-Length: " . filesize($fichier));

    readfile($fichier);
    exit;
}


// ------------------------------------------------------------
// Action : générer un bon (magasinier uniquement)
// ------------------------------------------------------------
if ($action === "generer") {

    if (!$estMagasinier) {
        http_response_code(403);
        exit("Accès refusé.");
    }

    if (
        $_SERVER["REQUEST_METHOD"] !== "POST" ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")
    ) {
        http_response_code(400);
        exit("Demande invalide.");
    }

    $idCommande = (int) ($_POST["id_commande"] ?? 0);

    if (genererBonCommande($pdo, $idCommande)) {
        $_SESSION["message"] = "Le bon de la commande #" . $idCommande . " a été généré.";
    } else {
        $_SESSION["message"] = "Impossible de générer le bon de la commande #" . $idCommande . ".";
    }

    header("Location: index.php?page=bon");
    exit;
}


// ------------------------------------------------------------
// Action par défaut : liste des bons
// ------------------------------------------------------------
if ($estMagasinier) {

    $bons = rechercherTousLesBons($pdo);
    $commandesSansBon = rechercherCommandesSansBon($pdo);

} elseif ($utilisateur["id_groupe"] !== null) {

    $bons = rechercherBonsParGroupe($pdo, (int) $utilisateur["id_groupe"]);
    $commandesSansBon = [];

} else {

    $bons = [];
    $commandesSansBon = [];

}


// Message après une génération
$message = $_SESSION["message"] ?? null;
unset($_SESSION["message"]);


// Définition de la vue à afficher
$vue = __DIR__ . "/../views/bonView.php";


// Chargement du layout principal
require __DIR__ . "/../views/layoutView.php";