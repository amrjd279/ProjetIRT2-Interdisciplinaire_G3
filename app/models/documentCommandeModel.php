<?php

require_once __DIR__ . "/commandeModel.php";

/** Normalise les chemins pour contrôler leur appartenance à un répertoire. */
function normaliserCheminBonCommande(string $chemin): string
{
    $chemin = rtrim(str_replace("\\", "/", $chemin), "/");

    return DIRECTORY_SEPARATOR === "\\" ? strtolower($chemin) : $chemin;
}

/** Retourne true lorsque le chemin est égal au dossier ou se trouve dedans. */
function cheminDansDossierBonCommande(string $chemin, string $dossier): bool
{
    $chemin = normaliserCheminBonCommande($chemin);
    $dossier = normaliserCheminBonCommande($dossier);

    return $chemin === $dossier || str_starts_with($chemin, $dossier . "/");
}

/**
 * Les bons sont enregistrés hors de la racine publique du serveur.
 * BON_COMMANDE_DOSSIER peut définir un chemin absolu de stockage.
 */
function recupererDossierBonsCommande(bool $creer = false): ?string
{
    $documentRoot = $_SERVER["DOCUMENT_ROOT"] ?? "";
    $racineWeb = $documentRoot !== "" ? realpath($documentRoot) : false;

    if ($racineWeb === false) {
        throw new RuntimeException("La racine publique du serveur est introuvable.");
    }

    $dossierConfigure = getenv("BON_COMMANDE_DOSSIER");

    $dossier = $dossierConfigure !== false && trim($dossierConfigure) !== ""
        ? trim($dossierConfigure)
        : dirname($racineWeb) . DIRECTORY_SEPARATOR
            . "magasin-electronique-prive" . DIRECTORY_SEPARATOR . "bons";

    $estAbsolu = str_starts_with($dossier, "/")
        || (strlen($dossier) > 2 && ctype_alpha($dossier[0])
            && $dossier[1] === ":" && in_array($dossier[2], ["/", "\\"], true));

    if (!$estAbsolu) {
        throw new RuntimeException("Le dossier des bons doit être un chemin absolu.");
    }

    if (!is_dir($dossier)) {
        if (!$creer) {
            return null;
        }

        if (!@mkdir($dossier, 0750, true) && !is_dir($dossier)) {
            throw new RuntimeException("Impossible de créer le dossier des bons de commande.");
        }
    }

    $cheminReel = realpath($dossier);

    if ($cheminReel === false || cheminDansDossierBonCommande($cheminReel, $racineWeb)) {
        throw new RuntimeException("Le dossier des bons doit se trouver hors de la racine publique.");
    }

    return $cheminReel;
}

/**
 * Contrôle les droits à partir de la base, et non uniquement de la session.
 * Le client ne peut accéder qu'aux bons des commandes de son groupe.
 */
function verifierAccesBonCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    bool $verrouiller = false
): array {
    if ($idUtilisateur <= 0 || $idCommande <= 0) {
        throw new DomainException("Accès au bon de commande interdit.");
    }

    $sqlUtilisateur = "SELECT role, id_groupe FROM utilisateurs WHERE id_utilisateur = :id";
    $sqlCommande = "SELECT id_commande, id_groupe, id_statut, date_reception
        FROM commandes WHERE id_commande = :id";

    if ($verrouiller) {
        $sqlUtilisateur .= " FOR UPDATE";
        $sqlCommande .= " FOR UPDATE";
    }

    $requete = $pdo->prepare($sqlUtilisateur);
    $requete->execute(["id" => $idUtilisateur]);
    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
    $requete->closeCursor();

    if ($utilisateur === false ||
        !in_array($utilisateur["role"], ["CLIENT", "MAGASINIER"], true)) {
        throw new DomainException("Accès au bon de commande interdit.");
    }

    $requete = $pdo->prepare($sqlCommande);
    $requete->execute(["id" => $idCommande]);
    $commande = $requete->fetch(PDO::FETCH_ASSOC);
    $requete->closeCursor();

    if ($commande === false ||
        ($utilisateur["role"] === "CLIENT" &&
            ((int) $utilisateur["id_groupe"] <= 0 ||
            (int) $utilisateur["id_groupe"] !== (int) $commande["id_groupe"]))) {
        throw new DomainException("Accès au bon de commande interdit.");
    }

    if ((int) $commande["id_statut"] !== rechercherIdStatut($pdo, "RECEPTIONNEE") ||
        $commande["date_reception"] === null) {
        throw new DomainException("Le bon de commande est disponible après la réception.");
    }

    return $commande;
}

