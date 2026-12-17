<?php
// Les liens de pagination conservent les critères normalisés par le modèle.
$urlPageMesCommandes = static function (int $numeroPage) use (
    $numeroCommande,
    $idStatut,
    $tri
): string {
    return "index.php?" . http_build_query(
        [
            "page" => "mes_commandes",
            "numero_commande" => $numeroCommande > 0 ? $numeroCommande : "",
            "statut" => $idStatut,
            "tri" => $tri,
            "pagination" => $numeroPage
        ],
        "",
        "&",
        PHP_QUERY_RFC3986
    );
};
?>

<section class="liste-commandes mes-commandes">
    <h2>Mes commandes</h2>

    <?php if ($erreurMesCommandes !== null): ?>

        <p class="message-erreur" role="alert">
            <?= htmlspecialchars($erreurMesCommandes, ENT_QUOTES, "UTF-8") ?>
        </p>

    <?php elseif ($idGroupe === null): ?>

        <p class="message-information">
            Vous devez appartenir à un groupe pour consulter vos commandes.
        </p>

    <?php else: ?>

        <!-- Recherche et filtrage des commandes du groupe. -->
        <form action="index.php" method="GET" class="formulaire-recherche">
            <input type="hidden" name="page" value="mes_commandes">

            <div class="champ-mes-commandes">
                <label for="numero_commande">Numéro de commande</label>
                <input
                    type="number"
                    id="numero_commande"
                    name="numero_commande"
                    min="1"
                    max="2147483647"
                    step="1"
                    placeholder="Numéro de commande"
                    value="<?= $numeroCommande > 0 ? (int) $numeroCommande : '' ?>"
                >
            </div>

            <div class="champ-mes-commandes">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="0" <?= $idStatut === 0 ? "selected" : "" ?>>
                        Tous les statuts
                    </option>
                    <?php foreach ($statuts as $statut): ?>
                        <?php
                        $identifiantStatut = (int) $statut["id_statut"];
                        $libelleStatut = $statutsAffichage[$statut["etat"]]["libelle"]
                            ?? $statut["etat"];
                        ?>
                        <option
                            value="<?= $identifiantStatut ?>"
                            <?= $idStatut === $identifiantStatut ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($libelleStatut, ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="champ-mes-commandes">
                <label for="tri">Trier par</label>
                <select id="tri" name="tri">
                    <option value="recent" <?= $tri === "recent" ? "selected" : "" ?>>
                        Plus récentes
                    </option>
                    <option value="ancien" <?= $tri === "ancien" ? "selected" : "" ?>>
                        Plus anciennes
                    </option>
                </select>
            </div>

            <div class="actions-recherche-mes-commandes">
                <button type="submit" class="bouton bouton-principal">
                    Rechercher
                </button>
                <a href="index.php?page=mes_commandes" class="bouton bouton-secondaire">
                    Réinitialiser
                </a>
            </div>
        </form>

        <?php if (empty($commandes)): ?>

            <p class="message-information">
                <?php if ($numeroCommande > 0 || $idStatut > 0): ?>
                    Aucune commande ne correspond à vos critères de recherche.
                <?php else: ?>
                    Aucune commande enregistrée pour votre groupe.
                <?php endif; ?>
            </p>

        <?php else: ?>

            <p class="nombre-commandes">
                <?= (int) $nombreCommandes ?>
                <?= $nombreCommandes === 1 ? "commande trouvée" : "commandes trouvées" ?>
            </p>

            <!-- Toutes les commandes du groupe, sans colonne de groupe. -->
            <div class="conteneur-table-commandes">
                <table class="table-commandes" role="table" aria-label="Mes commandes">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Numéro de commande</th>
                            <th scope="col" role="columnheader">Statut</th>
                            <th scope="col" role="columnheader">Date de création</th>
                            <th scope="col" role="columnheader">Action</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        <?php foreach ($commandes as $commande): ?>
                            <?php
                            $statutCommande = $statutsAffichage[$commande["etat"]] ?? [
                                "libelle" => "Statut inconnu",
                                "classe" => "statut-inconnu"
                            ];
                            $dateCreation = strtotime((string) $commande["date_creation"]);
                            ?>
                            <tr role="row">
                                <td role="cell" data-label="Commande">
                                    <?= (int) $commande["id_commande"] ?>
                                </td>
                                <td role="cell" data-label="Statut">
                                    <span class="statut <?= htmlspecialchars($statutCommande["classe"], ENT_QUOTES, "UTF-8") ?>">
                                        <?= htmlspecialchars($statutCommande["libelle"], ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                </td>
                                <td role="cell" data-label="Date de création">
                                    <?= $dateCreation !== false ? date("d/m/Y à H:i", $dateCreation) : "—" ?>
                                </td>
                                <td role="cell" data-label="Action">
                                    <a
                                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>"
                                        class="bouton bouton-secondaire"
                                        aria-label="Consulter la commande <?= (int) $commande["id_commande"] ?>"
                                    >Consulter</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination de la liste des commandes. -->
            <?php if ($nombrePages > 1): ?>
                <p class="information-pagination">
                    Commandes <?= (int) $premiereCommande ?> à <?= (int) $derniereCommande ?>
                    sur <?= (int) $nombreCommandes ?>
                </p>

                <?php
                // Première et dernière pages, plus les pages proches de la page actuelle.
                $pagesVisibles = array_unique(array_merge(
                    [1],
                    range(
                        max(1, $pageActuelle - 2),
                        min($nombrePages, $pageActuelle + 2)
                    ),
                    [$nombrePages]
                ));
                sort($pagesVisibles, SORT_NUMERIC);
                $pagePrecedenteAffichee = 0;
                ?>

                <nav class="pagination" aria-label="Pagination des commandes">
                    <?php if ($pageActuelle > 1): ?>
                        <a class="bouton bouton-secondaire"
                            href="<?= htmlspecialchars($urlPageMesCommandes($pageActuelle - 1), ENT_QUOTES, "UTF-8") ?>"
                            rel="prev">Précédent</a>
                    <?php else: ?>
                        <span class="bouton pagination-desactivee" aria-disabled="true">Précédent</span>
                    <?php endif; ?>

                    <?php foreach ($pagesVisibles as $numeroPage): ?>

                        <?php if ($pagePrecedenteAffichee > 0 && $numeroPage > $pagePrecedenteAffichee + 1): ?>
                            <span class="pagination-separateur" aria-hidden="true">…</span>
                        <?php endif; ?>

                        <?php if ($numeroPage === $pageActuelle): ?>
                            <span class="bouton pagination-active" aria-current="page">
                                <?= (int) $numeroPage ?>
                            </span>
                        <?php else: ?>
                            <a class="bouton bouton-secondaire"
                                href="<?= htmlspecialchars($urlPageMesCommandes($numeroPage), ENT_QUOTES, "UTF-8") ?>"
                                aria-label="Page <?= (int) $numeroPage ?>">
                                <?= (int) $numeroPage ?>
                            </a>
                        <?php endif; ?>

                        <?php $pagePrecedenteAffichee = $numeroPage; ?>

                    <?php endforeach; ?>

                    <?php if ($pageActuelle < $nombrePages): ?>
                        <a class="bouton bouton-secondaire"
                            href="<?= htmlspecialchars($urlPageMesCommandes($pageActuelle + 1), ENT_QUOTES, "UTF-8") ?>"
                            rel="next">Suivant</a>
                    <?php else: ?>
                        <span class="bouton pagination-desactivee" aria-disabled="true">Suivant</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>
</section>
