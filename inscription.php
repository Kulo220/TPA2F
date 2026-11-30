<?php
require __DIR__ . '/fonctions.php';
require __DIR__ . '/db.php';

$erreurs = [];
$succes  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom        = trim($_POST['nom'] ?? '');
    $prenom     = trim($_POST['prenom'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $telephone  = trim($_POST['telephone'] ?? '');
    $mdp        = $_POST['mot_de_passe'] ?? '';
    $abonnement = $_POST['abonnement'] ?? 'Essentiel';

    if ($nom === '' || $prenom === '')                 $erreurs[] = 'Nom et prénom obligatoires.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))    $erreurs[] = 'Adresse e-mail invalide.';
    if (strlen($mdp) < 8)                              $erreurs[] = 'Mot de passe : 8 caractères minimum.';
    if (!in_array($abonnement, ['Essentiel', 'Premium'], true)) $erreurs[] = 'Abonnement inconnu.';

    if (!$erreurs) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO adherents (nom, prenom, email, telephone, mot_de_passe, abonnement)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nom, $prenom, $email, $telephone ?: null,
                password_hash($mdp, PASSWORD_DEFAULT),   // jamais le mot de passe en clair !
                $abonnement,
            ]);
            $succes = true;
        } catch (PDOException $e) {
            // 23000 = violation de contrainte (ici : e-mail déjà utilisé, colonne UNIQUE)
            $erreurs[] = $e->getCode() === '23000' ? 'Cette adresse e-mail est déjà utilisée.' : 'Erreur lors de l\'inscription.';
        }
    }
}

page_debut('Inscription');

if ($succes): ?>
  <p class="succes">Compte créé ! Vous pouvez maintenant <a href="login.php">vous connecter</a>.</p>
<?php else: ?>
  <?php foreach ($erreurs as $e): ?><p class="erreur"><?= h($e) ?></p><?php endforeach; ?>
  <form method="post">
    <label>Nom <input name="nom" required value="<?= h($_POST['nom'] ?? '') ?>"></label>
    <label>Prénom <input name="prenom" required value="<?= h($_POST['prenom'] ?? '') ?>"></label>
    <label>E-mail <input type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Téléphone (pour le SMS) <input name="telephone" value="<?= h($_POST['telephone'] ?? '') ?>"></label>
    <label>Mot de passe (8 caractères min.) <input type="password" name="mot_de_passe" required minlength="8"></label>
    <label>Abonnement
      <select name="abonnement">
        <option>Essentiel</option>
        <option>Premium</option>
      </select>
    </label>
    <button>Créer mon compte</button>
  </form>
<?php endif;

page_fin();
