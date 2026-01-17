<?php
$plaintext_password = 'adminpass';
$hashed_password = password_hash($plaintext_password, PASSWORD_DEFAULT);
echo "<h1>PHP Password Hash Generator</h1>";
echo "Plaintext Password: <strong>" . htmlspecialchars($plaintext_password) . "</strong><br><br>";
echo "<strong>Generated Hash:</strong> <br><textarea rows='3' cols='60' readonly>" . htmlspecialchars($hashed_password) . "</textarea><br><br>";
echo "<h3>Please copy the Generated Hash value EXACTLY (including \$2y\$, etc.) and paste it into the SQL query in phpMyAdmin in the next step.</h3>";
?>