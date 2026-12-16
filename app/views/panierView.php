<?php if ($modeConfirmation): ?>

    <h2>Confirmation de commande</h2>

    <p>
        Vérifiez les informations de votre commande avant
        de la transmettre au magasin.
    </p>

<?php else: ?>

    <h2>Mon panier</h2>

    <p>
        Consultez et modifiez votre sélection avant de passer commande.
    </p>

<?php endif; ?>

<!-- Indicateur de progression de la commande -->
<nav class="progression-commande" aria-label="Progression de la commande">

    <div class="etape-commande <?= $modeConfirmation ? "etape-terminee" : "etape-active" ?>">

        <span class="numero-etape">1</span>

        <span>Panier</span>

    </div>

    <div class="separateur-etapes"></div>

    <div class="etape-commande <?= $modeConfirmation ? "etape-active" : "" ?>">

        <span class="numero-etape">2</span>

        <span>Confirmation</span>

    </div>

</nav>

<section class="panier">

    <!-- Messages d'erreur -->
    <?php foreach ($erreurs as $erreur): ?>

        <p class="message-erreur">
            <?= htmlspecialchars($erreur, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php endforeach; ?>

    <!-- Message de succès -->
    <?php if ($message !== ""): ?>

        <p class="message-succes">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php endif; ?>

    <?php if (!$modeConfirmation): ?>

        <!-- MODE PANIER -->

        <!-- Confirmation du vidage -->
        <?php if ($confirmationVidage && !$panierVide): ?>

            <section class="confirmation-vidage">

                <h3>Confirmation du vidage</h3>

                <p>
                    Êtes-vous certain de vouloir vider votre panier ?
                    Toutes les lignes seront supprimées.
                </p>

                <form
                    action="index.php?page=panier"
                    method="POST"
                    class="formulaire-vidage"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION["csrf_token"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="vider_panier"
                    >

                    <button
                        type="submit"
                        class="bouton bouton-danger"
                    >
                        Confirmer le vidage
                    </button>

                    <a
                        href="index.php?page=panier"
                        class="bouton bouton-secondaire"
                    >
                        Annuler
                    </a>

                </form>

            </section>

        <?php endif; ?>

        <?php if ($panierVide): ?>

            <p>Votre panier est vide.</p>

        <?php else: ?>

            <!-- Tableau des composants du panier -->
            <div class="conteneur-table-panier">

                <table class="table-commandes table-panier">

                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Désignation</th>
                            <th>Type de demande</th>
                            <th>Quantité</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($panier as $lignes): ?>

                            <?php foreach ($lignes as $ligne): ?>

                                <?php
                                // Détermination du type de demande.
                                if ($ligne["type_demande"] === "STANDARD") {
                                    $classeTypeDemande = "type-standard";
                                    $libelleTypeDemande = "Standard";
                                } elseif ($ligne["type_demande"] === "REMPLACEMENT") {
                                    $classeTypeDemande = "type-remplacement";
                                    $libelleTypeDemande = "Remplacement";
                                } else {
                                    $classeTypeDemande = "";
                                    $libelleTypeDemande = "Inconnu";
                                }

                                // Identifiant unique du formulaire de modification.
                                $idFormulaire = "modification-" .
                                    $ligne["id_composant"] . "-" .
                                    $ligne["type_demande"];

                                // Récupération de l'erreur associée à la ligne.
                                $erreurLigne = $erreursLignes
                                    [$ligne["reference_composant"]]
                                    [$ligne["type_demande"]] ?? null;
                                ?>

                                <tr class="<?= $erreurLigne !== null ? "ligne-panier-invalide" : "" ?>">

                                    <!-- Référence -->
                                    <td>
                                        <?= htmlspecialchars(
                                            $ligne["reference_composant"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <!-- Désignation -->
                                    <td>

                                        <?= htmlspecialchars(
                                            $ligne["libelle_composant"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                        <?php if ($erreurLigne !== null): ?>

                                            <p class="erreur-ligne-panier">
                                                <?= htmlspecialchars(
                                                    $erreurLigne,
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </p>

                                            <?php if ($ligne["type_demande"] === "STANDARD"): ?>

                                                <a
                                                    href="index.php?page=catalogue&amp;recherche=<?= urlencode($ligne["reference_composant"]) ?>"
                                                    class="lien-correction-panier"
                                                >
                                                    Rechercher dans le catalogue
                                                </a>

                                            <?php endif; ?>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Type de demande -->
                                    <td>
                                        <span class="type-demande <?= $classeTypeDemande ?>">
                                            <?= htmlspecialchars(
                                                $libelleTypeDemande,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </span>
                                    </td>

                                    <!-- Quantité -->
                                    <td>

                                        <form
                                            id="<?= htmlspecialchars(
                                                $idFormulaire,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>"
                                            action="index.php?page=panier"
                                            method="POST"
                                            class="formulaire-modification-panier"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    $_SESSION["csrf_token"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="modifier_quantite"
                                            >

                                            <input
                                                type="hidden"
                                                name="reference"
                                                value="<?= htmlspecialchars(
                                                    $ligne["reference_composant"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="type_demande"
                                                value="<?= htmlspecialchars(
                                                    $ligne["type_demande"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                            >

                                            <input
                                                type="number"
                                                name="quantite"
                                                min="1"
                                                max="2147483647"
                                                step="1"
                                                value="<?= (int) $ligne["quantite"] ?>"
                                                class="champ-quantite"
                                                aria-label="Quantité"
                                                required
                                            >

                                        </form>

                                    </td>

                                    <!-- Actions -->
                                    <td>

                                        <div class="actions-ligne-panier">

                                            <!-- Bouton de modification -->
                                            <button
                                                type="submit"
                                                form="<?= htmlspecialchars(
                                                    $idFormulaire,
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                                class="bouton bouton-principal"
                                            >
                                                Modifier
                                            </button>

                                            <!-- Formulaire de suppression -->
                                            <form
                                                action="index.php?page=panier"
                                                method="POST"
                                                class="formulaire-suppression-panier"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars(
                                                        $_SESSION["csrf_token"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="supprimer_ligne"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="reference"
                                                    value="<?= htmlspecialchars(
                                                        $ligne["reference_composant"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="type_demande"
                                                    value="<?= htmlspecialchars(
                                                        $ligne["type_demande"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="bouton bouton-danger"
                                                >
                                                    Supprimer
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <!-- Actions du panier -->
        <div class="actions-panier">

            <a
                href="index.php?page=catalogue"
                class="bouton bouton-secondaire"
            >
                Retour au catalogue
            </a>

            <?php if (!$panierVide && !$confirmationVidage): ?>

                <div class="actions-validation-panier">

                    <!-- Demande de vidage du panier -->
                    <form
                        action="index.php?page=panier"
                        method="POST"
                        class="formulaire-demande-vidage"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $_SESSION["csrf_token"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="demander_vidage"
                        >

                        <button
                            type="submit"
                            class="bouton bouton-danger"
                        >
                            Vider le panier
                        </button>

                    </form>

                    <!-- Validation du panier -->
                    <form
                        action="index.php?page=panier"
                        method="POST"
                        class="formulaire-validation-panier"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $_SESSION["csrf_token"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="valider_panier"
                        >

                        <button
                            type="submit"
                            class="bouton bouton-principal"
                        >
                            Valider le panier
                        </button>

                    </form>

                </div>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <!-- MODE CONFIRMATION -->

        <section class="confirmation-commande">

            <h3>Récapitulatif de la commande</h3>

            <!-- Tableau récapitulatif en lecture seule -->
            <div class="conteneur-table-confirmation">

                <table class="table-commandes table-confirmation">

                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Désignation</th>
                            <th>Type de demande</th>
                            <th>Quantité</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($confirmationCommande["panier"] as $lignes): ?>

                            <?php foreach ($lignes as $ligne): ?>

                                <?php
                                // Détermination du type de demande.
                                if ($ligne["type_demande"] === "STANDARD") {
                                    $classeTypeDemande = "type-standard";
                                    $libelleTypeDemande = "Standard";
                                } elseif ($ligne["type_demande"] === "REMPLACEMENT") {
                                    $classeTypeDemande = "type-remplacement";
                                    $libelleTypeDemande = "Remplacement";
                                } else {
                                    $classeTypeDemande = "";
                                    $libelleTypeDemande = "Inconnu";
                                }
                                ?>

                                <tr>

                                    <!-- Référence -->
                                    <td>
                                        <?= htmlspecialchars(
                                            $ligne["reference_composant"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <!-- Désignation -->
                                    <td>
                                        <?= htmlspecialchars(
                                            $ligne["libelle_composant"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <!-- Type de demande -->
                                    <td>
                                        <span class="type-demande <?= $classeTypeDemande ?>">
                                            <?= htmlspecialchars(
                                                $libelleTypeDemande,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </span>
                                    </td>

                                    <!-- Quantité non modifiable -->
                                    <td class="quantite-confirmation">
                                        <?= (int) $ligne["quantite"] ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- Information relative à la validation -->
            <div class="information-confirmation">

                <p>
                    Votre commande sera transmise au magasinier pour validation.
                </p>

            </div>

            <!-- Actions de confirmation -->
            <div class="actions-confirmation-commande">

                <!-- Annulation de la confirmation -->
                <form
                    action="index.php?page=panier"
                    method="POST"
                    class="formulaire-annulation-commande"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION["csrf_token"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="annuler_confirmation"
                    >

                    <button
                        type="submit"
                        class="bouton bouton-secondaire"
                    >
                        Retour au panier
                    </button>

                </form>

                <!-- Confirmation définitive de la commande -->
                <form
                    action="index.php?page=panier"
                    method="POST"
                    class="formulaire-confirmation-commande"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION["csrf_token"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="confirmer_commande"
                    >

                    <button
                        type="submit"
                        class="bouton bouton-principal"
                    >
                        Confirmer la commande
                    </button>

                </form>

            </div>

        </section>

    <?php endif; ?>

</section>