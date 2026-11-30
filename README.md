# FitPulse – TP authentification à double facteur (2FA)

## Installation (5 minutes)

1. **Copier le dossier** `fitpulse/` dans ton serveur web (ex. `C:\wamp64\www\fitpulse` ou `htdocs/fitpulse`).
2. **Installer les bibliothèques** (dans le dossier `fitpulse/`) :
   ```
   composer install
   ```
   (derrière le proxy du lycée, définir d'abord `HTTP_PROXY` / `HTTPS_PROXY`, voir le sujet).
   Ça crée le dossier `vendor/`.
3. **Base de données** : tu as déjà la table `adherents`. Vérifie qu'elle a bien les colonnes
   `methode_2fa`, `secret_2fa`, `code_2fa` et `code_expire_at` (schéma de la partie 4),
   puis exécute `sql/codes_secours.sql` dans phpMyAdmin (table des codes de secours).
4. **Connexion BDD** : ouvre `db.php` et mets ton nom de base, utilisateur et mot de passe.
5. Ouvre `http://localhost/fitpulse/` (ou lance `php -S localhost:8000` dans le dossier
   puis `http://localhost:8000`).

## Scénario de test

1. `inscription.php` : crée un compte (mets un téléphone pour tester le SMS).
2. Connecte-toi : pas encore de 2FA, tu arrives dans l'espace avec un avertissement.
3. Menu **Sécurité (2FA)** → *Application d'authentification* → scanne le QR code avec
   Google Authenticator / Microsoft Authenticator / Aegis → tape le code → note les codes de secours.
4. Regarde la table `adherents` dans phpMyAdmin : `methode_2fa = totp` et le secret est stocké.
5. Déconnexion puis reconnexion : mot de passe, **puis** code à 6 chiffres.
6. Teste : un mauvais code (compteur d'essais), 5 mauvais codes (retour au login),
   un code de secours `XXXX-XXXX` (marche une seule fois).
7. Choisis *Code par e-mail* ou *SMS* : à la connexion, va lire le code dans
   **📬 Boîte mail / SMS simulés** (fichiers `logs/mails.log` et `logs/sms.log`).
   Attends plus de 5 minutes pour voir le message « code expiré », puis « Renvoyer un code ».

## Rôle de chaque fichier

| Fichier | Rôle |
|---|---|
| `db.php` | Connexion PDO à MySQL |
| `config_2fa.php` | Crée l'objet TwoFactorAuth (QR code généré en local) |
| `fonctions.php` | Session, échappement `h()`, connexion effective, envoi des codes, codes de secours, mise en page |
| `inscription.php` | Création de compte (mot de passe haché avec `password_hash`) |
| `login.php` | Étape 1 : mot de passe → met l'id « en attente » si le 2FA est actif |
| `verifier_2fa.php` | Étape 2 : vérifie le code TOTP / mail / SMS / secours, 5 essais max |
| `activer_2fa.php` | Choix de la méthode, QR code TOTP, génération des codes de secours |
| `espace_adherent.php` | Page protégée : planning et réservation de cours |
| `boite_simulee.php` | Fausse boîte mail + faux téléphone (page de test) |
| `logout.php` | Déconnexion |

**L'heure du PC et celle du téléphone doivent être justes** : le code TOTP dépend de l'heure.
Si le code est toujours refusé, vérifie aussi `date.timezone` dans `php.ini` (ex. `Europe/Paris`).
