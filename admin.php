<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
if ($user['role'] !== 'admin') {
    header('Location: home.php');
    exit;
}

$success = '';
$error = '';
$csrfToken = getCsrfToken();

// Handle Subject Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject']) && isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $imageUrl = trim($_POST['image_url']);
    $color = trim($_POST['color']) ?: '#2c5f7f';
    $features = trim($_POST['features']);

    if (empty($name)) {
        $error = 'Fachname wird benötigt!';
    } else {
        // Auto-generate slug
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');

        try {
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO subjects (name, slug, description, image_url, color, features) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $description, $imageUrl, $color, $features]);
            $success = "Fach '$name' erfolgreich hinzugefügt!";
        } catch (PDOException $e) {
            $error = ($e->getCode() == 23000) ? 'Ein Fach mit diesem Namen existiert bereits!' : 'Fehler beim Hinzufügen: ' . $e->getMessage();
        }
    }
}

// Handle Subject Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_subject']) && isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $subjectId = (int) $_POST['subject_id'];
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->execute([$subjectId]);
        $success = 'Fach erfolgreich gelöscht!';
    } catch (Exception $e) {
        $error = 'Fehler beim Löschen';
    }
}

// Handle Message Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message']) && isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $msgId = (int) $_POST['message_id'];
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?");
        $stmt->execute([$msgId]);
        $success = 'Nachricht erfolgreich gelöscht!';
    } catch (Exception $e) {
        $error = 'Fehler beim Löschen der Nachricht: ' . $e->getMessage();
    }
}

// Handle Teacher Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_teacher'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $subject = $_POST['subject'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@hsgg\.de$/', $email)) {
        $error = 'Lehrer-Email muss mit @hsgg.de enden';
    } else {
        // Verify subject exists
        $dbCheck = getDB();
        $stmtCheck = $dbCheck->prepare("SELECT slug FROM subjects WHERE slug = ?");
        $stmtCheck->execute([$subject]);
        if (!$stmtCheck->fetch()) {
            $error = 'Ungültiges Fach ausgewählt.';
        }
    }

    if (empty($error)) {
        if (strlen($password) < 6) {
            $error = 'Passwort muss mindestens 6 Zeichen haben.';
        } elseif (findUserByEmail($email)) {
            $error = 'Diese Email existiert bereits!';
        } else {
            try {
                $db = getDB();
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$email, $hashedPassword, $subject]);
                $success = "Lehrer hinzugefügt! Email: $email, Passwort: $password";
            } catch (Exception $e) {
                $error = 'Fehler beim Hinzufügen des Lehrers';
            }
        }
    }
}

$db = getDB();

// Fetch Teachers
$stmt = $db->query("SELECT slug FROM subjects");
$subjectSlugs = $stmt->fetchAll(PDO::FETCH_COLUMN);

$teachers = [];
if (!empty($subjectSlugs)) {
    $placeholders = str_repeat('?,', count($subjectSlugs) - 1) . '?';
    $stmt = $db->prepare("SELECT email, role, created_at FROM users WHERE role IN ($placeholders) ORDER BY created_at DESC");
    $stmt->execute($subjectSlugs);
    $teachers = $stmt->fetchAll();
}

// Fetch Subjects
$stmt = $db->query("SELECT * FROM subjects ORDER BY name ASC");
$subjects = $stmt->fetchAll();

// Fetch Subjects for Dropdown
$stmt = $db->query("SELECT slug, name FROM subjects ORDER BY name ASC");
$availableSubjects = $stmt->fetchAll();

