<?php
echo "Backend is accessible!<br>";
echo "Current directory: " . __DIR__ . "<br>";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "PHP version: " . PHP_VERSION . "<br>";
echo "SSH2 loaded: " . (extension_loaded('ssh2') ? 'Yes' : 'No') . "<br>";
?>
