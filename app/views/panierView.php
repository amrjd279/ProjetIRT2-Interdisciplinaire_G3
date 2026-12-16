<h2>Mon panier</h2>

<p>
    Consultez et modifiez votre sélection avant de passer commande.
</p>

<section class="panier">
    <!-- Messages d'erreur -->
    <?php foreach ($erreurs as $erreur): ?>

        <p class="message-erreur">
            <?= htmlspecialchars($erreur, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php endforeach; ?>

    <!-- Message de confirmation -->
    <?php if ($message !== ""): ?>

        <p class="message-succes">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php endif; ?>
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
                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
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

                                    <?= htmlspecialchars($ligne["libelle_composant"]) ?>

                                    <?php if ($erreurLigne !== null): ?>

                                        <p class="erreur-ligne-panier">
                                            <?= htmlspecialchars($erreurLigne) ?>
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

                <form
                    action="index.php?page=panier"
                    method="POST"
                    class="formulaire-demande-vidage"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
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

                <form
                    action="index.php?page=panier"
                    method="POST"
                    class="formulaire-validation-panier"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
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
</section>