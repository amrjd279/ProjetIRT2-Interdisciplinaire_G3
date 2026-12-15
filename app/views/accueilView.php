
<h2>Tableau de bord</h2>

<p>
    Bienvenue,
    <?= htmlspecialchars(
        $utilisateur["prenom"] . " " . $utilisateur["nom"],
        ENT_QUOTES,
        "UTF-8"
    ) ?>.
</p>


<?php if ($groupe !== null): ?>

    <!-- Informations du groupe -->
    <p>
        Groupe :
        <?= htmlspecialchars(
            $groupe["nom_groupe"],
            ENT_QUOTES,
            "UTF-8"
        ) ?>
    </p>


    <!-- Statistiques des commandes -->
    <section class="statistiques">

        <div class="statistique">

            <h3>Commandes en cours</h3>

            <p>
                <?= $nombreCommandesEnCours ?>
                /
                <?= $nombreCommandesMaximum ?>
            </p>

        </div>

        <div class="statistique">

            <h3>Commandes réceptionnées</h3>

            <p><?= (int) $statistiques["receptionnees"] ?></p>

        </div>

        <div class="statistique">

            <h3>Commandes refusées</h3>

            <p><?= (int) $statistiques["refusees"] ?></p>

        </div>

        <div class="statistique">

            <h3>Total des commandes</h3>

            <p><?= (int) $statistiques["total"] ?></p>

        </div>

    </section>


    <!-- Commandes en cours -->
    <section class="commandes-en-cours">

        <h3>Commandes en cours</h3>

        <p>
            Places disponibles :
            <?= $nombrePlacesDisponibles ?>
        </p>


        <?php if (empty($commandesEnCours)): ?>

            <p>Aucune commande en cours.</p>

        <?php else: ?>

            <table class="table-commandes">

                <thead>

                    <tr>
                        <th>Numéro de commande</th>
                        <th>Statut</th>
                        <th>Date de création</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>


                <?php foreach ($commandesEnCours as $commande): ?>

                    <tr>

                        <td>
                            <?= (int) $commande["id_commande"] ?>
                        </td>

                        <td>

                            <?php
                                $statut = $statutsAffichage[$commande["etat"]] ?? [
                                    "libelle" => "Statut inconnu",
                                    "classe"  => "statut-inconnu"
                                ];
                            ?>

                            <span class="statut <?= htmlspecialchars(
                                $statut["classe"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>">

                                <?= htmlspecialchars(
                                    $statut["libelle"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>

                        </td>

                        <td>
                            <?= date(
                                "d/m/Y à H:i",
                                strtotime($commande["date_creation"])
                            ) ?>
                        </td>

                        <td>
                            <a href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>"
                            class="bouton bouton-secondaire">
                                Consulter
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>


                </tbody>

            </table>

        <?php endif; ?>


        <!-- Création d'une nouvelle commande -->
        <?php if ($peutCreerCommande): ?>

            <a href="index.php?page=catalogue"
               class="bouton bouton-principal">
                Nouvelle commande
            </a>

        <?php else: ?>

            <p>
                Vous avez atteint la limite de
                <?= $nombreCommandesMaximum ?>
                commandes en cours.
            </p>

        <?php endif; ?>

    </section>

<!-- Dernières commandes -->
<section class="dernieres-commandes">

    <h3>Dernières commandes</h3>

    <?php if (empty($dernieresCommandes)): ?>

        <p>Aucune commande enregistrée.</p>

    <?php else: ?>

        <table class="table-commandes">

            <thead>

                <tr>
                    <th>Numéro de commande</th>
                    <th>Statut</th>
                    <th>Date de création</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($dernieresCommandes as $commande): ?>

                    <tr>

                        <td>
                            <?= (int) $commande["id_commande"] ?>
                        </td>

                        
                    <td>

                        <?php
                            $statut = $statutsAffichage[$commande["etat"]] ?? [
                                "libelle" => "Statut inconnu",
                                "classe"  => "statut-inconnu"
                            ];
                        ?>

                        <span class="statut <?= htmlspecialchars(
                            $statut["classe"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>">

                            <?= htmlspecialchars(
                                $statut["libelle"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </span>

                    </td>


                        <td>
                            <?= date(
                                "d/m/Y à H:i",
                                strtotime($commande["date_creation"])
                            ) ?>
                        </td>

                        <td>
                            <a href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>"
                            class="bouton bouton-secondaire">
                                Consulter
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

    <a href="index.php?page=historique"
    class="bouton bouton-secondaire">
        Voir l'historique complet
    </a>

</section>

<?php endif; ?>
<p>Bienvenue dans votre espace client.</p>
