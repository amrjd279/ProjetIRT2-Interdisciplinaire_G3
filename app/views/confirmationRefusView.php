<?php
$urlRetour = "index.php?page=commande&id_commande=" . (int) $commande["id_commande"]
    . "&version=" . (int) $versionConsultee["numero_version"];
?>
<section class="detail-commande confirmation-refus">
    <div class="navigation-commande">
        <a class="bouton bouton-secondaire" href="<?= htmlspecialchars($urlRetour, ENT_QUOTES, "UTF-8") ?>">
            Retour à la commande
        </a>
    </div>
    <h2>Refus de la commande #<?= (int) $commande["id_commande"] ?></h2>
    <p>Vérifiez les informations avant de confirmer le refus.</p>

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

    <section class="actions-commande">
        <h3>Confirmation du refus</h3>
        <div class="avertissement-refus">
            La commande sera définitivement refusée. Aucune modification du stock
            ne sera effectuée. Cette opération est irréversible.
        </div>
        <form action="index.php?page=commande" method="POST">
            <input type="hidden" name="action" value="confirmer_refus">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
            <input type="hidden" name="id_commande" value="<?= (int) $commande["id_commande"] ?>">
            <input type="hidden" name="id_version" value="<?= (int) $versionConsultee["id_version"] ?>">
            <div class="boutons-actions-commande">
                <a class="bouton bouton-secondaire" href="<?= htmlspecialchars($urlRetour, ENT_QUOTES, "UTF-8") ?>">Annuler</a>
                <button type="submit" class="bouton bouton-danger">Confirmer le refus</button>
            </div>
        </form>
    </section>
</section>
