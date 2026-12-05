<?php
echo "<h1>Testing Root Access</h1>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Current File: " . __FILE__ . "</p>";
echo "<p><a href='main.php?page=home'>Test Main.php</a></p>";
?>