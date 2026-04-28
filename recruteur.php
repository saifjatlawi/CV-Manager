<?php

declare(strict_types=1);

session_start();

const XML_PATH = __DIR__ . '/output/candidats.xml';
const OLLAMA_URL = 'http://127.0.0.1:11434/api/generate';
const OLLAMA_MODEL = 'llama3.2:latest';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function load_candidates(string $xmlPath): array
{
    if (!file_exists($xmlPath)) {
        return [];
    }

    $xml = simplexml_load_file($xmlPath);
    if ($xml === false) {
        return [];
    }

    $candidates = [];
    foreach ($xml->candidat as $candidate) {
        $skills = [];
        foreach ($candidate->competences->competence ?? [] as $skill) {
            $skills[] = trim((string) $skill);
        }

        $languages = [];
        foreach ($candidate->langues->langue ?? [] as $lang) {
            $languages[] = trim((string) $lang);
        }

        $candidates[] = [
            'nom' => trim((string) $candidate->nom),
            'email' => trim((string) $candidate->email),
            'competences' => array_values(array_filter($skills)),
            'langues' => array_values(array_filter($languages)),
            'experiences_count' => isset($candidate->experiences->experience) ? count($candidate->experiences->experience) : 0,
            'formations_count' => isset($candidate->formations->formation) ? count($candidate->formations->formation) : 0,
        ];
    }

    return $candidates;
}

function extract_json_from_text(string $text): ?array
{
    $decoded = json_decode($text, true);
    if (is_array($decoded)) {
        return $decoded;
    }

    $start = strpos($text, '{');
    $end = strrpos($text, '}');
    if ($start === false || $end === false || $end <= $start) {
        return null;
    }

    $candidate = substr($text, $start, $end - $start + 1);
    $decoded = json_decode($candidate, true);
    return is_array($decoded) ? $decoded : null;
}

function call_llama_scoring(string $query, array $candidates): ?array
{
    $compactCandidates = [];
    foreach ($candidates as $i => $candidate) {
        $compactCandidates[] = [
            'index' => $i,
            'nom' => $candidate['nom'],
            'email' => $candidate['email'],
            'competences' => $candidate['competences'],
            'langues' => $candidate['langues'],
            'experiences_count' => $candidate['experiences_count'],
            'formations_count' => $candidate['formations_count'],
        ];
    }

    $prompt = "Tu es un assistant RH. Donne un scoring de pertinence pour la demande recruteur. "
        . "Retourne uniquement un JSON valide avec ce format exact: "
        . "{\"results\":[{\"index\":0,\"score\":0,\"reason\":\"...\"}]} "
        . "- score entre 0 et 100. "
        . "- classe du meilleur au moins bon. "
        . "- ne mets que les 3 meilleurs.\n\n"
        . "Demande: " . $query . "\n\n"
        . "Candidats JSON:\n" . json_encode($compactCandidates, JSON_UNESCAPED_UNICODE);

    $payload = [
        'model' => OLLAMA_MODEL,
        'prompt' => $prompt,
        'stream' => false,
        'format' => 'json',
    ];

    $ch = curl_init(OLLAMA_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 45,
    ]);

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $error !== '' || $httpCode !== 200) {
        return null;
    }

    $api = json_decode($raw, true);
    if (!is_array($api) || !isset($api['response'])) {
        return null;
    }

    $result = extract_json_from_text((string) $api['response']);
    if (!is_array($result) || !isset($result['results']) || !is_array($result['results'])) {
        return null;
    }

    return $result['results'];
}

function heuristic_scoring(string $query, array $candidates): array
{
    $tokens = preg_split('/\W+/u', mb_strtolower($query));
    $tokens = array_values(array_filter($tokens, static fn($t) => mb_strlen((string) $t) >= 3));

    $scored = [];
    foreach ($candidates as $index => $candidate) {
        $skillsText = mb_strtolower(implode(' ', $candidate['competences']));
        $langsText = mb_strtolower(implode(' ', $candidate['langues']));
        $nameText = mb_strtolower((string) $candidate['nom']);

        $hits = 0;
        foreach ($tokens as $token) {
            if (str_contains($skillsText, $token)) {
                $hits += 3;
            } elseif (str_contains($langsText, $token)) {
                $hits += 1;
            } elseif (str_contains($nameText, $token)) {
                $hits += 1;
            }
        }

        $score = min(100, ($hits * 12) + ((int) $candidate['experiences_count'] * 5) + ((int) $candidate['formations_count'] * 3));
        $reason = $hits > 0
            ? 'Correspondance detectee sur competences/langues du profil.'
            : 'Classement base sur experience et formation (fallback).';

        $scored[] = [
            'index' => $index,
            'score' => $score,
            'reason' => $reason,
        ];
    }

    usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
    return array_slice($scored, 0, 3);
}

