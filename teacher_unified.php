<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$subject = $_GET['subject'] ?? '';
$topic_id = $_GET['topic_id'] ?? 0;

// Access Control: Teacher for valid subject or Admin
if (!in_array($user['role'], ['admin', $subject])) {
    header('Location: home.php');
    exit;
}

$db = getDB();

// Fetch Topic
$stmt = $db->prepare("SELECT * FROM topics WHERE id = ?");
$stmt->execute([$topic_id]);
$topic = $stmt->fetch();

if (!$topic) {
    die("Topic nicht gefunden");
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- SAVE CONTENT (Title, Text, Image, PDF) ---
    if ($action === 'save_content') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $image_path = null;

        // Check for existing content
        $stmt = $db->prepare("SELECT id, image_path FROM content WHERE topic_id = ?");
        $stmt->execute([$topic_id]);
        $existing_content = $stmt->fetch();

        // Image Upload Handling
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $image_file = $_FILES['image_file'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            // Validate Mime Type
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $file_type = finfo_file($finfo, $image_file['tmp_name']);
                finfo_close($finfo);
            } elseif (function_exists('mime_content_type')) {
                $file_type = mime_content_type($image_file['tmp_name']);
            } else {
                $file_type = $image_file['type']; // Fallback
            }

            $filename = basename($image_file['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if ((in_array($file_type, $allowed_types) || in_array($ext, $allowed_extensions)) && $image_file['size'] <= 5 * 1024 * 1024) {
                if (!is_dir('uploads/images'))
                    mkdir('uploads/images', 0777, true);

                $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
                $image_path = 'uploads/images/' . time() . '_' . $safeFilename . '.' . $ext;

                if (move_uploaded_file($image_file['tmp_name'], $image_path)) {
                    // Delete old image if exists
                    if ($existing_content && $existing_content['image_path'] && file_exists($existing_content['image_path'])) {
                        unlink($existing_content['image_path']);
                    }
                }
            }
        } elseif (isset($_POST['delete_image']) && $_POST['delete_image'] == '1') {
            if ($existing_content && $existing_content['image_path']) {
                if (file_exists($existing_content['image_path']))
                    unlink($existing_content['image_path']);
                $image_path = null;
            }
        } elseif ($existing_content && $existing_content['image_path']) {
            $image_path = $existing_content['image_path'];
        }

        // Save or Update Content
        if ($existing_content) {
            $stmt = $db->prepare("UPDATE content SET title = ?, content_text = ?, image_path = ? WHERE topic_id = ?");
            $stmt->execute([$title, $content, $image_path, $topic_id]);
        } else {
            $stmt = $db->prepare("INSERT INTO content (subject, topic_id, title, content_text, image_path, teacher_email) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$subject, $topic_id, $title, $content, $image_path, $user['email']]);
        }

        // PDF Upload Handling
        if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === 0) {
            $file = $_FILES['pdf_file'];
            $filename = basename($file['name']);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if ($ext === 'pdf' && $file['size'] <= 5 * 1024 * 1024) {
                if (!is_dir('uploads'))
                    mkdir('uploads', 0777, true);

                $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
                $filepath = 'uploads/' . time() . '_' . $safeFilename;

                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    // Remove existing PDF for this topic
                    $stmt = $db->prepare("SELECT id FROM files WHERE topic_id = ?");
                    $stmt->execute([$topic_id]);
                    if ($stmt->fetch()) {
                        $stmt = $db->prepare("DELETE FROM files WHERE topic_id = ?");
                        $stmt->execute([$topic_id]);
                    }

                    // Insert new PDF record
                    $stmt = $db->prepare("INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$subject, $topic_id, $title . ' PDF', $filename, $filepath, $user['email']]);
                }
            }
        }

        header("Location: teacher_unified.php?subject=$subject&topic_id=$topic_id&msg=content_saved");
        exit;
    }

    // --- SAVE EXERCISE ---
    elseif ($action === 'save_exercise') {
        $ex_id = !empty($_POST['exercise_id']) ? (int) $_POST['exercise_id'] : 0;
        $ex_type = trim($_POST['type'] ?? 'multiple_choice');
        $question = trim($_POST['question'] ?? '');
        $option_a = trim($_POST['option_a'] ?? '');
        $option_b = trim($_POST['option_b'] ?? '');
        $option_c = trim($_POST['option_c'] ?? '');
        $option_d = trim($_POST['option_d'] ?? '');
        $explanation = trim($_POST['explanation'] ?? '');

        if ($ex_type === 'fill_in_blank') {
            // Parse [answers] from question text
            preg_match_all('/\[(.*?)\]/', $question, $matches);
            if (!empty($matches[1])) {
                $correct = json_encode($matches[1]);
            } else {
                // Fallback attempt (legacy support or loose input)
                $user_correct = trim($_POST['correct_text'] ?? '');
                $correct = ($user_correct !== '') ? json_encode([$user_correct]) : json_encode([]);
            }
            $option_a = $option_b = $option_c = $option_d = null;
        } else {
            $correct = trim($_POST['correct'] ?? '');
        }

        if (!empty($question) && !empty($correct)) {
            // Generate Title
            $typeLabel = ($ex_type === 'fill_in_blank') ? 'Lückentext' : 'Quiz';

            // Mask answer in title to avoid spoilers
            $titleQuestion = $question;
            if ($ex_type === 'fill_in_blank') {
                $titleQuestion = preg_replace('/\[(.*?)\]/', '[...]', $question);
            }

            $title = "{$typeLabel}: {$titleQuestion}";

            if ($ex_id > 0) {
                // Update
                $stmt = $db->prepare("UPDATE exercises SET question = ?, title = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ?, explanation = ?, type = ?, teacher_email = ? WHERE id = ? AND topic_id = ?");
                $stmt->execute([$question, $title, $option_a, $option_b, $option_c, $option_d, $correct, $explanation, $ex_type, $user['email'], $ex_id, $topic_id]);
            } else {
                // Insert
                $stmt = $db->prepare("INSERT INTO exercises (subject, topic_id, title, question, option_a, option_b, option_c, option_d, correct_answer, explanation, type, teacher_email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$subject, $topic_id, $title, $question, $option_a, $option_b, $option_c, $option_d, $correct, $explanation, $ex_type, $user['email']]);
            }
        }
        header("Location: teacher_unified.php?subject=$subject&topic_id=$topic_id&msg=exercise_saved");
        exit;
    }

    // --- DELETE EXERCISE ---
    elseif ($action === 'delete_exercise') {
        $ex_id = (int) ($_POST['exercise_id'] ?? 0);
        if ($ex_id > 0) {
            $stmt = $db->prepare("DELETE FROM exercises WHERE id = ? AND topic_id = ?");
            $stmt->execute([$ex_id, $topic_id]);
        }
        header("Location: teacher_unified.php?subject=$subject&topic_id=$topic_id&msg=exercise_deleted");
        exit;
    }
}

