<?php

declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Génère un bon de commande PDF à partir de la base `gestion_stock`.
 *
 * @param PDO    $pdo               Connexion PDO active vers `gestion_stock`
 * @param int    $idCommande        Identifiant de la commande (`commandes.id_commande`)
 * @param string $dossierSortie     Dossier où enregistrer le PDF (ex: __DIR__ . '/storage/bons')
 * @param bool   $enregistrerEnBdd  Insère une ligne dans `documents_commande` si true
 * @param int|null $idVersionSpecifique Optionnel : forcer un `id_version` précis
 *
 * @return array{chemin_fichier: string, nom_fichier: string, id_document: ?int}
 *
 * @throws RuntimeException|InvalidArgumentException|PDOException
 */
function genererBonCommandePdf(
    PDO $pdo,
    int $idCommande,
    string $dossierSortie,
    bool $enregistrerEnBdd = true,
    ?int $idVersionSpecifique = null
): array {
    if ($idCommande <= 0) {
        throw new InvalidArgumentException('L’identifiant de commande doit être strictement positif.');
    }

    // 1. Récupération des informations principales de la commande
    $sqlCommande = <<<SQL
        SELECT
            c.id_commande,
            c.id_groupe,
            c.id_utilisateur_createur,
            c.id_statut,
            c.date_creation,
            c.date_modification,
            c.date_reception,
            g.nom_groupe,
            s.etat AS statut_etat,
            u.nom AS createur_nom,
            u.prenom AS createur_prenom,
            u.email AS createur_email,
            u.role AS createur_role
        FROM commandes c
        INNER JOIN groupes g ON g.id_groupe = c.id_groupe
        INNER JOIN statuts s ON s.id_statut = c.id_statut
        INNER JOIN utilisateurs u ON u.id_utilisateur = c.id_utilisateur_createur
        WHERE c.id_commande = :id_commande
        LIMIT 1
    SQL;

    $stmtCommande = $pdo->prepare($sqlCommande);
    $stmtCommande->execute([':id_commande' => $idCommande]);
    $commande = $stmtCommande->fetch(PDO::FETCH_ASSOC);

    if (!$commande) {
        throw new RuntimeException("Commande #{$idCommande} introuvable.");
    }

    // Un bon définitif correspond uniquement à une commande réceptionnée.
    if ($commande['statut_etat'] !== 'RECEPTIONNEE' || $commande['date_reception'] === null) {
        throw new RuntimeException('La commande doit être réceptionnée avant de générer son bon.');
    }

    // Identifier la version réellement réceptionnée, jamais simplement la dernière.
    $stmtVersionReceptionnee = $pdo->prepare("
        SELECT DISTINCT vc.id_version
        FROM versions_commande vc
        INNER JOIN lignes_commande lc ON lc.id_version = vc.id_version
        INNER JOIN reservations r ON r.id_ligne = lc.id_ligne
        WHERE vc.id_commande = :id_commande
          AND r.date_liberation IS NOT NULL
    ");
    $stmtVersionReceptionnee->execute([':id_commande' => $idCommande]);
    $versionsReceptionnees = $stmtVersionReceptionnee->fetchAll(PDO::FETCH_COLUMN);

    if (count($versionsReceptionnees) !== 1) {
        throw new RuntimeException('La version réceptionnée est introuvable ou incohérente.');
    }

    $idVersionReceptionnee = (int) $versionsReceptionnees[0];

    if ($idVersionSpecifique !== null && $idVersionSpecifique !== $idVersionReceptionnee) {
        throw new RuntimeException('La version demandée ne correspond pas à la version réceptionnée.');
    }

    $idVersionSpecifique = $idVersionReceptionnee;

    // 2. Récupération de la version réceptionnée
    $sqlVersion = <<<SQL
        SELECT
            vc.id_version,
            vc.id_commande,
            vc.numero_version,
            vc.id_auteur,
            vc.date_creation AS date_version,
            ua.nom AS auteur_nom,
            ua.prenom AS auteur_prenom
        FROM versions_commande vc
        INNER JOIN utilisateurs ua ON ua.id_utilisateur = vc.id_auteur
        WHERE vc.id_commande = :id_commande
          AND vc.id_version = :id_version
        LIMIT 1
    SQL;
    $stmtVersion = $pdo->prepare($sqlVersion);
    $stmtVersion->execute([
        ':id_commande' => $idCommande,
        ':id_version' => $idVersionSpecifique
    ]);

    $version = $stmtVersion->fetch(PDO::FETCH_ASSOC);
    if (!$version) {
        throw new RuntimeException('La version réceptionnée est introuvable.');
    }

    // 3. Récupération des lignes de commande associées à la version trouvée
    $lignes = [];
    if ($version) {
        $sqlLignes = <<<SQL
            SELECT
                lc.id_ligne,
                lc.id_version,
                lc.id_composant,
                lc.reference_composant,
                lc.libelle_composant,
                lc.quantite,
                lc.type_demande,
                lc.id_ligne_remplacee,
                comp.famille,
                comp.emplacement
            FROM lignes_commande lc
            LEFT JOIN composants comp ON comp.id_composant = lc.id_composant
            WHERE lc.id_version = :id_version
            ORDER BY lc.id_ligne ASC
        SQL;
        $stmtLignes = $pdo->prepare($sqlLignes);
        $stmtLignes->execute([':id_version' => (int) $version['id_version']]);
        $lignes = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);
    }

    if (empty($lignes)) {
        throw new RuntimeException('La version réceptionnée ne contient aucune ligne.');
    }

    // 4. Préparation du dossier et du nom de fichier
    $dossierNormalise = rtrim($dossierSortie, '/\\');
    if (!is_dir($dossierNormalise) && !@mkdir($dossierNormalise, 0750, true) && !is_dir($dossierNormalise)) {
        throw new RuntimeException("Impossible de créer le dossier de sortie : {$dossierNormalise}");
    }

    $numVersionLabel = $version ? 'v' . (int) $version['numero_version'] : 'v0';
    $nomFichier = sprintf('bon_commande_%d_%s_%s_%s.pdf', $idCommande, $numVersionLabel, date('Ymd_His'), bin2hex(random_bytes(6)));
    $cheminComplet = $dossierNormalise . DIRECTORY_SEPARATOR . $nomFichier;

    // 5. Construction du HTML sécurisé (échappement XSS via htmlspecialchars)
    $esc = static fn($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $numeroBon = 'CMD-' . str_pad((string) $commande['id_commande'], 5, '0', STR_PAD_LEFT);
    $groupeNom = $esc($commande['nom_groupe']);
    $statutEtat = $esc($commande['statut_etat']);
    $createurComplet = $esc(trim($commande['createur_prenom'] . ' ' . $commande['createur_nom']));
    $createurEmail = $esc($commande['createur_email']);
    $dateCreation = $esc($commande['date_creation']);
    $dateModification = $commande['date_modification'] ? $esc($commande['date_modification']) : '—';
    $dateReception = $commande['date_reception'] ? $esc($commande['date_reception']) : '—';

    $infoVersionHtml = $version
        ? sprintf(
            'Version <strong>#%d</strong> (ID %d) — Auteur : <strong>%s</strong> (%s)',
            (int) $version['numero_version'],
            (int) $version['id_version'],
            $esc(trim($version['auteur_prenom'] . ' ' . $version['auteur_nom'])),
            $esc($version['date_version'])
        )
        : '<em>Aucune version enregistrée pour cette commande.</em>';

    $lignesHtml = '';
    $totalQuantite = 0;

    if (empty($lignes)) {
        $lignesHtml = '<tr><td colspan="7" style="text-align:center; padding:12px;">Aucune ligne de commande trouvée.</td></tr>';
    } else {
        foreach ($lignes as $index => $ligne) {
            $qte = (int) $ligne['quantite'];
            $totalQuantite += $qte;

            $remplacementInfo = $ligne['id_ligne_remplacee'] !== null
                ? ' <br><small>(Remplace ligne #' . (int) $ligne['id_ligne_remplacee'] . ')</small>'
                : '';

            $lignesHtml .= sprintf(
                '<tr>
                    <td>%d</td>
                    <td><strong>%s</strong><br><small>%s</small></td>
                    <td>%s%s</td>
                    <td>%s</td>
                    <td>%s</td>
                    <td>%s</td>
                    <td style="text-align:right;"><strong>%d</strong></td>
                </tr>',
                $index + 1,
                $esc($ligne['reference_composant']),
                $esc($ligne['id_composant']),
                $esc($ligne['libelle_composant']),
                $remplacementInfo,
                $esc($ligne['famille'] ?? '—'),
                $esc($ligne['emplacement'] ?? '—'),
                $esc($ligne['type_demande']),
                $qte
            );
        }
    }

    $dateGeneration = $esc(date('Y-m-d H:i:s'));
    $nomFichierHtml = $esc($nomFichier);

    $html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 24px; }
    .header { display: table; width: 100%; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 18px; }
    .header > div { display: table-cell; vertical-align: top; }
    .title { font-size: 20px; font-weight: bold; color: #111827; }
    .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    .meta-table td { padding: 6px 8px; border: 1px solid #d1d5db; vertical-align: top; }
    .meta-label { font-weight: bold; background-color: #f3f4f6; width: 18%; }
    .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .items-table th { background-color: #111827; color: #ffffff; padding: 8px 6px; text-align: left; font-size: 10px; }
    .items-table td { padding: 7px 6px; border: 1px solid #d1d5db; vertical-align: top; font-size: 10px; }
    .items-table tr:nth-child(even) td { background-color: #f9fafb; }
    .total-row td { background-color: #e5e7eb !important; font-weight: bold; font-size: 11px; }
    .footer { margin-top: 24px; font-size: 9px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 8px; }
</style>
</head>
<body>
    <div class="header">
        <div>
            <div class="title">BON DE COMMANDE — {$numeroBon}</div>
            <div>Gestion de stock</div>
        </div>
        <div style="text-align:right;">
            <div><strong>Statut :</strong> {$statutEtat}</div>
            <div><strong>Groupe :</strong> {$groupeNom}</div>
        </div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Créateur</td>
            <td>{$createurComplet} ({$createurEmail})</td>
            <td class="meta-label">Date création</td>
            <td>{$dateCreation}</td>
        </tr>
        <tr>
            <td class="meta-label">Modification</td>
            <td>{$dateModification}</td>
            <td class="meta-label">Réception</td>
            <td>{$dateReception}</td>
        </tr>
        <tr>
            <td class="meta-label">Version</td>
            <td colspan="3">{$infoVersionHtml}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:16%;">Référence / ID</th>
                <th style="width:34%;">Libellé composant</th>
                <th style="width:13%;">Famille</th>
                <th style="width:13%;">Emplacement</th>
                <th style="width:11%;">Type</th>
                <th style="width:9%; text-align:right;">Qté</th>
            </tr>
        </thead>
        <tbody>
            {$lignesHtml}
            <tr class="total-row">
                <td colspan="6" style="text-align:right;">Quantité totale demandée :</td>
                <td style="text-align:right;">{$totalQuantite}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Document généré le {$dateGeneration} — Fichier : {$nomFichierHtml}
    </div>
</body>
</html>
HTML;

    // 6. Rendu PDF avec Dompdf
    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $pdfContent = $dompdf->output();
    $cheminTemporaire = $cheminComplet . '.tmp';
    if ($pdfContent === '') {
        throw new RuntimeException('Le rendu PDF est vide.');
    }

    try {
        $octetsEcrits = @file_put_contents($cheminTemporaire, $pdfContent, LOCK_EX);

        if ($octetsEcrits !== strlen($pdfContent) || !@rename($cheminTemporaire, $cheminComplet)) {
            throw new RuntimeException("Échec de l’écriture du fichier PDF : {$cheminComplet}");
        }
    } catch (Throwable $exception) {
        if (is_file($cheminTemporaire)) {
            @unlink($cheminTemporaire);
        }
        throw $exception;
    }

    // 7. Enregistrement optionnel dans `documents_commande`
    $idDocument = null;
    if ($enregistrerEnBdd) {
        $sqlDoc = <<<SQL
            INSERT INTO documents_commande (
                id_commande,
                nom_fichier,
                chemin_fichier,
                type_document
            ) VALUES (
                :id_commande,
                :nom_fichier,
                :chemin_fichier,
                'BON_COMMANDE'
            )
        SQL;
        $stmtDoc = $pdo->prepare($sqlDoc);
        $stmtDoc->execute([
            ':id_commande'    => $idCommande,
            ':nom_fichier'    => $nomFichier,
            ':chemin_fichier' => $cheminComplet,
        ]);
        $idDocument = (int) $pdo->lastInsertId();
    }

    return [
        'chemin_fichier' => $cheminComplet,
        'nom_fichier'    => $nomFichier,
        'id_document'    => $idDocument,
    ];
}