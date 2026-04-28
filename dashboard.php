<?php
// Affiche le dashboard en appliquant XSLT sur output/candidats.xml

$xmlPath = __DIR__ . '/output/candidats.xml';
$xslPath = __DIR__ . '/pages/dashboard.xsl';

$skill = trim($_GET['skill'] ?? '');

if (!file_exists($xmlPath)) {
    echo "<p>Aucun candidat disponible. Déposez des CV via le formulaire d'upload.</p>";
    echo "<p><a href=\"upload.php\">Uploader un CV</a></p>";
    exit(0);
}

$xml = new DOMDocument();
$xml->preserveWhiteSpace = false;
$xml->load($xmlPath);

$xsl = new DOMDocument();
$xsl->load($xslPath);

$proc = new XSLTProcessor();
$proc->importStylesheet($xsl);
$proc->setParameter('', 'skill_filter', $skill);

header('Content-Type: text/html; charset=utf-8');
echo $proc->transformToXML($xml);

?>