// Fetch Existing Content
$stmt = $db->prepare("SELECT * FROM content WHERE topic_id = ?");
$stmt->execute([$topic_id]);
$content = $stmt->fetch();

// Fetch Exercises
$stmt = $db->prepare("SELECT * FROM exercises WHERE topic_id = ? ORDER BY id ASC");
$stmt->execute([$topic_id]);
$exercises = $stmt->fetchAll();

// Fetch PDF File
$stmt = $db->prepare("SELECT * FROM files WHERE topic_id = ? LIMIT 1");
$stmt->execute([$topic_id]);
$pdf_file = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alles bearbeiten - <?php echo htmlspecialchars($topic['name']); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; padding: 20px; color: #333; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08); }
        h1 { color: #2c5f7f; margin-bottom: 30px; font-weight: 600; border-bottom: 2px solid #eef2f5; padding-bottom: 15px; }
        h3 { color: #444; margin-bottom: 20px; }
        .section { margin-bottom: 40px; padding: 30px; background: #fff; border-radius: 12px; border: 1px solid #eef2f5; }

        /* Enhanced Exercise Form Container */
        #exerciseFormSection {
            background: #ffffff;
            border: 2px solid #2c5f7f;
            box-shadow: 0 8px 30px rgba(44, 95, 127, 0.15);
            position: relative;
            transform: scale(1);
            transition: transform 0.2s ease;
        }

        #exerciseFormSection h3 {
            color: #2c5f7f;
            font-size: 1.4rem;
            margin-top: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        label { display: block; margin: 20px 0 8px; font-weight: 600; color: #555; font-size: 0.95rem; }

        /* Modern Input Styling */
        input[type="text"], textarea, select {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e4e8;
            border-radius: 8px;
            margin-bottom: 5px;
            font-size: 1.05rem;
            font-family: inherit;
            transition: all 0.2s ease;
            background: #fafbfc;
        }

        input[type="text"]:focus, textarea:focus, select:focus {
            border-color: #2c5f7f;
            background: #fff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(44, 95, 127, 0.1);
        }

        textarea { min-height: 150px; line-height: 1.6; resize: vertical; }

        /* Modern Button Styling */
        .btn {
            background: #2c5f7f;
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-right: 10px;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover { background: #1e4258; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(44, 95, 127, 0.2); }
        .btn:active { transform: translateY(0); }
        .btn-secondary { background: #94a3b8; }
        .btn-secondary:hover { background: #64748b; box-shadow: 0 4px 12px rgba(100, 116, 139, 0.2); }

        /* Card-like Options Container */
        #mc_container, #fib_container { background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 15px; }
        #mc_container input[type="text"] { margin-bottom: 12px; }

        .file-info { background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #2196f3; }
        .image-preview img { max-width: 100%; max-height: 250px; border-radius: 8px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); }

        .checkbox-group { display: flex; align-items: center; gap: 12px; margin: 15px 0; padding: 15px; background: #f8fafc; border-radius: 8px; border: 1px border #e2e8f0; }
        .checkbox-group input[type="radio"], .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; margin: 0; cursor: pointer; }
        .checkbox-group label { margin: 0; cursor: pointer; font-weight: normal; font-size: 1rem; }

        /* Table Styling */
        table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 25px; border-radius: 8px; overflow: hidden; border: 1px solid #e1e4e8; }
        th { background: #f1f5f9; padding: 15px; text-align: left; font-weight: 600; color: #475569; border-bottom: 1px solid #e1e4e8; }
        td { padding: 15px; border-bottom: 1px solid #e1e4e8; background: white; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        small { color: #64748b; font-size: 0.85rem; margin-top: 4px; display: block; }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .container { padding: 15px; width: 100%; border-radius: 0; box-shadow: none; }
            .section { padding: 15px; border: 1px solid #eee; }
            h1 { font-size: 1.5rem; margin-bottom: 20px; }

            /* Table to Cards */
            .section table, .section thead, .section tbody, .section th, .section td, .section tr { display: block; }
            .section thead { position: absolute; top: -9999px; left: -9999px; }
            .section tr { background: #fff; border: 1px solid #e1e4e8; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05); }
            .section td { border: none; border-bottom: 1px solid #eee; position: relative; padding: 12px 15px; white-space: normal; text-align: left; }
            .section td:last-child { border-bottom: none; padding-top: 15px; padding-bottom: 15px; display: flex; flex-direction: column; gap: 10px; }
            input[type="text"], textarea, select { font-size: 16px; }
            .btn { width: 100%; justify-content: center; margin-bottom: 0px; padding: 12px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛠️ Alles bearbeiten für: <?php echo htmlspecialchars($topic['name']); ?></h1>

        <!-- Section 1: Content -->
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_content">
            <div class="section">
                <h3>📝 Textinhalt & PDF</h3>
                <label for="title">Titel:</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($content['title'] ?? $topic['name']); ?>" required>

                <label for="content">Erklärung:</label>
                <textarea id="content" name="content" required><?php echo htmlspecialchars($content['content_text'] ?? ''); ?></textarea>

                <h4>🖼️ Bild (optional)</h4>
                <?php if ($content && $content['image_path'] && file_exists($content['image_path'])): ?>
                        <div class="current-image">
                            <p><strong>Aktuelles Bild:</strong></p>
                            <img src="<?php echo htmlspecialchars($content['image_path']); ?>" alt="Bild">
                            <div class="checkbox-group">
                                <input type="checkbox" id="delete_image" name="delete_image" value="1">
                                <label for="delete_image">Aktuelles Bild löschen</label>
                            </div>
                        </div>
                <?php endif; ?>
                <input type="file" name="image_file" accept="image/*">
                <p><small>JPG, PNG, GIF, WebP (max. 5MB)</small></p>

                <h4>📄 PDF (optional)</h4>
                <?php if ($pdf_file): ?>
                        <div class="file-info">
                            <p><strong>Aktuelle Datei:</strong> <?php echo htmlspecialchars($pdf_file['filename']); ?></p>
                            <p>Neue Datei hochladen, um zu ersetzen:</p>
                        </div>
                <?php endif; ?>
                <input type="file" name="pdf_file" accept=".pdf">
                <p><small>Maximal 5MB</small></p>

                <button type="submit" class="btn">Inhalte speichern</button>
                <a href="subject.php?slug=<?php echo $subject; ?>" class="btn btn-secondary">Abbrechen</a>
            </div>
        </form>

        <!-- Section 2: Exercises List -->
        <div class="section">
            <h3>✅ Übungsaufgaben (<?php echo count($exercises); ?>)</h3>

            <?php if (count($exercises) > 0): ?>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                        <thead>
                            <tr style="background: #eee; text-align: left;">
                                <th style="padding: 10px;">ID</th>
                                <th style="padding: 10px;">Frage</th>
                                <th style="padding: 10px;">Typ</th>
                                <th style="padding: 10px;">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exercises as $ex): ?>
                                    <tr style="border-bottom: 1px solid #ddd;">
                                        <td style="padding: 10px;">#<?php echo $ex['id']; ?></td>
                                        <td style="padding: 10px;"><?php echo htmlspecialchars(substr($ex['question'], 0, 50)) . '...'; ?></td>
                                        <td style="padding: 10px;"><?php echo ($ex['type'] === 'fill_in_blank') ? 'Lückentext' : 'Multiple Choice'; ?></td>
                                        <td style="padding: 10px;">
                                            <button onclick="editExercise(<?php echo htmlspecialchars(json_encode($ex)); ?>)" class="btn" style="padding: 5px 10px; font-size: 0.8rem;">Bearbeiten</button>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Wirklich löschen?');">
                                                <input type="hidden" name="action" value="delete_exercise">
                                                <input type="hidden" name="exercise_id" value="<?php echo $ex['id']; ?>">
                                                <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.8rem; background: #dc3545;">Löschen</button>
                                            </form>
                                        </td>
                                    </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            <?php else: ?>
                    <p>Noch keine Übungen vorhanden.</p>
            <?php endif; ?>

            <button onclick="newExercise()" class="btn" style="background: #2c5f7f;">+ Neue Übung hinzufügen</button>
        </div>

        <!-- Section 3: Add/Edit Exercise Form -->
        <div class="section" id="exerciseFormSection" style="display: none; border: 2px solid #2c5f7f;">
            <h3 id="formTitle">Neue Übung hinzufügen</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save_exercise">
                <input type="hidden" name="exercise_id" id="exercise_id" value="">

                <!-- Exercise Type Selector -->
                <div style="margin-bottom: 20px;">
                    <label>Art der Übung:</label>
                    <div class="checkbox-group">
                        <input type="radio" id="type_mc" name="type" value="multiple_choice" checked onchange="toggleExerciseType()">
                        <label for="type_mc">Multiple Choice</label>

                        <input type="radio" id="type_fib" name="type" value="fill_in_blank" onchange="toggleExerciseType()">
                        <label for="type_fib">Lückentext (Freitext)</label>
                    </div>
                </div>

                <label for="question">Frage:</label>
                <textarea id="question" name="question" placeholder="Frage stellen..." required></textarea>

                <!-- Container for Multiple Choice Options -->
                <div id="mc_container">
                    <label>Antwortmöglichkeiten:</label>
                    <input type="text" id="option_a" name="option_a" placeholder="Antwort A">
                    <input type="text" id="option_b" name="option_b" placeholder="Antwort B">
                    <input type="text" id="option_c" name="option_c" placeholder="Antwort C (optional)">
                    <input type="text" id="option_d" name="option_d" placeholder="Antwort D (optional)">

                    <label for="correct">Richtige Antwort (Auswahl):</label>
                    <select id="correct" name="correct">
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>

                <!-- Container for Fill-in-the-Blank Answer -->
                <div id="fib_container" style="display: none;">
                    <div style="background: #e3f2fd; padding: 15px; border-radius: 8px; border-left: 4px solid #2196f3; margin-bottom: 15px;">
                        <p><strong>💡 Anleitung für Lückentexte:</strong></p>
                        <p style="margin-top: 5px;">Schreiben Sie die Frage oben und setzen Sie die gesuchten Wörter in eckige Klammern <code>[...]</code>.</p>
                        <p style="margin-top: 5px; font-style: italic;">Beispiel: "Der Himmel ist [blau] und das Gras ist [grün]."</p>
                    </div>
                </div>

                <label for="explanation" style="margin-top: 15px;">Erklärung zur Lösung (optional):</label>
                <textarea id="explanation" name="explanation" placeholder="Wird angezeigt, nachdem der Schüler geantwortet hat..."></textarea>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn">Übung speichern</button>
                    <button type="button" onclick="cancelEdit()" class="btn btn-secondary">Abbrechen</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Exercise Form Management
        function toggleExerciseType() {
            const type = document.querySelector('input[name="type"]:checked').value;
            const mcContainer = document.getElementById('mc_container');
            const fibContainer = document.getElementById('fib_container');

            if (type === 'fill_in_blank') {
                mcContainer.style.display = 'none';
                fibContainer.style.display = 'block';
            } else {
                mcContainer.style.display = 'block';
                fibContainer.style.display = 'none';
            }
        }

        function newExercise() {
            document.getElementById('exerciseFormSection').style.display = 'block';
            document.getElementById('formTitle').innerText = 'Neue Übung hinzufügen';
            document.getElementById('exercise_id').value = '';
            document.getElementById('question').value = '';
            document.getElementById('option_a').value = '';
            document.getElementById('option_b').value = '';
            document.getElementById('option_c').value = '';
            document.getElementById('option_d').value = '';
            document.getElementById('explanation').value = '';
            document.getElementById('type_mc').checked = true;
            toggleExerciseType();
            document.getElementById('exerciseFormSection').scrollIntoView({ behavior: 'smooth' });
        }

        function editExercise(ex) {
            document.getElementById('exerciseFormSection').style.display = 'block';
            document.getElementById('formTitle').innerText = 'Übung bearbeiten #' + ex.id;
            document.getElementById('exercise_id').value = ex.id;
            document.getElementById('question').value = ex.question;
            document.getElementById('option_a').value = ex.option_a;
            document.getElementById('option_b').value = ex.option_b;
            document.getElementById('option_c').value = ex.option_c;
            document.getElementById('option_d').value = ex.option_d;
            document.getElementById('explanation').value = ex.explanation || '';

            if (ex.type === 'fill_in_blank') {
                document.getElementById('type_fib').checked = true;
            } else {
                document.getElementById('type_mc').checked = true;
                document.getElementById('correct').value = ex.correct_answer;
            }
            toggleExerciseType();
            document.getElementById('exerciseFormSection').scrollIntoView({ behavior: 'smooth' });
        }

        function cancelEdit() {
            document.getElementById('exerciseFormSection').style.display = 'none';
        }

        // Auto-expand textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function () {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            // Initialize height
            this.style.height = 'auto'; // Logic fix in inline func: access via textarea variable in loop init
        });

        // Loop corrected for initialization
        document.querySelectorAll('textarea').forEach(textarea => {
             textarea.style.height = 'auto';
             textarea.style.height = (textarea.scrollHeight) + 'px';
        });

        // Initialize on load
        toggleExerciseType();
    </script>
</body>
</html>