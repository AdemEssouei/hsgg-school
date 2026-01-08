<?php
require_once 'config.php';

// Ensure tables exist
ensureTables();

// Get subject and topic slug from URL
$subjectSlug = $_GET['subject'] ?? '';
$topicSlug = $_GET['topic'] ?? '';

if (empty($subjectSlug) || empty($topicSlug)) {
    header('Location: home.php');
    exit;
}

$db = getDB();

// Get subject info
$stmt = $db->prepare("SELECT * FROM subjects WHERE slug = ?");
$stmt->execute([$subjectSlug]);
$subject = $stmt->fetch();

if (!$subject) {
    header('Location: home.php');
    exit;
}

$subjectColor = $subject['color'] ?: '#2c5f7f';

// Initialize variables
$topicInfo = null;
$topicId = null;
$topicName = '';
$isCustomTopic = false;
$files = [];
$contents = [];
$exercises = [];

// Determine Topic strategy
if (strpos($topicSlug, 'custom-') === 0) {
    // Strategy A: ID-based custom topic
    $isCustomTopic = true;
    $parts = explode('-', $topicSlug, 3);
    $topicId = (int) $parts[1];

    $stmt = $db->prepare("SELECT t.*, th.name as theme_name FROM topics t JOIN themes th ON t.theme_id = th.id WHERE t.id = ?");
    $stmt->execute([$topicId]);
    $topicInfo = $stmt->fetch();
} else {
    // Strategy B: Slug-based topic (or legacy/static)
    $stmt = $db->prepare("SELECT t.*, th.name as theme_name FROM topics t JOIN themes th ON t.theme_id = th.id WHERE t.slug = ?");
    $stmt->execute([$topicSlug]);
    $topicInfo = $stmt->fetch();

    if ($topicInfo) {
        $isCustomTopic = true; // Use custom topic display logic for these too
        $topicId = $topicInfo['id'];
    }
}