function rank_candidates(string $query, array $candidates): array
{
    if ($query === '' || count($candidates) === 0) {
        return [];
    }

    $llamaResults = call_llama_scoring($query, $candidates);
    $rows = [];

    if (is_array($llamaResults)) {
        foreach ($llamaResults as $item) {
            if (!is_array($item) || !isset($item['index'])) {
                continue;
            }
            $idx = (int) $item['index'];
            if (!isset($candidates[$idx])) {
                continue;
            }

            $score = max(0, min(100, (int) ($item['score'] ?? 0)));
            $reason = trim((string) ($item['reason'] ?? 'Pertinence estimee par IA.'));

            $rows[] = [
                'candidate' => $candidates[$idx],
                'score' => $score,
                'reason' => $reason !== '' ? $reason : 'Pertinence estimee par IA.',
            ];
        }

        usort($rows, static fn($a, $b) => $b['score'] <=> $a['score']);
        if (count($rows) > 0) {
            return array_slice($rows, 0, 3);
        }
    }

    foreach (heuristic_scoring($query, $candidates) as $item) {
        $rows[] = [
            'candidate' => $candidates[(int) $item['index']],
            'score' => (int) $item['score'],
            'reason' => (string) $item['reason'],
        ];
    }

    return array_slice($rows, 0, 3);
}

function send_invitation(string $email, string $name, string $datetime, string $location, string $role): array
{
    $python = escapeshellarg(__DIR__ . '/.venv/bin/python');
    $script = escapeshellarg(__DIR__ . '/send_invitation.py');

    $cmd = $python . ' ' . $script
        . ' --to ' . escapeshellarg($email)
        . ' --name ' . escapeshellarg($name)
        . ' --date ' . escapeshellarg($datetime)
        . ' --location ' . escapeshellarg($location)
        . ' --role ' . escapeshellarg($role)
        . ' 2>&1';

    $output = [];
    $exitCode = 0;
    exec($cmd, $output, $exitCode);

    $joined = implode("\n", $output);
    $decoded = json_decode($joined, true);

    if ($exitCode !== 0) {
        $err = is_array($decoded) && isset($decoded['error']) ? (string) $decoded['error'] : ($joined !== '' ? $joined : 'Erreur SMTP inconnue');
        return ['ok' => false, 'message' => $err];
    }

    return ['ok' => true, 'message' => 'Invitation envoyee avec succes.'];
}

$candidates = load_candidates(XML_PATH);
$query = trim((string) ($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'invite') {
    $query = trim((string) ($_POST['q'] ?? ''));
    $email = trim((string) ($_POST['candidate_email'] ?? ''));
    $name = trim((string) ($_POST['candidate_name'] ?? ''));
    $interviewDate = trim((string) ($_POST['interview_date'] ?? ''));
    $location = trim((string) ($_POST['location'] ?? ''));

    if ($email === '' || $name === '' || $interviewDate === '' || $location === '') {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Tous les champs sont obligatoires pour envoyer l\'invitation.'];
    } else {
        $result = send_invitation($email, $name, $interviewDate, $location, $query !== '' ? $query : 'Poste');
        $_SESSION['flash'] = ['type' => $result['ok'] ? 'success' : 'error', 'text' => $result['message']];
    }

    header('Location: recruteur.php?q=' . rawurlencode($query));
    exit;
}

