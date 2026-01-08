<?php
require_once 'config.php';
$db = getDB();

function slugify($text)
{
    // replace non letter or digits by -
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // transliterate
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    // remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    // trim
    $text = trim($text, '-');
    // remove duplicate -
    $text = preg_replace('~-+~', '-', $text);
    // lowercase
    $text = strtolower($text);
    return $text;
}

// Special mapping for tricky files
$manualMapping = [
    'geometire-kreise-umfang-und-flaeche' => 'kreise-umfang-und-flaeche',
    'geometrie-voulumen-und-quadrate' => 'volumen-von-quadern',
    'geometrie-rechtecke-und-quadrate' => 'rechtecke-und-quadrate-flaeche',
    'dezimalsystem-einfeuhrung' => 'dezimalsystem-einfuehrung',
    'geometrie-dreiecke-und-flaecheninhalt' => 'dreiecke-flaecheninhalt'
];

$baseDir = __DIR__ . '/pdfs';
$subjects = ['mathe' => 'mathe', 'deutsch' => 'deutsch', 'englisch' => 'englisch'];

foreach ($subjects as $folder => $subjectSlug) {
    $dir = $baseDir . '/' . $folder;
    if (!is_dir($dir))
        continue;

    echo "Scanning $folder...\n";
    $files = scandir($dir);

    foreach ($files as $file) {
        if ($file === '.' || $file === '..')
            continue;
        if (pathinfo($file, PATHINFO_EXTENSION) !== 'pdf')
            continue;

        $rawName = pathinfo($file, PATHINFO_FILENAME);
        // Normalize filename to slug-like
        // manual replacements for umlauts bef+ore slugify to match DB style
        $cleanName = str_replace(
            ['ä', 'ö', 'ü', 'Ä', 'Ö', 'Ü', 'ß'],
            ['ae', 'oe', 'ue', 'Ae', 'Oe', 'Ue', 'ss'],
            $rawName
        );
        $fileSlug = slugify($cleanName);

        echo "  File: $file -> Slug: $fileSlug\n";

        // Try to match with DB topics
        // Strategy 1: Exact slug match
        // Strategy 2: Contains match
        // Strategy 3: Manual map

        $topicSlug = null;

        if (isset($manualMapping[$fileSlug])) {
            $topicSlug = $manualMapping[$fileSlug];
            echo "    -> Manual match: $topicSlug\n";
        } else {
            // Try to find a topic that matches reasonably well
            // We fetch all topics for this subject
            $stmt = $db->prepare("SELECT * FROM topics WHERE slug IS NOT NULL AND theme_id IN (SELECT id FROM themes WHERE subject = ?)");
            $stmt->execute([$subjectSlug]);
            $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $bestMatch = null;
            $bestLev = 1000;

            foreach ($topics as $topic) {
                // Exact match
                if ($topic['slug'] === $fileSlug) {
                    $topicSlug = $topic['slug'];
                    break;
                }

                // Levenshtein
                $lev = levenshtein($fileSlug, $topic['slug']);
                if ($lev < 5 && $lev < $bestLev) { // Threshold 5 char diff
                    $bestLev = $lev;
                    $bestMatch = $topic['slug'];
                }

                // Substring match
                // If file slug contains topic slug or vice versa
                if (strpos($fileSlug, $topic['slug']) !== false || strpos($topic['slug'], $fileSlug) !== false) {
                    // Prioritize exact substring but continue to check others? 
                    // Usually substring is strong signal.
                    // But 'rechtecke' matches multiple.
                }
            }

            if (!$topicSlug && $bestMatch) {
                $topicSlug = $bestMatch;
                echo "    -> Levenshtein match ($bestLev): $topicSlug\n";
            }
        }

        if ($topicSlug) {
            // Get Topic ID
            $stmt = $db->prepare("SELECT id FROM topics WHERE slug = ?");
            $stmt->execute([$topicSlug]);
            $t = $stmt->fetch();

            if ($t) {
                $topicId = $t['id'];

                // Insert into files table
                // Check if exists
                $chk = $db->prepare("SELECT id FROM files WHERE filename = ? AND topic_id = ?");
                $chk->execute([$file, $topicId]);
                if (!$chk->fetch()) {
                    $ins = $db->prepare("INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $relPath = "pdfs/$folder/$file";
                    $ins->execute([$subjectSlug, $topicId, $rawName, $file, $relPath, 'admin@hsgg.de', $topicSlug]);
                    echo "    -> LINKED to topic ID $topicId\n";
                } else {
                    echo "    -> Already linked.\n";
                }
            }
        } else {
            echo "    -> NO MATCH FOUND\n";
        }
    }
}
?>