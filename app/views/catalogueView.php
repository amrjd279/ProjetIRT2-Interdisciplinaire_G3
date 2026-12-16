
<h2>Catalogue des composants</h2>

<p>Consultez les composants disponibles dans le magasin.</p>

<section class="catalogue">

    <!-- Formulaire de recherche -->
    <form
        action="index.php"
        method="GET"
        class="formulaire-recherche"
    >

        <input
            type="hidden"
            name="page"
            value="catalogue"
        >

        <label for="recherche">
            Rechercher un composant
        </label>

        <input
            type="search"
            id="recherche"
            name="recherche"
            placeholder="Référence ou désignation..."
            value="<?= htmlspecialchars(
                $recherche,
                ENT_QUOTES,
                "UTF-8"
            ) ?>"
        >


        <!-- Filtre par famille -->
        <label for="famille">
            Famille
        </label>

        <select id="famille" name="famille">

            <option value="">
                Toutes les familles
            </option>

            <?php foreach ($familles as $familleDisponible): ?>

                <option
                    value="<?= htmlspecialchars(
                        $familleDisponible,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    <?= $famille === $familleDisponible
                        ? "selected"
                        : "" ?>
                >
                    <?= htmlspecialchars(
                        ucfirst($familleDisponible),
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </option>

            <?php endforeach; ?>

        </select>


        <button
            type="submit"
            class="bouton bouton-principal"
        >
            Rechercher
        </button>

        <a
            href="index.php?page=catalogue"
            class="bouton bouton-secondaire"
        >
            Réinitialiser
        </a>

    </form>


    <!-- Affichage des erreurs -->
    <?php foreach ($erreurs as $erreur): ?>

        <p class="message-erreur">
            <?= htmlspecialchars(
                $erreur,
                ENT_QUOTES,
                "UTF-8"
            ) ?>
        </p>

    <?php endforeach; ?>


    <!-- Affichage du message de confirmation -->
    <?php if ($message !== ""): ?>

        <p class="message-succes">
            <?= htmlspecialchars(
                $message,
                ENT_QUOTES,
                "UTF-8"
            ) ?>
        </p>

    <?php endif; ?>


    <!-- Aperçu temporaire des lignes générées -->
    <?php if (!empty($lignesDemande)): ?>

        <section class="lignes-demande">

            <h3>Lignes de demande générées</h3>

            <table class="table-commandes">

                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Désignation</th>
                        <th>Type de demande</th>
                        <th>Quantité</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($lignesDemande as $ligne): ?>

                        <tr>

                            <td>

                                <?php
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

                                <span class="type-demande <?= $classeTypeDemande ?>">
                                    <?= htmlspecialchars(
                                        $libelleTypeDemande,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $ligne["libelle_composant"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $ligne["type_demande"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= (int) $ligne["quantite"] ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </section>

    <?php endif; ?>

    <!-- Vérification du droit de commander -->
    <?php if (!$peutCreerCommande): ?>

        <p class="message-information">
            Vous ne pouvez pas créer de nouvelle commande actuellement.
        </p>

    <?php endif; ?>


    <!-- Formulaire de confirmation du remplacement -->
    <?php if (
        $peutCreerCommande &&
        isset($demandeRemplacement) &&
        $demandeRemplacement !== null
    ): ?>

        <section class="demande-remplacement">

            <h3>Stock insuffisant</h3>

            <p>
                Référence :
                <?= htmlspecialchars(
                    $demandeRemplacement["reference"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </p>

            <p>
                Quantité souhaitée :
                <?= (int) $demandeRemplacement["quantite_demandee"] ?>
            </p>

            <p>
                Quantité disponible :
                <?= (int) $demandeRemplacement["quantite_disponible"] ?>
            </p>

            <p>
                Quantité manquante :
                <?= (int) $demandeRemplacement["quantite_manquante"] ?>
            </p>


            <form
                action="index.php?<?= htmlspecialchars(
                    http_build_query([
                        "page" => "catalogue",
                        "recherche" => $recherche,
                        "famille" => $famille
                    ]),
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                method="POST"
                class="formulaire-remplacement"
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
                    value="confirmer_remplacement"
                >

                <input
                    type="hidden"
                    name="reference"
                    value="<?= htmlspecialchars(
                        $demandeRemplacement["reference"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="quantite"
                    value="<?= (int) $demandeRemplacement["quantite_demandee"] ?>"
                >

                <input
                    type="hidden"
                    name="quantite_disponible_affichee"
                    value="<?= (int) $demandeRemplacement["quantite_disponible"] ?>"
                >

                <fieldset>

                    <legend>Type de remplacement</legend>

                    <?php if (
                        (int) $demandeRemplacement["quantite_disponible"] > 0
                    ): ?>

                        <label>

                            <input
                                type="radio"
                                name="type_remplacement"
                                value="PARTIEL"
                                required
                            >

                            Remplacement partiel :
                            commander
                            <?= (int) $demandeRemplacement["quantite_disponible"] ?>
                            unité(s) et demander un remplacement pour les
                            <?= (int) $demandeRemplacement["quantite_manquante"] ?>
                            unité(s) restantes.

                        </label>

                    <?php endif; ?>


                    <label>

                        <input
                            type="radio"
                            name="type_remplacement"
                            value="TOTAL"
                            required
                        >

                        Remplacement total :
                        demander un remplacement pour les
                        <?= (int) $demandeRemplacement["quantite_demandee"] ?>
                        unité(s).

                    </label>

                </fieldset>


                <button
                    type="submit"
                    class="bouton bouton-principal"
                >
                    Confirmer
                </button>

                <a
                    href="index.php?<?= htmlspecialchars(
                        http_build_query([
                            "page" => "catalogue",
                            "recherche" => $recherche,
                            "famille" => $famille
                        ]),
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    class="bouton bouton-secondaire"
                >
                    Annuler
                </a>

            </form>

        </section>

    <?php endif; ?>


    <!-- Nombre de composants trouvés -->
    <p>
        <?= count($composants) ?> composant(s) trouvé(s)
    </p>


    <?php if (empty($composants)): ?>

        <p>Aucun composant trouvé.</p>

    <?php else: ?>

        <!-- Tableau des composants -->
        <div class="conteneur-table-catalogue">
        <table class="table-catalogue">

            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Désignation</th>
                    <th>Famille</th>
                    <th>Disponible</th>
                    <th>Quantité</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($composants as $composant): ?>

                    <tr>

                        <!-- Référence -->
                        <td>
                            <?= htmlspecialchars(
                                $composant["reference"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>


                        <!-- Désignation -->
                        <td>
                            <?= htmlspecialchars(
                                $composant["libelle"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>


                        <!-- Famille -->
                        <td>
                            <?= htmlspecialchars(
                                ucfirst($composant["famille"]),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <!-- Quantité disponible -->
                        <td>

                            <?php
                                $quantiteDisponible = (int) $composant["quantite_disponible"];

                                if ($quantiteDisponible <= 0) {
                                    $classeDisponibilite = "stock-rupture";
                                } elseif ($quantiteDisponible <= 5) {
                                    $classeDisponibilite = "stock-faible";
                                } else {
                                    $classeDisponibilite = "stock-disponible";
                                }
                            ?>

                            <span class="disponibilite <?= $classeDisponibilite ?>">
                                <?= $quantiteDisponible ?>
                            </span>

                        </td>


                        <!-- Formulaire de sélection -->
                        <td>

                            <?php if ($peutCreerCommande): ?>

                                <form
                                    id="selection-<?= htmlspecialchars(
                                        $composant["id_composant"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>"
                                    action="index.php?<?= htmlspecialchars(
                                        http_build_query([
                                            "page" => "catalogue",
                                            "recherche" => $recherche,
                                            "famille" => $famille
                                        ]),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>"
                                    method="POST"
                                    class="formulaire-selection"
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
                                        value="selectionner"
                                    >

                                    <input
                                        type="hidden"
                                        name="reference"
                                        value="<?= htmlspecialchars(
                                            $composant["reference"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                    >

                                    <input
                                        type="number"
                                        name="quantite"
                                        min="1"
                                        step="1"
                                        value="1"
                                        aria-label="Quantité"
                                        class="champ-quantite"
                                        required
                                    >

                                </form>

                            <?php else: ?>

                                <span>—</span>

                            <?php endif; ?>

                        </td>


                        <!-- Bouton de sélection -->
                        <td>

                            <?php if ($peutCreerCommande): ?>

                                <button
                                    type="submit"
                                    form="selection-<?= htmlspecialchars(
                                        $composant["id_composant"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>"
                                    class="bouton bouton-principal"
                                >

                                    <?php if (
                                        (int) $composant["quantite_disponible"] > 0
                                    ): ?>

                                        Ajouter

                                    <?php else: ?>

                                        Demander un remplacement

                                    <?php endif; ?>

                                </button>

                            <?php else: ?>

                                <span>Non autorisé</span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>
    </div>
<?php endif; ?>

</section>
