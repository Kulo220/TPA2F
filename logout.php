<?php
require __DIR__ . '/fonctions.php';

// Vide la session, supprime le cookie, détruit la session côté serveur
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();

header('Location: login.php');
exit;
