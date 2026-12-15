
<?php

// Initialisation des variables
$email = "";
$erreurs = [];


// Vérification de l'envoi du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données
    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";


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

}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion - Magasin électronique</title>

    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">

    <main class="login-container">

        <!-- Titre de l'application -->
        <div class="login-header">

            <h1>Magasin électronique</h1>

            <p>Accédez à votre espace personnel.</p>

        </div>

        <!-- Formulaire de connexion -->
        <div class="login-card">

            <h2>Connexion</h2>

            <form action="login.php" method="POST" novalidate>

                <!-- Adresse e-mail -->
                <div class="form-group">

                    <label for="email">Adresse e-mail</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="utilisateur@campus.be"
                        autocomplete="username"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                        class="<?= isset($erreurs["email"]) ? "input-error" : "" ?>"
                        required
                    >

                    <?php if (isset($erreurs["email"])): ?>

                        <p class="form-error">
                            <?= htmlspecialchars($erreurs["email"]) ?>
                        </p>

                    <?php endif; ?>

                </div>

                <!-- Mot de passe -->
                <div class="form-group">

                    <label for="mot_de_passe">Mot de passe</label>

                    <input
                        type="password"
                        id="mot_de_passe"
                        name="mot_de_passe"
                        placeholder="Votre mot de passe"
                        autocomplete="current-password"
                        class="<?= isset($erreurs["mot_de_passe"]) ? "input-error" : "" ?>"
                        required
                    >

                    <?php if (isset($erreurs["mot_de_passe"])): ?>

                        <p class="form-error">
                            <?= htmlspecialchars($erreurs["mot_de_passe"]) ?>
                        </p>

                    <?php endif; ?>

                </div>

                <!-- Bouton de connexion -->
                <button type="submit" class="login-button">
                    Se connecter
                </button>

            </form>


        </div>

        <!-- Pied de page -->
        <footer class="login-footer">

            <p>Magasin électronique — Campus</p>

        </footer>

    </main>

</body>

</html>
