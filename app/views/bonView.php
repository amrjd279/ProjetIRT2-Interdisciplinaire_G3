<h2>Bons de commande</h2>


<?php if ($message !== null): ?>

    <p class="message">
        <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
    </p>

<?php endif; ?>


<?php if ($estMagasinier): ?>

    <!-- Commandes acceptées sans bon (magasinier) -->
    <section class="commandes-sans-bon">

        <h3>Commandes acceptées en attente de bon</h3>

        <?php if (empty($commandesSansBon)): ?>

            <p>Toutes les commandes acceptées ont un bon.</p>

        <?php else: ?>

            <table class="table-commandes">

                <thead>
                    <tr>
                        <th>N° commande</th>
                        <th>Groupe</th>
                        <th>Créée le</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($commandesSansBon as $commande): ?>
                        <tr>
                            <td>#<?= (int) $commande["id_commande"] ?></td>

                            <td><?= htmlspecialchars($commande["nom_groupe"], ENT_QUOTES, "UTF-8") ?></td>

                            <td><?= htmlspecialchars(
                                date("d/m/Y H:i", strtotime($commande["date_creation"])),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?></td>

                            <td>
                                <form action="index.php?page=bon&action=generer" method="POST">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                                    <input type="hidden" name="id_commande"
                                           value="<?= (int) $commande["id_commande"] ?>">

                                    <button type="submit" class="bouton bouton-principal">
                                        Générer le bon
                                    </button>

                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        <?php endif; ?>

    </section>

<?php endif; ?>


<!-- Liste des bons -->
<section class="bons-commande">

    <h3>Bons disponibles</h3>

    <?php if (empty($bons)): ?>

        <p>Aucun bon de commande pour le moment.</p>

    <?php else: ?>

        <table class="table-commandes">

            <thead>
                <tr>
                    <th>N° commande</th>
                    <th>Groupe</th>
                    <th>Généré le</th>
                    <th>Fichier</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($bons as $bon): ?>
                    <tr>
                        <td>#<?= (int) $bon["id_commande"] ?></td>

                        <td><?= htmlspecialchars($bon["nom_groupe"], ENT_QUOTES, "UTF-8") ?></td>

                        <td><?= htmlspecialchars(
                            date("d/m/Y H:i", strtotime($bon["date_generation"])),
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?></td>

                        <td><?= htmlspecialchars($bon["nom_fichier"], ENT_QUOTES, "UTF-8") ?></td>

                        <td>
                            <a href="index.php?page=bon&action=telecharger&id=<?= (int) $bon["id_document"] ?>"
                               class="bouton bouton-secondaire"
                               target="_blank">
                                Ouvrir le PDF
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>

    <?php endif; ?>

</section>