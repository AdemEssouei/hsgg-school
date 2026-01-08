<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwörter stimmen nicht überein";
    } else {
        $db = getDB();

        // Check availability
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Diese E-Mail ist bereits registriert";
        } else {
            // Register new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, 'student')");
            $stmt->execute([$email, $hashed_password]);

            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrieren</title>
    <link rel="stylesheet" href="lostyle.css">
</head>

<body>
    <div class="container">
        <div class="text-box">
            <h1>Willkommen!</h1>
            <p>Melden Sie sich an, um Ihre aktuellen Mitteilungen und Aufgaben zu finden.</p>
            <p class="note">Ihre Schulressourcen sind nur einen Klick entfernt!</p>
        </div>

        <div class="form-box">
            <img src="images/HSGG-Logo.png" alt="HSGG Logo" class="logo-img" style="width: 60px; margin-bottom: 20px;">
            <form method="post">

                <?php if (isset($error)): ?>
                    <p style="color: red; text-align: center;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <div class="input-group">
                    <span class="icon">@</span>
                    <input type="email" name="email" placeholder="E-Mail"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>

                <div class="input-group">
                    <span class="icon toggle-password">👁️</span>
                    <input type="password" name="password" placeholder="Passwort" required>
                </div>

                <div class="input-group">
                    <span class="icon toggle-password">👁️</span>
                    <input type="password" name="confirm_password" placeholder="Passwort wiederholen" required>
                </div>

                <button type="submit" class="btn">Registrieren</button>
                <p class="switch">Schon registriert? <a href="login.php">Zum Login</a></p>
                <p class="switch"><a href="index.html">Zurück zur Startseite</a></p>
            </form>
        </div>
    </div>
</body>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggles = document.querySelectorAll('.toggle-password');
        toggles.forEach(toggle => {
            toggle.addEventListener('click', function () {
                const input = this.nextElementSibling;
                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                this.classList.toggle('showing');
            });
        });
    });
</script>
</body>

</html>