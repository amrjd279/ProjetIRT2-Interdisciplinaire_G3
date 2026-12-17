<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Magasin électronique</title>

    <link rel="stylesheet" href="assets/css/layoutView.css">

    <?php
    $feuillesPage = [];

    if ($page === "accueil") {
        $feuillesPage[] = "accueilView.css";
    } elseif ($page === "catalogue") {
        $feuillesPage[] = "catalogueView.css";
    } elseif ($page === "panier") {
        $feuillesPage[] = "panierView.css";
    } elseif ($page === "mes_commandes") {
        $feuillesPage[] = "commandeView.css";
        $feuillesPage[] = "mesCommandesView.css";
    } elseif ($page === "commande" && isset($vue)) {
        $nomVue = basename($vue);

        if ($nomVue === "commandeView.php") {
            $feuillesPage[] = "commandeView.css";
        } elseif ($nomVue === "detailCommandeView.php") {
            $feuillesPage[] = "detailCommandeView.css";
        } elseif ($nomVue === "confirmationAcceptationView.php") {
            $feuillesPage[] = "detailCommandeView.css";
            $feuillesPage[] = "confirmationAcceptationView.css";
        } elseif ($nomVue === "confirmationRefusView.php") {
            $feuillesPage[] = "detailCommandeView.css";
            $feuillesPage[] = "confirmationRefusView.css";
        } elseif ($nomVue === "confirmationPropositionView.php") {
            $feuillesPage[] = "detailCommandeView.css";
            $feuillesPage[] = "confirmationPropositionView.css";
        } elseif ($nomVue === "confirmationRetraitView.php") {
            $feuillesPage[] = "detailCommandeView.css";
            $feuillesPage[] = "confirmationRetraitView.css";
        } elseif ($nomVue === "modificationCommandeView.php") {
            $feuillesPage[] = "detailCommandeView.css";
            $feuillesPage[] = "modificationCommandeView.css";
        }
    }
    ?>

    <?php foreach ($feuillesPage as $feuillePage): ?>
        <link rel="stylesheet"
              href="assets/css/<?= htmlspecialchars($feuillePage, ENT_QUOTES, "UTF-8") ?>">
    <?php endforeach; ?>
</head>

<body>

    <!-- En-tête -->
    <header class="header">

        <h1>Magasin électronique</h1>

        <div class="user-info">

            <span>
                <?= htmlspecialchars(
                    $_SESSION["utilisateur"]["prenom"] . " " .
                    $_SESSION["utilisateur"]["nom"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </span>

            <!-- Formulaire de déconnexion -->
            <form action="index.php?page=logout" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION["csrf_token"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

                <button type="submit" class="logout-button">
                    Se déconnecter
                </button>

            </form>

        </div>

    </header>


    <div class="layout">

        <!-- Menu de navigation -->
        <aside class="sidebar">

            <nav>

                <ul>

                    <!-- Navigation commune -->
                    <li>
                        <a href="index.php?page=accueil"
                           class="<?= $page === "accueil" ? "active" : "" ?>">
                            Accueil
                        </a>
                    </li>


                    <!-- Navigation client -->
                    <?php if ($_SESSION["utilisateur"]["role"] === "CLIENT"): ?>

                        <li>
                            <a href="index.php?page=catalogue"
                               class="<?= $page === "catalogue" ? "active" : "" ?>">
                                Catalogue
                            </a>
                        </li>

                        <li>
                            <a href="index.php?page=panier"
                               class="<?= $page === "panier" ? "active" : "" ?>">
                                Panier
                            </a>
                        </li>

                        <li>
                            <a href="index.php?page=mes_commandes"
                               class="<?= in_array($page, ["mes_commandes", "commande"], true) ? "active" : "" ?>">
                                Mes commandes
                            </a>
                        </li>


                    <!-- Navigation magasinier -->
                    <?php elseif ($_SESSION["utilisateur"]["role"] === "MAGASINIER"): ?>

                        <li>
                            <a href="index.php?page=commande"
                               class="<?= $page === "commande" ? "active" : "" ?>">
                                Commandes clients
                            </a>
                        </li>


                    <?php endif; ?>

                </ul>

            </nav>

        </aside>


        <!-- Contenu principal -->
        <main class="content">

            <?php require $vue; ?>

        </main>

    </div>

</body>

</html>
