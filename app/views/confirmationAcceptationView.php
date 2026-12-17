<section class="detail-commande confirmation-acceptation">
    <div class="navigation-commande">
        <a class="bouton bouton-secondaire"
            href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>">
            Retour à la commande
        </a>
    </div>

    <div class="entete-detail-commande">
        <h2>Acceptation de la commande #<?= (int) $commande["id_commande"] ?></h2>
    </div>
    <p>Vérifiez les informations avant de confirmer l'acceptation.</p>

    <section class="informations-commande">
        <h3>Informations générales</h3>
        <dl class="grille-informations-commande">
            <div class="information-commande">
                <dt>Groupe</dt>
                <dd><?= htmlspecialchars($commande["nom_groupe"], ENT_QUOTES, "UTF-8") ?></dd>
            </div>
            <div class="information-commande">
                <dt>Version</dt>
                <dd>Version <?= (int) $versionConsultee["numero_version"] ?></dd>
            </div>
            <div class="information-commande">
                <dt>Statut actuel</dt>
                <dd><span class="statut statut-attente-magasinier">En attente du magasinier</span></dd>
            </div>
            <div class="information-commande">
                <dt>Nombre de lignes</dt>
                <dd><?= count($lignesCommande) ?></dd>
            </div>
        </dl>
    </section>

    <section class="lignes-commande">
        <h3>Composants à réserver</h3>
        <div class="message-succes" role="status">Tous les composants sont disponibles.</div>
        <div class="conteneur-table-lignes-commande">
            <table class="table-lignes-commande">
                <thead>
                    <tr>
                        <th scope="col">Référence</th>
                        <th scope="col">Quantité à réserver</th>
                        <th scope="col">Stock disponible</th>
                        <th scope="col">Disponible après</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($disponibiliteCommande["composants"] as $composant): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($composant["reference_composant"], ENT_QUOTES, "UTF-8") ?></strong></td>
                            <td><?= (int) $composant["quantite_demandee"] ?></td>
                            <td><?= (int) $composant["quantite_disponible"] ?></td>
                            <td><?= (int) $composant["quantite_disponible"] - (int) $composant["quantite_demandee"] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="actions-commande">
        <h3>Confirmation de l'acceptation</h3>
        <div class="avertissement-acceptation">
            Les composants seront réservés et la commande passera au statut Acceptée.
            Cette opération est irréversible. Le stock physique restera inchangé.
        </div>
        <p>La disponibilité sera vérifiée à nouveau lors de la confirmation.</p>
        <form action="index.php?page=commande" method="POST" class="boutons-actions-commande">
            <input type="hidden" name="action" value="confirmer_acceptation">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
            <input type="hidden" name="id_commande" value="<?= (int) $commande["id_commande"] ?>">
            <input type="hidden" name="id_version" value="<?= (int) $versionConsultee["id_version"] ?>">
            <a class="bouton bouton-secondaire"
                href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>">Annuler</a>
            <button type="submit" class="bouton bouton-succes">Confirmer l'acceptation</button>
        </form>
    </section>
</section>
