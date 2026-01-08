# HSGG Lernplattform 🎓

Willkommen zur **HSGG Lernplattform**, einer umfassenden Webanwendung für Schulen, die Lehrern ermöglicht, Lerninhalte zu erstellen, und Schülern, diese interaktiv zu bearbeiten.

## ✨ Features

- **Benutzerrollen**: Differenzierte Zugriffsrechte für Administratoren, Lehrer und Schüler.
- **Dynamische Inhalte**: Lehrer können Themen, Lektionen und Inhalte flexibel erstellen und verwalten.
- **Interaktive Übungen**: Unterstützung für Multiple-Choice und Lückentext-Übungen mit sofortigem Feedback.
- **PDF-Management**: Einfaches Hochladen und Verwalten von Lehrmaterialien im PDF-Format.
- **Responsive Design**: Modernes, benutzerfreundliches Interface, optimiert für Desktop und Tablets.
- **Kontaktformular**: Integriertes Nachrichtensystem für Schüler und Lehrer.

## 🛠 Technologien

- **Backend**: PHP 7.4+
- **Datenbank**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Design**: Modernes UI mit CSS Variables und Responsive Layouts

## 🚀 Installation & Setup

Befolge diese Schritte, um das Projekt lokal einzurichten:

### 1. Voraussetzungen
Stelle sicher, dass du eine lokale Serverumgebung installiert hast, z.B.:
- [XAMPP](https://www.apachefriends.org/)
- [MAMP](https://www.mamp.info/)
- [Docker](https://www.docker.com/)

### 2. Projekt klonen
Lade die Dateien herunter oder klone das Repository in dein Webserver-Verzeichnis (z.B. `htdocs`):
```bash
git clone https://github.com/DEIN_USERNAME/hsgg-school.git
```

### 3. Datenbank einrichten
1. Öffne dein Datenbank-Tool (z.B. phpMyAdmin).
2. Erstelle eine neue Datenbank (z.B. `hsgg_school`).
3. Importiere die Datei `database.sql`:
   - Wähle die Datenbank aus.
   - Klicke auf "Importieren".
   - Wähle `database.sql` aus dem Projektordner.

*Alternativ:* Du kannst das Setup-Skript `db_setup.php` über die Kommandozeile nutzen, wenn du die Credentials in `config.php` angepasst hast.

### 4. Konfiguration
Öffne die Datei `config.php` und passe die Datenbank-Verbindung an:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Dein Datenbank-Passwort
define('DB_NAME', 'hsgg_school');
```

## 🔑 Standard-Zugangsdaten

Nach der Installation ist ein Administrator-Account vorkonfiguriert:

| Rolle | Email | Passwort |
|-------|-------|----------|
| **Admin** | `itguy@hsgg.de` | `admin123` |

> ⚠️ **Wichtig**: Ändere dieses Passwort nach dem ersten Login!

## 📂 Projektstruktur

- **`config.php`**: Zentrale Konfiguration und Datenbank-Verbindung.
- **`dump_full.php`**: Hilfsskript zum Erstellen von Datenbank-Backups.
- **`uploads/`**: Speicherort für hochgeladene Bilder.
- **`pdfs/`**: Speicherort für Lehrmaterialien/PDFs.
- **`admin.php`**: Dashboard für Administratoren.
- **`teacher.php` / `teacher_unified.php`**: Dashboard und Editor für Lehrer.

## 📝 Lizenz

Dieses Projekt wurde als Schulprojekt für das HSGG entwickelt.

---
*Erstellt mit ❤️ für bessere Bildung.*
