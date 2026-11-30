<?php
require __DIR__ . '/fonctions.php';
require __DIR__ . '/db.php';

// Protection : impossible d'arriver ici sans avoir passé les DEUX étapes
exiger_connexion();

$stmt = $pdo->prepare('SELECT nom, prenom, email, abonnement, methode_2fa FROM adherents WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$adherent = $stmt->fetch();

// Planning de démonstration (dans un vrai site : une table « cours » en base)
$planning = [
    1 => ['jour' => 'Lundi',    'heure' => '18:30', 'cours' => 'Cross training', 'premium' => false],
    2 => ['jour' => 'Mardi',    'heure' => '12:15', 'cours' => 'Yoga',           'premium' => false],
    3 => ['jour' => 'Mercredi', 'heure' => '19:00', 'cours' => 'Cycling',        'premium' => true],
    4 => ['jour' => 'Jeudi',    'heure' => '18:30', 'cours' => 'Cross training', 'premium' => false],
    5 => ['jour' => 'Samedi',   'heure' => '10:00', 'cours' => 'Yoga',           'premium' => true],
];

// Réservations gardées en session pour la démo (dans un vrai site : une table « reservations »)
$_SESSION['reservations'] = $_SESSION['reservations'] ?? [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['cours'] ?? 0);
    if (isset($planning[$id])) {
        if ($planning[$id]['premium'] && $adherent['abonnement'] !== 'Premium') {
            $message = 'Ce cours est réservé aux abonnés Premium.';
        } else {
            $_SESSION['reservations'][$id] = true;
            $message = 'Réservation confirmée : ' . $planning[$id]['cours'] . ' le ' . $planning[$id]['jour'] . '.';
        }
    }
}

page_debut('Mon espace adhérent');
?>
<p>Bonjour <strong><?= h($adherent['prenom']) ?> <?= h($adherent['nom']) ?></strong> !</p>
<p>Abonnement : <strong><?= h($adherent['abonnement']) ?></strong></p>

<?php if ($adherent['methode_2fa'] === 'aucune'): ?>
  <p class="erreur">⚠️ Votre compte n'est protégé que par un mot de passe.
  <a href="activer_2fa.php">Activez la double authentification</a>.</p>
<?php else: ?>
  <p class="succes">🔒 Double authentification active (<?= h($adherent['methode_2fa']) ?>).</p>
<?php endif; ?>

<?php if ($message): ?><p class="info"><?= h($message) ?></p><?php endif; ?>

<h2>Planning des cours collectifs</h2>
<table>
  <tr><th>Jour</th><th>Heure</th><th>Cours</th><th></th></tr>
  <?php foreach ($planning as $id => $c): ?>
    <tr>
      <td><?= h($c['jour']) ?></td>
      <td><?= h($c['heure']) ?></td>
      <td><?= h($c['cours']) ?><?= $c['premium'] ? ' <small>(Premium)</small>' : '' ?></td>
      <td>
        <?php if (!empty($_SESSION['reservations'][$id])): ?>
          ✅ Réservé
        <?php else: ?>
          <form method="post" style="margin:0">
            <button name="cours" value="<?= $id ?>" style="margin:0">Réserver</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php page_fin();