/** Identifie la version acceptée à partir des réservations conservées. */
function recupererVersionBonCommande(PDO $pdo, int $idCommande): array
{
    $numeroVersion = rechercherNumeroVersionAcceptee($pdo, $idCommande);

    if ($numeroVersion === null) {
        throw new RuntimeException("La version réceptionnée est introuvable.");
    }

    $version = rechercherVersionParNumero(
        recupererVersionsCommande($pdo, $idCommande),
        $numeroVersion
    );

    if ($version === null) {
        throw new RuntimeException("La version réceptionnée est introuvable.");
    }

    return $version;
}

/** Récupère le dernier document enregistré de type BON_COMMANDE. */
function rechercherDocumentBonCommande(
    PDO $pdo,
    int $idCommande,
    bool $verrouiller = false
): ?array {
    $sql = "
        SELECT id_document, nom_fichier, chemin_fichier
        FROM documents_commande
        WHERE id_commande = :id_commande
          AND type_document = 'BON_COMMANDE'
        ORDER BY id_document DESC
        LIMIT 1
    ";

    if ($verrouiller) {
        $sql .= " FOR UPDATE";
    }

    $requete = $pdo->prepare($sql);
    $requete->execute(["id_commande" => $idCommande]);
    $document = $requete->fetch(PDO::FETCH_ASSOC);

    return $document !== false ? $document : null;
}

/**
 * Résout le fichier dans le dossier privé. Ne fait pas confiance à un
 * chemin reçu du navigateur ou à un ancien chemin absolu stocké en base.
 */
function resoudreFichierBonCommande(
    ?array $document,
    int $idCommande,
    int $numeroVersion
): ?array {
    if ($document === null) {
        return null;
    }

    $nom = (string) $document["nom_fichier"];
    $prefixe = "bon_commande_" . $idCommande . "_v" . $numeroVersion . "_";

    // Accepte les noms du générateur d'origine et les nouveaux noms uniques.
    $motif = '~^' . preg_quote($prefixe, '~') . '[0-9]{8}_[0-9]{6}(?:_[a-f0-9]{12})?\.pdf$~D';

    if (!preg_match($motif, $nom)) {
        return null;
    }

    $dossier = recupererDossierBonsCommande();

    if ($dossier === null) {
        return null;
    }

    $chemin = realpath($dossier . DIRECTORY_SEPARATOR . $nom);

    if ($chemin === false || !cheminDansDossierBonCommande($chemin, $dossier) ||
        !is_file($chemin) || !is_readable($chemin)) {
        return null;
    }

    $flux = @fopen($chemin, "rb");
    if ($flux === false) {
        return null;
    }
    $signature = fread($flux, 5);
    fclose($flux);

    if ($signature !== "%PDF-") {
        return null;
    }

    $document["chemin_fichier"] = $chemin;

    return $document;
}

/** Consultation en lecture seule, sans charger Dompdf. */
function recupererBonCommandeDisponible(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande
): ?array {
    verifierAccesBonCommande($pdo, $idUtilisateur, $idCommande);
    $version = recupererVersionBonCommande($pdo, $idCommande);

    return resoudreFichierBonCommande(
        rechercherDocumentBonCommande($pdo, $idCommande),
        $idCommande,
        (int) $version["numero_version"]
    );
}

