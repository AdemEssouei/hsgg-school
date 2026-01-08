<?php
require_once 'config.php';
$db = getDB();

$output = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . ";\nUSE " . DB_NAME . ";\n\n";

$tables = [];
$stmt = $db->query("SHOW TABLES");
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $tables[] = $row[0];
}

// Define priority order (dependents last)
$priority = ['users', 'subjects', 'themes', 'topics'];
$sortedTables = [];

// Add priority tables first
foreach ($priority as $t) {
    if (in_array($t, $tables)) {
        $sortedTables[] = $t;
    }
}

// Add remaining tables
foreach ($tables as $t) {
    if (!in_array($t, $sortedTables)) {
        $sortedTables[] = $t;
    }
}

// 1. Schema
foreach ($sortedTables as $table) {
    $stmt = $db->query("SHOW CREATE TABLE $table");
    $row = $stmt->fetch(PDO::FETCH_NUM);
    $createSql = $row[1];

    // Ensure IF NOT EXISTS is present for safety
    $createSql = str_replace("CREATE TABLE", "CREATE TABLE IF NOT EXISTS", $createSql);

    $output .= "-- $table structure\n";
    $output .= $createSql . ";\n\n";
}

// 2. Users Data
$output .= "-- Users Data\n";
$stmt = $db->query("SELECT * FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $user) {
    if (empty($user))
        continue;
    $fields = array_map(function ($val) {
        return $val === null ? 'NULL' : "'" . addslashes($val) . "'"; }, $user);
    // Use fields specifically
    $id = $user['id'];
    $email = $fields['email'];
    $pwd = $fields['password'];
    $role = $fields['role'];
    $created = $fields['created_at'];

    $output .= "INSERT INTO users (id, email, password, role, created_at) VALUES ($id, $email, $pwd, $role, $created) ON DUPLICATE KEY UPDATE email=email;\n";
}
$output .= "\n";

// 3. Default Subjects Data
$output .= "-- Default Subjects\n";
$stmt = $db->query("SELECT * FROM subjects");
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($subjects as $subj) {
    if (empty($subj))
        continue;
    $fields = array_map('addslashes', $subj);
    $output .= "INSERT INTO subjects (name, slug, description, image_url, color, features) VALUES ('{$fields['name']}', '{$fields['slug']}', '{$fields['description']}', '{$fields['image_url']}', '{$fields['color']}', '{$fields['features']}') ON DUPLICATE KEY UPDATE name=name;\n";
}
$output .= "\n";

// 4. The Content Bundling Logic (Themes, Topics, Content, Exercises)
$targetSubjects = ['deutsch', 'mathe', 'englisch'];

foreach ($targetSubjects as $subjSlug) {
    $output .= "-- DATA FOR SUBJECT: $subjSlug\n";

    // Themes
    $stmt = $db->prepare("SELECT * FROM themes WHERE subject = ? ORDER BY order_num ASC");
    $stmt->execute([$subjSlug]);
    $themes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($themes as $theme) {
        $name = addslashes($theme['name']);
        $email = addslashes($theme['teacher_email']);

        $output .= "INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('$subjSlug', '$name', {$theme['order_num']}, '$email');\n";

        // Topics
        $stmtT = $db->prepare("SELECT * FROM topics WHERE theme_id = ? ORDER BY order_num ASC");
        $stmtT->execute([$theme['id']]);
        $topics = $stmtT->fetchAll(PDO::FETCH_ASSOC);

        foreach ($topics as $topic) {
            $tName = addslashes($topic['name']);
            $tSlug = $topic['slug'] ? "'" . addslashes($topic['slug']) . "'" : "NULL";
            $tEmail = addslashes($topic['teacher_email']);

            // Nested select for ID
            $themeSelect = "(SELECT id FROM themes WHERE subject='$subjSlug' AND name='$name' LIMIT 1)";

            $output .= "INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ($themeSelect, '$tName', {$topic['order_num']}, '$tEmail', $tSlug);\n";

            // Helper for topic selection
            if ($topic['slug']) {
                $topicSelect = "(SELECT id FROM topics WHERE slug='{$topic['slug']}' LIMIT 1)";
            } else {
                $topicSelect = "(SELECT id FROM topics WHERE name='$tName' AND theme_id=$themeSelect LIMIT 1)";
            }

            // Content
            $stmtC = $db->prepare("SELECT * FROM content WHERE topic_id = ?");
            $stmtC->execute([$topic['id']]);
            $contents = $stmtC->fetchAll(PDO::FETCH_ASSOC);

            foreach ($contents as $content) {
                $cTitle = addslashes($content['title']);
                $cText = addslashes($content['content_text']);
                $cEmail = addslashes($content['teacher_email']);
                $cTopicSlug = $content['topic_slug'] ? "'" . addslashes($content['topic_slug']) . "'" : "NULL";
                $cImage = $content['image_path'] ? "'" . addslashes($content['image_path']) . "'" : "NULL";

                $output .= "INSERT INTO content (subject, topic_id, title, content_text, topic_slug, teacher_email, image_path) VALUES ('$subjSlug', $topicSelect, '$cTitle', '$cText', $cTopicSlug, '$cEmail', $cImage);\n";
            }

            // Files (PDFs)
            $stmtF = $db->prepare("SELECT * FROM files WHERE topic_id = ?");
            $stmtF->execute([$topic['id']]);
            $files = $stmtF->fetchAll(PDO::FETCH_ASSOC);

            foreach ($files as $file) {
                $fTitle = addslashes($file['title']);
                $fName = addslashes($file['filename']);
                $fPath = addslashes($file['filepath']);
                $fEmail = addslashes($file['teacher_email']);
                $fTopicSlug = $file['topic_slug'] ? "'" . addslashes($file['topic_slug']) . "'" : "NULL";

                $output .= "INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('$subjSlug', $topicSelect, '$fTitle', '$fName', '$fPath', '$fEmail', $fTopicSlug);\n";
            }

            // Exercises
            $stmtE = $db->prepare("SELECT * FROM exercises WHERE topic_id = ?");
            $stmtE->execute([$topic['id']]);
            $exercises = $stmtE->fetchAll(PDO::FETCH_ASSOC);

            foreach ($exercises as $ex) {
                $eQuestion = addslashes($ex['question']);
                $eType = addslashes($ex['type']);
                $eA = addslashes($ex['option_a']);
                $eB = addslashes($ex['option_b']);
                $eC = addslashes($ex['option_c']);
                $eD = addslashes($ex['option_d']);
                $eCorrect = addslashes($ex['correct_answer']);
                $eExpl = addslashes($ex['explanation']);
                $eTitle = addslashes($ex['title']);

                $output .= "INSERT INTO exercises (topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title) VALUES ($topicSelect, '$eQuestion', '$eType', '$eA', '$eB', '$eC', '$eD', '$eCorrect', '$eExpl', '$eTitle');\n";
            }
        }
    }
}

file_put_contents('database.sql', $output);
echo "Full dump created: database.sql (" . strlen($output) . " bytes)\n";
?>