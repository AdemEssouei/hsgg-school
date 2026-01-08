<?php
require_once 'config.php';

// Ensure admin exists
ensureDefaultAdmin();

$error = '';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Bitte E-Mail und Passwort eingeben!';
    } else {
        $user = findUserByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            session_regenerate_id(true);
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['login_time'] = time();

            header('Location: home.php');
            exit;
        } else {
            $error = 'Falsche E-Mail oder Passwort!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HSGG</title>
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
            <img src="images/HSGG-Logo.png" alt="HSGG Logo" class="logo-img">

            <?php if ($error): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="input-group">
                    <span class="icon">@</span>
                    <input type="email" name="email" placeholder="E-Mail" required>
                </div>

                <div class="input-group">
                    <span class="icon toggle-password">👁️</span>
                    <input type="password" name="password" placeholder="Passwort" required>
                </div>

                <button type="submit" class="btn">Login</button>
                <p class="switch">Neu bei HSGG? <a href="register.php">Hier registrieren</a></p>
                <p class="switch"><a href="index.html">Zurück zur Startseite</a></p>
            </form>
        </div>
    </div>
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