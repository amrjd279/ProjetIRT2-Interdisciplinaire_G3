
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion - Magasin électronique</title>

    <link rel="stylesheet" href="assets/css/layoutView.css">
    <link rel="stylesheet" href="assets/css/loginView.css">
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

<?php if (isset($erreurs["connexion"])): ?>

    <p class="form-error">
        <?= htmlspecialchars($erreurs["connexion"], ENT_QUOTES, "UTF-8") ?>
    </p>

<?php endif; ?>


            <form action="index.php?page=login" method="POST" novalidate>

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