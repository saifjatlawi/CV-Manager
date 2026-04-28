<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform">

  <xsl:param name="skill_filter" select="''"/>

  <xsl:template match="/">
    <html>
      <head>
        <meta charset="utf-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
        <title>Candidats — Plateforme de Gestion CV</title>
        <style>
          * { margin: 0; padding: 0; box-sizing: border-box; }
          
          body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
          }

          /* ─── SIDEBAR ─── */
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
            margin-bottom: 10px;
          }

          .sidebar-section-title {
            font-size: 0.7em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin-bottom: 15px;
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

          /* ─── MAIN CONTENT ─── */
          .main {
            flex: 1;
            margin-left: 280px;
            display: flex;
            flex-direction: column;
          }

          /* ─── TOP BAR ─── */
          .topbar {
            background: linear-gradient(90deg, #1e293b 0%, #1a1f35 100%);
            border-bottom: 1px solid #334155;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            position: sticky;
            top: 0;
            z-index: 100;
          }

          .search-bar {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 500px;
          }

          .search-bar form {
            display: flex;
            gap: 10px;
            width: 100%;
          }

          .search-bar input {
            flex: 1;
            padding: 10px 16px;
            background: #0f172a;
            border: 1px solid #475569;
            border-radius: 8px;
            color: #e2e8f0;
            font-size: 0.95em;
            transition: all 0.3s;
          }

          .search-bar input::placeholder {
            color: #64748b;
          }

          .search-bar input:focus {
            outline: none;
            border-color: #06b6d4;
            box-shadow: 0 0 0 3px rgba(6, 182, 212, 0.1);
            background: #0f172a;
          }

          .search-bar button {
            padding: 10px 20px;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
          }

          .search-bar button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(6, 182, 212, 0.3);
          }

          .topbar-actions {
            display: flex;
            gap: 15px;
          }

          .btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.95em;
          }

          .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(6, 182, 212, 0.3);
          }

          .btn-upload {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
          }

          .btn-upload:hover {
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
          }

          /* ─── CONTENT AREA ─── */
          .content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
          }

          .page-header {
            margin-bottom: 30px;
          }

          .page-title {
            font-size: 2em;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
          }

          .page-description {
            color: #94a3b8;
            font-size: 0.95em;
          }

          /* ─── STATS GRID ─── */
          .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
          }

          .stat-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
          }

          .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #06b6d4 0%, #3b82f6 100%);
          }

          .stat-card:hover {
            border-color: #475569;
            background: linear-gradient(135deg, #1e293b 0%, #1a1f35 100%);
            transform: translateY(-4px);
          }

          .stat-label {
            color: #94a3b8;
            font-size: 0.85em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
          }

          .stat-value {
            font-size: 2.2em;
            font-weight: 700;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
          }

          /* ─── CANDIDATES GRID ─── */
          .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 24px;
          }

          .candidate-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 24px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
          }

          .candidate-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s;
            pointer-events: none;
          }

          .candidate-card:hover::before {
            opacity: 1;
          }

          .candidate-card:hover {
            border-color: #475569;
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(6, 182, 212, 0.2);
          }

          .candidate-card > * {
            position: relative;
            z-index: 1;
          }

          .candidate-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
          }

          .candidate-name {
            font-size: 1.3em;
            font-weight: 700;
            color: #e2e8f0;
          }

          .candidate-email {
            color: #06b6d4;
            font-size: 0.85em;
            word-break: break-all;
            margin-top: 6px;
          }

          .candidate-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 16px 0;
            padding: 16px 0;
            border-top: 1px solid #334155;
            border-bottom: 1px solid #334155;
          }

          .stat-mini {
            text-align: center;
          }

          .stat-mini-value {
            display: block;
            font-size: 1.5em;
            font-weight: 700;
            color: #3b82f6;
          }

          .stat-mini-label {
            display: block;
            font-size: 0.8em;
            color: #94a3b8;
            margin-top: 4px;
          }

          .skills-section {
            margin-top: 16px;
          }

          .skills-label {
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 10px;
            display: block;
          }

          .skills-container {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
          }

          .skill-badge {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(135deg, #06b6d41a 0%, #3b82f61a 100%);
            color: #06b6d4;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
            border: 1px solid #0e7490;
            transition: all 0.3s;
          }

          .skill-badge:hover {
            background: linear-gradient(135deg, #06b6d433 0%, #3b82f633 100%);
            border-color: #06b6d4;
          }

          /* ─── EMPTY STATE ─── */
          .empty-state {
            text-align: center;
            padding: 60px 30px;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid #334155;
            border-radius: 12px;
          }

          .empty-state h2 {
            font-size: 1.5em;
            color: #e2e8f0;
            margin-bottom: 12px;
          }

          .empty-state p {
            color: #94a3b8;
            margin-bottom: 20px;
          }

          /* ─── RESPONSIVE ─── */
          @media (max-width: 1024px) {
            .sidebar {
              width: 240px;
            }
            .main {
              margin-left: 240px;
            }
          }

          @media (max-width: 768px) {
            .sidebar {
              position: fixed;
              left: -280px;
              width: 280px;
              height: 100vh;
              z-index: 1000;
              transition: left 0.3s;
            }
            .sidebar.open {
              left: 0;
            }
            .main {
              margin-left: 0;
            }
            .topbar {
              padding: 15px 20px;
            }
            .search-bar {
              max-width: none;
            }
            .candidates-grid {
              grid-template-columns: 1fr;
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
          ::-webkit-scrollbar-thumb:hover {
            background: #64748b;
          }
        </style>
      </head>
      <body>
        <!-- SIDEBAR -->
        <div class="sidebar">
          <div class="sidebar-header">
            <div class="logo">CV Manager</div>
            <div class="tagline">Faciliter les procédures des recrutement en un simple clic ! </div>
          </div>

          <div class="sidebar-section">
            <div class="sidebar-section-title">Navigation</div>
            <a href="dashboard.php" class="sidebar-item active">
              <span class="sidebar-item-icon">📊</span>
              <span>Dashboard</span>
            </a>
            <a href="recruteur.php" class="sidebar-item">
              <span class="sidebar-item-icon">🧠</span>
              <span>Assistant IA</span>
            </a>
            <a href="upload.php" class="sidebar-item">
              <span class="sidebar-item-icon">📤</span>
              <span>Uploader CV</span>
            </a>
          </div>

          <div class="sidebar-section">
            <div class="sidebar-section-title">Filtres</div>
            <form method="get" action="dashboard.php" style="padding: 0 15px;">
              <input type="text" name="skill" placeholder="Chercher une compétence..." value="{$skill_filter}" 
                     style="width: 100%; padding: 8px 12px; background: #0f172a; border: 1px solid #334155; border-radius: 6px; color: #e2e8f0; font-size: 0.9em; margin-bottom: 10px;"/>
              <button type="submit" style="width: 100%; padding: 8px 12px; background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%); border: none; border-radius: 6px; color: white; font-weight: 600; cursor: pointer;">
                Rechercher
              </button>
            </form>
          </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
          <!-- TOP BAR -->
          <div class="topbar">
            <div class="search-bar">
              <form method="get" action="dashboard.php" style="display: flex; gap: 10px; width: 100%;">
                <input type="text" name="skill" placeholder="Filtrer par compétence..." value="{$skill_filter}"/>
                <button type="submit">Filtrer</button>
              </form>
            </div>
            <div class="topbar-actions">
              <a href="recruteur.php" class="btn">
                <span>🧠</span>
                <span>Recherche IA</span>
              </a>
              <a href="upload.php" class="btn btn-upload">
                <span>➕</span>
                <span>Uploader CV</span>
              </a>
            </div>
          </div>

          <!-- CONTENT -->
          <div class="content">
            <div class="page-header">
              <h1 class="page-title">Candidats</h1>
              <p class="page-description">Gestion complète de votre base de candidats</p>
            </div>

            <xsl:if test="count(candidats/candidat) &gt; 0">
              <div class="stats-grid">
                <div class="stat-card">
                  <div class="stat-label">Total candidats</div>
                  <div class="stat-value"><xsl:value-of select="count(candidats/candidat)"/></div>
                </div>
                <xsl:if test="$skill_filter != ''">
                  <div class="stat-card">
                    <div class="stat-label">Résultats trouvés</div>
                    <div class="stat-value"><xsl:value-of select="count(candidats/candidat[competences/competence[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), translate($skill_filter, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'))]])"/></div>
                  </div>
                </xsl:if>
                <div class="stat-card">
                  <div class="stat-label">Compétences totales</div>
                  <div class="stat-value"><xsl:value-of select="count(candidats/candidat/competences/competence)"/></div>
                </div>
              </div>
            </xsl:if>

            <xsl:choose>
              <xsl:when test="count(candidats/candidat) = 0">
                <div class="empty-state">
                  <h2>Aucun candidat disponible</h2>
                  <p>Commencez par uploader des CV pour remplir votre base de données.</p>
                  <a href="upload.php" class="btn">Uploader un premier CV</a>
                </div>
              </xsl:when>
              <xsl:otherwise>
                <div class="candidates-grid">
                  <xsl:for-each select="candidats/candidat">
                    <xsl:variable name="hasSkill" select="count(competences/competence[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), translate($skill_filter, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'))]) &gt; 0" />
                    <xsl:if test="$skill_filter = '' or $hasSkill">
                      <div class="candidate-card">
                        <div class="candidate-header">
                          <div>
                            <div class="candidate-name"><xsl:value-of select="nom"/></div>
                            <div class="candidate-email">📧 <xsl:value-of select="email"/></div>
                          </div>
                        </div>

                        <div class="candidate-stats">
                          <div class="stat-mini">
                            <span class="stat-mini-value"><xsl:value-of select="count(experiences/experience)"/></span>
                            <span class="stat-mini-label">Expériences</span>
                          </div>
                          <div class="stat-mini">
                            <span class="stat-mini-value"><xsl:value-of select="count(formations/formation)"/></span>
                            <span class="stat-mini-label">Formations</span>
                          </div>
                        </div>

                        <xsl:if test="competences/competence">
                          <div class="skills-section">
                            <span class="skills-label">Compétences</span>
                            <div class="skills-container">
                              <xsl:for-each select="competences/competence">
                                <span class="skill-badge"><xsl:value-of select="."/></span>
                              </xsl:for-each>
                            </div>
                          </div>
                        </xsl:if>
                      </div>
                    </xsl:if>
                  </xsl:for-each>
                </div>
              </xsl:otherwise>
            </xsl:choose>
          </div>
        </div>
      </body>
    </html>
  </xsl:template>

</xsl:stylesheet>
