<?php
// Fonctions communes à toutes les pages

// Cookie de session : inaccessible au JavaScript, envoyé seulement par notre site
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']), // true dès que le site est en HTTPS
]);
session_start();

const DUREE_CODE_MINUTES = 5;   // validité d'un code mail / SMS
const MAX_ESSAIS         = 5;   // essais autorisés à la 2e étape

/** Échappe une valeur avant de l'afficher (protection XSS). */
function h(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/** Bloque la page si l'adhérent n'a pas terminé les DEUX étapes. */
function exiger_connexion(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/** Connexion effective : appelée uniquement quand toutes les étapes sont validées. */
function connecter_adherent(array $adherent): void
{
    session_regenerate_id(true); // nouvel identifiant de session (anti fixation de session)
    unset($_SESSION['id_en_attente'], $_SESSION['essais']);
    $_SESSION['user_id'] = $adherent['id'];
    $_SESSION['email']   = $adherent['email'];
    $_SESSION['prenom']  = $adherent['prenom'];
}

/**
 * Mail / SMS : génère un code à 6 chiffres, stocke SON EMPREINTE + son expiration,
 * puis « l'envoie » (écriture dans un fichier de log = envoi simulé).
 */
function envoyer_code_otp(PDO $pdo, array $adherent): void
{
    $code   = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT); // aléa cryptographique
    $expire = date('Y-m-d H:i:s', time() + DUREE_CODE_MINUTES * 60);

    $stmt = $pdo->prepare('UPDATE adherents SET code_2fa = ?, code_expire_at = ? WHERE id = ?');
    $stmt->execute([password_hash($code, PASSWORD_DEFAULT), $expire, $adherent['id']]);

    if ($adherent['methode_2fa'] === 'sms') {
        $ligne = sprintf("[%s] SMS à %s : FitPulse - votre code de connexion est %s (valable %d min)\n",
            date('d/m/Y H:i:s'), $adherent['telephone'], $code, DUREE_CODE_MINUTES);
        file_put_contents(__DIR__ . '/logs/sms.log', $ligne, FILE_APPEND | LOCK_EX);
    } else {
        $ligne = sprintf("[%s] Mail à %s | Objet : Votre code FitPulse | Bonjour %s, votre code est %s (valable %d min).\n",
            date('d/m/Y H:i:s'), $adherent['email'], $adherent['prenom'], $code, DUREE_CODE_MINUTES);
        file_put_contents(__DIR__ . '/logs/mails.log', $ligne, FILE_APPEND | LOCK_EX);
    }
}

/** Génère 8 codes de secours, n'en stocke que les empreintes, et renvoie les codes en clair (affichés UNE fois). */
function generer_codes_secours(PDO $pdo, int $adherentId): array
{
    $pdo->prepare('DELETE FROM codes_secours WHERE adherent_id = ?')->execute([$adherentId]);
    $insert = $pdo->prepare('INSERT INTO codes_secours (adherent_id, code_hash) VALUES (?, ?)');

    $codes = [];
    for ($i = 0; $i < 8; $i++) {
        $brut    = strtoupper(bin2hex(random_bytes(4)));          // ex. 9F3A71C2
        $code    = substr($brut, 0, 4) . '-' . substr($brut, 4);  // ex. 9F3A-71C2
        $codes[] = $code;
        $insert->execute([$adherentId, password_hash($code, PASSWORD_DEFAULT)]);
    }
    return $codes;
}

/** Vérifie un code de secours ; s'il est bon, il est « brûlé » (usage unique). */
function utiliser_code_secours(PDO $pdo, int $adherentId, string $saisie): bool
{
    $saisie = strtoupper(trim($saisie));
    $stmt = $pdo->prepare('SELECT id, code_hash FROM codes_secours WHERE adherent_id = ? AND utilise = 0');
    $stmt->execute([$adherentId]);

    foreach ($stmt->fetchAll() as $ligne) {
        if (password_verify($saisie, $ligne['code_hash'])) {
            $pdo->prepare('UPDATE codes_secours SET utilise = 1 WHERE id = ?')->execute([$ligne['id']]);
            return true;
        }
    }
    return false;
}

/* ---------- Mise en page commune ---------- */

function page_debut(string $titre): void
{
    ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titre) ?> – FitPulse</title>
<style>
  body { font-family: system-ui, sans-serif; background:#f3f4f6; margin:0; color:#1f2937; }
  header { background:#111827; color:#fff; padding:12px 24px; display:flex; justify-content:space-between; align-items:center; }
  header a { color:#fbbf24; text-decoration:none; margin-left:16px; }
  main { max-width:720px; margin:32px auto; background:#fff; padding:24px 32px; border-radius:10px; box-shadow:0 1px 4px rgba(0,0,0,.08); }
  label { display:block; margin-top:12px; font-weight:600; }
  input, select { width:100%; padding:8px; margin-top:4px; box-sizing:border-box; border:1px solid #d1d5db; border-radius:6px; }
  input[type=radio] { width:auto; }
  button { margin-top:16px; padding:10px 18px; background:#f59e0b; border:0; border-radius:6px; font-weight:700; cursor:pointer; }
  button.secondaire { background:#e5e7eb; }
  .erreur { background:#fee2e2; color:#991b1b; padding:10px; border-radius:6px; }
  .succes { background:#dcfce7; color:#166534; padding:10px; border-radius:6px; }
  .info   { background:#e0f2fe; color:#075985; padding:10px; border-radius:6px; }
  code { background:#f3f4f6; padding:2px 6px; border-radius:4px; }
  table { width:100%; border-collapse:collapse; margin-top:12px; }
  td, th { border-bottom:1px solid #e5e7eb; padding:8px; text-align:left; }
  .codes { columns:2; font-family:monospace; font-size:1.1em; }
</style>
</head>
<body>
<header>
  <strong>🏋️ FitPulse</strong>
  <nav>
    <?php if (!empty($_SESSION['user_id'])): ?>
      <a href="espace_adherent.php">Mon espace</a>
      <a href="activer_2fa.php">Sécurité (2FA)</a>
      <a href="logout.php">Déconnexion</a>
    <?php else: ?>
      <a href="login.php">Connexion</a>
      <a href="inscription.php">Inscription</a>
    <?php endif; ?>
    <a href="boite_simulee.php">📬 Boîte mail / SMS simulés</a>
  </nav>
</header>
<main>
<h1><?= h($titre) ?></h1>
<?php
}

function page_fin(): void
{
    echo "</main>\n</body>\n</html>\n";
}
