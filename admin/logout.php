<?php
session_start();
session_destroy();
header("Location: http://localhost/visit/loginn.php");
exit();
?>