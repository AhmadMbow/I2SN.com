<?php
session_start();
session_destroy();
header('Location: Etudiants.php');
exit;
?>
