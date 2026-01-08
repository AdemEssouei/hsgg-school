<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$action = $_GET['action'] ?? '';
$subject = $_GET['subject'] ?? '';
$theme_id = $_GET['theme_id'] ?? 0;
$topic_id = $_GET['topic_id'] ?? 0;

// Check if user is teacher for this subject
if (!in_array($user['role'], ['admin', $subject])) {
    header('Location: home.php');
    exit;
}

$db = getDB();
$success = '';
$error = '';

// Handle different actions
switch ($action) {
    case 'add_theme':
        // Handle new theme creation
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $theme_name = trim($_POST['theme_name']);
            $order_num = (int) $_POST['order_num'] ?? 0;

            if (empty($theme_name)) {
                $error = 'Theme-Name wird benötigt!';
            } else {
                $stmt = $db->prepare("INSERT INTO themes (subject, name, order_num, teacher_email) VALUES (?, ?, ?, ?)");
                $stmt->execute([$subject, $theme_name, $order_num, $user['email']]);
                header("Location: subject.php?slug=" . $subject);
                exit;
            }
        }
        break;

    case 'add_topic':
        // Handle new topic creation
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $topic_name = trim($_POST['topic_name']);
            $order_num = (int) $_POST['order_num'] ?? 0;

            if (empty($topic_name)) {
                $error = 'Topic-Name wird benötigt!';
            } else {
                $stmt = $db->prepare("INSERT INTO topics (theme_id, name, order_num, teacher_email) VALUES (?, ?, ?, ?)");
                $stmt->execute([$theme_id, $topic_name, $order_num, $user['email']]);
                header("Location: subject.php?slug=" . $subject);
                exit;
            }
        }
        break;

    case 'delete_theme':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $theme_id = (int) ($_POST['theme_id'] ?? 0);
            if ($theme_id > 0) {
                // 1. Clean up files for ALL topics in this theme
                // Get all topics
                $stmt = $db->prepare("SELECT id FROM topics WHERE theme_id = ?");
                $stmt->execute([$theme_id]);
                $topics = $stmt->fetchAll(PDO::FETCH_COLUMN);

                if ($topics) {
                    $placeholders = str_repeat('?,', count($topics) - 1) . '?';

                    // delete images
                    $stmt = $db->prepare("SELECT image_path FROM content WHERE topic_id IN ($placeholders)");
                    $stmt->execute($topics);
                    while ($row = $stmt->fetch()) {
                        if ($row['image_path'] && file_exists($row['image_path'])) {
                            unlink($row['image_path']);
                        }
                    }

                    // delete PDFs
                    $stmt = $db->prepare("SELECT filepath FROM files WHERE topic_id IN ($placeholders)");
                    $stmt->execute($topics);
                    while ($row = $stmt->fetch()) {
                        if ($row['filepath'] && file_exists($row['filepath'])) {
                            unlink($row['filepath']);
                        }
                    }

                    // delete exercise images (if we added support for them later, good practice)
                }

                // 2. Delete Theme (Cascade will delete topics, content, files, exercises records)
                $stmt = $db->prepare("DELETE FROM themes WHERE id = ?");
                $stmt->execute([$theme_id]);
            }
            header("Location: subject.php?slug=" . $subject);
            exit;
        }
        break;

    case 'delete_topic':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $topic_id = (int) ($_POST['topic_id'] ?? 0);
            if ($topic_id > 0) {
                // 1. Clean up files
                // Image
                $stmt = $db->prepare("SELECT image_path FROM content WHERE topic_id = ?");
                $stmt->execute([$topic_id]);
                if ($row = $stmt->fetch()) {
                    if ($row['image_path'] && file_exists($row['image_path'])) {
                        unlink($row['image_path']);
                    }
                }
                // PDF
                $stmt = $db->prepare("SELECT filepath FROM files WHERE topic_id = ?");
                $stmt->execute([$topic_id]);
                if ($row = $stmt->fetch()) {
                    if ($row['filepath'] && file_exists($row['filepath'])) {
                        unlink($row['filepath']);
                    }
                }

                // 2. Delete Topic (Cascade deletes content, files, exercises)
                $stmt = $db->prepare("DELETE FROM topics WHERE id = ?");
                $stmt->execute([$topic_id]);
            }
            header("Location: subject.php?slug=" . $subject);
            exit;
        }
        break;

    default:
        // If no action but has topic_id, continue to content editing
        if ($topic_id > 0) {
            // Continue with original content editing
            break;
        } else {
            // If no valid action or topic_id, redirect to subject page
            header("Location: subject.php?slug=" . $subject);
            exit;
        }
}

