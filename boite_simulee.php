<?php
// Fausse boîte de réception : affiche les mails et SMS « envoyés » (fichiers de log).
// ⚠️ Page de TEST uniquement : dans un vrai site, elle n'existerait pas !
require __DIR__ . '/fonctions.php';

function lire_log(string $fichier): array
{
    $chemin = __DIR__ . '/logs/' . $fichier;
    if (!is_file($chemin)) return [];
    $lignes = file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_reverse(array_slice($lignes, -10)); // les 10 derniers, le plus récent en haut
}

page_debut('Boîte mail et SMS simulés');
?>
<p class="info">Page de démonstration : elle remplace la vraie boîte mail et le vrai téléphone.</p>

<h2>📧 Mails (logs/mails.log)</h2>
<?php $mails = lire_log('mails.log'); ?>
<?php if (!$mails): ?><p>Aucun mail.</p><?php endif; ?>
<ul><?php foreach ($mails as $l): ?><li><?= h($l) ?></li><?php endforeach; ?></ul>

<h2>📱 SMS (logs/sms.log)</h2>
<?php $sms = lire_log('sms.log'); ?>
<?php if (!$sms): ?><p>Aucun SMS.</p><?php endif; ?>
<ul><?php foreach ($sms as $l): ?><li><?= h($l) ?></li><?php endforeach; ?></ul>

<p><a href="verifier_2fa.php">← Retour à la saisie du code</a></p>
<?php page_fin();
