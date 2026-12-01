<?php

require_once __DIR__ . "/../config/database.php";

echo "Database file loaded successfully.<br>";

if (isset($conn) && $conn instanceof mysqli) {
    echo "Database connection successful!";
} else {
    echo "Connection variable is missing.";
}