// Fetch Content if Topic Found
if ($topicInfo) {
    $topicName = $topicInfo['name'];
    $topicId = $topicInfo['id']; // Ensure we have the ID

    // Get files
    $stmt = $db->prepare("SELECT * FROM files WHERE topic_id = ? ORDER BY uploaded_at ASC");
    $stmt->execute([$topicId]);
    $files = $stmt->fetchAll();

    // Get content
    $stmt = $db->prepare("SELECT * FROM content WHERE topic_id = ? ORDER BY created_at ASC");
    $stmt->execute([$topicId]);
    $contents = $stmt->fetchAll();

    // Get exercises
    $stmt = $db->prepare("SELECT * FROM exercises WHERE topic_id = ? ORDER BY created_at ASC");
    $stmt->execute([$topicId]);
    $exercises = $stmt->fetchAll();
} else {
    $topicName = 'Thema nicht gefunden';
}
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($topicName); ?> - <?php echo htmlspecialchars($subject['name']); ?></title>
    <link rel="stylesheet" href="erklaerungen/erklaerungen.css">
    <style>
        /* Base Styling */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: lightblue;
            padding: 20px;
            line-height: 1.6;
        }

        .content-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Card Component */
        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .card-title {
            font-size: 2rem;
            color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
        }

        /* Content Items */
        .content-item {
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
        }

        .content-item:last-child {
            border-bottom: none;
        }

        .content-item h3 {
            color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .content-text {
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
            line-height: 1.8;
        }

        .content-text p {
            margin-bottom: 1rem;
        }

        /* Images */
        .content-image {
            text-align: center;
            margin: 1.5rem 0;
        }

        .content-image img {
            max-width: 100%;
            max-height: 500px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            border: 3px solid
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
        }

        .image-caption {
            margin-top: 0.5rem;
            font-style: italic;
            color: #666;
            font-size: 0.9rem;
        }

        /* Exercises */
        .exercise-box {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
        }

        .exercise-box h3 {
            color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .exercise-question {
            font-weight: bold;
            margin-bottom: 1rem;
            font-size: 1.1rem;
            color: #333;
        }

        /* Options Grid */
        .exercise-options {
            display: grid;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .exercise-option {
            padding: 0.75rem 1rem;
            background: white;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .exercise-option:hover {
            border-color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            background: #f0f0f0;
        }

        .exercise-option.selected {
            border-color:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            background:
                <?php echo htmlspecialchars($subjectColor); ?>
                22;
        }

        .exercise-option.correct {
            border-color: #44ff44;
            background: #44ff4422;
        }

        .exercise-option.incorrect {
            border-color: #ff4444;
            background: #ff444422;
        }

        /* Buttons */
        .exercise-btn {
            background:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            margin-right: 0.5rem;
            transition: background 0.3s;
        }

        .exercise-btn:hover {
            opacity: 0.9;
        }

        .exercise-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .download-btn {
            background:
                <?php echo htmlspecialchars($subjectColor); ?>
            ;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
            transition: background 0.3s;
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
            font-size: 1.1rem;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Popup System */
        .popup {
            visibility: hidden;
            opacity: 0;
            transform: translate(-50%, -50%) scale(0.8);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: fixed;
            top: 50%;
            left: 50%;
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            z-index: 1000;
            max-width: 500px;
            width: 90%;
            text-align: center;
        }

        .popup.show {
            visibility: visible;
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
        }

        .popup-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .popup-overlay.show {
            display: block;
            opacity: 1;
        }

        .popup h3 {
            margin-bottom: 1rem;
            font-size: 1.8rem;
            margin-top: 0.5rem;
        }

        .popup-explanation {
            margin: 1rem 0;
            color: #666;
            line-height: 1.6;
        }

        /* Festive Correct State */
        .popup.correct {
            border: 3px solid #28a745;
            background-color: #f8fff9;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15), 0 0 30px rgba(40, 167, 69, 0.5), 0 0 70px rgba(255, 215, 0, 0.4);
        }

        .popup.correct h3 {
            color: #155724;
            font-weight: 800;
        }

        .popup.correct::before {
            content: '🎉';
            font-size: 4.5rem;
            position: absolute;
            top: -45px;
            left: 50%;
            transform: translateX(-50%);
            animation: emojiPop 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes emojiPop {
            0% {
                transform: translateX(-50%) scale(0) translateY(30px);
                opacity: 0;
            }

            100% {
                transform: translateX(-50%) scale(1) translateY(0);
                opacity: 1;
            }
        }

        /* Incorrect State */
        .popup.incorrect {
            border-top: 4px solid #dc3545;
        }

        .popup.incorrect h3 {
            color: #dc3545;
        }

        .empty-content {
            text-align: center;
            padding: 3rem;
            color: #666;
            font-style: italic;
        }

        .topic-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .topic-meta {
            color: #666;
            font-size: 0.9rem;
        }

        /* Mobile */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .card {
                padding: 1rem;
            }

            .card-title {
                font-size: 1.5rem;
            }

            .exercise-options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="content-container">

        <?php if (!$topicInfo): ?>
            <section class='card'>
                <h1 class='card-title'>Thema nicht gefunden</h1>
                <p>Dieses Thema existiert nicht oder wurde nicht gefunden.</p>
                <p><a href="subject.php?slug=<?php echo htmlspecialchars($subjectSlug); ?>">Zurück zum Fach</a></p>
            </section>
        <?php else: ?>

            <!-- Topic Header -->
            <section class="card">
                <h1 class="card-title"><?php echo htmlspecialchars($topicName); ?></h1>
                <div class="topic-meta">Theme: <?php echo htmlspecialchars($topicInfo['theme_name']); ?></div>

                <?php if (empty($contents) && empty($exercises) && empty($files)): ?>
                    <div class="empty-content">
                        <p>👨‍🏫 Der Lehrer hat für dieses Thema noch keine Inhalte erstellt.</p>
                        <p>Bitte später noch einmal vorbeischauen!</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Learning Content -->
            <?php if (!empty($contents)): ?>
                <section class="card">
                    <h2 class="card-title">📚 Lerninhalte</h2>
                    <?php foreach ($contents as $content): ?>
                        <div class="content-item">
                            <?php if ($content['title'] && $content['title'] != $topicName): ?>
                                <h3><?php echo htmlspecialchars($content['title']); ?></h3>
                            <?php endif; ?>

                            <?php if ($content['content_text']): ?>
                                <div class="content-text">
                                    <?php echo nl2br(htmlspecialchars($content['content_text'])); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($content['image_path'] && file_exists($content['image_path'])): ?>
                                <div class="content-image">
                                    <img src="<?php echo htmlspecialchars($content['image_path']); ?>"
                                        alt="<?php echo htmlspecialchars($content['title'] ?? $topicName); ?>">
                                    <div class="image-caption">
                                        Bild zum Thema: <?php echo htmlspecialchars($content['title'] ?? $topicName); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <!-- Interactive Exercises -->
            <?php if (!empty($exercises)): ?>
                <section class="card">
                    <h2 class="card-title">✅ Interaktive Übungen</h2>
                    <?php foreach ($exercises as $exercise): ?>
                        <div class="exercise-box" data-exercise-id="<?php echo $exercise['id']; ?>">
                            <h3><?php echo htmlspecialchars($exercise['title']); ?></h3>
                            <div class="exercise-question"><?php echo htmlspecialchars($exercise['question']); ?></div>

                            <?php if (($exercise['type'] ?? 'multiple_choice') === 'multiple_choice'): ?>
                                <!-- Multiple Choice -->
                                <div class="exercise-options">
                                    <div class="exercise-option" data-option="A">A)
                                        <?php echo htmlspecialchars($exercise['option_a']); ?></div>
                                    <div class="exercise-option" data-option="B">B)
                                        <?php echo htmlspecialchars($exercise['option_b']); ?></div>
                                    <?php if ($exercise['option_c']): ?>
                                        <div class="exercise-option" data-option="C">C)
                                            <?php echo htmlspecialchars($exercise['option_c']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($exercise['option_d']): ?>
                                        <div class="exercise-option" data-option="D">D)
                                            <?php echo htmlspecialchars($exercise['option_d']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <button class="exercise-btn"
                                    onclick="checkAnswer(<?php echo $exercise['id']; ?>, '<?php echo htmlspecialchars($exercise['correct_answer']); ?>', '<?php echo htmlspecialchars(addslashes($exercise['explanation'] ?? '')); ?>', 'multiple_choice')">Antwort
                                    prüfen</button>

                            <?php elseif (($exercise['type'] ?? '') === 'fill_in_blank'):
                                // Fill In The Blank Logic
                                $questionWithInputs = preg_replace_callback('/\[(.*?)\]/', function ($matches) {
                                    return '<input type="text" class="cloze-input" placeholder="..." style="display:inline-block; width: 120px; padding: 5px; margin: 0 5px; border: 2px solid #ddd; border-radius: 4px; font-size: 1rem;">';
                                }, $exercise['question'], -1, $count);

                                // Fallback
                                if ($count == 0) {
                                    $questionWithInputs = htmlspecialchars($exercise['question']) . '<br><input type="text" class="cloze-input" placeholder="Antwort..." style="padding: 5px; margin-top: 10px; border: 2px solid #ddd; border-radius: 4px;">';
                                }
                                ?>
                                <div class="exercise-options" id="container_<?php echo $exercise['id']; ?>">
                                    <style>
                                        .exercise-box[data-exercise-id="<?php echo $exercise['id']; ?>"] .exercise-question {
                                            display: none;
                                        }
                                    </style>
                                    <div style="font-size: 1.1rem; line-height: 2; margin-bottom: 20px;">
                                        <?php echo $questionWithInputs; ?>
                                    </div>
                                </div>
                                <button class="exercise-btn"
                                    onclick="checkAnswer(<?php echo $exercise['id']; ?>, '<?php echo htmlspecialchars(addslashes($exercise['correct_answer'])); ?>', '<?php echo htmlspecialchars(addslashes($exercise['explanation'] ?? '')); ?>', 'fill_in_blank')">Antwort
                                    prüfen</button>
                            <?php endif; ?>

                            <button class="exercise-btn" onclick="resetExercise(<?php echo $exercise['id']; ?>)"
                                style="background: #666;">Wiederholen</button>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <!-- Downloads -->
            <?php if (!empty($files)): ?>
                <section class="card">
                    <h2 class="card-title">📄 Übungsmaterial zum Download</h2>
                    <p>Klicke auf den Knopf um die Übung als PDF herunterzuladen 👇</p>
                    <?php foreach ($files as $file): ?>
                        <div class="topic"
                            style="display: flex; justify-content: space-between; align-items: center; padding: 15px; background: #f8f9fa; border-radius: 5px; margin: 10px 0;">
                            <div>
                                <span
                                    style="font-weight: 500; color: #333; font-size: 1.1rem;"><?php echo htmlspecialchars($file['title']); ?></span>
                                <div style="font-size: 0.85rem; color: #666; margin-top: 5px;">
                                    📄 <?php echo htmlspecialchars($file['filename']); ?> • Hochgeladen am
                                    <?php echo date('d.m.Y', strtotime($file['uploaded_at'])); ?>
                                </div>
                            </div>
                            <a href="download.php?file=<?php echo urlencode($file['filepath']); ?>&name=<?php echo urlencode($file['filename']); ?>"
                                class="download-btn">
                                📥 PDF herunterladen
                            </a>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

        <?php endif; ?> <!-- End Topic Info Check -->

        <a href="subject.php?slug=<?php echo htmlspecialchars($subjectSlug); ?>" class="back-link">← Zurück zur
            <?php echo htmlspecialchars($subject['name']); ?> Seite</a>

        <!-- Popups -->
        <div class="popup-overlay" id="popupOverlay"></div>

        <div class="popup correct" id="correctPopup">
            <h3>✓ Richtig!</h3>
            <div class="popup-explanation" id="correctExplanation"></div>
            <button class="exercise-btn" onclick="closePopup()">Schließen</button>
        </div>

        <div class="popup incorrect" id="incorrectPopup">
            <h3>✗ Falsch!</h3>
            <div class="popup-explanation" id="incorrectExplanation"></div>
            <button class="exercise-btn" onclick="closePopup()">Schließen</button>
        </div>

    </div>

    <script>
        let selectedAnswers = {};
        let exercises = [];
        let completedExercises = [];
        let currentExerciseId = null;

        document.addEventListener('DOMContentLoaded', function () {
            // Initialize Exercise Visibility
            const exerciseBoxes = document.querySelectorAll('.exercise-box');
            exerciseBoxes.forEach(box => {
                exercises.push(parseInt(box.dataset.exerciseId));
                box.style.display = 'none'; // Init hidden
            });

            if (exercises.length > 0) {
                showRandomExercise();
            }

            // Option Click Handlers
            document.querySelectorAll('.exercise-option').forEach(option => {
                option.addEventListener('click', function () {
                    const exerciseId = this.closest('.exercise-box').dataset.exerciseId;
                    const optionValue = this.dataset.option;

                    // Reset siblings
                    this.closest('.exercise-box').querySelectorAll('.exercise-option').forEach(opt => opt.classList.remove('selected'));

                    // Select clicked
                    this.classList.add('selected');
                    selectedAnswers[exerciseId] = optionValue;
                });
            });

            // Popup Close Handler
            document.getElementById('popupOverlay').addEventListener('click', closePopup);
            closePopup(); // Ensure closed on load
        });

        function showRandomExercise() {
            let available = exercises.filter(id => !completedExercises.includes(id));

            if (available.length === 0) {
                completedExercises = [];
                available = exercises;
            }

            const randomIndex = Math.floor(Math.random() * available.length);
            currentExerciseId = available[randomIndex];

            document.querySelectorAll('.exercise-box').forEach(box => box.style.display = 'none');

            const currentBox = document.querySelector(`.exercise-box[data-exercise-id="${currentExerciseId}"]`);
            if (currentBox) {
                currentBox.style.display = 'block';
                resetExercise(currentExerciseId);
            }
        }

        function checkAnswer(exerciseId, correctAnswer, explanation, type) {
            let isCorrect = false;

            if (type === 'fill_in_blank') {
                const container = document.getElementById('container_' + exerciseId);
                const inputs = container.querySelectorAll('.cloze-input');
                let correctAnswers = [];

                try { correctAnswers = JSON.parse(correctAnswer); }
                catch (e) { correctAnswers = [correctAnswer]; }

                let allCorrect = true;
                inputs.forEach((input, index) => {
                    const userVal = input.value.trim();
                    const correctVal = correctAnswers[index] || "";
                    if (userVal.toLowerCase() === correctVal.toLowerCase()) {
                        input.style.borderColor = '#28a745';
                        input.style.backgroundColor = '#d4edda';
                    } else {
                        input.style.borderColor = '#dc3545';
                        input.style.backgroundColor = '#f8d7da';
                        allCorrect = false;
                    }
                });
                if (allCorrect) isCorrect = true;

            } else {
                // Multiple Choice
                const selected = selectedAnswers[exerciseId];
                if (!selected) { alert('Bitte wählen Sie eine Antwort aus!'); return; }

                // Visual Feedback
                const exerciseBox = document.querySelector(`[data-exercise-id="${exerciseId}"]`);
                exerciseBox.querySelectorAll('.exercise-option').forEach(opt => {
                    opt.style.pointerEvents = 'none';
                    if (opt.dataset.option === correctAnswer) opt.classList.add('correct');
                    if (opt.dataset.option === selected && selected !== correctAnswer) opt.classList.add('incorrect');
                });

                if (selected === correctAnswer) isCorrect = true;
            }

            // Disable Check Button
            const exerciseBox = document.querySelector(`[data-exercise-id="${exerciseId}"]`);
            exerciseBox.querySelector('.exercise-btn').disabled = true;

            // Feedback Popup
            if (isCorrect) {
                if (!completedExercises.includes(exerciseId)) completedExercises.push(exerciseId);
                document.getElementById('correctExplanation').textContent = explanation || 'Ausgezeichnet! Das ist richtig.';
                showPopup('correctPopup');

                // Add Next button if missing
                const popup = document.getElementById('correctPopup');
                if (!popup.querySelector('.next-btn')) {
                    const nextBtn = document.createElement('button');
                    nextBtn.textContent = 'Nächste Frage';
                    nextBtn.className = 'exercise-btn next-btn';
                    nextBtn.style.marginTop = '15px';
                    nextBtn.onclick = nextExercise;
                    popup.appendChild(nextBtn);
                }
            } else {
                let wrongMsg = 'Das war leider nicht richtig.';
                if (type === 'fill_in_blank') {
                    try {
                        const answers = JSON.parse(correctAnswer);
                        wrongMsg += ` Die richtige(n) Antwort(en): "${answers.join(', ')}"`;
                    } catch (e) {
                        wrongMsg += ` Die richtige Antwort wäre: "${correctAnswer}"`;
                    }
                }
                document.getElementById('incorrectExplanation').textContent = explanation || wrongMsg;
                showPopup('incorrectPopup');

                // Add Retry button if missing
                const popup = document.getElementById('incorrectPopup');
                if (!popup.querySelector('.retry-btn')) {
                    const retryBtn = document.createElement('button');
                    retryBtn.textContent = 'Erneut versuchen';
                    retryBtn.className = 'exercise-btn retry-btn';
                    retryBtn.style.marginTop = '15px';
                    retryBtn.onclick = function () { closePopup(); resetExercise(currentExerciseId); };
                    popup.appendChild(retryBtn);
                }
            }
        }

        function resetExercise(exerciseId) {
            const exerciseBox = document.querySelector(`[data-exercise-id="${exerciseId}"]`);

            // Text Inputs
            const container = document.getElementById('container_' + exerciseId);
            if (container) {
                container.querySelectorAll('.cloze-input').forEach(input => {
                    input.value = ''; input.style.borderColor = '#ddd'; input.style.backgroundColor = 'white';
                });
            }

            // Options
            exerciseBox.querySelectorAll('.exercise-option').forEach(opt => {
                opt.classList.remove('selected', 'correct', 'incorrect');
                opt.style.pointerEvents = 'auto';
            });

            exerciseBox.querySelector('.exercise-btn').disabled = false;
            delete selectedAnswers[exerciseId];
        }

        function nextExercise() { closePopup(); showRandomExercise(); }
        function showPopup(id) {
            document.getElementById('popupOverlay').classList.add('show');
            document.getElementById(id).classList.add('show');
        }
        function closePopup() {
            document.getElementById('popupOverlay').classList.remove('show');
            document.getElementById('correctPopup').classList.remove('show');
            document.getElementById('incorrectPopup').classList.remove('show');
        }
    </script>
</body>

</html>