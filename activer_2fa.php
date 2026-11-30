<?php
require __DIR__ . '/fonctions.php';
require __DIR__ . '/config_2fa.php';
require __DIR__ . '/db.php';

exiger_connexion();

$tfa      = tfa();
$userId   = $_SESSION['user_id'];
$erreur   = '';
$message  = '';
$codesSecours = [];   // rempli quand on vient d'activer une méthode

if (isset($_GET['annuler'])) { unset($_SESSION['secret_temp']); header('Location: activer_2fa.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM adherents WHERE id = ?');
$stmt->execute([$userId]);
$adherent = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---------- Choix d'une méthode ----------
    if ($action === 'choisir') {
        $choix = $_POST['methode'] ?? '';

        if ($choix === 'totp') {
            // 1. Secret généré, gardé EN SESSION tant que l'adhérent n'a pas prouvé qu'il l'a bien scanné
            $_SESSION['secret_temp'] = $tfa->createSecret();

        } elseif ($choix === 'sms' && empty($adherent['telephone'])) {
            $erreur = 'Aucun numéro de téléphone sur votre compte : le SMS est impossible.';

        } elseif (in_array($choix, ['mail', 'sms'], true)) {
            $pdo->prepare("UPDATE adherents SET methode_2fa = ?, secret_2fa = NULL WHERE id = ?")
                ->execute([$choix, $userId]);
            $codesSecours = generer_codes_secours($pdo, $userId);
            $message = 'Double authentification par ' . ($choix === 'mail' ? 'e-mail' : 'SMS') . ' activée.';

        } elseif ($choix === 'aucune') {
            $pdo->prepare("UPDATE adherents SET methode_2fa = 'aucune', secret_2fa = NULL, code_2fa = NULL, code_expire_at = NULL WHERE id = ?")
                ->execute([$userId]);
            $pdo->prepare('DELETE FROM codes_secours WHERE adherent_id = ?')->execute([$userId]);
            $message = 'Double authentification désactivée.';
        }
    }

    // ---------- 3. Validation du TOTP : l'adhérent tape le code affiché par son appli ----------
    if ($action === 'valider_totp' && !empty($_SESSION['secret_temp'])) {
        if ($tfa->verifyCode($_SESSION['secret_temp'], trim($_POST['code'] ?? ''))) {
            // Code bon = l'appli est bien configurée : on peut enregistrer le secret en base
            $pdo->prepare("UPDATE adherents SET secret_2fa = ?, methode_2fa = 'totp' WHERE id = ?")
                ->execute([$_SESSION['secret_temp'], $userId]);
            unset($_SESSION['secret_temp']);
            $codesSecours = generer_codes_secours($pdo, $userId);
            $message = 'Application d\'authentification activée.';
        } else {
            $erreur = 'Code incorrect, réessayez (vérifiez que l\'heure du téléphone est juste).';
        }
    }

    // Relire l'adhérent après modification
    $stmt->execute([$userId]);
    $adherent = $stmt->fetch();
}

page_debut('Sécurité du compte (2FA)');

if ($message): ?><p class="succes"><?= h($message) ?></p><?php endif;
if ($erreur):  ?><p class="erreur"><?= h($erreur) ?></p><?php endif;

// ---------- Affichage des codes de secours (une seule fois !) ----------
if ($codesSecours): ?>
  <h2>Vos codes de secours</h2>
  <p class="info">Notez-les et gardez-les en lieu sûr : ils vous permettront de vous connecter
  si vous perdez votre téléphone. Chaque code ne fonctionne qu'<strong>une seule fois</strong>.
  Ils ne seront plus jamais affichés (le serveur n'en garde que l'empreinte).</p>
  <ul class="codes">
    <?php foreach ($codesSecours as $c): ?><li><?= h($c) ?></li><?php endforeach; ?>
  </ul>
  <p><a href="espace_adherent.php">→ Aller à mon espace adhérent</a></p>
<?php

// ---------- Étape TOTP : QR code à scanner ----------
elseif (!empty($_SESSION['secret_temp'])):
    $secret = $_SESSION['secret_temp'];
    // 2. QR code (SVG en data URI) contenant otpauth://totp/FitPulse:email?secret=...&issuer=FitPulse
    $qr = $tfa->getQRCodeImageAsDataUri($adherent['email'], $secret);
?>
  <h2>Configurer l'application</h2>
  <ol>
    <li>Ouvrez Google Authenticator, Microsoft Authenticator ou Aegis.</li>
    <li>Scannez ce QR code :</li>
  </ol>
  <img src="<?= $qr ?>" alt="QR code 2FA" width="200" height="200">
  <p>Ou saisissez la clé à la main : <code><?= h(chunk_split($secret, 4, ' ')) ?></code></p>
  <form method="post">
    <input type="hidden" name="action" value="valider_totp">
    <label>3. Tapez le code à 6 chiffres affiché par l'application
      <input name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus>
    </label>
    <button>Activer</button>
  </form>
  <p><a href="activer_2fa.php?annuler=1">Annuler</a></p>
<?php

// ---------- Choix de la méthode ----------
else:
    $libelles = ['aucune' => 'Aucune', 'mail' => 'Code par e-mail', 'sms' => 'Code par SMS', 'totp' => 'Application d\'authentification (TOTP)'];
?>
  <p>Méthode actuelle : <strong><?= h($libelles[$adherent['methode_2fa']]) ?></strong></p>
  <form method="post">
    <input type="hidden" name="action" value="choisir">
    <label><input type="radio" name="methode" value="totp" required> Application d'authentification (TOTP) – recommandé</label>
    <label><input type="radio" name="methode" value="mail"> Code par e-mail (simulé)</label>
    <label><input type="radio" name="methode" value="sms"> Code par SMS (simulé)<?= empty($adherent['telephone']) ? ' – aucun numéro enregistré' : '' ?></label>
    <label><input type="radio" name="methode" value="aucune"> Désactiver le 2FA</label>
    <button>Valider</button>
  </form>
<?php endif;

page_fin();
