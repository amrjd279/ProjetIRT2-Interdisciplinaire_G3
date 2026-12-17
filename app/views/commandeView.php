<?php if ($role === "CLIENT"): ?>

    <h2>Mes commandes</h2>

    <p>Consultez et gérez vos commandes.</p>


<?php elseif ($role === "MAGASINIER"): ?>

    <h2>Commandes clients</h2>

    <p>Consultez et gérez les commandes des différents groupes.</p>

    <section class="liste-commandes">

        <!-- Formulaire de recherche et de filtrage -->
        <form
            action="index.php"
            method="GET"
            class="formulaire-recherche"
        >

            <input
                type="hidden"
                name="page"
                value="commande"
            >


            <!-- Recherche par numéro de commande -->
            <label for="numero_commande">
                Numéro de commande
            </label>

            <input
                type="number"
                id="numero_commande"
                name="numero_commande"
                min="1"
                max="2147483647"
                step="1"
                placeholder="Numéro de commande..."
                value="<?= $numeroCommande > 0
                    ? (int) $numeroCommande
                    : "" ?>"
            >


            <!-- Filtre par groupe -->
            <label for="groupe">
                Groupe
            </label>

            <select id="groupe" name="groupe">

                <option value="0">
                    Tous les groupes
                </option>

                <?php foreach ($groupes as $groupeDisponible): ?>

                    <option
                        value="<?= (int) $groupeDisponible["id_groupe"] ?>"
                        <?= $idGroupe === (int) $groupeDisponible["id_groupe"]
                            ? "selected"
                            : "" ?>
                    >
                        <?= htmlspecialchars(
                            $groupeDisponible["nom_groupe"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <!-- Filtre par statut -->
            <label for="statut">
                Statut
            </label>

            <select id="statut" name="statut">

                <option value="0">
                    Tous les statuts
                </option>

                <?php foreach ($statuts as $statutDisponible): ?>

                    <?php
                        $libelleStatut = $statutsAffichage[
                            $statutDisponible["etat"]
                        ]["libelle"] ?? $statutDisponible["etat"];
                    ?>

                    <option
                        value="<?= (int) $statutDisponible["id_statut"] ?>"
                        <?= $idStatut === (int) $statutDisponible["id_statut"]
                            ? "selected"
                            : "" ?>
                    >
                        <?= htmlspecialchars(
                            $libelleStatut,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <!-- Tri chronologique -->
            <label for="tri">
                Trier par
            </label>

            <select id="tri" name="tri">

                <option
                    value="recent"
                    <?= $tri === "recent" ? "selected" : "" ?>
                >
                    Plus récentes
                </option>

                <option
                    value="ancien"
                    <?= $tri === "ancien" ? "selected" : "" ?>
                >
                    Plus anciennes
                </option>

            </select>


            <!-- Boutons de recherche et de réinitialisation -->
            <button
                type="submit"
                class="bouton bouton-principal"
            >
                Rechercher
            </button>

            <a
                href="index.php?page=commande"
                class="bouton bouton-secondaire"
            >
                Réinitialiser
            </a>

        </form>
        <!-- Nombre total de commandes trouvées -->
        <p class="nombre-commandes">
            <?= (int) $nombreCommandes ?> commande(s) trouvée(s)
        </p>


        <!-- Vérification de la présence de commandes -->
        <?php if (empty($commandes)): ?>

            <p class="message-information">
                Aucune commande ne correspond aux critères de recherche.
            </p>

        <?php else: ?>

            <!-- Tableau des commandes -->
            <div class="conteneur-table-commandes">

                <table class="table-commandes">

                    <thead>
                        <tr>
                            <th>Numéro de commande</th>
                            <th>Groupe</th>
                            <th>Date de création</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($commandes as $commande): ?>

                            <?php
                                // Récupération du statut de la commande.
                                $etat = $commande["etat"];

                                $libelleStatut = $statutsAffichage[
                                    $etat
                                ]["libelle"] ?? $etat;

                                $classeStatut = $statutsAffichage[
                                    $etat
                                ]["classe"] ?? "";


                                // Détermination de l'action à afficher.
                                $peutTraiter = (
                                    $etat === "EN_ATTENTE_MAGASINIER"
                                );
                            ?>

                            <tr>

                                <!-- Numéro de commande -->
                                <td>
                                    #<?= (int) $commande["id_commande"] ?>
                                </td>


                                <!-- Groupe -->
                                <td>
                                    <?= htmlspecialchars(
                                        $commande["nom_groupe"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </td>


                                <!-- Date de création -->
                                <td>
                                    <?= date(
                                        "d/m/Y à H:i",
                                        strtotime($commande["date_creation"])
                                    ) ?>
                                </td>


                                <!-- Statut -->
                                <td>
                                    <span class="statut <?= htmlspecialchars(
                                        $classeStatut,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>">
                                        <?= htmlspecialchars(
                                            $libelleStatut,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>
                                </td>


                                <!-- Action -->
                                <td>

                                    <a
                                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>"
                                        class="bouton <?= $peutTraiter
                                            ? "bouton-principal"
                                            : "bouton-secondaire" ?>"
                                    >
                                        <?= $peutTraiter
                                            ? "Traiter"
                                            : "Consulter" ?>
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>
        <!-- Informations de pagination -->
        <?php if (!empty($commandes)): ?>

            <p class="information-pagination">
                Commandes
                <?= (int) $premiereCommande ?>
                à
                <?= (int) $derniereCommande ?>
                sur
                <?= (int) $nombreCommandes ?>
            </p>

        <?php endif; ?>


        <!-- Navigation entre les pages -->
        <?php if ($nombrePages > 1): ?>

            <?php
                // Conservation des critères de recherche.
                $parametresPagination = [
                    "page" => "commande",
                    "numero_commande" => $numeroCommande,
                    "groupe" => $idGroupe,
                    "statut" => $idStatut,
                    "tri" => $tri
                ];


                // Détermination des pages à afficher.
                $pagesAffichees = [1];

                $premierePageVisible = max(
                    1,
                    $pageActuelle - 2
                );

                $dernierePageVisible = min(
                    $nombrePages,
                    $pageActuelle + 2
                );

                for (
                    $numeroPage = $premierePageVisible;
                    $numeroPage <= $dernierePageVisible;
                    $numeroPage++
                ) {
                    $pagesAffichees[] = $numeroPage;
                }

                $pagesAffichees[] = $nombrePages;

                // Suppression des éventuels doublons.
                $pagesAffichees = array_unique($pagesAffichees);

                sort($pagesAffichees, SORT_NUMERIC);
            ?>


            <nav
                class="pagination"
                aria-label="Pagination des commandes"
            >

                <!-- Bouton Précédent -->
                <?php if ($pageActuelle > 1): ?>

                    <a
                        href="index.php?<?= htmlspecialchars(
                            http_build_query(
                                array_merge(
                                    $parametresPagination,
                                    ["pagination" => $pageActuelle - 1]
                                )
                            ),
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        class="bouton bouton-secondaire"
                    >
                        Précédent
                    </a>

                <?php else: ?>

                    <span
                        class="bouton bouton-secondaire pagination-desactivee"
                        aria-disabled="true"
                    >
                        Précédent
                    </span>

                <?php endif; ?>


                <!-- Numéros des pages -->
                <?php $pagePrecedente = 0; ?>

                <?php foreach ($pagesAffichees as $numeroPage): ?>

                    <!-- Indication des pages intermédiaires masquées -->
                    <?php if (
                        $pagePrecedente > 0 &&
                        $numeroPage - $pagePrecedente > 1
                    ): ?>

                        <span class="pagination-separateur">
                            &hellip;
                        </span>

                    <?php endif; ?>


                    <?php if ($numeroPage === $pageActuelle): ?>

                        <span
                            class="bouton bouton-principal pagination-active"
                            aria-current="page"
                        >
                            <?= (int) $numeroPage ?>
                        </span>

                    <?php else: ?>

                        <a
                            href="index.php?<?= htmlspecialchars(
                                http_build_query(
                                    array_merge(
                                        $parametresPagination,
                                        ["pagination" => $numeroPage]
                                    )
                                ),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            class="bouton bouton-secondaire"
                        >
                            <?= (int) $numeroPage ?>
                        </a>

                    <?php endif; ?>

                    <?php $pagePrecedente = $numeroPage; ?>

                <?php endforeach; ?>


                <!-- Bouton Suivant -->
                <?php if ($pageActuelle < $nombrePages): ?>

                    <a
                        href="index.php?<?= htmlspecialchars(
                            http_build_query(
                                array_merge(
                                    $parametresPagination,
                                    ["pagination" => $pageActuelle + 1]
                                )
                            ),
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        class="bouton bouton-secondaire"
                    >
                        Suivant
                    </a>

                <?php else: ?>

                    <span
                        class="bouton bouton-secondaire pagination-desactivee"
                        aria-disabled="true"
                    >
                        Suivant
                    </span>

                <?php endif; ?>

            </nav>

        <?php endif; ?>
    </section>

<?php endif; ?>