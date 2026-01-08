<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$subject = $_GET['subject'] ?? '';
$topic_id = $_GET['topic_id'] ?? 0;

// Debug: Check what values we're getting
// echo "<!-- DEBUG: Subject: $subject -->";
// echo "<!-- DEBUG: Topic ID: $topic_id -->";
// echo "<!-- DEBUG: User role: " . $user['role'] . " -->";

// Check if user is teacher for this subject
if (!in_array($user['role'], ['admin', $subject])) {
    // echo "<!-- DEBUG: User not authorized for subject $subject -->";
    header('Location: home.php');
    exit;
}

$db = getDB();

// Get topic info
$stmt = $db->prepare("SELECT * FROM topics WHERE id = ?");
$stmt->execute([$topic_id]);
$topic = $stmt->fetch();

if (!$topic) {
    // Show helpful error instead of just dying
    echo "<!DOCTYPE html>
    <html lang='de'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Fehler - Thema nicht gefunden</title>
        <style>
            body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 50px; text-align: center; }
            .error-box { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
            h1 { color: #f44336; }
            .btn { background: #4CAF50; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; display: inline-block; margin: 10px; }
        </style>
    </head>
    <body>
    <div class='error-box'>
        <h1>⚠️ Thema nicht gefunden</h1>
        <p>Das Thema mit der ID <strong>$topic_id</strong> existiert nicht in der Datenbank.</p>
        <p>Mögliche Gründe:</p>
        <ul style='text-align: left; margin: 20px 0;'>
            <li>Das Thema wurde gelöscht</li>
            <li>Falsche Thema-ID wurde übergeben</li>
            <li>Datenbankproblem</li>
        </ul>
        <p><a href='subject.php?slug=$subject' class='btn'>Zurück zum Fach</a></p>
    </div>
    </body>
    </html>";
    exit;
}

// Debug: Show topic info
// echo "<!-- DEBUG: Topic found: " . htmlspecialchars($topic['name']) . " -->";

// Handle form submission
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

        // Check if it's an image
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($image_file['tmp_name']);

        if (in_array($file_type, $allowed_types) && $image_file['size'] <= 5 * 1024 * 1024) { // 5MB max
            // Create uploads directory if it doesn't exist
            if (!is_dir('uploads/images')) {
                mkdir('uploads/images', 0777, true);
            }

            // Generate unique filename
            $filename = basename($image_file['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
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
            $stmt = $db->prepare("UPDATE content SET title = ?, content_text = ?, image_path = NULL WHERE topic_id = ?");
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

        if ($ext === 'pdf' && $file['size'] <= 5 * 1024 * 1024) { // 5MB max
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
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inhalt bearbeiten</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c5f7f;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
        }
        input[type="text"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        textarea {
            height: 200px;
        }
        .btn {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
        }
        .btn-secondary {
            background: #666;
        }
        .image-preview {
            margin: 15px 0;
            text-align: center;
        }
        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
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
            max-height: 150px;
            border-radius: 5px;
            margin-top: 10px;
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
    </style>
</head>
<body>
<div class="container">
    <h1>📝 Inhalt bearbeiten für: <?php echo htmlspecialchars($topic['name']); ?></h1>

    <form method="POST" enctype="multipart/form-data">
        <div>
            <label for="title">Titel:</label>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($content['title'] ?? $topic['name']); ?>" required>
        </div>

        <div>
            <label for="content">Inhalt (HTML erlaubt):</label>
            <textarea id="content" name="content" required><?php echo htmlspecialchars($content['content_text'] ?? ''); ?></textarea>
        </div>

        <div>
            <label for="image_file">Bild (optional):</label>
            <input type="file" id="image_file" name="image_file" accept="image/*">
            <small>Unterstützte Formate: JPG, PNG, GIF, WebP (max. 5MB)</small>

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
            <?php endif; ?>

            <div class="image-preview" id="imagePreview">
                <!-- Image preview will appear here -->
            </div>
        </div>

        <div>
            <label for="pdf_file">PDF Datei (optional):</label>
            <input type="file" id="pdf_file" name="pdf_file" accept=".pdf">
            <small>Maximal 5MB</small>

            <?php if ($pdf_file): ?>
                <div style="background: #e3f2fd; padding: 10px; border-radius: 5px; margin: 10px 0;">
                    <p><strong>Aktuelle PDF-Datei:</strong> <?php echo htmlspecialchars($pdf_file['filename']); ?></p>
                    <p><small>Hochgeladen am: <?php echo date('d.m.Y H:i', strtotime($pdf_file['uploaded_at'])); ?></small></p>
                </div>
            <?php endif; ?>
        </div>

        <div style="margin-top: 20px;">
            <a href="subject.php?slug=<?php echo $subject; ?>" class="btn btn-secondary">Zurück</a>
            <button type="submit" class="btn">Speichern</button>
        </div>
    </form>
</div>

<script>
    // Image preview functionality
    document.getElementById('image_file').addEventListener('change', function(e) {
        const preview = document.getElementById('imagePreview');
        preview.innerHTML = '';

        if (this.files && this.files[0]) {
            const reader = new FileReader();

            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                preview.appendChild(img);
            }

            reader.readAsDataURL(this.files[0]);
        }
    });
</script>
</body>
</html>
