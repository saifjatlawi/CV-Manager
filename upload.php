<?php
// Handle PDF upload and trigger processing via Python script

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: text/html; charset=utf-8');
    ?><!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Uploader un CV</title>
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
        box-shadow: 4px 0 12px rgba(0,0,0,0.3);
      }

      .sidebar-header {
        padding: 0 20px 30px;
        border-bottom: 1px solid #334155;
        margin-bottom: 20px;
      }

      .logo {
        font-size: 1.4em;
        font-weight: 700;
        background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 5px;
      }

      .tagline {
        font-size: 0.75em;
        color: #94a3b8;
      }

      .sidebar-section {
        padding: 20px;
      }

      .sidebar-item {
        display: flex;
        align-items: center;
        padding: 12px 15px;
        margin-bottom: 8px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        color: #cbd5e1;
        text-decoration: none;
      }

      .sidebar-item:hover {
        background: rgba(6, 182, 212, 0.1);
        color: #06b6d4;
      }

      .sidebar-item.active {
        background: linear-gradient(90deg, rgba(6, 182, 212, 0.2) 0%, rgba(59, 130, 246, 0.2) 100%);
        color: #06b6d4;
        border-left: 3px solid #06b6d4;
        padding-left: 12px;
      }

      .sidebar-item-icon {
        margin-right: 12px;
        font-size: 1.2em;
      }

      .main {
        flex: 1;
        margin-left: 280px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
      }

      .upload-container {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border: 1px solid #334155;
        border-radius: 16px;
        padding: 50px;
        max-width: 600px;
        width: 100%;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
      }

      .upload-header {
        text-align: center;
        margin-bottom: 40px;
      }

      .upload-icon {
        font-size: 3em;
        margin-bottom: 15px;
      }

      .upload-title {
        font-size: 2em;
        font-weight: 700;
        margin-bottom: 8px;
        background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
      }

      .upload-description {
        color: #94a3b8;
        font-size: 0.95em;
      }

      .form-group {
        margin-bottom: 30px;
      }

      .info-box {
        background: rgba(6, 182, 212, 0.1);
        border: 1px solid #0e7490;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 30px;
        color: #06b6d4;
        font-size: 0.9em;
      }

      .file-drop-zone {
        position: relative;
        border: 2px dashed #475569;
        border-radius: 12px;
        padding: 40px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        background: rgba(15, 23, 42, 0.5);
      }

      .file-drop-zone:hover {
        border-color: #06b6d4;
        background: rgba(6, 182, 212, 0.05);
      }

      .file-drop-zone.active {
        border-color: #06b6d4;
        background: rgba(6, 182, 212, 0.1);
      }

      .file-drop-zone input[type="file"] {
        display: none;
      }

      .file-drop-text {
        color: #e2e8f0;
        font-weight: 600;
        font-size: 1em;
        margin-bottom: 8px;
      }

      .file-drop-hint {
        color: #94a3b8;
        font-size: 0.9em;
      }

      .file-name-display {
        margin-top: 15px;
        padding: 12px 16px;
        background: rgba(16, 185, 129, 0.1);
        border: 1px solid #059669;
        border-radius: 8px;
        color: #10b981;
        font-size: 0.9em;
        display: none;
      }

      .file-name-display.show {
        display: block;
      }

      .processing-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.78);
        backdrop-filter: blur(6px);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
      }

      .processing-overlay.show {
        display: flex;
      }

      .processing-card {
        width: min(100%, 460px);
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border: 1px solid #334155;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.45);
        text-align: center;
      }

      .processing-spinner {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        border: 4px solid rgba(148, 163, 184, 0.25);
        border-top-color: #06b6d4;
        margin: 0 auto 18px;
        animation: spin 0.9s linear infinite;
      }

      .processing-title {
        font-size: 1.15em;
        font-weight: 700;
        color: #e2e8f0;
        margin-bottom: 8px;
      }

      .processing-text {
        color: #94a3b8;
        font-size: 0.92em;
        line-height: 1.5;
      }

      @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
      }

      .button-group {
        display: flex;
        gap: 15px;
        margin-top: 30px;
      }

      button, .btn {
        flex: 1;
        padding: 14px 24px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        font-size: 1em;
        transition: all 0.3s;
        text-decoration: none;
        display: inline-block;
        text-align: center;
      }

      button[type="submit"] {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
      }

      button[type="submit"]:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
      }

      .btn-cancel {
        background: #334155;
        color: #e2e8f0;
        text-decoration: none;
      }

      .btn-cancel:hover {
        background: #475569;
        transform: translateY(-2px);
      }

      @media (max-width: 768px) {
        .sidebar {
          display: none;
        }
        .main {
          margin-left: 0;
        }
        .upload-container {
          padding: 30px;
        }
        .upload-title {
          font-size: 1.5em;
        }
        .button-group {
          flex-direction: column;
        }
      }

      ::-webkit-scrollbar {
        width: 8px;
      }
      ::-webkit-scrollbar-track {
        background: #0f172a;
      }
      ::-webkit-scrollbar-thumb {
        background: #475569;
        border-radius: 4px;
      }
    </style>
