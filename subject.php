<?php
require_once 'config.php';

// Ensure tables exist
ensureTables();

// Get subject slug
$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    header('Location: home.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM subjects WHERE slug = ?");
$stmt->execute([$slug]);
$subject = $stmt->fetch();

if (!$subject) {
    header('Location: home.php');
    exit;
}

// Check Access (Teacher/Admin)
$currentUser = getCurrentUser();
$isTeacher = false;
if ($currentUser && ($currentUser['role'] === 'admin' || $currentUser['role'] === $slug)) {
    $isTeacher = true;
}

$subjectColor = $subject['color'] ?: '#2c5f7f';

// Load Themes
$stmt = $db->prepare("SELECT * FROM themes WHERE subject = ? ORDER BY order_num ASC, name ASC");
$stmt->execute([$slug]);
$customThemes = $stmt->fetchAll();

// Load Topics grouped by Theme
$allTopics = [];
foreach ($customThemes as $theme) {
    $stmt = $db->prepare("SELECT * FROM topics WHERE theme_id = ? ORDER BY order_num ASC, name ASC");
    $stmt->execute([$theme['id']]);
    $allTopics[$theme['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($subject['name']); ?> - HSGG</title>
    <style>
        /* Base Styles */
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

        /* Header */
        header {
            background: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg,
                    <?php echo htmlspecialchars($subjectColor); ?>
                    0%,
                    <?php echo htmlspecialchars(adjustBrightness($subjectColor, -30)); ?>
                    100%);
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

        /* Content Sections */
        .content {
            padding: 3rem 0;
        }

        .section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .section h2 {
            color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
        }

        /* Topics Grid */
        .topics {
            display: grid;
            gap: 1rem;
        }

        .topic {
            background: #f8f9fa;
            border-left: 4px solid
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            padding: 1rem 1.5rem;
            border-radius: 5px;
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
            display: block;
            margin-bottom: 10px;
        }

        /* Buttons */
        .download-btn {
            background:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            color: white;
            padding: 0.5rem 1.2rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-right: 10px;
            margin-bottom: 5px;
        }

        .download-btn:hover {
            opacity: 0.9;
        }

        .back-link {
            display: inline-block;
            margin-top: 2rem;
            color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Footer */
        footer {
            background: #2c5f7f;
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }

        /* Search */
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
            border-color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
        }

        /* Teacher Styles */
        .teacher-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 0.9rem;
        }

        .add-theme-btn {
            background: #4CAF50;
            color: white;
            padding: 12px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            margin-bottom: 20px;
            width: 100%;
            display: block;
            text-align: center;
            text-decoration: none;
        }

        .add-theme-btn:hover {
            background: #45a049;
        }

        .teacher-buttons {
            display: flex;
            gap: 5px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .teacher-btn {
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            text-decoration: none;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .teacher-btn:hover {
            opacity: 0.9;
        }

        .edit-btn {
            background: linear-gradient(135deg, #ff9800, #ff5722);
        }

        .theme-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .teacher-action-btn {
            background: #4CAF50;
            color: white;
            padding: 6px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.85rem;
            margin-left: 5px;
        }

        .teacher-action-btn:hover {
            background: #45a049;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
            border: 2px dashed #ddd;
            border-radius: 10px;
            margin: 2rem 0;
        }

        /* Mobile Adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            nav {
                flex-direction: column;
                text-align: center;
            }

            .logo {
                margin-bottom: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
                width: 100%;
            }

            .nav-links li {
                margin: 5px 0;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .teacher-buttons {
                flex-direction: column;
            }

            .teacher-btn {
                text-align: center;
            }

            .theme-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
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
            <h1><?php echo htmlspecialchars($subject['name']); ?></h1>
            <p><?php echo htmlspecialchars($subject['description']); ?></p>
            <?php if ($isTeacher): ?>
                <div class="teacher-badge">👨‍🏫 Sie sind als Lehrer angemeldet</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="content">
        <div class="container">
            <?php if ($isTeacher): ?>
                <a href="teacher.php?action=add_theme&subject=<?php echo $slug; ?>" class="add-theme-btn">
                    ➕ Neues Haupt-Theme hinzufügen
                </a>
            <?php endif; ?>

            <div id="search-container">
                <input type="text" id="searchInput" placeholder="🔍 Thema suchen...">
            </div>

            <?php if (!empty($customThemes)): ?>
                <?php foreach ($customThemes as $theme):
                    $themeTopics = $allTopics[$theme['id']] ?? [];
                    ?>
                    <div class="section">
                        <div class="theme-header">
                            <h2><?php echo htmlspecialchars($theme['name']); ?></h2>
                            <?php if ($isTeacher): ?>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <a href="teacher.php?action=add_topic&theme_id=<?php echo $theme['id']; ?>&subject=<?php echo $slug; ?>"
                                        class="teacher-action-btn">
                                        ➕ Topic hinzufügen
                                    </a>
                                    <form method="POST" action="teacher.php?action=delete_theme&subject=<?php echo $slug; ?>"
                                        onsubmit="return confirm('⚠️ ACHTUNG: Sind Sie sicher, dass Sie dieses Theme löschen wollen?\n\nDadurch werden ALLE Topics, Übungen und Dateien in diesem Theme UNWIDERRUFLICH gelöscht!');"
                                        style="display: inline;">
                                        <input type="hidden" name="theme_id" value="<?php echo $theme['id']; ?>">
                                        <button type="submit" class="teacher-action-btn" style="background: #dc3545;">🗑️ Theme
                                            löschen</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($themeTopics)): ?>
                            <div class="topics">
                                <?php foreach ($themeTopics as $topic):
                                    $topicSlug = 'custom-' . $topic['id'] . '-' . strtolower(preg_replace('/[^a-z0-9]+/', '-', $topic['name']));
                                    ?>
                                    <div class="topic">
                                        <span class="topic-title"><?php echo htmlspecialchars($topic['name']); ?></span>

                                        <a href="erklaerung.php?subject=<?php echo htmlspecialchars($slug); ?>&topic=<?php echo htmlspecialchars($topicSlug); ?>"
                                            class="download-btn">
                                            Zu den Erklärungen
                                        </a>

                                        <?php if ($isTeacher): ?>
                                            <div class="teacher-buttons">
                                                <a href="teacher_unified.php?subject=<?php echo $slug; ?>&topic_id=<?php echo $topic['id']; ?>"
                                                    class="teacher-btn edit-btn">
                                                    🛠️ Alles bearbeiten
                                                </a>
                                                <form method="POST" action="teacher.php?action=delete_topic&subject=<?php echo $slug; ?>"
                                                    onsubmit="return confirm('Sind Sie sicher, dass Sie dieses Topic löschen wollen?\nAlle Inhalte und Übungen darin gehen verloren.');"
                                                    style="display: inline;">
                                                    <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                                                    <button type="submit" class="teacher-btn"
                                                        style="background: #dc3545; border: none; cursor: pointer;">🗑️</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>Noch keine Topics in diesem Theme.</p>
                                <?php if ($isTeacher): ?>
                                    <p style="color: #888; margin-top: 10px;">Klicken Sie auf "Topic hinzufügen" oben, um den ersten
                                        Topic zu erstellen.</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php elseif ($isTeacher): ?>
                <div class="empty-state">
                    <h3 style="color: #666; margin-bottom: 1rem;">Noch keine eigenen Themes erstellt</h3>
                    <p style="color: #888; margin-bottom: 1rem;">Klicken Sie auf "Neues Haupt-Theme hinzufügen" um zu
                        beginnen.</p>
                </div>
            <?php endif; ?>

            <a href="home.php" class="back-link">← Zurück zur Startseite</a>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; 2025 HSGG. Alle Rechte vorbehalten.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                const sections = document.querySelectorAll('.section');

                searchInput.addEventListener('keyup', function (event) {
                    const searchText = event.target.value.toLowerCase();

                    sections.forEach(section => {
                        let hasVisibleTopics = false;
                        const sectionTopics = section.querySelectorAll('.topic');

                        sectionTopics.forEach(topic => {
                            const titleElement = topic.querySelector('.topic-title');
                            if (titleElement) {
                                const title = titleElement.innerText.toLowerCase();
                                if (title.includes(searchText)) {
                                    topic.style.display = 'block';
                                    hasVisibleTopics = true;
                                } else {
                                    topic.style.display = 'none';
                                }
                            }
                        });

                        section.style.display = hasVisibleTopics ? 'block' : 'none';
                    });
                });
            }
        });
    </script>
</body>

</html>