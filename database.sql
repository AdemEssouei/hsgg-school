-- php reset_db.php
-- php db_setup.php
CREATE DATABASE IF NOT EXISTS hsgg_school;
USE hsgg_school;

-- users structure
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'student',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- subjects structure
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `color` varchar(50) DEFAULT '#2c5f7f',
  `features` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- themes structure
CREATE TABLE IF NOT EXISTS `themes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `order_num` int(11) DEFAULT 0,
  `teacher_email` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_subject` (`subject`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- topics structure
CREATE TABLE IF NOT EXISTS `topics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `theme_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `order_num` int(11) DEFAULT 0,
  `teacher_email` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_theme` (`theme_id`),
  CONSTRAINT `fk_topics_theme` FOREIGN KEY (`theme_id`) REFERENCES `themes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- contact_messages structure
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- content structure
CREATE TABLE IF NOT EXISTS `content` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(50) NOT NULL,
  `topic_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content_text` text DEFAULT NULL,
  `image_path` varchar(500) DEFAULT NULL,
  `teacher_email` varchar(255) NOT NULL,
  `topic_slug` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_topic` (`topic_id`),
  KEY `idx_topic_slug` (`topic_slug`),
  CONSTRAINT `fk_content_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- exercises structure
CREATE TABLE IF NOT EXISTS `exercises` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL DEFAULT 'multiple_choice',
  `subject` varchar(50) NOT NULL,
  `topic_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `question` text NOT NULL,
  `option_a` varchar(255) DEFAULT NULL,
  `option_b` varchar(255) DEFAULT NULL,
  `option_c` varchar(255) DEFAULT NULL,
  `option_d` varchar(255) DEFAULT NULL,
  `correct_answer` text NOT NULL,
  `explanation` text DEFAULT NULL,
  `teacher_email` varchar(255) NOT NULL,
  `topic_slug` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_topic` (`topic_id`),
  KEY `idx_topic_slug` (`topic_slug`),
  CONSTRAINT `fk_exercises_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- files structure
CREATE TABLE IF NOT EXISTS `files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject` varchar(50) NOT NULL,
  `topic_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `filepath` varchar(255) NOT NULL,
  `teacher_email` varchar(255) NOT NULL,
  `topic_slug` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_topic` (`topic_id`),
  KEY `idx_topic_slug` (`topic_slug`),
  CONSTRAINT `fk_files_topic` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Users Data
INSERT INTO users (id, email, password, role, created_at) VALUES (3, 'itguy@hsgg.de', '$2y$12$dYLDx7wppgI/QnZ2MqCXO.yFXKdTkqdqEGPisLmhwp.SKLovOHKvm', 'admin', '2026-01-02 12:57:41') ON DUPLICATE KEY UPDATE email=email;

-- Default Subjects
INSERT INTO subjects (name, slug, description, image_url, color, features) VALUES ('Deutsch', 'deutsch', 'Lesen, Schreiben und Verstehen lernen', 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=600&h=400&fit=crop', '#c0392b', 'Texte lesen und verstehen|Aufsätze schreiben|Richtig sprechen') ON DUPLICATE KEY UPDATE name=name;
INSERT INTO subjects (name, slug, description, image_url, color, features) VALUES ('Mathematik', 'mathe', 'Rechnen und Probleme lösen', 'https://images.unsplash.com/photo-1635070041078-e363dbe005cb?w=600&h=400&fit=crop', '#2c5f7f', 'Rechnen üben|Formeln anwenden|Aufgaben lösen') ON DUPLICATE KEY UPDATE name=name;
INSERT INTO subjects (name, slug, description, image_url, color, features) VALUES ('Englisch', 'englisch', 'Englisch sprechen und verstehen', 'https://images.unsplash.com/photo-1546410531-bb4caa6b424d?w=600&h=400&fit=crop', '#6a1b9a', 'Englisch sprechen|Vokabeln lernen|Texte verstehen') ON DUPLICATE KEY UPDATE name=name;

-- DATA FOR SUBJECT: deutsch
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('deutsch', '1. Rechtschreibung', 1, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='1. Rechtschreibung' LIMIT 1), '1.1 Groß- und Kleinschreibung', 1, 'admin@hsgg.de', 'gross-und-kleinschreibung');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='gross-und-kleinschreibung' LIMIT 1), 'Was ist ein Merkmal von Nomen?', 'multiple_choice', 'Man kann sie steigern', 'Man schreibt sie groß', 'Sie beschreiben Tätigkeiten', 'Man schreibt sie klein', 'B', 'Nomen (Namenwörter) werden im Deutschen immer großgeschrieben.', 'Grundlagen Nomen', 'deutsch@hsgg.de');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='gross-und-kleinschreibung' LIMIT 1), '[Der] Junge spielt mit dem Ball.', 'fill_in_blank', '', '', '', '', '[\"Der\"]', 'Satzanfänge werden immer großgeschrieben.', 'Satzanfänge', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='1. Rechtschreibung' LIMIT 1), '1.2 s, ss oder ß?', 2, 'admin@hsgg.de', 's-ss-oder-sz');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='s-ss-oder-sz' LIMIT 1), 'Das Eis schmeckt sü[...].', 'fill_in_blank', '', '', '', '', '[\"ß\"]', 'Nach langem Vokal steht ß.', 's, ss oder ß?', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='1. Rechtschreibung' LIMIT 1), '1.3 Doppelkonsonanten', 3, 'admin@hsgg.de', 'doppelkonsonanten');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='doppelkonsonanten' LIMIT 1), 'Wa[...]er (s/ss?)', 'fill_in_blank', '', '', '', '', '[\"ss\"]', 'Nach kurzem Vokal folgt oft ein Doppelkonsonant.', 'Doppelkonsonanten Übung', 'deutsch@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('deutsch', '2. Grammatik', 2, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='2. Grammatik' LIMIT 1), '2.1 Wortarten', 1, 'admin@hsgg.de', 'wortarten');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='wortarten' LIMIT 1), 'Welches Wort ist ein Verb?', 'multiple_choice', 'Haus', 'schnell', 'laufen', 'grün', 'C', 'Laufen ist ein Tunwort (Verb).', 'Wortarten erkennen', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='2. Grammatik' LIMIT 1), '2.2 Zeitformen', 2, 'admin@hsgg.de', 'zeitformen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='zeitformen' LIMIT 1), 'Präteritum von \"gehen\"?', 'fill_in_blank', '', '', '', '', 'ging', 'Er ging nach Hause.', 'Zeitformen: Präteritum', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='2. Grammatik' LIMIT 1), '2.3 Die vier Fälle', 3, 'admin@hsgg.de', 'die-vier-faelle');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='die-vier-faelle' LIMIT 1), 'Der Hund des [Mannes]. (Fall?)', 'multiple_choice', 'Nominativ', 'Genitiv', 'Dativ', 'Akkusativ', 'B', 'Wessen Hund? Des Mannes (Genitiv).', 'Kasus bestimmen', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='2. Grammatik' LIMIT 1), '2.4 Satzbau und Satzglieder', 4, 'admin@hsgg.de', 'satzbau-und-satzglieder');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='satzbau-und-satzglieder' LIMIT 1), 'Bestimme das Subjekt: \"Der schnelle Vogel fliegt hoch.\"', 'fill_in_blank', '', '', '', '', '[\"Der schnelle Vogel\"]', 'Wer oder was fliegt hoch? Der schnelle Vogel.', 'Satzglieder: Subjekt', 'deutsch@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('deutsch', '3. Texte verstehen', 3, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='3. Texte verstehen' LIMIT 1), '3.1 Lesetechniken', 1, 'admin@hsgg.de', 'lesetechniken');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='lesetechniken' LIMIT 1), 'Was ist \"Überfliegen\"?', 'multiple_choice', 'Jedes Wort lesen', 'Den Text grob scannen', 'Den Text auswendig lernen', 'Den Text abschreiben', 'B', 'Überfliegen (Skimming) hilft, einen ersten Überblick zu bekommen.', 'Lesetechnik: Skimming', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='3. Texte verstehen' LIMIT 1), '3.2 Textarten erkennen', 2, 'admin@hsgg.de', 'textarten-erkennen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='textarten-erkennen' LIMIT 1), 'Was für ein Text ist ein Rezept?', 'multiple_choice', 'Erzählung', 'Gedicht', 'Sachtext / Anleitung', 'Roman', 'C', 'Ein Rezept ist eine Anleitung.', 'Textarten', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='3. Texte verstehen' LIMIT 1), '3.3 Sachtexte analysieren', 3, 'admin@hsgg.de', 'sachtexte-analysieren');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='sachtexte-analysieren' LIMIT 1), 'Was gehört in die Einleitung einer Analyse?', 'multiple_choice', 'Meinung', 'Zusammenfassung', 'Titel, Autor, Thema', 'Spannungsbogen', 'C', 'TATTE: Titel, Autor, Textart, Thema, Erscheinungsjahr.', 'Analyse Aufbau', 'deutsch@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('deutsch', '4. Aufsätze schreiben', 4, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='4. Aufsätze schreiben' LIMIT 1), '4.1 Erzählungen', 1, 'admin@hsgg.de', 'erzaehlungen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='erzaehlungen' LIMIT 1), 'Welcher Teil ist der Höhepunkt?', 'multiple_choice', 'Einleitung', 'Schluss', 'Hauptteil', 'Überschrift', 'C', 'Der Höhepunkt befindet sich im Hauptteil.', 'Spannungskurve', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='4. Aufsätze schreiben' LIMIT 1), '4.2 Berichte', 2, 'admin@hsgg.de', 'berichte');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='berichte' LIMIT 1), 'In welcher Zeitform schreibt man einen Bericht?', 'multiple_choice', 'Präsens', 'Präteritum', 'Futur', 'Perfekt', 'B', 'Berichte über Vergangenes werden meist im Präteritum verfasst.', 'Bericht Zeitform', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='4. Aufsätze schreiben' LIMIT 1), '4.3 Beschreibungen', 3, 'admin@hsgg.de', 'beschreibungen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='beschreibungen' LIMIT 1), 'Was ist wichtig bei einer Personenbeschreibung?', 'multiple_choice', 'Spannung aufbauen', 'Logische Reihenfolge (Kopf bis Fuß)', 'Viele Dialoge', 'Ein überraschendes Ende', 'B', 'Man beschreibt strukturiert, z.B. von oben nach unten.', 'Personenbeschreibung', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='4. Aufsätze schreiben' LIMIT 1), '4.4 Argumentationen', 4, 'admin@hsgg.de', 'argumentationen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='argumentationen' LIMIT 1), 'Was ist ein Argument?', 'multiple_choice', 'Eine Behauptung ohne Beleg', 'Eine Begründung für eine These', 'Eine Frage', 'Ein Ausruf', 'B', 'Ein Argument stützt eine These.', 'Argumentieren', 'deutsch@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('deutsch', '5. Literatur', 5, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='5. Literatur' LIMIT 1), '5.1 Gedichte verstehen', 1, 'admin@hsgg.de', 'gedichte-verstehen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='gedichte-verstehen' LIMIT 1), 'Was reimt sich auf \"Herz\"?', 'fill_in_blank', '', '', '', '', 'Schmerz', 'Herz - Schmerz ist ein klassischer Reim.', 'Reime finden', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='5. Literatur' LIMIT 1), '5.2 Kurzgeschichten', 2, 'admin@hsgg.de', 'kurzgeschichten');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='kurzgeschichten' LIMIT 1), 'Merkmal von Kurzgeschichten?', 'multiple_choice', 'Viele Kapitel', 'Unvermittelter Einstieg', 'Happy End Garantie', 'Reimform', 'B', 'Typisch ist der direkte Einstieg ins Geschehen.', 'Merkmale Kurzgeschichte', 'deutsch@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='deutsch' AND name='5. Literatur' LIMIT 1), '5.3 Fabeln und Märchen', 3, 'admin@hsgg.de', 'fabeln-und-maerchen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('deutsch', (SELECT id FROM topics WHERE slug='fabeln-und-maerchen' LIMIT 1), 'Wer gewinnt im Märchen meistens?', 'multiple_choice', 'Das Böse', 'Der Wolf', 'Das Gute', 'Niemand', 'C', 'Im Märchen siegt meist das Gute.', 'Märchenmerkmale', 'deutsch@hsgg.de');
-- DATA FOR SUBJECT: mathe
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('mathe', '1. Rechnen', 1, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='1. Rechnen' LIMIT 1), '1.1 Addition und Subtraktion', 1, 'admin@hsgg.de', 'addition-und-subtraktion');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='addition-und-subtraktion' LIMIT 1), 'Addition und Substraktion', 'Addition und Substraktion.pdf', 'pdfs/mathe/Addition und Substraktion.pdf', 'admin@hsgg.de', 'addition-und-subtraktion');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='addition-und-subtraktion' LIMIT 1), '15 + 7 = ?', 'multiple_choice', '21', '22', '23', '24', 'B', '15 + 5 = 20, 20 + 2 = 22.', 'Kopfrechnen Addition', 'mathe@hsgg.de');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='addition-und-subtraktion' LIMIT 1), '50 - [12] = 38', 'fill_in_blank', '', '', '', '', '[\"12\"]', 'Um auf 38 zu kommen, müssen wir von 50 genau 12 abziehen.', 'Lückentext Subtraktion', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='1. Rechnen' LIMIT 1), '1.2 Multiplikation und Division', 2, 'admin@hsgg.de', 'multiplikation-und-division');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='multiplikation-und-division' LIMIT 1), 'Multiplikation und Division', 'Multiplikation und Division.pdf', 'pdfs/mathe/Multiplikation und Division.pdf', 'admin@hsgg.de', 'multiplikation-und-division');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='multiplikation-und-division' LIMIT 1), '6 * 7 = ?', 'multiple_choice', '36', '42', '48', '56', 'B', 'Kleines Einmaleins: 6 mal 7 ist 42.', 'Einmaleins Übung', 'mathe@hsgg.de');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='multiplikation-und-division' LIMIT 1), '24 : [4] = 6', 'fill_in_blank', '', '', '', '', '[\"4\"]', '24 geteilt durch 6 ist 4.', 'Division Basics', 'mathe@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('mathe', '2. Bruchrechnen', 2, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='2. Bruchrechnen' LIMIT 1), '2.1 Bruchrechnung - Einführung', 1, 'admin@hsgg.de', 'bruchrechnung-einfuehrung');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='bruchrechnung-einfuehrung' LIMIT 1), 'Bruchrechnung-Einfuerung', 'Bruchrechnung-Einfuerung.pdf', 'pdfs/mathe/Bruchrechnung-Einfuerung.pdf', 'admin@hsgg.de', 'bruchrechnung-einfuehrung');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='bruchrechnung-einfuehrung' LIMIT 1), 'Was ist der obere Teil eines Bruchs?', 'multiple_choice', 'Nenner', 'Zähler', 'Strich', 'Summe', 'B', 'Oben Zähler, unten Nenner.', 'Bruch Begriffe', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='2. Bruchrechnen' LIMIT 1), '2.2 Brüche erweitern und kürzen', 2, 'admin@hsgg.de', 'brueche-erweitern-und-kuerzen');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='brueche-erweitern-und-kuerzen' LIMIT 1), 'Brueche-Erweitern und Kuerzen', 'Brueche-Erweitern und Kuerzen.pdf', 'pdfs/mathe/Brueche-Erweitern und Kuerzen.pdf', 'admin@hsgg.de', 'brueche-erweitern-und-kuerzen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='brueche-erweitern-und-kuerzen' LIMIT 1), 'Erweitere 1/2 mit 2.', 'fill_in_blank', '', '', '', '', '2/4', 'Zähler und Nenner mal 2: 1*2=2, 2*2=4.', 'Bruch Erweitern', 'mathe@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('mathe', '3. Geometrie', 3, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='3. Geometrie' LIMIT 1), '3.1 Rechtecke und Quadrate - Fläche', 1, 'admin@hsgg.de', 'rechtecke-und-quadrate-flaeche');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='rechtecke-und-quadrate-flaeche' LIMIT 1), 'Geometrie- Rechtecke und Quadrate', 'Geometrie- Rechtecke und Quadrate.pdf', 'pdfs/mathe/Geometrie- Rechtecke und Quadrate.pdf', 'admin@hsgg.de', 'rechtecke-und-quadrate-flaeche');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='rechtecke-und-quadrate-flaeche' LIMIT 1), 'Fläche eines Quadrats mit Seite a=5?', 'fill_in_blank', '', '', '', '', '25', 'A = a * a = 5 * 5 = 25.', 'Quadrat Fläche', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='3. Geometrie' LIMIT 1), '3.2 Umfang von Rechtecken und Quadraten', 2, 'admin@hsgg.de', 'umfang-von-rechtecken-und-quadraten');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='umfang-von-rechtecken-und-quadraten' LIMIT 1), 'Umfang Rechteck: a=3, b=4?', 'fill_in_blank', '', '', '', '', '14', 'U = 2*a + 2*b = 6 + 8 = 14.', 'Rechteck Umfang', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='3. Geometrie' LIMIT 1), '3.3 Dreiecke - Flächeninhalt', 3, 'admin@hsgg.de', 'dreiecke-flaecheninhalt');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='dreiecke-flaecheninhalt' LIMIT 1), 'Geometrie- Dreiecke und Flaecheninhalt', 'Geometrie- Dreiecke und Flaecheninhalt.pdf', 'pdfs/mathe/Geometrie- Dreiecke und Flaecheninhalt.pdf', 'admin@hsgg.de', 'dreiecke-flaecheninhalt');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='dreiecke-flaecheninhalt' LIMIT 1), 'Formel für Dreiecksfläche?', 'multiple_choice', 'a * b', 'g * h / 2', 'a + b + c', 'r * r * pi', 'B', 'Grundseite mal Höhe durch 2.', 'Dreieck Formel', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='3. Geometrie' LIMIT 1), '3.4 Kreise - Umfang und Fläche', 4, 'admin@hsgg.de', 'kreise-umfang-und-flaeche');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='kreise-umfang-und-flaeche' LIMIT 1), 'Geometire-Kreise-Umfang und Flaeche', 'Geometire-Kreise-Umfang und Flaeche.pdf', 'pdfs/mathe/Geometire-Kreise-Umfang und Flaeche.pdf', 'admin@hsgg.de', 'kreise-umfang-und-flaeche');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='kreise-umfang-und-flaeche' LIMIT 1), 'Was ist Pi ungefähr?', 'fill_in_blank', '', '', '', '', '3.14', 'Pi ist ca. 3,14159...', 'Zahl Pi', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='3. Geometrie' LIMIT 1), '3.5 Volumen von Quadern', 5, 'admin@hsgg.de', 'volumen-von-quadern');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='volumen-von-quadern' LIMIT 1), 'Geometrie-Voulumen und Quadrate', 'Geometrie-Voulumen und Quadrate.pdf', 'pdfs/mathe/Geometrie-Voulumen und Quadrate.pdf', 'admin@hsgg.de', 'volumen-von-quadern');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='volumen-von-quadern' LIMIT 1), 'Volumen eines Würfels mit a=2?', 'fill_in_blank', '', '', '', '', '8', 'V = a * a * a = 2 * 2 * 2 = 8.', 'Volumen Würfel', 'mathe@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('mathe', '4. Dezimalsysteme & Prozentrechnung', 4, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='4. Dezimalsysteme & Prozentrechnung' LIMIT 1), '4.1 Dezimalsystem - Einführung', 1, 'admin@hsgg.de', 'dezimalsystem-einfuehrung');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='dezimalsystem-einfuehrung' LIMIT 1), 'Dezimalsystem-Einfeuhrung', 'Dezimalsystem-Einfeuhrung.pdf', 'pdfs/mathe/Dezimalsystem-Einfeuhrung.pdf', 'admin@hsgg.de', 'dezimalsystem-einfuehrung');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='dezimalsystem-einfuehrung' LIMIT 1), 'Welche Stelle ist die 5 in 12,50?', 'multiple_choice', 'Einer', 'Zehntel', 'Hundertstel', 'Zehner', 'B', 'Erste Stelle nach dem Komma ist Zehntel.', 'Stellenwert', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='4. Dezimalsysteme & Prozentrechnung' LIMIT 1), '4.2 Dezimalzahlen runden', 2, 'admin@hsgg.de', 'dezimalzahlen-runden');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='dezimalzahlen-runden' LIMIT 1), 'Dezimalzahlen-Runden', 'Dezimalzahlen-Runden.pdf', 'pdfs/mathe/Dezimalzahlen-Runden.pdf', 'admin@hsgg.de', 'dezimalzahlen-runden');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='dezimalzahlen-runden' LIMIT 1), 'Runde 3,456 auf Hundertstel.', 'fill_in_blank', '', '', '', '', '3,46', 'Die tausendstel Stelle ist 6, also aufrunden.', 'Runden', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='4. Dezimalsysteme & Prozentrechnung' LIMIT 1), '4.3 Prozentrechnung - Einführung', 3, 'admin@hsgg.de', 'prozentrechnung-einfuehrung');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='prozentrechnung-einfuehrung' LIMIT 1), 'Potenzrechnung-Einfuehrung', 'Potenzrechnung-Einfuehrung.pdf', 'pdfs/mathe/Potenzrechnung-Einfuehrung.pdf', 'admin@hsgg.de', 'prozentrechnung-einfuehrung');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='prozentrechnung-einfuehrung' LIMIT 1), 'Was ist 50% als Bruch?', 'fill_in_blank', '', '', '', '', '1/2', '50 von 100 ist die Hälfte.', 'Prozent zu Bruch', 'mathe@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('mathe', '5. Zinsen & Wahrscheinlichkeit', 5, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='5. Zinsen & Wahrscheinlichkeit' LIMIT 1), '5.1 Zinsrechnung', 1, 'admin@hsgg.de', 'zinsrechnung');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='zinsrechnung' LIMIT 1), 'Zinsrechnung', 'Zinsrechnung.pdf', 'pdfs/mathe/Zinsrechnung.pdf', 'admin@hsgg.de', 'zinsrechnung');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='zinsrechnung' LIMIT 1), 'Was bedeutet \"p%\" in der Zinsformel?', 'multiple_choice', 'Kapital', 'Zinssatz', 'Zeit', 'Zinsen', 'B', 'p% steht für den Zinssatz.', 'Grundbegriffe Zinsen', 'mathe@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='5. Zinsen & Wahrscheinlichkeit' LIMIT 1), '5.2 Wahrscheinlichkeitsrechnung - Einführung', 2, 'admin@hsgg.de', 'wahrscheinlichkeitsrechnung');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='wahrscheinlichkeitsrechnung' LIMIT 1), 'Wahrscheinlichkeitsrechnung', 'Wahrscheinlichkeitsrechnung.pdf', 'pdfs/mathe/Wahrscheinlichkeitsrechnung.pdf', 'admin@hsgg.de', 'wahrscheinlichkeitsrechnung');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='wahrscheinlichkeitsrechnung' LIMIT 1), 'Wahrscheinlichkeit \"Kopf\" beim Münzwurf?', 'fill_in_blank', '', '', '', '', '50%', 'Es gibt zwei Seiten, also 1 von 2.', 'Münzwurf', 'mathe@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('mathe', '6. Daten und Diagramme', 6, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='mathe' AND name='6. Daten und Diagramme' LIMIT 1), '6.1 Diagramme und Graphen', 1, 'admin@hsgg.de', 'diagramme-und-graphen');
INSERT INTO files (subject, topic_id, title, filename, filepath, teacher_email, topic_slug) VALUES ('mathe', (SELECT id FROM topics WHERE slug='diagramme-und-graphen' LIMIT 1), 'Diagramme und Graphen', 'Diagramme und Graphen.pdf', 'pdfs/mathe/Diagramme und Graphen.pdf', 'admin@hsgg.de', 'diagramme-und-graphen');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('mathe', (SELECT id FROM topics WHERE slug='diagramme-und-graphen' LIMIT 1), 'Welches Diagramm hat \"Tortenstücke\"?', 'multiple_choice', 'Balkendiagramm', 'Säulendiagramm', 'Kreisdiagramm', 'Kurvendiagramm', 'C', 'Ein Kreisdiagramm teilt Anteile wie Tortenstücke auf.', 'Diagrammtypen', 'mathe@hsgg.de');


-- DATA FOR SUBJECT: englisch
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('englisch', '1. Grammatik: Zeitformen', 1, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='1. Grammatik: Zeitformen' LIMIT 1), '1.1 Simple Present vs. Present Progressive', 1, 'admin@hsgg.de', 'simple-present-vs-progressive');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='simple-present-vs-progressive' LIMIT 1), 'Signal word for Simple Present?', 'multiple_choice', 'now', 'at the moment', 'usually', 'yesterday', 'C', 'Usually indicates a regular action.', 'Signal Words', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='1. Grammatik: Zeitformen' LIMIT 1), '1.2 Simple Past vs. Present Perfect', 2, 'admin@hsgg.de', 'simple-past-vs-present-perfect');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='simple-past-vs-present-perfect' LIMIT 1), 'I [have seen] that movie.' , 'fill_in_blank', '', '', '', '', '[\"have seen\"]', 'Present perfect: have + past participle.', 'Present Perfect Form', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='1. Grammatik: Zeitformen' LIMIT 1), '1.3 Die Zukunftsformen (Will vs. Going to)', 3, 'admin@hsgg.de', 'future-forms');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='future-forms' LIMIT 1), 'Look at those clouds! It [is going to rain].', 'fill_in_blank', '', '', '', '', '[\"is going to rain\"]', 'Going-to future for predictions based on evidence.', 'Prediction', 'admin@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('englisch', '2. Satzbau & komplexe Grammatik', 2, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='2. Satzbau & komplexe Grammatik' LIMIT 1), '2.1 If-Clauses (Bedingungssätze Typ 1, 2, 3)', 1, 'admin@hsgg.de', 'if-clauses');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='if-clauses' LIMIT 1), 'If it rains, I [will stay] at home.', 'fill_in_blank', '', '', '', '', '[\"will stay\"]', 'Type 1: If + Present, will-future.', 'If-Clause Type 1', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='2. Satzbau & komplexe Grammatik' LIMIT 1), '2.2 Das Passiv (Passive Voice)', 2, 'admin@hsgg.de', 'passive-voice');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='passive-voice' LIMIT 1), 'The letter [was written] by Tom.', 'fill_in_blank', '', '', '', '', '[\"was written\"]', 'Past Passive: was/were + past participle.', 'Passive Simple Past', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='2. Satzbau & komplexe Grammatik' LIMIT 1), '2.3 Indirekte Rede (Reported Speech)', 3, 'admin@hsgg.de', 'reported-speech');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='reported-speech' LIMIT 1), 'He said: \"I am tired.\" -> He said he [was] tired.', 'fill_in_blank', '', '', '', '', '[\"was\"]', 'Backshift: am -> was.', 'Backshift of Tenses', 'admin@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('englisch', '3. Textproduktion (Writing)', 3, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='3. Textproduktion (Writing)' LIMIT 1), '3.1 Einen \"Comment\" schreiben', 1, 'admin@hsgg.de', 'writing-comment');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='writing-comment' LIMIT 1), 'What comes first in a comment?', 'multiple_choice', 'Conclusion', 'Introduction', 'Main arguments', 'Signature', 'B', 'Introduction states the topic and your opinion.', 'Structure Comment', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='3. Textproduktion (Writing)' LIMIT 1), '3.2 Textanalyse (Sachtexte analysieren)', 2, 'admin@hsgg.de', 'text-analysis');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='text-analysis' LIMIT 1), 'Synonym for \"author\"?', 'multiple_choice', 'Reader', 'Writer', 'Publisher', 'Actor', 'B', 'Author = Writer.', 'Vocabulary Analysis', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='3. Textproduktion (Writing)' LIMIT 1), '3.3 Linking Words (Verbindungswörter)', 3, 'admin@hsgg.de', 'linking-words');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='linking-words' LIMIT 1), 'Translate \"jedoch\":', 'multiple_choice', 'and', 'because', 'however', 'so', 'C', 'jedoch/aber = however.', 'Translation', 'admin@hsgg.de');
INSERT INTO themes (subject, name, order_num, teacher_email) VALUES ('englisch', '4. Vokabeln & Methoden', 4, 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='4. Vokabeln & Methoden' LIMIT 1), '4.1 False Friends (Falsche Freunde)', 1, 'admin@hsgg.de', 'false-friends');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='false-friends' LIMIT 1), 'What does \"to become\" mean?', 'multiple_choice', 'bekommen', 'werden', 'kommen', 'sein', 'B', 'become = werden. get = bekommen.', 'Become vs Bekommen', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='4. Vokabeln & Methoden' LIMIT 1), '4.2 Bildbeschreibung (Picture Description)', 2, 'admin@hsgg.de', 'picture-description');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='picture-description' LIMIT 1), 'In the [foreground], there is a car.', 'fill_in_blank', '', '', '', '', '[\"foreground\"]', 'Gegenteil von background.', 'Positions', 'admin@hsgg.de');
INSERT INTO topics (theme_id, name, order_num, teacher_email, slug) VALUES ((SELECT id FROM themes WHERE subject='englisch' AND name='4. Vokabeln & Methoden' LIMIT 1), '4.3 Präsentationen halten auf Englisch', 3, 'admin@hsgg.de', 'presentations');
INSERT INTO exercises (subject, topic_id, question, type, option_a, option_b, option_c, option_d, correct_answer, explanation, title, teacher_email) VALUES ('englisch', (SELECT id FROM topics WHERE slug='presentations' LIMIT 1), 'Good morning [ladies] and gentlemen.', 'fill_in_blank', '', '', '', '', '[\"ladies\"]', 'Standardbegrüßung.', 'Greeting', 'admin@hsgg.de');
