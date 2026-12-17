
<h2>Tableau de bord</h2>

<p>
    Bienvenue,
    <?= htmlspecialchars(
        $utilisateur["prenom"] . " " . $utilisateur["nom"],
        ENT_QUOTES,
        "UTF-8"
    ) ?>.
</p>


<!-- Tableau de bord client -->
<?php if ($role === "CLIENT" && $groupe !== null): ?>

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

        <a href="index.php?page=mes_commandes"
        class="bouton bouton-secondaire">
            Voir toutes mes commandes
        </a>

    </section>


<!-- Tableau de bord magasinier -->
<?php elseif ($role === "MAGASINIER"): ?>

    <p>Voici un aperçu de l'activité du magasin.</p>


    <!-- Statistiques globales des commandes -->
    <section class="statistiques">

        <div class="statistique">

            <h3>En attente du magasinier</h3>

            <p>
                <?= (int) $statistiquesGlobales["commandes_attente_magasinier"] ?>
            </p>

        </div>

        <div class="statistique">

            <h3>En attente du client</h3>

            <p>
                <?= (int) $statistiquesGlobales["commandes_attente_client"] ?>
            </p>

        </div>

        <div class="statistique">

            <h3>En attente de retrait</h3>

            <p>
                <?= (int) $statistiquesGlobales["commandes_attente_retrait"] ?>
            </p>

        </div>

        <div class="statistique">

            <h3>Total des commandes</h3>

            <p>
                <?= (int) $statistiquesGlobales["total_commandes"] ?>
            </p>

        </div>

    </section>


    <!-- Commandes à traiter -->
    <section class="commandes-en-cours">

        <h3>Commandes à traiter</h3>

        <?php if (empty($commandesATraiter)): ?>

            <p>Aucune commande en attente de traitement.</p>

        <?php else: ?>

            <table class="table-commandes">

                <thead>

                    <tr>
                        <th>Numéro de commande</th>
                        <th>Groupe</th>
                        <th>Date de création</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($commandesATraiter as $commande): ?>

                        <tr>

                            <td>
                                <?= (int) $commande["id_commande"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $commande["nom_groupe"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= date(
                                    "d/m/Y à H:i",
                                    strtotime($commande["date_creation"])
                                ) ?>
                            </td>

                            <td>
                                <a href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>"
                                   class="bouton bouton-principal">
                                    Traiter
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </section>


    <!-- Commandes en attente de retrait -->
    <section class="dernieres-commandes">

        <h3>Commandes en attente de retrait</h3>

        <?php if (empty($commandesEnAttenteRetrait)): ?>

            <p>Aucune commande en attente de retrait.</p>

        <?php else: ?>

            <table class="table-commandes">

                <thead>

                    <tr>
                        <th>Numéro de commande</th>
                        <th>Groupe</th>
                        <th>Date d'acceptation</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($commandesEnAttenteRetrait as $commande): ?>

                        <tr>

                            <td>
                                <?= (int) $commande["id_commande"] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $commande["nom_groupe"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>

                                <?php if ($commande["date_acceptation"] !== null): ?>

                                    <?= date(
                                        "d/m/Y à H:i",
                                        strtotime($commande["date_acceptation"])
                                    ) ?>

                                <?php else: ?>

                                    Non renseignée

                                <?php endif; ?>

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


        <!-- Accès à la liste complète des commandes -->
        <a href="index.php?page=commande"
           class="bouton bouton-secondaire">
            Voir toutes les commandes
        </a>

    </section>

<?php endif; ?>
