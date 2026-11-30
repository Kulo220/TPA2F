-- À exécuter UNE fois, en plus de la table adherents que tu as déjà.
-- Table des codes de secours (cas limite « perte du téléphone » demandé en partie 4).

CREATE TABLE IF NOT EXISTS codes_secours (
  id INT AUTO_INCREMENT PRIMARY KEY,
  adherent_id INT NOT NULL,
  code_hash VARCHAR(255) NOT NULL,           -- empreinte password_hash, jamais le code en clair
  utilise TINYINT(1) NOT NULL DEFAULT 0,     -- 1 = déjà utilisé (usage unique)
  FOREIGN KEY (adherent_id) REFERENCES adherents(id) ON DELETE CASCADE
);