/**
 * Génère le bon après le retrait dans une transaction indépendante.
 * La commande verrouillée sérialise les demandes de génération.
 * Si le PDF existe, il est réutilisé. Un document manquant est réparé
 * sans créer une nouvelle réservation ni modifier le stock.
 */
function genererBonCommandePourCommande(
    PDO $pdo,
    int $idUtilisateur,
    int $idCommande,
    ?int $idVersionAttendue = null
): array {
    if ($pdo->inTransaction()) {
        throw new LogicException("La génération du bon doit suivre la transaction de retrait.");
    }

    if ((int) $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
        throw new LogicException("Le mode exception PDO est requis.");
    }

    $nouveauFichier = null;
    $pdo->beginTransaction();

    try {
        verifierAccesBonCommande($pdo, $idUtilisateur, $idCommande, true);
        $version = recupererVersionBonCommande($pdo, $idCommande);
        $idVersion = (int) $version["id_version"];
        $numeroVersion = (int) $version["numero_version"];

        if ($idVersionAttendue !== null && $idVersionAttendue !== $idVersion) {
            throw new DomainException("La version à documenter n'est pas la version réceptionnée.");
        }

        $document = rechercherDocumentBonCommande($pdo, $idCommande, true);
        $disponible = resoudreFichierBonCommande($document, $idCommande, $numeroVersion);

        if ($disponible !== null) {
            $pdo->commit();
            return $disponible;
        }

        // Chargement à la demande : le reste de l'application fonctionne
        // même si la dépendance PDF n'est pas encore installée.
        $autoload = __DIR__ . "/../vendor/autoload.php";
        if (!is_file($autoload)) {
            throw new RuntimeException("Composer ou Dompdf n'est pas installé dans ce projet.");
        }

        require_once $autoload;

        if (!class_exists(\Dompdf\Dompdf::class) || !class_exists(\Dompdf\Options::class)) {
            throw new RuntimeException("La bibliothèque Dompdf n'est pas disponible.");
        }

        require_once __DIR__ . "/genererBonCommandePdf.php";

        $dossier = recupererDossierBonsCommande(true);

        // Le service centralise l'inscription en base et réutilise la version
        // réellement réceptionnée. Le générateur n'insère donc pas lui-même.
        $resultat = genererBonCommandePdf(
            $pdo, $idCommande, $dossier, false, $idVersion
        );

        $nouveauFichier = $resultat["chemin_fichier"];
        $nom = $resultat["nom_fichier"];

        if ($document === null) {
            $requete = $pdo->prepare("
                INSERT INTO documents_commande
                    (id_commande, nom_fichier, chemin_fichier, type_document)
                VALUES (:id_commande, :nom_fichier, :chemin_fichier, 'BON_COMMANDE')
            ");
            $requete->execute([
                "id_commande" => $idCommande,
                "nom_fichier" => $nom,
                "chemin_fichier" => $nouveauFichier
            ]);

            $idDocument = (int) $pdo->lastInsertId();
        } else {
            // Si le fichier précédent est absent, conserver la même ligne SQL.
            $idDocument = (int) $document["id_document"];

            $requete = $pdo->prepare("
                UPDATE documents_commande
                SET nom_fichier = :nom_fichier, chemin_fichier = :chemin_fichier
                WHERE id_document = :id_document
                  AND id_commande = :id_commande
                  AND type_document = 'BON_COMMANDE'
            ");
            $requete->execute([
                "nom_fichier" => $nom,
                "chemin_fichier" => $nouveauFichier,
                "id_document" => $idDocument,
                "id_commande" => $idCommande
            ]);

            if ($requete->rowCount() !== 1) {
                throw new RuntimeException("Impossible de mettre à jour le bon de commande.");
            }
        }

        $pdo->commit();

        return [
            "id_document" => $idDocument,
            "nom_fichier" => $nom,
            "chemin_fichier" => $nouveauFichier
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();

            // Nettoyage du nouveau fichier si l'inscription SQL a été annulée.
            if ($nouveauFichier !== null && is_file($nouveauFichier)) {
                @unlink($nouveauFichier);
            }
        }
        throw $exception;
    }
}
