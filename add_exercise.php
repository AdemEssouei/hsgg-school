<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$subject = $_GET['subject'] ?? '';
$topic_id = $_GET['topic_id'] ?? 0;

// Check if user is teacher
if (!in_array($user['role'], ['admin', $subject])) {
    header('Location: home.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['question']);
    $option_a = trim($_POST['option_a']);
    $option_b = trim($_POST['option_b']);
    $option_c = trim($_POST['option_c'] ?? '');
    $option_d = trim($_POST['option_d'] ?? '');
    $correct = $_POST['correct'];

    if (!empty($question)) {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO exercises (subject, topic_id, title, question, option_a, option_b, option_c, option_d, correct_answer, teacher_email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$subject, $topic_id, 'Übung', $question, $option_a, $option_b, $option_c, $option_d, $correct, $user['email']]);

        header("Location: subject.php?slug=" . $subject);
        exit;
    }
}

// Get topic info
$db = getDB();
$stmt = $db->prepare("SELECT * FROM topics WHERE id = ?");
$stmt->execute([$topic_id]);
$topic = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Übung hinzufügen</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        label {
            display: block;
            margin: 10px 0 5px;
        }
        input[type="text"],
        textarea {
            width: 100%;
            padding: 8px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn {
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .back-btn {
            background: #666;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>➕ Neue Übung für: <?php echo htmlspecialchars($topic['name']); ?></h2>

    <form method="POST">
        <div>
            <label>Frage:</label>
            <textarea name="question" rows="3" required></textarea>
        </div>

        <div>
            <label>Option A:</label>
            <input type="text" name="option_a" required>
        </div>

        <div>
            <label>Option B:</label>
            <input type="text" name="option_b" required>
        </div>

        <div>
            <label>Option C (optional):</label>
            <input type="text" name="option_c">
        </div>

        <div>
            <label>Option D (optional):</label>
            <input type="text" name="option_d">
        </div>

        <div>
            <label>Richtige Antwort:</label>
            <select name="correct" required>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
                <option value="D">D</option>
            </select>
        </div>

        <div style="margin-top: 20px;">
            <a href="subject.php?slug=<?php echo $subject; ?>" class="back-btn">Zurück</a>
            <button type="submit" class="btn">Übung speichern</button>
        </div>
    </form>
</div>
</body>
</html>