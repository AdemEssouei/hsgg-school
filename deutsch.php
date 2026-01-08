 <?php
require_once 'config.php';

// Alle Deutsch-Dateien aus der Datenbank laden
$db = getDB();
$stmt = $db->prepare("SELECT * FROM files WHERE subject = 'deutsch' ORDER BY uploaded_at DESC");
$stmt->execute();
$files = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deutsch - HSGG</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            color: #333;
            line-height: 1.6;
            background: #f5f7fa;
        }
        header {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.25rem;
            font-weight: bold;
            color: #2c5f7f;
        }
        .logo-img {
            height: 50px;
            width: auto;
        }
        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }
        .nav-links a {
            text-decoration: none;
            color: #666;
            transition: color 0.3s;
        }
        .nav-links a:hover {
            color: #2c5f7f;
        }
        .hero {
            background: linear-gradient(135deg, #c0392b 0%, #8e2a1f 100%);
            color: white;
            padding: 3rem 0;
            text-align: center;
        }
        .hero h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        .hero p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        .content {
            padding: 3rem 0;
        }
        .section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .section h2 {
            color: #c0392b;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid #c0392b;
        }
        .topics {
            display: grid;
            gap: 1rem;
        }
        .topic {
            background: #f8f9fa;
            border-left: 4px solid #c0392b;
            padding: 1rem 1.5rem;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        .topic:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        .topic-title {
            font-weight: 500;
            color: #333;
            font-size: 1.1rem;
        }
        .topic-meta {
            font-size: 0.85rem;
            color: #666;
            margin-top: 0.25rem;
        }
        .download-btn {
            background: #c0392b;
            color: white;
            padding: 0.5rem 1.2rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .download-btn:hover {
            background: #8e2a1f;
        }
        .back-link {
            display: inline-block;
            margin-top: 2rem;
            color: #c0392b;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .no-files {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        footer {
            background: #2c5f7f;
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }

        /* Search bar */
        #search-container {
            margin-bottom: 2rem;
        }
        #searchInput {
            width: 100%;
            padding: 1rem;
            font-size: 1.1rem;
            border: 2px solid #ddd;
            border-radius: 10px;
            outline: none;
            transition: border-color 0.3s;
        }
        #searchInput:focus {
            border-color: #c0392b;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            .topic {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
<header>
    <nav class="container">
        <div class="logo">
            <img src="images/HSGG-Logo.png" alt="HSGG Logo" class="logo-img">
            <span>HSGG</span>
        </div>
        <ul class="nav-links">
            <li><a href="home.php">Startseite</a></li>
            <li><a href="home.php#about">Über uns</a></li>
            <li><a href="home.php#programs">Fächer</a></li>
            <li><a href="home.php#contact">Kontakt</a></li>
        </ul>
    </nav>
</header>

<section class="hero">
    <div class="container">
        <h1>📚 Deutsch</h1>
        <p>Alle Themen und Übungsblätter zum Download</p>
    </div>
</section>

<section class="content">
    <div class="container">

        <!-- Suchfeld -->
        <div id="search-container">
            <input type="text" id="searchInput" placeholder="🔍 Thema suchen...">
        </div>

        <!-- Thema 1: Rechtschreibung -->
        <div class="section">
            <h2>1. Rechtschreibung</h2>
            <div class="topics">
                <div class="topic">
                    <span class="topic-title">1.1 Groß- und Kleinschreibung</span>
                    <a href="erklaerungen_Deutsch/gross-und-kleinschreibung.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">1.2 s, ss oder ß?</span>
                    <a href="erklaerungen_Deutsch/s-ss-oder-sz.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">1.3 Doppelkonsonanten</span>
                    <a href="erklaerungen_Deutsch/doppelkonsonanten.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
            </div>
        </div>

        <!-- Thema 2: Grammatik -->
        <div class="section">
            <h2>2. Grammatik</h2>
            <div class="topics">
                <div class="topic">
                    <span class="topic-title">2.1 Wortarten</span>
                    <a href="erklaerungen_Deutsch/wortarten.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">2.2 Zeitformen</span>
                    <a href="erklaerungen_Deutsch/zeitformen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">2.3 Die vier Fälle</span>
                    <a href="erklaerungen_Deutsch/vier-faelle.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">2.4 Satzbau und Satzglieder</span>
                    <a href="erklaerungen_Deutsch/satzbau-und-satzglieder.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
            </div>
        </div>

        <!-- Thema 3: Texte verstehen -->
        <div class="section">
            <h2>3. Texte verstehen</h2>
            <div class="topics">
                <div class="topic">
                    <span class="topic-title">3.1 Lesetechniken</span>
                    <a href="erklaerungen_Deutsch/lesetechniken.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">3.2 Textarten erkennen</span>
                    <a href="erklaerungen_Deutsch/textarten-erkennen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">3.3 Sachtexte analysieren</span>
                    <a href="erklaerungen_Deutsch/sachtexte-analysieren.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
            </div>
        </div>

        <!-- Thema 4: Aufsätze schreiben -->
        <div class="section">
            <h2>4. Aufsätze schreiben</h2>
            <div class="topics">
                <div class="topic">
                    <span class="topic-title">4.1 Erzählungen</span>
                    <a href="erklaerungen_Deutsch/erzaehlungen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">4.2 Berichte</span>
                    <a href="erklaerungen_Deutsch/berichte.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">4.3 Beschreibungen</span>
                    <a href="erklaerungen_Deutsch/beschreibungen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">4.4 Argumentationen</span>
                    <a href="erklaerungen_Deutsch/argumentationen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
            </div>
        </div>

        <!-- Thema 5: Literatur -->
        <div class="section">
            <h2>5. Literatur</h2>
            <div class="topics">
                <div class="topic">
                    <span class="topic-title">5.1 Gedichte verstehen</span>
                    <a href="erklaerungen_Deutsch/gedichte-verstehen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">5.2 Kurzgeschichten</span>
                    <a href="erklaerungen_Deutsch/kurzgeschichten.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
                <div class="topic">
                    <span class="topic-title">5.3 Fabeln und Märchen</span>
                    <a href="erklaerungen_Deutsch/fabeln-und-maerchen.html" class="download-btn">
                        Zu den Erklärungen
                    </a>
                </div>
            </div>
        </div>

        <!-- Dynamischer Bereich -->
        <div class="section">
            <h2>Deutsch Materialien (hochgeladen)</h2>

            <?php if (empty($files)): ?>
                <div class="no-files">
                    <p>Noch keine Dateien hochgeladen.</p>
                </div>
            <?php else: ?>
                <div class="topics">
                    <?php foreach ($files as $file): ?>
                        <div class="topic">
                            <div>
                                <div class="topic-title">
                                    <?php echo htmlspecialchars($file['title']); ?>
                                </div>
                                <div class="topic-meta">
                                    📄 <?php echo htmlspecialchars($file['filename']); ?> •
                                    Hochgeladen am <?php echo date('d.m.Y', strtotime($file['uploaded_at'])); ?>
                                </div>
                            </div>
                            <a href="download.php?file=<?php echo urlencode($file['filepath']); ?>&name=<?php echo urlencode($file['filename']); ?>" class="download-btn">
                                📥 Herunterladen
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <a href="home.php" class="back-link">← Zurück zur Startseite</a>
    </div>
</section>

<footer>
    <div class="container">
        <p>&copy; 2025 HSGG. Alle Rechte vorbehalten.</p>
    </div>
</footer>

<script src="search.js"></script>
</body>
</html>
