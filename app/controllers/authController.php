
<?php

 // Traitement de la déconnexion
if ($page === "logout") {

    // Vérification de la méthode HTTP
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        header("Allow: POST");
        exit;
    }


    // Vérification du jeton de sécurité
    $jeton = $_POST["csrf_token"] ?? "";

    if (
        !is_string($jeton) ||
        !hash_equals($_SESSION["csrf_token"], $jeton)
    ) {
        http_response_code(403);
        exit("Demande de déconnexion invalide.");
    }


    // Suppression des variables de session
    $_SESSION = [];


    // Suppression du cookie de session
    if (ini_get("session.use_cookies")) {

        $parametres = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            time() - 3600,
            $parametres["path"],
            $parametres["domain"],
            $parametres["secure"],
            $parametres["httponly"]
        );

    }


    // Destruction de la session
    session_destroy();


    // Redirection vers le formulaire de connexion
    header("Location: index.php?page=login", true, 303);
    exit;

}

// Chargement du modèle utilisateur
require_once __DIR__ . "/../models/utilisateurModel.php";


// Initialisation des variables
$email = "";
$erreurs = [];


// Vérification de l'envoi du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données
    $email = $_POST["email"] ?? "";
    $motDePasse = $_POST["mot_de_passe"] ?? "";

    $email = is_string($email) ? trim($email) : "";
    $motDePasse = is_string($motDePasse) ? $motDePasse : "";


    // Vérification de l'adresse e-mail
    if (empty($email)) {
        $erreurs["email"] = "Veuillez saisir votre adresse e-mail.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs["email"] = "Veuillez saisir une adresse e-mail valide.";
    }


    // Vérification du mot de passe
    if ($motDePasse === "") {
        $erreurs["mot_de_passe"] = "Veuillez saisir votre mot de passe.";
    }


    // Vérification des identifiants
    if (empty($erreurs)) {

        $utilisateur = rechercherUtilisateurParEmail($pdo, $email);

        if (
            $utilisateur !== null &&
            password_verify($motDePasse, $utilisateur["mot_de_passe"])
        ) {

            // Renouvellement de l'identifiant de session
            session_regenerate_id(true);


            // Enregistrement des informations de l'utilisateur
            $_SESSION["utilisateur"] = [
                "id_utilisateur" => $utilisateur["id_utilisateur"],
                "id_groupe"      => $utilisateur["id_groupe"],
                "nom"           => $utilisateur["nom"],
                "prenom"        => $utilisateur["prenom"],
                "email"         => $utilisateur["email"],
                "role"          => $utilisateur["role"]
            ];


            // Redirection vers la page d'accueil
            header("Location: index.php?page=accueil");
            exit;

        } else {

            $erreurs["connexion"] = "Adresse e-mail ou mot de passe incorrect.";

        }

    }

}


// Chargement de la vue de connexion
require __DIR__ . "/../views/loginView.php";
