<?php
session_start();
session_destroy(); // Détruit la session en cours
header("Location: page d'acceuil.php"); // Redirige vers la page d'accueil
exit();
?>
