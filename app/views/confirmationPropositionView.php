<?php
// Confirmation en lecture seule. La décision est transmise par POST.
$echapperProposition = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, "UTF-8");
};
$numeroProposition = (int) $versionConsultee["numero_version"];
$urlRetourProposition = "index.php?page=commande&id_commande=" . (int) $idCommande
    . "&version=" . $numeroProposition;
$actionDecision = $confirmerAcceptationProposition
    ? "confirmer_acceptation_proposition"
    : "confirmer_refus_proposition";
?>

<section class="detail-commande modification-commande confirmation-proposition">

    <div class="navigation-commande">
        <a href="<?= $echapperProposition($urlRetourProposition) ?>" class="bouton bouton-secondaire">
            Retour à la proposition
        </a>
    </div>

    <div class="entete-detail-commande">
        <h2><?= $confirmerAcceptationProposition ? "Accepter la proposition" : "Refuser la proposition" ?></h2>
        <span class="statut statut-attente-client">En attente du client</span>
    </div>

    <p>Commande #<?= (int) $idCommande ?> — Version <?= $numeroProposition ?></p>

    <section class="informations-commande">
        <h3>Informations générales</h3>

        <dl class="grille-informations-commande">
            <div class="information-commande">
                <dt>Groupe</dt>
                <dd><?= $echapperProposition($commande["nom_groupe"]) ?></dd>
            </div>
            <div class="information-commande">
                <dt>Demande initiale</dt>
                <dd>Version 1</dd>
            </div>
            <div class="information-commande">
                <dt>Proposition du magasinier</dt>
                <dd>Version <?= $numeroProposition ?></dd>
            </div>
        </dl>
    </section>

    <section class="lignes-commande">
        <h3>Récapitulatif de la proposition</h3>

        <?php if (empty($lignesCommande)): ?>
            <div class="message-information">Cette proposition ne contient aucune ligne disponible à l'affichage.</div>
        <?php else: ?>
            <div class="conteneur-table-lignes-commande conteneur-table-modification">
                <table class="table-lignes-commande table-modification table-proposition-modification" role="table" aria-label="Comparaison des composants initiaux et proposés">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Demande initiale</th>
                            <th scope="col" role="columnheader">Composant proposé</th>
                            <th scope="col" role="columnheader">Quantité</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <?php foreach ($lignesCommande as $ligne): ?>
                            <?php
                            $estRemplacee = $ligne["id_ligne_remplacee"] !== null;
                            $ligneInitiale = $estRemplacee
                                ? ($lignesInitialesParId[(int) $ligne["id_ligne_remplacee"]] ?? null)
                                : $ligne;
                            ?>
                            <tr role="row" class="<?= $estRemplacee ? "ligne-proposition-remplacee" : "" ?>">
                                <td role="cell" data-label="Demande initiale">
                                    <?php if ($ligneInitiale !== null): ?>
                                        <div class="modification-composant">
                                            <strong><?= $echapperProposition($ligneInitiale["reference_composant"]) ?></strong>
                                            <span class="modification-designation"><?= $echapperProposition($ligneInitiale["libelle_composant"]) ?></span>
                                            <?php if ($ligneInitiale["type_demande"] === "REMPLACEMENT"): ?>
                                                <span class="type-demande type-remplacement">Remplacement demandé</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span>Référence initiale indisponible</span>
                                    <?php endif; ?>
                                </td>
                                <td role="cell" data-label="Composant proposé">
                                    <div class="modification-composant">
                                        <strong><?= $echapperProposition($ligne["reference_composant"]) ?></strong>
                                        <span class="modification-designation"><?= $echapperProposition($ligne["libelle_composant"]) ?></span>
                                        <?php if ($estRemplacee): ?>
                                            <span class="type-demande type-proposition-remplacee">Référence remplacée</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td role="cell" data-label="Quantité" class="cellule-quantite-modification">
                                    <strong><?= (int) $ligne["quantite"] ?></strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="actions-commande actions-proposition">

        <?php if ($confirmerAcceptationProposition): ?>
            <h3>Confirmation de l'acceptation</h3>
            <div class="message-information">
                En acceptant cette proposition, vous validez l'ensemble des composants proposés.
                Votre commande passera en attente de retrait et ne pourra plus être modifiée.
            </div>
        <?php else: ?>
            <h3>Confirmation du refus</h3>
            <div class="message-erreur">
                En refusant cette proposition, vous renvoyez la commande au magasinier.
                Votre demande initiale sera réactivée.
            </div>
        <?php endif; ?>

        <div class="boutons-actions-commande">
            <a href="<?= $echapperProposition($urlRetourProposition) ?>" class="bouton bouton-secondaire">Annuler</a>

            <form method="POST" action="index.php?page=commande">
                <input type="hidden" name="csrf_token" value="<?= $echapperProposition($_SESSION["csrf_token"] ?? "") ?>">
                <input type="hidden" name="action" value="<?= $echapperProposition($actionDecision) ?>">
                <input type="hidden" name="id_commande" value="<?= (int) $idCommande ?>">
                <input type="hidden" name="id_version" value="<?= (int) $versionConsultee["id_version"] ?>">

                <button type="submit" class="bouton <?= $confirmerAcceptationProposition ? "bouton-succes" : "bouton-danger" ?>">
                    <?= $confirmerAcceptationProposition ? "Confirmer l'acceptation" : "Confirmer le refus" ?>
                </button>
            </form>
        </div>

    </section>

</section>
