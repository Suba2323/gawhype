
<?php
require_once __DIR__ . '/config/access_control.php';
requireSignedInUser();
require_once __DIR__ . '/config/database.php';
db();

echo "GAWHYPE Database Connected Successfully!";
?>
