<?php

/**
 * Reçoit les données CV en JSON (stdin ou argument),
 * génère le XML et le retourne sur stdout.
 *
 * Usage CLI : php xml_builder.php '{"nom":"..."}' output/cv.xml
 * Usage stdin: echo '{"nom":"..."}' | php xml_builder.php - output/cv.xml
 */

function appendText(DOMDocument $dom, DOMElement $parent, string $tag, string $text): void
{
    $el = $dom->createElement($tag);
    $el->appendChild($dom->createTextNode($text));
    $parent->appendChild($el);
}

function buildCandidateNode(DOMDocument $dom, array $data): DOMElement
{
    $candidate = $dom->createElement('candidat');

    // ── Infos de base ─────────────────────────────────────────────────────
    appendText($dom, $candidate, 'nom',   $data['nom']   ?? '');
    appendText($dom, $candidate, 'email', $data['email'] ?? '');

    // ── Compétences ───────────────────────────────────────────────────────
    $compEl = $dom->createElement('competences');
    $candidate->appendChild($compEl);
    foreach ($data['competences'] ?? [] as $c) {
        appendText($dom, $compEl, 'competence', $c);
    }

    // ── Expériences ───────────────────────────────────────────────────────
    $expRoot = $dom->createElement('experiences');
    $candidate->appendChild($expRoot);
    foreach ($data['experiences'] ?? [] as $exp) {
        $e = $dom->createElement('experience');
        $expRoot->appendChild($e);
        appendText($dom, $e, 'poste',      $exp['poste']      ?? '');
        appendText($dom, $e, 'entreprise', $exp['entreprise'] ?? '');
        $dEl = $dom->createElement('dates');
        $e->appendChild($dEl);
        foreach ($exp['dates'] ?? [] as $d) {
            appendText($dom, $dEl, 'date', $d);
        }
    }

    // ── Formations ────────────────────────────────────────────────────────
    $formRoot = $dom->createElement('formations');
    $candidate->appendChild($formRoot);
    foreach ($data['formations'] ?? [] as $f) {
        $fe = $dom->createElement('formation');
        $formRoot->appendChild($fe);
        appendText($dom, $fe, 'diplome',       $f['diplome']       ?? '');
        appendText($dom, $fe, 'etablissement', $f['etablissement'] ?? '');
        $dEl = $dom->createElement('dates');
        $fe->appendChild($dEl);
        foreach ($f['dates'] ?? [] as $d) {
            appendText($dom, $dEl, 'date', $d);
        }
    }

    // ── Projets ───────────────────────────────────────────────────────────
    $projRoot = $dom->createElement('projets');
    $candidate->appendChild($projRoot);
    foreach ($data['projets'] ?? [] as $p) {
        $pe = $dom->createElement('projet');
        $projRoot->appendChild($pe);
        appendText($dom, $pe, 'nom',         $p['nom']         ?? '');
        appendText($dom, $pe, 'description', $p['description'] ?? '');
        $techEl = $dom->createElement('technologies');
        $pe->appendChild($techEl);
        foreach ($p['technologies'] ?? [] as $t) {
            appendText($dom, $techEl, 'technologie', $t);
        }
    }

    // ── Langues ───────────────────────────────────────────────────────────
    $langRoot = $dom->createElement('langues');
    $candidate->appendChild($langRoot);
    foreach ($data['langues'] ?? [] as $l) {
        $le = $dom->createElement('langue');
        $le->setAttribute('niveau', $l['niveau'] ?? '');
        $le->appendChild($dom->createTextNode($l['langue'] ?? ''));
        $langRoot->appendChild($le);
    }

    return $candidate;
}

function genererXml(array $data, string $outputPath): string
{
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;

    $root = $dom->createElement('candidats');
    $dom->appendChild($root);

    $root->appendChild(buildCandidateNode($dom, $data));

    // ── Sauvegarde ────────────────────────────────────────────────────────
    $dir = dirname($outputPath);
    if ($dir && $dir !== '.' && !is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    if (file_exists($outputPath) && filesize($outputPath) > 0) {
        $existing = new DOMDocument('1.0', 'UTF-8');
        $existing->preserveWhiteSpace = false;
        $existing->formatOutput = true;
        if ($existing->load($outputPath)) {
            $existingRoot = $existing->documentElement;
            if ($existingRoot && $existingRoot->nodeName === 'candidats') {
                $existingRoot->appendChild(buildCandidateNode($existing, $data));
                $existing->save($outputPath);
                return $existing->saveXML();
            }
        }
    }

    $dom->save($outputPath);

    return $dom->saveXML();
}


// ─── Point d'entrée CLI ───────────────────────────────────────────────────
if (PHP_SAPI === 'cli') {
    $jsonArg    = $argv[1] ?? '-';
    $outputPath = $argv[2] ?? 'output/cv_output.xml';

    // Lecture JSON depuis stdin ou argument direct
    $jsonStr = ($jsonArg === '-')
        ? stream_get_contents(STDIN)
        : $jsonArg;

    $data = json_decode($jsonStr, associative: true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        fwrite(STDERR, 'Erreur JSON : ' . json_last_error_msg() . PHP_EOL);
        exit(1);
    }

    echo genererXml($data, $outputPath);
    exit(0);
}