// Fetch Messages
$stmt = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 50");
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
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
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
        }

        h1 {
            color: #2c5f7f;
            margin-bottom: 30px;
            font-size: 24px;
        }

        .form-box {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .btn {
            background: #2c5f7f;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background: #1e4459;
        }

        .success {
            background: #44ff44;
            color: #333;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error {
            background: #ff4444;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        .scrollable-box {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #eee;
            border-radius: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 600px;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #2c5f7f;
            color: white;
        }

        .logout {
            float: right;
        }

        .hint {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }

        .btn-delete {
            background: #ff4444;
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 15px;
            }

            h1 {
                font-size: 20px;
                margin-bottom: 20px;
            }

            .logout {
                float: none;
                display: block;
                text-align: center;
                margin-bottom: 15px;
                width: 100%;
            }

            .btn {
                width: 100%;
                text-align: center;
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <a href="logout.php" class="btn logout">Abmelden</a>
        <h1>Admin Dashboard - IT Management</h1>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Inbox Section -->
        <div class="form-box" style="border-left: 5px solid #2c5f7f;">
            <h2>📬 Posteingang (<?php echo count($messages); ?>)</h2>
            <?php if (!empty($messages)): ?>
                <div class="table-container scrollable-box">
                    <table>
                        <tr>
                            <th style="width: 150px;">Datum</th>
                            <th style="width: 150px;">Absender</th>
                            <th style="width: 150px;">Betreff</th>
                            <th>Nachricht</th>
                            <th style="width: 100px;">Aktionen</th>
                        </tr>
                        <?php foreach ($messages as $msg): ?>
                            <tr>
                                <td style="font-size: 0.9rem; color: #666;">
                                    <?php echo date('d.m.Y H:i', strtotime($msg['created_at'])); ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($msg['name']); ?></strong><br>
                                    <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>"
                                        style="font-size: 0.9rem; color: #2c5f7f;"><?php echo htmlspecialchars($msg['email']); ?></a>
                                </td>
                                <td><?php echo htmlspecialchars($msg['subject']); ?></td>
                                <td><?php echo nl2br(htmlspecialchars($msg['message'])); ?></td>
                                <td>
                                    <form method="POST" style="display:inline;"
                                        onsubmit="return confirm('Nachricht wirklich löschen?');">
                                        <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                        <input type="hidden" name="csrf_token"
                                            value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <button type="submit" name="delete_message" class="btn btn-delete">Löschen</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php else: ?>
                <p style="padding: 15px; color: #666;">Keine Nachrichten vorhanden.</p>
            <?php endif; ?>
        </div>
        <hr style="margin: 40px 0; border: none; border-top: 2px solid #ddd;">

        <!-- Add Teacher Section -->
        <div class="form-box">
            <h2>Lehrer hinzufügen</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Lehrer Email (muss mit @hsgg.de enden):</label>
                    <input type="email" name="email" placeholder="lehrer@hsgg.de" required>
                </div>
                <div class="form-group">
                    <label>Passwort:</label>
                    <input type="text" name="password" value="<?php echo 'lehrer' . rand(100, 999); ?>" required>
                </div>
                <div class="form-group">
                    <label>Fach:</label>
                    <select name="subject" required>
                        <?php foreach ($availableSubjects as $subj): ?>
                            <option value="<?php echo htmlspecialchars($subj['slug']); ?>">
                                <?php echo htmlspecialchars($subj['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="add_teacher" class="btn">Lehrer hinzufügen</button>
            </form>
        </div>

        <h2>Alle Lehrer (<?php echo count($teachers); ?>)</h2>
        <div class="table-container">
            <table>
                <tr>
                    <th>Email</th>
                    <th>Fach</th>
                    <th>Erstellt am</th>
                </tr>
                <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($teacher['role'])); ?></td>
                        <td><?php echo htmlspecialchars($teacher['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php if (empty($teachers)): ?>
            <p style="text-align: center; padding: 20px; color: #666;">Noch keine Lehrer hinzugefügt.</p>
        <?php endif; ?>

        <hr style="margin: 40px 0; border: none; border-top: 2px solid #ddd;">

        <!-- Add Subject Section -->
        <div class="form-box">
            <h2>Neues Fach hinzufügen</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Fach Name:</label>
                    <input type="text" name="name" placeholder="z.B. Physik" required>
                    <p class="hint">URL wird automatisch generiert</p>
                </div>
                <div class="form-group">
                    <label>Beschreibung:</label>
                    <textarea name="description" rows="2" placeholder="Kurze Beschreibung des Faches"></textarea>
                </div>
                <div class="form-group">
                    <label>Bild URL (optional):</label>
                    <input type="url" name="image_url" placeholder="https://images.unsplash.com/...">
                </div>
                <div class="form-group">
                    <label>Farbe:</label>
                    <input type="color" name="color" value="#2c5f7f" style="width: 100px; height: 40px;">
                </div>
                <div class="form-group">
                    <label>Features (mit | trennen):</label>
                    <input type="text" name="features" placeholder="Feature 1|Feature 2|Feature 3">
                    <p class="hint">Mehrere Features mit | trennen</p>
                </div>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <button type="submit" name="add_subject" class="btn">Fach hinzufügen</button>
            </form>
        </div>

        <h2>Alle Fächer (<?php echo count($subjects); ?>)</h2>
        <div class="table-container">
            <table>
                <tr>
                    <th>Name</th>
                    <th>Beschreibung</th>
                    <th>Farbe</th>
                    <th>Aktionen</th>
                </tr>
                <?php foreach ($subjects as $subj): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($subj['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($subj['description']); ?></td>
                        <td><span
                                style="display: inline-block; width: 30px; height: 20px; background: <?php echo htmlspecialchars($subj['color']); ?>; border: 1px solid #ddd;"></span>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;"
                                onsubmit="return confirm('Fach wirklich löschen?');">
                                <input type="hidden" name="subject_id" value="<?php echo $subj['id']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                <button type="submit" name="delete_subject" class="btn btn-delete">Löschen</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php if (empty($subjects)): ?>
            <p style="text-align: center; padding: 20px; color: #666;">Noch keine Fächer hinzugefügt.</p>
        <?php endif; ?>
    </div>
</body>

</html>