</head>
<body>
  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-header">
      <div class="logo">CV Manager</div>
      <div class="tagline">Gestion intelligente</div>
    </div>

    <div class="sidebar-section">
      <a href="dashboard.php" class="sidebar-item">
        <span class="sidebar-item-icon">📊</span>
        <span>Dashboard</span>
      </a>
      <a href="recruteur.php" class="sidebar-item">
        <span class="sidebar-item-icon">🧠</span>
        <span>Assistant IA</span>
      </a>
      <a href="upload.php" class="sidebar-item active">
        <span class="sidebar-item-icon">📤</span>
        <span>Uploader CV</span>
      </a>
    </div>
  </div>

  <!-- MAIN CONTENT -->
  <div class="main">
    <div class="upload-container">
      <div class="upload-header">
        <div class="upload-icon">📄</div>
        <h1 class="upload-title">Uploader un CV</h1>
        <p class="upload-description">Déposez votre fichier PDF pour l'analyser</p>
      </div>

      <div class="info-box">
        ℹ️ Formats acceptés: PDF • Taille max: 50 MB • Traitement automatique en arrière-plan
      </div>

      <form method="post" enctype="multipart/form-data" id="uploadForm">
        <div class="form-group">
          <div class="file-drop-zone" id="dropZone">
            <input type="file" name="cv" id="cvInput" accept="application/pdf" required/>
            <div class="file-drop-text">📁 Sélectionner ou glisser un fichier</div>
            <div class="file-drop-hint">Déposez votre CV au format PDF</div>
            <div class="file-name-display" id="fileName"></div>
          </div>
        </div>

        <div class="button-group">
          <button type="submit" id="submitBtn">Uploader et traiter</button>
          <a href="dashboard.php" class="btn btn-cancel">Annuler</a>
        </div>
      </form>
    </div>
  </div>

  <div class="processing-overlay" id="processingOverlay" aria-hidden="true">
    <div class="processing-card" role="status" aria-live="polite">
      <div class="processing-spinner"></div>
      <div class="processing-title">Traitement en cours</div>
      <div class="processing-text">Le fichier est en cours d'analyse. Veuillez patienter jusqu'à la fin du traitement avant la redirection vers le dashboard.</div>
    </div>
  </div>

  <script>
    const input = document.getElementById('cvInput');
    const dropZone = document.getElementById('dropZone');
    const fileDisplay = document.getElementById('fileName');
    const form = document.getElementById('uploadForm');
    const processingOverlay = document.getElementById('processingOverlay');
    const submitBtn = document.getElementById('submitBtn');
    const cancelBtn = document.querySelector('.btn-cancel');

    // File input change
    input.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (file) {
        fileDisplay.textContent = '✅ ' + file.name;
        fileDisplay.classList.add('show');
      }
    });

    // Drag and drop
    dropZone.addEventListener('dragover', (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropZone.classList.add('active');
    });

    dropZone.addEventListener('dragleave', (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropZone.classList.remove('active');
    });

    dropZone.addEventListener('drop', (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropZone.classList.remove('active');
      
      const files = e.dataTransfer.files;
      if (files.length > 0) {
        input.files = files;
        const event = new Event('change', { bubbles: true });
        input.dispatchEvent(event);
      }
    });

    // Submit form
    dropZone.addEventListener('click', () => input.click());

    form.addEventListener('submit', () => {
      processingOverlay.classList.add('show');
      processingOverlay.setAttribute('aria-hidden', 'false');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Traitement en cours...';
      cancelBtn.style.pointerEvents = 'none';
      cancelBtn.style.opacity = '0.6';
    });
  </script>
</body>
</html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo 'Erreur d\'upload.';
        exit;
    }

    $tmp = $_FILES['cv']['tmp_name'];
    $name = basename($_FILES['cv']['name']);
    $target = $uploadDir . '/' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);

    if (!move_uploaded_file($tmp, $target)) {
        http_response_code(500);
        echo 'Impossible de sauvegarder le fichier.';
        exit;
    }

    // Trigger Python processing and wait until it finishes.
    $python = escapeshellarg(__DIR__ . '/.venv/bin/python');
    $script = escapeshellarg(__DIR__ . '/main.py');
    $cmd = "$python $script " . escapeshellarg($target) . " 2>&1";
    $output = [];
    $exitCode = 0;
    exec($cmd, $output, $exitCode);

    if ($exitCode !== 0) {
      http_response_code(500);
      echo '<h1>Erreur de traitement</h1>';
      echo '<pre>' . htmlspecialchars(implode("\n", $output), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
      echo '<p><a href="upload.php">Retour à l\'upload</a></p>';
      exit;
    }

    header('Location: dashboard.php');
    exit;
}