// --- ORIGINAL CONTENT EDITING CODE STARTS HERE ---
if ($topic_id > 0 && ($action === '' || $action === 'edit')) {
    // Get topic info
    $stmt = $db->prepare("SELECT * FROM topics WHERE id = ?");
    $stmt->execute([$topic_id]);
    $topic = $stmt->fetch();

    if (!$topic) {
        die("Topic nicht gefunden");
    }

    // Handle form submission for content editing
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $delete_image = isset($_POST['delete_image']) ? true : false;

        // Initialize image path
        $image_path = null;

        // Check if content exists
        $stmt = $db->prepare("SELECT id, image_path FROM content WHERE topic_id = ?");
        $stmt->execute([$topic_id]);
        $existing = $stmt->fetch();

        // Handle image upload
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $image_file = $_FILES['image_file'];

            // Check if it's an image using multiple methods
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

            // Method 1: Try finfo_open (more reliable)
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $file_type = finfo_file($finfo, $image_file['tmp_name']);
                finfo_close($finfo);
            }
            // Method 2: Try mime_content_type (if available)
            elseif (function_exists('mime_content_type')) {
                $file_type = mime_content_type($image_file['tmp_name']);
            }
            // Method 3: Use browser-provided type (least reliable)
            else {
                $file_type = $image_file['type'];
            }

            // Additional check: verify extension
            $filename = basename($image_file['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (
                (in_array($file_type, $allowed_types) || in_array($ext, $allowed_extensions)) &&
                $image_file['size'] <= 5 * 1024 * 1024
            ) {
                // Create uploads/images directory if it doesn't exist
                if (!is_dir('uploads/images')) {
                    mkdir('uploads/images', 0777, true);
                }

                // Generate unique filename
                $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
                $image_path = 'uploads/images/' . time() . '_' . $safeFilename . '.' . $ext;

                if (move_uploaded_file($image_file['tmp_name'], $image_path)) {
                    // Delete old image if exists
                    if ($existing && $existing['image_path'] && file_exists($existing['image_path'])) {
                        unlink($existing['image_path']);
                    }
                }
            }
        } elseif ($delete_image && $existing && $existing['image_path']) {
            // Delete existing image if requested
            if (file_exists($existing['image_path'])) {
                unlink($existing['image_path']);
            }
            $image_path = null; // Clear image path
        } elseif ($existing && $existing['image_path']) {
            // Keep existing image if not deleted and no new upload
            $image_path = $existing['image_path'];
        }

        if ($existing) {
            // Update existing content
            if ($image_path === null && isset($_POST['clear_image'])) {
                // Clear image path
                $stmt = $db->prepare("UPDATE content SET tiif ($image_path === null && $delete_image) {tle = ?, content_text = ?, image_path = NULL WHERE topic_id = ?");
                $stmt->execute([$title, $content, $topic_id]);
            } else {
                $stmt = $db->prepare("UPDATE content SET title = ?, content_text = ?, image_path = ? WHERE topic_id = ?");
                $stmt->execute([$title, $content, $image_path, $topic_id]);
            }
        } else {
            // Insert new content
            $stmt = $db->prepare("INSERT INTO content (subject, topic_id, title, content_text, image_path, teacher_email) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$subject, $topic_id, $title, $content, $image_path, $user['email']]);
        }

        // Handle PDF upload separately (for exercises)
        if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === 0) {
            $file = $_FILES['pdf_file'];

            // Check if PDF
            $filename = basename($file['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if ($ext === 'pdf' && $file['size'] <= 5 * 1024 * 1024) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
                $filepath = 'uploads/' . time() . '_' . $safeFilename;

                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    // Delete old file if exists
                    $stmt = $db->prepare("DELETE FROM files WHERE topic_id = ?");
                    $stmt->execute([$topic_id]);

                    // Insert new file
                    $stmt = $db->prepare("INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$subject, $topic_id, $title . ' PDF', $filename, $filepath, $user['email']]);
                }
            }
        }

        header("Location: subject.php?slug=" . $subject);
        exit;
    }

    // Get existing content
    $stmt = $db->prepare("SELECT * FROM content WHERE topic_id = ?");
    $stmt->execute([$topic_id]);
    $content = $stmt->fetch();

    // Get existing PDF file
    $stmt = $db->prepare("SELECT * FROM files WHERE topic_id = ? LIMIT 1");
    $stmt->execute([$topic_id]);
    $pdf_file = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php
        if ($action === 'add_theme'):
            echo 'Neues Theme hinzufügen';
        elseif ($action === 'add_topic'):
            echo 'Neues Topic hinzufügen';
        else:
            echo 'Inhalt bearbeiten';
        endif;
        ?>
    </title>
    <style>
        /* Your existing CSS styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #2c5f7f;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }

        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
        }

        label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
            color: #555;
        }

        input[type="text"],
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            margin-bottom: 15px;
        }

        textarea {
            height: 200px;
            font-family: Arial, sans-serif;
            line-height: 1.6;
            resize: vertical;
        }

        .btn {
            background: #4CAF50;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background: #45a049;
        }

        .btn-secondary {
            background: #666;
        }

        .btn-secondary:hover {
            background: #555;
        }

        .btn-danger {
            background: #f44336;
        }

        .btn-danger:hover {
            background: #d32f2f;
        }

        .error {
            background: #ff4444;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .image-preview {
            margin: 15px 0;
            text-align: center;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 10px;
        }

        .current-image {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }

        .current-image img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 5px;
            margin-top: 10px;
        }

        .file-info {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .form-actions {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #eee;
            text-align: center;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }

        .form-col {
            flex: 1;
        }

        .hint {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($action === 'add_theme'): ?>
            <h1>➕ Neues Haupt-Theme hinzufügen</h1>
            <form method="POST">
                <div class="form-section">
                    <label for="theme_name">Theme-Name:</label>
                    <input type="text" id="theme_name" name="theme_name" required
                        placeholder="z.B. 'Grammatik' oder 'Geometrie'">

                    <label for="order_num">Reihenfolge:</label>
                    <input type="number" id="order_num" name="order_num" value="0" min="0">
                    <small class="hint">Niedrigere Zahlen erscheinen zuerst (0 = ganz oben)</small>
                </div>

                <div class="form-actions">
                    <a href="subject.php?slug=<?php echo $subject; ?>" class="btn btn-secondary">Abbrechen</a>
                    <button type="submit" class="btn">Theme erstellen</button>
                </div>
            </form>

        <?php elseif ($action === 'add_topic'): ?>
            <h1>➕ Neues Topic hinzufügen</h1>
            <form method="POST">
                <div class="form-section">
                    <label for="topic_name">Topic-Name:</label>
                    <input type="text" id="topic_name" name="topic_name" required
                        placeholder="z.B. 'Einführung in die Algebra'">

                    <label for="order_num">Reihenfolge:</label>
                    <input type="number" id="order_num" name="order_num" value="0" min="0">
                    <small class="hint">Niedrigere Zahlen erscheinen zuerst (0 = ganz oben)</small>
                </div>

                <div class="form-actions">
                    <a href="subject.php?slug=<?php echo $subject; ?>" class="btn btn-secondary">Abbrechen</a>
                    <button type="submit" class="btn">Topic erstellen</button>
                </div>
            </form>

        <?php else: ?>
            <!-- Original content editing form -->
            <h1>📝 Lerninhalt bearbeiten für: <?php echo htmlspecialchars($topic['name'] ?? ''); ?></h1>

            <form method="POST" enctype="multipart/form-data">

                <!-- Section 1: Basic Information -->
                <div class="form-section">
                    <h2>1. Titel und Beschreibung</h2>
                    <div class="form-row">
                        <div class="form-col">
                            <label for="title">Titel des Lerninhalts:</label>
                            <input type="text" id="title" name="title"
                                value="<?php echo htmlspecialchars($content['title'] ?? $topic['name']); ?>" required
                                placeholder="z.B. 'Einführung in die Algebra'">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-col">
                            <label for="content">Ausführliche Erklärung:</label>
                            <textarea id="content" name="content" required
                                placeholder="Hier die ausführliche Erklärung eingeben..."><?php echo htmlspecialchars($content['content_text'] ?? ''); ?></textarea>
                            <p class="hint">Sie können HTML-Tags verwenden für Formatierung: &lt;b&gt;, &lt;i&gt;,
                                &lt;u&gt;, &lt;br&gt;, &lt;p&gt;</p>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Image Upload -->
                <div class="form-section">
                    <h2>2. Bildmaterial hinzufügen (optional)</h2>

                    <?php if ($content && $content['image_path'] && file_exists($content['image_path'])): ?>
                        <div class="current-image">
                            <p><strong>Aktuelles Bild:</strong></p>
                            <img src="<?php echo htmlspecialchars($content['image_path']); ?>"
                                alt="<?php echo htmlspecialchars($content['title'] ?? 'Bild'); ?>">
                            <div class="checkbox-group">
                                <input type="checkbox" id="delete_image" name="delete_image" value="1">
                                <label for="delete_image">Aktuelles Bild löschen</label>
                            </div>
                        </div>
                        <p class="hint">Oder ein neues Bild hochladen:</p>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-col">
                            <label for="image_file">Bild auswählen:</label>
                            <input type="file" id="image_file" name="image_file" accept="image/*">
                            <p class="hint">Unterstützte Formate: JPG, PNG, GIF, WebP (max. 5MB)</p>
                        </div>
                    </div>

                    <div class="image-preview" id="imagePreview">
                        <!-- Image preview will appear here -->
                    </div>
                </div>

                <!-- Section 3: PDF Upload (for exercises) -->
                <div class="form-section">
                    <h2>3. Übungs-PDF hinzufügen (optional)</h2>

                    <?php if ($pdf_file): ?>
                        <div class="file-info">
                            <div>
                                <p><strong>Aktuelle PDF-Datei:</strong> <?php echo htmlspecialchars($pdf_file['filename']); ?>
                                </p>
                                <p><small>Hochgeladen am:
                                        <?php echo date('d.m.Y H:i', strtotime($pdf_file['uploaded_at'])); ?></small></p>
                            </div>
                            <a href="<?php echo htmlspecialchars($pdf_file['filepath']); ?>" target="_blank"
                                class="btn btn-secondary">Ansehen</a>
                        </div>
                        <p class="hint">Neue Datei hochladen, um die aktuelle zu ersetzen:</p>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-col">
                            <label for="pdf_file">PDF-Datei auswählen:</label>
                            <input type="file" id="pdf_file" name="pdf_file" accept=".pdf">
                            <p class="hint">Nur PDF-Dateien (max. 5MB)</p>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <a href="subject.php?slug=<?php echo $subject; ?>" class="btn btn-secondary">Abbrechen</a>
                    <button type="submit" class="btn">Inhalt speichern</button>
                </div>
            </form>

            <script>
                // Image preview functionality
                document.getElementById('image_file').addEventListener('change', function (e) {
                    const preview = document.getElementById('imagePreview');
                    preview.innerHTML = '';

                    if (this.files && this.files[0]) {
                        const reader = new FileReader();

                        reader.onload = function (e) {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            preview.appendChild(img);

                            const info = document.createElement('p');
                            info.textContent = 'Vorschau: ' + e.target.result.substring(0, 50) + '...';
                            info.style.color = '#666';
                            info.style.fontSize = '0.9rem';
                            preview.appendChild(info);
                        }

                        reader.readAsDataURL(this.files[0]);
                    }
                });

                // Auto-expand textarea
                document.getElementById('content').addEventListener('input', function () {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });

                // Initialize textarea height
                window.addEventListener('load', function () {
                    const textarea = document.getElementById('content');
                    textarea.style.height = 'auto';
                    textarea.style.height = (textarea.scrollHeight) + 'px';
                });
            </script>
        <?php endif; ?>
    </div>
</body>

</html>