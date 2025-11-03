<?php
echo "<h2>Password Hash Generator</h2>";

$password = '1234';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: <strong>" . $password . "</strong><br>";
echo "Generated Hash: <strong>" . $hash . "</strong><br><br>";

// Test the hash
if (password_verify($password, $hash)) {
    echo "✅ Hash verification: <strong>SUCCESS</strong><br>";
    echo "This hash will work with your PHP installation.";
} else {
    echo "❌ Hash verification: <strong>FAILED</strong>";
}

echo "<br><br>";
echo "Copy the hash below and use it in your SQL command:";
echo "<pre style='background: #f0f0f0; padding: 10px;'>" . $hash . "</pre>";
?>