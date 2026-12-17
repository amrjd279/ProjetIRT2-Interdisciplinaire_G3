<?php
$echapperRetrait = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, "UTF-8");
};
$numeroVersionRetrait = (int) $versionConsultee["numero_version"];
$urlRetourRetrait = "index.php?page=commande&id_commande=" . (int) $idCommande
    . "&version=" . $numeroVersionRetrait;
?>

<section class="detail-commande modification-commande confirmation-retrait">

    <div class="navigation-commande">
        <a href="<?= $echapperRetrait($urlRetourRetrait) ?>" class="bouton bouton-secondaire">
            Retour à la commande
        </a>
    </div>

    <div class="entete-detail-commande">
        <h2>Confirmer le retrait — Commande #<?= (int) $idCommande ?></h2>
        <span class="statut statut-acceptee">Acceptée</span>
    </div>

    <p>Vérifiez que tous les composants réservés ont bien été remis au groupe.</p>

    <?php if ($erreurRetrait !== null): ?>
        <div class="message-erreur" role="alert">
            <?= $echapperRetrait($erreurRetrait) ?>
        </div>
    <?php endif; ?>

    <section class="informations-commande">
        <h3>Informations générales</h3>

        <dl class="grille-informations-commande">
            <div class="information-commande">
                <dt>Groupe</dt>
                <dd><?= $echapperRetrait($commande["nom_groupe"]) ?></dd>
            </div>
            <div class="information-commande">
                <dt>Version acceptée</dt>
                <dd>Version <?= $numeroVersionRetrait ?></dd>
            </div>
            <div class="information-commande">
                <dt>Date d'acceptation</dt>
                <dd>
                    <?php if ($commande["date_acceptation"] !== null): ?>
                        <?= date("d/m/Y à H:i", strtotime($commande["date_acceptation"])) ?>
                    <?php else: ?>
                        Non renseignée
                    <?php endif; ?>
                </dd>
            </div>
        </dl>
    </section>

    <section class="lignes-commande">
        <h3>Composants à remettre</h3>

        <?php if (empty($lignesCommande)): ?>
            <div class="message-erreur">Aucune ligne de commande disponible.</div>
        <?php else: ?>
            <div class="conteneur-table-lignes-commande conteneur-table-modification">
                <table class="table-lignes-commande table-modification" role="table" aria-label="Composants réservés à remettre au groupe">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Référence</th>
                            <th scope="col" role="columnheader">Désignation</th>
                            <th scope="col" role="columnheader">Quantité réservée</th>
                            <th scope="col" role="columnheader">Emplacement</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <?php foreach ($lignesCommande as $ligne): ?>
                            <tr role="row">
                                <td role="cell" data-label="Référence">
                                    <strong><?= $echapperRetrait($ligne["reference_composant"]) ?></strong>
                                </td>
                                <td role="cell" data-label="Désignation">
                                    <?= $echapperRetrait($ligne["libelle_composant"]) ?>
                                </td>
                                <td role="cell" data-label="Quantité réservée" class="cellule-quantite-modification">
                                    <strong><?= (int) $ligne["quantite_reservee_ligne"] ?></strong>
                                </td>
                                <td role="cell" data-label="Emplacement">
                                    <?= $echapperRetrait($ligne["emplacement"] ?? "Non renseigné") ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="actions-commande actions-proposition">
        <h3>Validation du retrait</h3>

        <div class="message-information">
            Après confirmation, les quantités remises seront retirées du stock et la commande sera réceptionnée.
            Cette action est définitive.
        </div>

        <div class="boutons-actions-commande">
            <a href="<?= $echapperRetrait($urlRetourRetrait) ?>" class="bouton bouton-secondaire">Annuler</a>

            <form method="POST" action="index.php?page=commande">
                <input type="hidden" name="csrf_token" value="<?= $echapperRetrait($_SESSION["csrf_token"] ?? "") ?>">
                <input type="hidden" name="action" value="confirmer_retrait">
                <input type="hidden" name="id_commande" value="<?= (int) $idCommande ?>">
                <input type="hidden" name="id_version" value="<?= (int) $versionConsultee["id_version"] ?>">

                <button type="submit" class="bouton bouton-succes"<?= $erreurRetrait !== null || empty($lignesCommande) ? " disabled" : "" ?>>
                    Confirmer le retrait
                </button>
            </form>
        </div>
    </section>

</section>
