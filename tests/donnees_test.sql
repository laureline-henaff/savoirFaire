-- Données fictives utilisées par le bot de migrations (GitHub Actions)
-- pour vérifier que l'application fonctionne avec le schéma migré.
-- Ce n'est PAS une migration : ce fichier n'est jamais appliqué en production.

INSERT INTO employes (matricule, nom, prenom) VALUES
  ('E001', 'Martin', 'Élodie'),
  ('E002', 'Durand', 'Karim');

INSERT INTO competences (codeC, nomC) VALUES
  ('C01', 'Soudure'),
  ('C02', 'Menuiserie');

INSERT INTO avoir (matricule, codeC) VALUES
  ('E001', 'C01'),
  ('E001', 'C02'),
  ('E002', 'C02');
