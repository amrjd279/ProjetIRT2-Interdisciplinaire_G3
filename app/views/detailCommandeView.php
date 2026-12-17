<?php
$etatCommande = $commande["etat"];

$libelleStatut =
    $statutsAffichage[$etatCommande]["libelle"]
    ?? $etatCommande;

$classeStatut =
    $statutsAffichage[$etatCommande]["classe"]
    ?? "statut-inconnu";

$nomCreateur =
    $commande["prenom_createur"]
    . " "
    . $commande["nom_createur"];
?>

<section class="detail-commande">

    <!-- Navigation -->
    <div class="navigation-commande">
        <a
            href="index.php?page=<?= $role === "CLIENT" ? "mes_commandes" : "commande" ?>"
            class="bouton bouton-secondaire"
        >
            Retour aux commandes
        </a>
    </div>

    <!-- Message de confirmation -->
    <?php if (!empty($messageCommande)): ?>
        <div class="message-succes" role="status">
            <?= htmlspecialchars(
                $messageCommande,
                ENT_QUOTES,
                "UTF-8"
            ) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($erreurCommande)): ?>
        <div class="message-erreur" role="alert">
            <?= htmlspecialchars($erreurCommande, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <!-- En-tête de la commande -->
    <div class="entete-detail-commande">

        <h2>
            Commande #<?= (int) $commande["id_commande"] ?>
        </h2>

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

    </div>

    <p>
        Consultez les informations et le contenu de cette commande.
    </p>

    <!-- Informations générales -->
    <section class="informations-commande">

        <h3>Informations générales</h3>

        <dl class="grille-informations-commande">

            <div class="information-commande">
                <dt>Groupe</dt>

                <dd>
                    <?= htmlspecialchars(
                        $commande["nom_groupe"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Créée par</dt>

                <dd>
                    <?= htmlspecialchars(
                        $nomCreateur,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Date de création</dt>

                <dd>
                    <?= date(
                        "d/m/Y à H:i",
                        strtotime($commande["date_creation"])
                    ) ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Dernière modification</dt>

                <dd>
                    <?php if ($commande["date_modification"] !== null): ?>
                        <?= date(
                            "d/m/Y à H:i",
                            strtotime($commande["date_modification"])
                        ) ?>
                    <?php else: ?>
                        Non modifiée
                    <?php endif; ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Date d'acceptation</dt>

                <dd>
                    <?php if ($commande["date_acceptation"] !== null): ?>
                        <?= date(
                            "d/m/Y à H:i",
                            strtotime($commande["date_acceptation"])
                        ) ?>
                    <?php else: ?>
                        Non acceptée
                    <?php endif; ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Date de réception</dt>

                <dd>
                    <?php if ($commande["date_reception"] !== null): ?>
                        <?= date(
                            "d/m/Y à H:i",
                            strtotime($commande["date_reception"])
                        ) ?>
                    <?php else: ?>
                        Non réceptionnée
                    <?php endif; ?>
                </dd>
            </div>

        </dl>

    </section>
    <!-- Versions de la commande -->
    <section class="versions-commande">

        <h3>Versions de la commande</h3>

        <form
            action="index.php"
            method="GET"
            class="formulaire-version-commande"
        >
            <input
                type="hidden"
                name="page"
                value="commande"
            >

            <input
                type="hidden"
                name="id_commande"
                value="<?= (int) $commande["id_commande"] ?>"
            >

            <label for="version">
                Version à consulter
            </label>

            <select id="version" name="version">

                <?php foreach ($versions as $version): ?>

                    <?php
                    $numeroVersion = (int) $version["numero_version"];

                    $estActive =
                        (int) $version["id_version"]
                        === (int) $versionActive["id_version"];

                    $estConsultee =
                        (int) $version["id_version"]
                        === (int) $versionConsultee["id_version"];

                    $libelleVersion = "Version " . $numeroVersion;

                    if ($numeroVersion === 1) {
                        $libelleVersion .= " — Initiale";
                    }

                    if ($estActive) {
                        $libelleVersion .= " — Active";
                    }
                    ?>

                    <option
                        value="<?= $numeroVersion ?>"
                        <?= $estConsultee ? "selected" : "" ?>
                    >
                        <?= htmlspecialchars(
                            $libelleVersion,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button
                type="submit"
                class="bouton bouton-principal"
            >
                Consulter
            </button>

        </form>

        <!-- Informations de la version consultée -->
        <dl class="grille-informations-commande">

            <div class="information-commande">
                <dt>Version consultée</dt>

                <dd>
                    Version <?= (int) $versionConsultee["numero_version"] ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Version active</dt>

                <dd>
                    Version <?= (int) $versionActive["numero_version"] ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Auteur de la version</dt>

                <dd>
                    <?= htmlspecialchars(
                        $versionConsultee["prenom_auteur"]
                        . " "
                        . $versionConsultee["nom_auteur"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </dd>
            </div>

            <div class="information-commande">
                <dt>Date de création de la version</dt>

                <dd>
                    <?= date(
                        "d/m/Y à H:i",
                        strtotime($versionConsultee["date_creation"])
                    ) ?>
                </dd>
            </div>

        </dl>

        <!-- Consultation d'une version inactive -->
        <?php if (!$estVersionActive): ?>

            <div class="message-information" role="status">
                Vous consultez une version inactive de la commande.
                Cette version est accessible en lecture seule.
            </div>

            <a
                href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>"
                class="bouton bouton-secondaire"
            >
                Revenir à la version active
            </a>

        <?php endif; ?>

    </section>

    <?php
    // Identification des états de consultation.
    $afficherQuantiteReservee =
        $estVersionActive
        && $etatCommande === "ACCEPTEE";

    $afficherQuantiteReceptionnee =
        $estVersionActive
        && $etatCommande === "RECEPTIONNEE";

    // Détermination des colonnes à afficher.
    $afficherTypeDemande =
        !$afficherQuantiteReservee
        && !$afficherQuantiteReceptionnee;

    $afficherStockDisponible =
        $role === "MAGASINIER"
        && $estVersionActive
        && $etatCommande === "EN_ATTENTE_MAGASINIER";

    $afficherEmplacement =
        $role === "MAGASINIER"
        && (
            $afficherStockDisponible
            || $afficherQuantiteReservee
        );

    // Détermination de l'intitulé de la quantité.
    $libelleQuantite = "Quantité demandée";

    if ($afficherQuantiteReservee) {
        $libelleQuantite = "Quantité réservée";
    } elseif ($afficherQuantiteReceptionnee) {
        $libelleQuantite = "Quantité réceptionnée";
    }

    // Libellés des types de demandes.
    $typesDemandeAffichage = [
        "STANDARD" => [
            "libelle" => "Standard",
            "classe" => "type-standard"
        ],
        "REMPLACEMENT" => [
            "libelle" => "Remplacement",
            "classe" => "type-remplacement"
        ]
    ];
    ?>
    <!-- Lignes de la commande -->
    <section class="lignes-commande">

        <h3>Lignes de commande</h3>

        <p class="nombre-lignes-commande">
            <?= count($lignesCommande) ?> ligne(s) de commande
        </p>

        <!-- Vérification de la disponibilité -->
        <?php if ($disponibiliteCommande !== null): ?>

            <?php if ($disponibiliteCommande["peut_accepter"]): ?>

                <div class="message-succes" role="status">
                    Tous les composants sont disponibles.
                </div>

            <?php else: ?>

                <div class="message-erreur" role="alert">

                    <strong>
                        La commande ne peut pas être acceptée.
                    </strong>

                    <?php if (!empty($disponibiliteCommande["erreurs"])): ?>

                        <ul>
                            <?php foreach ($disponibiliteCommande["erreurs"] as $erreur): ?>

                                <li>
                                    <?= htmlspecialchars(
                                        $erreur,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </li>

                            <?php endforeach; ?>
                        </ul>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        <?php endif; ?>

        <!-- Informations relatives au statut -->
        <?php if ($afficherQuantiteReservee): ?>

            <div class="message-information">
                Les composants sont réservés pour cette commande.
            </div>

        <?php elseif ($afficherQuantiteReceptionnee): ?>

            <div class="message-information">
                Les composants de cette commande ont été réceptionnés.
            </div>

        <?php endif; ?>
        <?php if (empty($lignesCommande)): ?>
            <div class="message-information">
                Cette version ne contient aucune ligne de commande.
            </div>
        <?php else: ?>
            <div class="conteneur-table-lignes-commande">
                <table class="table-lignes-commande">
                    <thead>
                        <tr>
                            <th scope="col">Référence</th>
                            <th scope="col">Désignation</th>
                            <?php if ($afficherTypeDemande): ?>
                                <th scope="col">Type de demande</th>
                            <?php endif; ?>
                            <th scope="col"><?= $libelleQuantite ?></th>
                            <?php if ($afficherStockDisponible): ?>
                                <th scope="col">Stock disponible</th>
                            <?php endif; ?>
                            <?php if ($afficherEmplacement): ?>
                                <th scope="col">Emplacement</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lignesCommande as $ligne): ?>
                            <?php
                            $idLigne = (int) $ligne["id_ligne"];
                            $idComposant = $ligne["id_composant"];
                            $typeDemande = $ligne["type_demande"];
                            $quantiteDemandee = (int) $ligne["quantite"];
                            $quantiteDisponible = (int) $ligne["quantite_disponible"];
                            $quantiteAffichee = $quantiteDemandee;

                            if ($afficherQuantiteReservee) {
                                $quantiteAffichee = (int) $ligne["quantite_reservee_ligne"];
                            } elseif ($afficherQuantiteReceptionnee) {
                                $quantiteAffichee = (int) $ligne["quantite_liberee_ligne"];
                            }

                            $libelleType = $typesDemandeAffichage[$typeDemande]["libelle"] ?? $typeDemande;
                            $classeType = $typesDemandeAffichage[$typeDemande]["classe"] ?? "type-inconnu";
                            $erreursLigne = $disponibiliteCommande["erreurs_lignes"][$idLigne] ?? [];
                            $classeLigne = empty($erreursLigne) ? "" : "ligne-commande-erreur";
                            $stockSuffisant = $disponibiliteCommande["composants"][$idComposant]["stock_suffisant"]
                                ?? ($quantiteDemandee <= $quantiteDisponible);
                            $classeStock = $stockSuffisant ? "stock-disponible" : "stock-rupture";
                            ?>
                            <tr class="<?= $classeLigne ?>">
                                <td>
                                    <strong><?= htmlspecialchars($ligne["reference_composant"], ENT_QUOTES, "UTF-8") ?></strong>
                                    <?php if ($ligne["id_ligne_remplacee"] !== null): ?>
                                        <?php $ligneInitiale = $lignesInitialesParId[(int) $ligne["id_ligne_remplacee"]] ?? null; ?>
                                        <?php if ($ligneInitiale !== null): ?>
                                            <div>
                                                <span class="type-demande type-remplacement">
                                                    Remplace <?= htmlspecialchars($ligneInitiale["reference_composant"], ENT_QUOTES, "UTF-8") ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (!empty($erreursLigne)): ?>
                                        <ul class="erreurs-ligne-commande">
                                            <?php foreach ($erreursLigne as $erreur): ?>
                                                <li>
                                                    <?php if ($role === "CLIENT" && $typeDemande === "STANDARD" && !$stockSuffisant): ?>
                                                        Stock insuffisant pour ce composant.
                                                    <?php else: ?>
                                                        <?= htmlspecialchars($erreur, ENT_QUOTES, "UTF-8") ?>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ligne["libelle_composant"], ENT_QUOTES, "UTF-8") ?></td>
                                <?php if ($afficherTypeDemande): ?>
                                    <td>
                                        <span class="type-demande <?= htmlspecialchars($classeType, ENT_QUOTES, "UTF-8") ?>">
                                            <?= htmlspecialchars($libelleType, ENT_QUOTES, "UTF-8") ?>
                                        </span>
                                    </td>
                                <?php endif; ?>
                                <td><?= $quantiteAffichee ?></td>
                                <?php if ($afficherStockDisponible): ?>
                                    <td><span class="<?= $classeStock ?>"><?= $quantiteDisponible ?></span></td>
                                <?php endif; ?>
                                <?php if ($afficherEmplacement): ?>
                                    <td><?= htmlspecialchars($ligne["emplacement"] ?? "Non renseigné", ENT_QUOTES, "UTF-8") ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php
    $afficherActionsMagasinier = $estVersionActive
        && $role === "MAGASINIER"
        && $etatCommande === "EN_ATTENTE_MAGASINIER";
    $afficherActionsClient = $estVersionActive
        && $role === "CLIENT"
        && $etatCommande === "EN_ATTENTE_CLIENT";
    $afficherActionRetrait = $estVersionActive
        && $actionsDisponibles["confirmer_retrait"];

    // Disponibilité des traitements métier implémentés.
    $traitementsDisponibles = [
        "accepter" => true,
        "modifier" => true,
        "refuser" => true,
        "confirmer_retrait" => true,
        "accepter_proposition" => true,
        "refuser_proposition" => true
    ];
    ?>

    <!-- Actions de la commande -->
    <section class="actions-commande">
        <h3>Actions disponibles</h3>

        <?php if (!$estVersionActive): ?>
            <p class="message-information">
                Aucune action n'est disponible sur une version inactive.
            </p>
        <?php elseif ($afficherActionsMagasinier): ?>
            <p>Vous pouvez traiter cette commande.</p>
            <?php if (!$actionsDisponibles["accepter"]): ?>
                <div class="message-information">
                    L'acceptation est impossible tant que les problèmes
                    de disponibilité ne sont pas résolus.
                </div>
            <?php endif; ?>
            <div class="boutons-actions-commande">
                <?php if ($actionsDisponibles["accepter"] && $traitementsDisponibles["accepter"]): ?>
                    <a class="bouton bouton-succes"
                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>&amp;version=<?= (int) $versionConsultee["numero_version"] ?>&amp;action=demander_acceptation">
                        Accepter
                    </a>
                <?php else: ?>
                    <button type="button" class="bouton bouton-succes" disabled>
                        Accepter
                    </button>
                <?php endif; ?>
                <?php if ($actionsDisponibles["modifier"] && $traitementsDisponibles["modifier"]): ?>
                    <form method="POST" action="index.php?page=commande" class="formulaire-ouverture-modification">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                        <input type="hidden" name="action" value="commencer_modification">
                        <input type="hidden" name="id_commande" value="<?= (int) $commande["id_commande"] ?>">
                        <input type="hidden" name="id_version" value="<?= (int) $versionConsultee["id_version"] ?>">
                        <button type="submit" class="bouton bouton-principal">Modifier</button>
                    </form>
                <?php endif; ?>
                <?php if ($actionsDisponibles["refuser"]): ?>
                    <a class="bouton bouton-danger"
                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>&amp;version=<?= (int) $versionConsultee["numero_version"] ?>&amp;action=demander_refus">
                        Refuser
                    </a>
                <?php endif; ?>
            </div>
        <?php elseif ($afficherActionsClient): ?>
            <p>Le magasinier vous a transmis une proposition de modification.</p>
            <?php if (!$actionsDisponibles["accepter_proposition"]): ?>
                <div class="message-information">
                    Cette proposition ne peut actuellement pas être acceptée.
                </div>
            <?php endif; ?>
            <div class="boutons-actions-commande">
                <?php if ($actionsDisponibles["accepter_proposition"] && $traitementsDisponibles["accepter_proposition"]): ?>
                    <a class="bouton bouton-succes"
                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>&amp;version=<?= (int) $versionConsultee["numero_version"] ?>&amp;action=demander_acceptation_proposition">
                        Accepter la proposition
                    </a>
                <?php else: ?>
                    <button type="button" class="bouton bouton-succes" disabled>
                        Accepter la proposition
                    </button>
                <?php endif; ?>
                <?php if ($actionsDisponibles["refuser_proposition"] && $traitementsDisponibles["refuser_proposition"]): ?>
                    <a class="bouton bouton-danger"
                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>&amp;version=<?= (int) $versionConsultee["numero_version"] ?>&amp;action=demander_refus_proposition">
                        Refuser la proposition
                    </a>
                <?php endif; ?>
            </div>
        <?php elseif ($afficherActionRetrait): ?>
            <p>Cette commande est en attente de retrait.</p>
            <div class="boutons-actions-commande">
                <?php if ($traitementsDisponibles["confirmer_retrait"]): ?>
                    <a class="bouton bouton-principal"
                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>&amp;version=<?= (int) $versionConsultee["numero_version"] ?>&amp;action=demander_retrait">
                        Confirmer le retrait
                    </a>
                <?php endif; ?>
            </div>
        <?php elseif ($etatCommande === "RECEPTIONNEE" && !empty($accesBonCommande)): ?>
            <p>Cette commande a été réceptionnée.</p>
            <div class="boutons-actions-commande">
                <?php if ($bonCommandeDisponible !== null): ?>
                    <a class="bouton bouton-principal"
                        href="index.php?page=commande&amp;id_commande=<?= (int) $commande["id_commande"] ?>&amp;action=telecharger_bon_commande">
                        Télécharger le bon de commande (PDF)
                    </a>
                <?php else: ?>
                    <form method="POST" action="index.php?page=commande" class="formulaire-ouverture-modification">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                        <input type="hidden" name="action" value="generer_bon_commande">
                        <input type="hidden" name="id_commande" value="<?= (int) $commande["id_commande"] ?>">
                        <button type="submit" class="bouton bouton-principal">Générer le bon PDF</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ($bonCommandeDisponible === null): ?>
                <p class="message-information">Le bon PDF n'est pas encore disponible.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="message-information">
                <?php if ($etatCommande === "EN_ATTENTE_MAGASINIER"): ?>
                    Cette commande est en attente de traitement par le magasinier.
                <?php elseif ($etatCommande === "EN_ATTENTE_CLIENT"): ?>
                    Cette commande est en attente de la réponse du client.
                <?php elseif ($etatCommande === "ACCEPTEE"): ?>
                    Cette commande est en attente de retrait.
                <?php elseif ($etatCommande === "REFUSEE"): ?>
                    Cette commande a été refusée.
                <?php elseif ($etatCommande === "RECEPTIONNEE"): ?>
                    Cette commande a été réceptionnée.
                <?php else: ?>
                    Aucune action n'est disponible pour cette commande.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

</section>
