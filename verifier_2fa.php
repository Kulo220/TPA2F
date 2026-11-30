<?php
require __DIR__ . '/fonctions.php';
require __DIR__ . '/config_2fa.php';
require __DIR__ . '/db.php';

// On n'arrive ici qu'après un mot de passe correct
if (empty($_SESSION['id_en_attente'])) { header('Location: login.php'); exit; }

$stmt = $pdo->prepare('SELECT * FROM adherents WHERE id = ?');
$stmt->execute([$_SESSION['id_en_attente']]);
$adherent = $stmt->fetch();
if (!$adherent) { session_destroy(); header('Location: login.php'); exit; }

$_SESSION['essais'] = $_SESSION['essais'] ?? 0;
$methode = $adherent['methode_2fa'];
$erreur  = '';
$info    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Bouton « Renvoyer un code » (mail / SMS) ---
    if (isset($_POST['renvoyer']) && in_array($methode, ['mail', 'sms'], true)) {
        envoyer_code_otp($pdo, $adherent);
        $info = 'Un nouveau code a été envoyé.';
    } else {
        // --- Plafond d'essais ---
        if ($_SESSION['essais'] >= MAX_ESSAIS) {
            session_destroy();
            header('Location: login.php?erreur=trop_d_essais');
            exit;
        }

        $saisie = trim($_POST['code'] ?? '');
        $ok     = false;

        if (str_contains($saisie, '-')) {
            // Format XXXX-XXXX : c'est un code de secours
            $ok = utiliser_code_secours($pdo, $adherent['id'], $saisie);

        } elseif ($methode === 'totp') {
            // TOTP : on recalcule le code attendu à partir du secret + l'heure
            // (discrepancy 1 = on accepte aussi la tranche de 30 s d'avant et d'après)
            $ok = !empty($adherent['secret_2fa'])
               && tfa()->verifyCode($adherent['secret_2fa'], $saisie, 1);

        } else {
            // Mail / SMS : code expiré ?
            if (empty($adherent['code_2fa']) || strtotime($adherent['code_expire_at']) < time()) {
                $erreur = 'Code expiré ou déjà utilisé : cliquez sur « Renvoyer un code ».';
            } elseif (password_verify($saisie, $adherent['code_2fa'])) {
                $ok = true;
                // Usage unique : on efface le code dès qu'il a servi
                $pdo->prepare('UPDATE adherents SET code_2fa = NULL, code_expire_at = NULL WHERE id = ?')
                    ->execute([$adherent['id']]);
            }
        }

        if ($ok) {
            connecter_adherent($adherent);   // ===== connexion effective =====
            header('Location: espace_adherent.php');
            exit;
        }

        $_SESSION['essais']++;
        $restants = MAX_ESSAIS - $_SESSION['essais'];
        $erreur = ($erreur ?: 'Code incorrect.') . " Essais restants : $restants.";
    }
}

page_debut('Vérification en deux étapes');

$consignes = [
    'totp' => 'Saisissez le code à 6 chiffres affiché par votre application d\'authentification.',
    'mail' => 'Un code à 6 chiffres vous a été envoyé par e-mail (voir la boîte simulée). Il est valable ' . DUREE_CODE_MINUTES . ' minutes.',
    'sms'  => 'Un code à 6 chiffres vous a été envoyé par SMS au ' . h($adherent['telephone']) . ' (voir le log simulé). Il est valable ' . DUREE_CODE_MINUTES . ' minutes.',
];
?>
<p class="info"><?= $consignes[$methode] ?? '' ?></p>
<?php if ($info):   ?><p class="succes"><?= h($info) ?></p><?php endif; ?>
<?php if ($erreur): ?><p class="erreur"><?= h($erreur) ?></p><?php endif; ?>

<form method="post">
  <label>Code à 6 chiffres (ou code de secours XXXX-XXXX)
    <input name="code" maxlength="9" autocomplete="one-time-code" required autofocus>
  </label>
  <button>Valider</button>
</form>

<?php if (in_array($methode, ['mail', 'sms'], true)): ?>
<form method="post">
  <button class="secondaire" name="renvoyer" value="1">Renvoyer un code</button>
</form>
<?php endif; ?>

<p><a href="logout.php">Annuler et revenir à la connexion</a></p>
<?php page_fin();
