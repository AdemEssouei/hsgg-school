<?php
require_once 'config.php';

echo "Testing database connection...<br>";

try {
    $db = getDB();
    echo "✅ Database connected!<br>";

    // Try to insert a test user
    $email = "test" . time() . "@hsgg.de";
    echo "Trying to create user: $email<br>";

    $result = createUser($email, "test123");

    if ($result) {
        echo "✅ User created successfully!<br>";
    } else {
        echo "❌ Failed to create user (returned false)<br>";
    }

    // Check if user exists
    $user = findUserByEmail($email);
    if ($user) {
        echo "✅ User found in database!<br>";
        echo "Email: " . $user['email'] . "<br>";
    } else {
        echo "❌ User not found in database<br>";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: " . $e->getTraceAsString();
}
?>