$ranked = rank_candidates($query, $candidates);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Assistant Recruteur IA</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #0f172a;
      color: #e2e8f0;
      min-height: 100vh;
      display: flex;
    }
    .sidebar {
      width: 280px;
      background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
      border-right: 1px solid #334155;
      padding: 30px 0;
      position: fixed;
      height: 100vh;
      overflow-y: auto;
    }
    .sidebar-header { padding: 0 20px 30px; border-bottom: 1px solid #334155; margin-bottom: 20px; }
    .logo {
      font-size: 1.4em;
      font-weight: 700;
      background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: 5px;
    }
    .tagline { font-size: 0.75em; color: #94a3b8; }
    .sidebar-section { padding: 20px; }
    .sidebar-item {
      display: flex; align-items: center; gap: 12px;
      padding: 12px 15px; margin-bottom: 8px; border-radius: 8px;
      color: #cbd5e1; text-decoration: none; transition: all 0.25s;
    }
    .sidebar-item:hover { background: rgba(6, 182, 212, 0.1); color: #06b6d4; }
    .sidebar-item.active {
      background: linear-gradient(90deg, rgba(6, 182, 212, 0.2) 0%, rgba(59, 130, 246, 0.2) 100%);
      color: #06b6d4; border-left: 3px solid #06b6d4; padding-left: 12px;
    }
    .main { margin-left: 280px; width: calc(100% - 280px); padding: 30px; }
    .hero {
      background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
      border: 1px solid #334155;
      border-radius: 14px;
      padding: 24px;
      margin-bottom: 22px;
    }
    .hero h1 {
      font-size: 1.7em;
      margin-bottom: 8px;
      background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    .hero p { color: #94a3b8; }
    .search-box {
      margin-top: 16px;
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 10px;
    }
    .search-box input {
      width: 100%;
      padding: 12px 14px;
      border-radius: 10px;
      border: 1px solid #334155;
      background: #0b1220;
      color: #e2e8f0;
      font-size: 0.98em;
    }
    .search-box button {
      padding: 12px 18px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
      color: #fff;
      font-weight: 600;
      cursor: pointer;
    }
    .loading-overlay {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 3000;
      align-items: center;
      justify-content: center;
      background: rgba(2, 6, 23, 0.78);
      backdrop-filter: blur(6px);
      padding: 20px;
    }
    .loading-overlay.show {
      display: flex;
    }
    .loading-card {
      width: min(100%, 480px);
      border-radius: 18px;
      padding: 28px;
      border: 1px solid #334155;
      background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
      box-shadow: 0 24px 80px rgba(0, 0, 0, 0.45);
      text-align: center;
    }
    .loading-spinner {
      width: 56px;
      height: 56px;
      border-radius: 50%;
      border: 4px solid rgba(148, 163, 184, 0.25);
      border-top-color: #06b6d4;
      margin: 0 auto 18px;
      animation: spin 0.85s linear infinite;
    }
    .loading-title {
      font-size: 1.1em;
      font-weight: 700;
      color: #e2e8f0;
      margin-bottom: 8px;
    }
    .loading-text {
      color: #94a3b8;
      font-size: 0.94em;
      line-height: 1.5;
    }
    .loading-overlay.invite .loading-spinner {
      border-top-color: #10b981;
    }
    @keyframes spin {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
    .flash {
      border-radius: 10px;
      padding: 12px 14px;
      margin-bottom: 16px;
      border: 1px solid transparent;
    }
    .flash.success {
      background: rgba(16, 185, 129, 0.15);
      border-color: rgba(16, 185, 129, 0.35);
      color: #6ee7b7;
    }
    .flash.error {
      background: rgba(239, 68, 68, 0.14);
      border-color: rgba(239, 68, 68, 0.35);
      color: #fca5a5;
    }
    .results {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 16px;
    }
    .card {
      background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
      border: 1px solid #334155;
      border-radius: 14px;
      padding: 18px;
    }
    .candidate-name { font-weight: 700; font-size: 1.15em; }
    .candidate-email { color: #06b6d4; font-size: 0.9em; margin-top: 4px; }
    .score-badge {
      margin-top: 10px;
      display: inline-block;
      background: rgba(16, 185, 129, 0.18);
      border: 1px solid rgba(16, 185, 129, 0.45);
      color: #6ee7b7;
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 0.84em;
      font-weight: 600;
    }
    .reason {
      margin-top: 10px;
      color: #cbd5e1;
      font-size: 0.92em;
      min-height: 44px;
    }
    .skills {
      margin-top: 12px;
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .skills span {
      font-size: 0.8em;
      padding: 4px 8px;
      border-radius: 999px;
      border: 1px solid #0e7490;
      color: #67e8f9;
      background: rgba(6, 182, 212, 0.12);
    }
    .recruit-form {
      margin-top: 14px;
      border-top: 1px solid #334155;
      padding-top: 14px;
      display: grid;
      gap: 8px;
    }
    .recruit-form input {
      padding: 10px 12px;
      border-radius: 8px;
      border: 1px solid #334155;
      background: #0b1220;
      color: #e2e8f0;
    }
    .recruit-form button {
      padding: 10px 12px;
      border: none;
      border-radius: 8px;
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: white;
      font-weight: 600;
      cursor: pointer;
    }
    .empty {
      margin-top: 16px;
      border-radius: 12px;
      border: 1px dashed #334155;
      color: #94a3b8;
      padding: 18px;
      background: rgba(15, 23, 42, 0.5);
    }
    @media (max-width: 768px) {
      .sidebar { display: none; }
      .main { margin-left: 0; width: 100%; padding: 16px; }
      .search-box { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">CV Manager</div>
      <div class="tagline">Gestion intelligente</div>
    </div>
    <div class="sidebar-section">
      <a href="dashboard.php" class="sidebar-item"><span>📊</span><span>Dashboard</span></a>
      <a href="upload.php" class="sidebar-item"><span>📤</span><span>Uploader CV</span></a>
      <a href="recruteur.php" class="sidebar-item active"><span>🧠</span><span>Assistant IA</span></a>
    </div>
  </aside>

  <main class="main">
    <?php if (is_array($flash)): ?>
      <div class="flash <?= h((string) $flash['type']) ?>"><?= h((string) $flash['text']) ?></div>
    <?php endif; ?>

    <section class="hero">
      <h1>Assistant Recruteur IA</h1>

            <form method="get" class="search-box" id="searchForm" data-loading-title="Analyse et scoring en cours" data-loading-text="Veuillez patienter pendant que l'IA analyse votre besoin et calcule les 3 meilleurs profils correspondants.">
        <input type="text" name="q" value="<?= h($query) ?>" placeholder="Decrivez le profil recherche..." required/>
        <button type="submit" id="analyzeBtn">Analyser et scorer</button>
      </form>
    </section>

    <?php if ($query === ''): ?>
      <div class="empty">Commencez par saisir une demande recruteur pour obtenir automatiquement les 3 meilleurs profils.</div>
    <?php elseif (count($ranked) === 0): ?>
      <div class="empty">Aucun resultat disponible. Verifiez que Ollama est lance, ou enrichissez la base de CV.</div>
    <?php else: ?>
      <section class="results">
        <?php foreach ($ranked as $row):
          $candidate = $row['candidate'];
        ?>
          <article class="card">
            <div class="candidate-name"><?= h((string) $candidate['nom']) ?></div>
            <div class="candidate-email"><?= h((string) $candidate['email']) ?></div>
            <div class="score-badge">Score IA: <?= h((string) $row['score']) ?>/100</div>
            <div class="reason"><?= h((string) $row['reason']) ?></div>

            <div class="skills">
              <?php foreach (array_slice($candidate['competences'], 0, 8) as $skill): ?>
                <span><?= h((string) $skill) ?></span>
              <?php endforeach; ?>
            </div>

            <form method="post" class="recruit-form invite-form" data-loading-title="Invitation en cours d'envoi" data-loading-text="Veuillez patienter pendant que l'email d'invitation est préparé et envoyé ">
              <input type="hidden" name="action" value="invite"/>
              <input type="hidden" name="q" value="<?= h($query) ?>"/>
              <input type="hidden" name="candidate_email" value="<?= h((string) $candidate['email']) ?>"/>
              <input type="hidden" name="candidate_name" value="<?= h((string) $candidate['nom']) ?>"/>
              <input type="datetime-local" name="interview_date" required/>
              <input type="text" name="location" placeholder="Localisation de l'entretien" required/>
              <button type="submit" class="invite-btn">inviter à un entretien </button>
            </form>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </main>

  <div class="loading-overlay" id="loadingOverlay" aria-hidden="true">
    <div class="loading-card" role="status" aria-live="polite">
      <div class="loading-spinner"></div>
      <div class="loading-title" id="loadingTitle">Analyse et scoring en cours</div>
      <div class="loading-text" id="loadingText">Veuillez patienter pendant que l'IA analyse votre besoin et calcule les 3 meilleurs profils correspondants.</div>
    </div>
  </div>

  <script>
    const searchForm = document.getElementById('searchForm');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const analyzeBtn = document.getElementById('analyzeBtn');
    const loadingTitle = document.getElementById('loadingTitle');
    const loadingText = document.getElementById('loadingText');

    function showLoading(form, button, inviteMode = false) {
      const title = form?.dataset.loadingTitle || 'Traitement en cours';
      const text = form?.dataset.loadingText || 'Veuillez patienter pendant le traitement.';
      loadingTitle.textContent = title;
      loadingText.textContent = text;
      loadingOverlay.classList.toggle('invite', inviteMode);
      loadingOverlay.classList.add('show');
      loadingOverlay.setAttribute('aria-hidden', 'false');
      if (button) {
        button.disabled = true;
        button.textContent = inviteMode ? 'Envoi en cours...' : 'Analyse en cours...';
      }
    }

    if (searchForm) {
      searchForm.addEventListener('submit', () => {
        showLoading(searchForm, analyzeBtn, false);
      });
    }

    document.querySelectorAll('.invite-form').forEach((form) => {
      form.addEventListener('submit', (event) => {
        const button = form.querySelector('.invite-btn');
        showLoading(form, button, true);
      });
    });
  </script>
</body>
</html>
