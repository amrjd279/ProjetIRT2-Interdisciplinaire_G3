<?php
// Les deux modes (édition et confirmation) utilisent le même récapitulatif.
$echapperModification = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, "UTF-8");
};

$champsModification = static function (string $action) use ($idCommande, $echapperModification): void {
    ?>
    <input type="hidden" name="csrf_token" value="<?= $echapperModification($_SESSION["csrf_token"] ?? "") ?>">
    <input type="hidden" name="id_commande" value="<?= (int) $idCommande ?>">
    <input type="hidden" name="action" value="<?= $echapperModification($action) ?>">
    <?php
};

$numeroProposition = $modification !== null
    ? (int) $modification["numero_derniere_version"] + 1
    : null;
?>

<section class="detail-commande modification-commande<?= $modeConfirmationModification ? " confirmation-modification" : "" ?>">

    <div class="navigation-commande">
        <a class="bouton bouton-secondaire" href="<?= $echapperModification($urlCommande) ?>">
            Retour à la commande
        </a>
    </div>

    <?php if (!empty($messageCommande)): ?>
        <div class="message-succes" role="status"><?= $echapperModification($messageCommande) ?></div>
    <?php endif; ?>

    <?php if (!empty($erreurCommande)): ?>
        <div class="message-erreur" role="alert"><?= $echapperModification($erreurCommande) ?></div>
    <?php endif; ?>

    <div class="entete-detail-commande">
        <h2><?= $modeConfirmationModification ? "Confirmer la proposition" : "Modifier la commande" ?> #<?= (int) $idCommande ?></h2>
        <span class="statut statut-attente-magasinier">En attente du magasinier</span>
    </div>

    <?php if ($modeConfirmationModification && !$modificationIndisponible): ?>
        <p>Vérifiez les références proposées et les quantités avant la transmission au client.</p>
    <?php elseif (!$modificationIndisponible): ?>
        <p>Remplacez les références souhaitées sans modifier les quantités demandées.</p>
    <?php endif; ?>

    <?php if ($modificationIndisponible): ?>

        <section class="actions-commande">
            <h3>Modification indisponible</h3>

            <?php if ($modification !== null): ?>
                <p>Vous pouvez annuler le brouillon pour repartir de la demande initiale.</p>

                <div class="boutons-actions-commande">
                    <form method="POST" action="index.php?page=commande">
                        <?php $champsModification("annuler_modification"); ?>
                        <button type="submit" class="bouton bouton-danger">Annuler le brouillon</button>
                    </form>
                </div>
            <?php else: ?>
                <p>Retournez à la commande pour renouveler la demande de modification.</p>
            <?php endif; ?>
        </section>

    <?php elseif ($modification === null): ?>

        <section class="actions-commande">
            <h3>Nouvelle proposition</h3>
            <p>La modification se fera à partir de la version initiale de la commande.</p>
            <div class="boutons-actions-commande">
                <form method="POST" action="index.php?page=commande">
                    <?php $champsModification("commencer_modification"); ?>
                    <input type="hidden" name="id_version" value="<?= (int) $versionActive["id_version"] ?>">
                    <button type="submit" class="bouton bouton-principal">Commencer la modification</button>
                </form>
            </div>
        </section>

    <?php else: ?>

        <section class="informations-commande">
            <h3>Informations générales</h3>
            <dl class="grille-informations-commande">
                <div class="information-commande">
                    <dt>Groupe</dt>
                    <dd><?= $echapperModification($commande["nom_groupe"]) ?></dd>
                </div>
                <div class="information-commande">
                    <dt>Demande initiale</dt>
                    <dd>Version 1</dd>
                </div>
                <div class="information-commande">
                    <dt>Proposition en préparation</dt>
                    <dd>Version <?= $numeroProposition ?></dd>
                </div>
            </dl>
        </section>

        <?php if (!$modeConfirmationModification && $ligneSelectionnee !== null): ?>

            <section id="recherche-remplacement" class="lignes-commande recherche-remplacement">

                <h3>Choisir un composant de remplacement</h3>

                <div class="modification-ligne-selectionnee">
                    <div>
                        <span class="modification-libelle">Référence initiale</span>
                        <strong><?= $echapperModification($ligneSelectionnee["reference_composant"]) ?></strong>
                        <span class="modification-designation"><?= $echapperModification($ligneSelectionnee["libelle_composant"]) ?></span>
                    </div>
                    <div>
                        <span class="modification-libelle">Quantité demandée</span>
                        <strong><?= (int) $ligneSelectionnee["quantite"] ?></strong>
                    </div>
                </div>

                <form class="formulaire-recherche-remplacement" method="GET" action="index.php#recherche-remplacement">
                    <input type="hidden" name="page" value="commande">
                    <input type="hidden" name="action" value="modifier">
                    <input type="hidden" name="id_commande" value="<?= (int) $idCommande ?>">
                    <input type="hidden" name="id_ligne" value="<?= (int) $idLigneSelectionnee ?>">

                    <div class="champ-recherche-remplacement">
                        <label for="recherche-remplacement-texte">Recherche</label>
                        <input type="search" id="recherche-remplacement-texte" name="recherche" maxlength="255"
                            placeholder="Référence ou désignation" value="<?= $echapperModification($recherche) ?>">
                    </div>
                    <div class="champ-recherche-remplacement">
                        <label for="famille-remplacement">Famille</label>
                        <select id="famille-remplacement" name="famille">
                            <option value="">Toutes les familles</option>
                            <?php foreach ($familles as $familleDisponible): ?>
                                <option value="<?= $echapperModification($familleDisponible) ?>"<?= $famille === $familleDisponible ? " selected" : "" ?>>
                                    <?= $echapperModification($familleDisponible) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="bouton bouton-principal">Rechercher</button>
                    <a class="bouton bouton-secondaire" href="<?= $echapperModification($urlModification . "&id_ligne=" . (int) $idLigneSelectionnee . "#recherche-remplacement") ?>">Réinitialiser</a>
                </form>

                <?php if (empty($composantsRemplacement)): ?>
                    <div class="message-information" role="status">
                        Aucun composant disponible ne correspond à cette demande.
                    </div>
                <?php else: ?>
                    <div class="conteneur-table-lignes-commande conteneur-table-modification">
                        <table class="table-lignes-commande table-modification table-composants-remplacement" role="table" aria-label="Composants de remplacement disponibles">
                            <thead role="rowgroup">
                                <tr role="row">
                                    <th scope="col" role="columnheader">Référence</th>
                                    <th scope="col" role="columnheader">Désignation</th>
                                    <th scope="col" role="columnheader">Famille</th>
                                    <th scope="col" role="columnheader">Disponible pour cette ligne</th>
                                    <th scope="col" role="columnheader">Action</th>
                                </tr>
                            </thead>
                            <tbody role="rowgroup">
                                <?php foreach ($composantsRemplacement as $composant): ?>
                                    <tr role="row">
                                        <td role="cell" data-label="Référence"><strong><?= $echapperModification($composant["reference"]) ?></strong></td>
                                        <td role="cell" data-label="Désignation"><?= $echapperModification($composant["libelle"]) ?></td>
                                        <td role="cell" data-label="Famille"><?= $echapperModification($composant["famille"]) ?></td>
                                        <td role="cell" data-label="Disponible" class="cellule-quantite-modification">
                                            <span class="stock-disponible"><?= (int) $composant["quantite_disponible_proposition"] ?></span>
                                        </td>
                                        <td role="cell" data-label="Action" class="cellule-actions-modification">
                                            <form method="POST" action="index.php?page=commande">
                                                <?php $champsModification("enregistrer_remplacement"); ?>
                                                <input type="hidden" name="id_ligne" value="<?= (int) $idLigneSelectionnee ?>">
                                                <input type="hidden" name="id_composant" value="<?= $echapperModification($composant["id_composant"]) ?>">
                                                <button type="submit" class="bouton bouton-principal" aria-label="Choisir la référence <?= $echapperModification($composant["reference"]) ?>">Choisir</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <div class="boutons-actions-commande">
                    <a class="bouton bouton-secondaire" href="<?= $echapperModification($urlModification . "#lignes-proposition") ?>">
                        Annuler la sélection
                    </a>
                </div>
            </section>

        <?php endif; ?>

        <section id="lignes-proposition" class="lignes-commande">
            <h3><?= $modeConfirmationModification ? "Récapitulatif de la proposition" : "Lignes de la proposition" ?></h3>

            <?php if (!$peutTransmettre): ?>
                <div class="message-erreur" role="alert">
                    <strong>La proposition ne peut pas encore être transmise.</strong>
                    <?php if (!empty($verificationProposition["erreurs"])): ?>
                        <ul>
                            <?php foreach ($verificationProposition["erreurs"] as $erreur): ?>
                                <li><?= $echapperModification($erreur) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php elseif (!$modeConfirmationModification): ?>
                <div class="message-succes" role="status">La proposition est prête à être validée.</div>
            <?php endif; ?>

            <div class="conteneur-table-lignes-commande conteneur-table-modification">
                <table class="table-lignes-commande table-modification table-proposition-modification" role="table" aria-label="Comparaison des lignes initiales et proposées">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Demande initiale</th>
                            <th scope="col" role="columnheader">Composant proposé</th>
                            <th scope="col" role="columnheader">Quantité</th>
                            <?php if (!$modeConfirmationModification): ?>
                                <th scope="col" role="columnheader">Stock disponible</th>
                                <th scope="col" role="columnheader">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <?php foreach ($lignesProposition as $ligne): ?>
                            <?php
                            $idLigne = (int) $ligne["id_ligne"];
                            $estRemplacee = (bool) $ligne["est_remplacee"];
                            $remplacementRequis = $ligne["type_demande"] === "REMPLACEMENT";
                            $erreursLigne = $verificationProposition["erreurs_lignes"][$idLigne] ?? [];
                            $classeLigne = !empty($erreursLigne)
                                ? "ligne-commande-erreur"
                                : ($estRemplacee ? "ligne-proposition-remplacee" : "");
                            $stockSuffisant = $verificationProposition["composants"][$ligne["id_composant"]]["stock_suffisant"]
                                ?? ((int) $ligne["quantite"] <= (int) $ligne["quantite_disponible"]);
                            ?>
                            <tr role="row" class="<?= $classeLigne ?>">
                                <td role="cell" data-label="Demande initiale">
                                    <div class="modification-composant">
                                        <strong><?= $echapperModification($ligne["reference_initiale"]) ?></strong>
                                        <span class="modification-designation"><?= $echapperModification($ligne["libelle_initial"]) ?></span>
                                        <?php if ($ligne["type_demande_initial"] === "REMPLACEMENT"): ?>
                                            <span class="type-demande type-remplacement">Remplacement demandé</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td role="cell" data-label="Composant proposé">
                                    <div class="modification-composant">
                                        <?php if ($remplacementRequis): ?>
                                            <span class="type-demande type-remplacement">À remplacer</span>
                                        <?php else: ?>
                                            <strong><?= $echapperModification($ligne["reference_composant"]) ?></strong>
                                            <span class="modification-designation"><?= $echapperModification($ligne["libelle_composant"]) ?></span>
                                            <?php if ($estRemplacee): ?>
                                                <span class="type-demande type-proposition-remplacee">Référence remplacée</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if (!empty($erreursLigne)): ?>
                                            <ul class="erreurs-ligne-commande">
                                                <?php foreach ($erreursLigne as $erreur): ?>
                                                    <li><?= $echapperModification($erreur) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td role="cell" data-label="Quantité" class="cellule-quantite-modification"><strong><?= (int) $ligne["quantite"] ?></strong></td>
                                <?php if (!$modeConfirmationModification): ?>
                                    <td role="cell" data-label="Stock disponible" class="cellule-quantite-modification">
                                        <?php if ($remplacementRequis): ?>
                                            <span title="Aucun remplacement sélectionné">—</span>
                                        <?php else: ?>
                                            <span class="<?= $stockSuffisant ? "stock-disponible" : "stock-rupture" ?>"><?= (int) $ligne["quantite_disponible"] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td role="cell" data-label="Actions" class="cellule-actions-modification">
                                        <div class="boutons-ligne-modification">
                                            <a class="bouton bouton-secondaire"
                                                href="<?= $echapperModification($urlModification . "&id_ligne=" . $idLigne . "#recherche-remplacement") ?>"
                                                aria-label="<?= $estRemplacee ? "Changer le remplacement de " : "Remplacer " ?><?= $echapperModification($ligne["reference_initiale"]) ?>">
                                                <?= $estRemplacee ? "Changer" : "Remplacer" ?>
                                            </a>
                                            <?php if ($estRemplacee): ?>
                                                <form method="POST" action="index.php?page=commande">
                                                    <?php $champsModification("annuler_remplacement"); ?>
                                                    <input type="hidden" name="id_ligne" value="<?= $idLigne ?>">
                                                    <button type="submit" class="bouton bouton-secondaire bouton-annuler-remplacement"
                                                        aria-label="Annuler le remplacement de <?= $echapperModification($ligne["reference_initiale"]) ?>">
                                                        Annuler
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="actions-commande actions-proposition">

            <?php if ($modeConfirmationModification): ?>

                <h3>Transmission au client</h3>
                <div class="message-information">
                    La proposition sera enregistrée en version <?= $numeroProposition ?> et la commande passera en attente de la réponse du client.
                </div>

                <div class="boutons-actions-commande">
                    <form method="POST" action="index.php?page=commande">
                        <?php $champsModification("annuler_confirmation_modification"); ?>
                        <button type="submit" class="bouton bouton-secondaire">Revenir aux modifications</button>
                    </form>
                    <form method="POST" action="index.php?page=commande">
                        <?php $champsModification("confirmer_modification"); ?>
                        <button type="submit" class="bouton bouton-principal"<?= !$peutTransmettre ? " disabled" : "" ?>>
                            Transmettre au client
                        </button>
                    </form>
                </div>

            <?php else: ?>

                <h3>Validation de la proposition</h3>
                <?php if (!$peutTransmettre): ?>
                    <p>Corrigez les lignes invalides et remplacez au moins une référence pour poursuivre.</p>
                <?php endif; ?>

                <div class="boutons-actions-commande">
                    <form method="POST" action="index.php?page=commande">
                        <?php $champsModification("annuler_modification"); ?>
                        <button type="submit" class="bouton bouton-danger">Annuler les modifications</button>
                    </form>
                    <form method="POST" action="index.php?page=commande">
                        <?php $champsModification("demander_confirmation_modification"); ?>
                        <button type="submit" class="bouton bouton-principal"<?= !$peutTransmettre ? " disabled" : "" ?>>
                            Valider la proposition
                        </button>
                    </form>
                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</section>
