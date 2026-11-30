<?php
require __DIR__ . '/fonctions.php';
require __DIR__ . '/db.php';

// Déjà connecté (les 2 étapes faites) : direction l'espace adhérent
if (!empty($_SESSION['user_id'])) { header('Location: espace_adherent.php'); exit; }

$erreur = '';
if (($_GET['erreur'] ?? '') === 'trop_d_essais') {
    $erreur = 'Trop d\'essais incorrects : recommencez la connexion.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM adherents WHERE email = ?');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $adherent = $stmt->fetch();

    // ===== ÉTAPE 1 : le mot de passe (facteur « connaissance ») =====
    if ($adherent && password_verify($_POST['mot_de_passe'] ?? '', $adherent['mot_de_passe'])) {

        if ($adherent['methode_2fa'] === 'aucune') {
            // Pas de 2FA activé : connexion directe (on l'invitera à activer le 2FA)
            connecter_adherent($adherent);
            header('Location: espace_adherent.php');
            exit;
        }

        // 2FA activé : l'adhérent N'EST PAS connecté, on garde juste son id « en attente »
        session_regenerate_id(true);
        $_SESSION['id_en_attente'] = $adherent['id'];
        $_SESSION['essais'] = 0;

        // Mail ou SMS : on génère et « envoie » un code maintenant
        if (in_array($adherent['methode_2fa'], ['mail', 'sms'], true)) {
            envoyer_code_otp($pdo, $adherent);
        }

        header('Location: verifier_2fa.php');
        exit;
    }

    // Même message que l'e-mail existe ou non : on ne révèle pas quels comptes existent
    $erreur = 'E-mail ou mot de passe incorrect.';
}

page_debut('Connexion');
?>
<?php if ($erreur): ?><p class="erreur"><?= h($erreur) ?></p><?php endif; ?>
<form method="post">
  <label>E-mail <input type="email" name="email" required autocomplete="username"></label>
  <label>Mot de passe <input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
  <button>Se connecter</button>
</form>
<p>Pas encore adhérent ? <a href="inscription.php">Créer un compte</a></p>
<?php page_fin();
