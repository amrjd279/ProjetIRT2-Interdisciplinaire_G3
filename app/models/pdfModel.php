<?php

// ============================================================
// Petit générateur de PDF en PHP pur (sans bibliothèque)
// Page A4, police Helvetica, texte et traits.
// ============================================================


// Conversion du texte UTF-8 vers l'encodage des polices PDF
function pdfTexte(string $texte): string
{
    // Le « μ » grec n'existe pas dans la police : on prend le « µ » latin
    $texte = str_replace("μ", "µ", $texte);

    $texte = mb_convert_encoding($texte, "Windows-1252", "UTF-8");

    // Caractères spéciaux du format PDF
    return str_replace(
        ["\\", "(", ")"],
        ["\\\\", "\\(", "\\)"],
        $texte
    );
}


// Ajout d'un texte (x et y en points, origine en haut à gauche)
function pdfEcrire(string &$contenu, float $x, float $y, string $texte, int $taille = 10, bool $gras = false): void
{
    $police = $gras ? "F2" : "F1";
    $yPdf = 842 - $y;

    $contenu .= sprintf(
        "BT /%s %d Tf %.2F %.2F Td (%s) Tj ET\n",
        $police,
        $taille,
        $x,
        $yPdf,
        pdfTexte($texte)
    );
}


// Ajout d'un trait horizontal ou vertical
function pdfTrait(string &$contenu, float $x1, float $y1, float $x2, float $y2): void
{
    $contenu .= sprintf(
        "%.2F %.2F m %.2F %.2F l S\n",
        $x1,
        842 - $y1,
        $x2,
        842 - $y2
    );
}


// Assemblage final du fichier PDF à partir du contenu de chaque page
function pdfAssembler(array $pages): string
{
    $objets = [];

    // 1 : catalogue, 2 : liste des pages, 3 et 4 : polices
    $objets[1] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objets[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
    $objets[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

    $references = [];
    $numero = 5;

    foreach ($pages as $contenu) {

        $numPage = $numero;
        $numContenu = $numero + 1;
        $numero += 2;

        $objets[$numPage] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] "
            . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> "
            . "/Contents " . $numContenu . " 0 R >>";

        $objets[$numContenu] = "<< /Length " . strlen($contenu) . " >>\nstream\n"
            . $contenu . "endstream";

        $references[] = $numPage . " 0 R";
    }

    $objets[2] = "<< /Type /Pages /Kids [" . implode(" ", $references) . "] /Count " . count($pages) . " >>";

    ksort($objets);

    // Écriture du fichier
    $pdf = "%PDF-1.4\n";
    $positions = [];

    foreach ($objets as $num => $objet) {
        $positions[$num] = strlen($pdf);
        $pdf .= $num . " 0 obj\n" . $objet . "\nendobj\n";
    }

    $debutTable = strlen($pdf);
    $total = count($objets) + 1;

    $pdf .= "xref\n0 " . $total . "\n";
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i < $total; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $positions[$i]);
    }

    $pdf .= "trailer\n<< /Size " . $total . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $debutTable . "\n%%EOF";

    return $pdf;
}


// Raccourcit un texte trop long pour sa colonne
function pdfCouper(string $texte, int $longueur): string
{
    if (mb_strlen($texte) <= $longueur) {
        return $texte;
    }

    return mb_substr($texte, 0, $longueur - 3) . "...";
}


// Création du bon de commande au format PDF
function creerPdfBonCommande(array $commande, array $lignes): string
{
    $pages = [];
    $contenu = "";

    // Colonnes du tableau : x de départ
    $colonnes = [
        "reference"   => 40,
        "libelle"     => 140,
        "emplacement" => 390,
        "quantite"    => 490
    ];

    $lignesParPage = 28;
    $morceaux = array_chunk($lignes, $lignesParPage);

    if (empty($morceaux)) {
        $morceaux = [[]];
    }

    foreach ($morceaux as $indexPage => $lignesPage) {

        $contenu = "0.5 w\n";

        // En-tête
        pdfEcrire($contenu, 40, 60, "La Boîte à Composants", 18, true);
        pdfEcrire($contenu, 40, 80, "Magasin électronique du campus", 10);

        pdfEcrire($contenu, 360, 60, "BON DE COMMANDE", 14, true);
        pdfEcrire($contenu, 360, 80, "N° " . $commande["id_commande"], 11, true);

        pdfTrait($contenu, 40, 95, 555, 95);

        // Informations de la commande
        pdfEcrire($contenu, 40, 120, "Groupe :", 10, true);
        pdfEcrire($contenu, 130, 120, $commande["nom_groupe"], 10);

        pdfEcrire($contenu, 40, 136, "Demandeur :", 10, true);
        pdfEcrire($contenu, 130, 136, $commande["prenom"] . " " . $commande["nom"], 10);

        pdfEcrire($contenu, 40, 152, "Créée le :", 10, true);
        pdfEcrire($contenu, 130, 152, date("d/m/Y H:i", strtotime($commande["date_creation"])), 10);

        pdfEcrire($contenu, 320, 120, "Statut :", 10, true);
        pdfEcrire($contenu, 380, 120, $commande["etat"], 10);

        pdfEcrire($contenu, 320, 136, "Édité le :", 10, true);
        pdfEcrire($contenu, 380, 136, date("d/m/Y H:i"), 10);

        // En-tête du tableau
        $y = 190;

        pdfTrait($contenu, 40, $y - 14, 555, $y - 14);
        pdfEcrire($contenu, $colonnes["reference"], $y, "Référence", 10, true);
        pdfEcrire($contenu, $colonnes["libelle"], $y, "Libellé", 10, true);
        pdfEcrire($contenu, $colonnes["emplacement"], $y, "Emplacement", 10, true);
        pdfEcrire($contenu, $colonnes["quantite"], $y, "Quantité", 10, true);
        pdfTrait($contenu, 40, $y + 6, 555, $y + 6);

        // Lignes du tableau
        $y += 22;

        foreach ($lignesPage as $ligne) {

            pdfEcrire($contenu, $colonnes["reference"], $y, pdfCouper($ligne["reference_composant"], 16), 10);
            pdfEcrire($contenu, $colonnes["libelle"], $y, pdfCouper($ligne["libelle_composant"], 42), 10);
            pdfEcrire($contenu, $colonnes["emplacement"], $y, pdfCouper($ligne["emplacement"] ?? "", 16), 10);
            pdfEcrire($contenu, $colonnes["quantite"], $y, (string) $ligne["quantite"], 10);

            pdfTrait($contenu, 40, $y + 6, 555, $y + 6);

            $y += 20;
        }

        if (empty($lignesPage)) {
            pdfEcrire($contenu, 40, $y, "Aucun composant dans cette commande.", 10);
        }

        // Pied de page : signature sur la dernière page
        if ($indexPage === count($morceaux) - 1) {

            pdfEcrire($contenu, 40, 760, "Retrait validé le : ____ / ____ / ________", 10);
            pdfEcrire($contenu, 320, 760, "Magasinier : ______________________", 10);
        }

        pdfEcrire($contenu, 480, 810, "Page " . ($indexPage + 1) . " / " . count($morceaux), 8);

        $pages[] = $contenu;
    }

    return pdfAssembler($pages);
}