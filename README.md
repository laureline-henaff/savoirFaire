# savoirFaire
Gestion des employés et de leurs compétences

Petite application web en PHP / MySQL qui permet de consulter la liste des employés, la liste des compétences, et les compétences de chaque employé.

## Fonctionnalités

- **Accueil** (`index.php`) : deux cartes qui mènent aux pages Employés et Compétences.
- **Employés** (`employes.php`) : tableau de tous les employés (initiales, prénom et nom, matricule), avec un bouton « Compétences » par ligne.
- **Compétences d'un employé** (`employe.php`) : affiche les compétences de l'employé choisi (son matricule est envoyé en `POST` depuis la page Employés).
- **Compétences** (`competences.php`) : tableau de toutes les compétences (code, nom).

## Structure du projet

| Fichier | Rôle |
| --- | --- |
| `index.php` | Page d'accueil / menu |
| `employes.php` | Liste des employés |
| `employe.php` | Compétences d'un employé |
| `competences.php` | Liste des compétences |
| `utils.php` | Accès à la base : `connect()`, `disconnect()`, `query()` (PDO) |
| `config.php` | Paramètres de connexion, partagés par l'application et les migrations (modifiables par variables d'environnement) |
| `migrate.php` | Outil de migrations de la base, en ligne de commande |
| `migrations/` | Scripts SQL de migration, appliqués dans l'ordre |
| `tests/` | Données de test et test de fumée utilisés par le bot de migrations |
| `.github/workflows/migrations.yml` | Bot de migrations (GitHub Actions) |
| `fonctions.php` | Affichage : haut et bas de page communs (`afficherEntete()`, `afficherPied()`), tableaux et listes (`afficherEmployes()`, `afficherEmploye()`, `afficherCompetences()`), message de liste vide. Les valeurs venant de la base sont échappées avec `htmlspecialchars` |
| `style.css` | Mise en forme : barre de navigation, cartes, tableaux, boutons, adaptation aux petits écrans |
| `SimpleHandmade.otf` / `.ttf` | Police manuscrite des titres et du logo |

## Base de données

L'application se connecte à une base MySQL nommée `coursphp`. D'après les requêtes du code, elle utilise trois tables :

- `employes` (`matricule`, `nom`, `prenom`)
- `competences` (`codeC`, `nomC`)
- `avoir` (`matricule`, `codeC`) : table de liaison entre un employé et ses compétences

Le schéma est décrit par les migrations du dossier `migrations/` (voir [Migrations](#migrations)).

## Installation

1. Prérequis : PHP avec l'extension PDO MySQL, et un serveur MySQL/MariaDB (par exemple avec XAMPP, WAMP ou MAMP).
2. Si besoin, adapter les paramètres de connexion dans `config.php` (par défaut : serveur `localhost`, port `3306`, base `coursphp`, utilisateur `root`, mot de passe `root`) ou les donner par variables d'environnement : `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
3. Créer la base et ses tables avec les migrations, puis y ajouter des données :

   ```bash
   php migrate.php up
   ```

4. Lancer l'application, par exemple avec le serveur intégré de PHP :

   ```bash
   php -S localhost:8000
   ```

5. Ouvrir <http://localhost:8000/index.php> dans un navigateur.

## Migrations

Le schéma de la base évolue uniquement par des **migrations** : des fichiers SQL du dossier `migrations/`, nommés `AAAAMMJJHHMMSS_description.sql` et appliqués dans l'ordre de leur version. L'outil `migrate.php` (PHP + PDO, sans dépendance) enregistre chaque migration appliquée dans la table `schema_migrations`, avec l'empreinte SHA-256 du fichier.

| Commande | Rôle |
| --- | --- |
| `php migrate.php status` | Liste les migrations : appliquée, en attente, modifiée ou absente |
| `php migrate.php up` | Applique les migrations en attente (crée la base si elle n'existe pas) |
| `php migrate.php up --dry-run` | Affiche ce qui serait exécuté, sans rien changer |
| `php migrate.php create <description>` | Crée un fichier de migration horodaté, prêt à remplir |
| `php migrate.php lint` | Vérifie les fichiers (nommage, versions en double, contenu) sans base |
| `php migrate.php verify` | Vérifie que les migrations appliquées n'ont pas été modifiées depuis |
| `php migrate.php schema` | Affiche le schéma actuel de la base |

### Règles

- **Une migration fusionnée sur `main` ne se modifie plus et ne se supprime plus** : elle a peut-être déjà été appliquée. Pour corriger, on crée une nouvelle migration. `up` refuse d'avancer si un fichier déjà appliqué a changé.
- Une instruction SQL par changement, chacune terminée par `;`. Pas de `USE`, `CREATE DATABASE` ni `DELIMITER`.
- MySQL valide immédiatement chaque instruction de structure (`CREATE`, `ALTER`…) : si une migration échoue au milieu, les instructions précédentes restent appliquées. Garder des migrations courtes, et utiliser `IF NOT EXISTS` / `IF EXISTS` quand c'est possible, permet de relancer `up` après correction.
- Les migrations décrivent la structure, pas les données réelles. Les données fictives du bot sont dans `tests/donnees_test.sql`.
- `migrate.php` ne s'exécute qu'en ligne de commande (il répond 404 dans un navigateur).

### Base existante

La première migration (`20261211000000_schema_initial.sql`) crée les tables avec `CREATE TABLE IF NOT EXISTS` : sur une base `coursphp` qui existe déjà, `php migrate.php up` conserve les tables et leurs données et enregistre simplement la migration comme appliquée.

### Exemple

```bash
php migrate.php create ajouter email employes
# compléter migrations/AAAAMMJJHHMMSS_ajouter_email_employes.sql, par exemple :
#   ALTER TABLE employes ADD COLUMN email VARCHAR(100) NULL;
php migrate.php up
```

### Bot de migrations (GitHub Actions)

Le workflow `.github/workflows/migrations.yml` tourne sur chaque pull request et à chaque push sur `main`, avec une base MySQL 8.4 :

1. vérifie la syntaxe PHP et les fichiers de migration (`lint`) ;
2. refuse toute modification, tout renommage ou suppression d'une migration déjà présente sur la branche cible, et prévient si une nouvelle migration est plus ancienne que la dernière de la branche cible ;
3. applique toutes les migrations sur une base vide, puis vérifie qu'un second passage ne fait rien ;
4. sur une pull request, applique d'abord les migrations de la branche cible puis les nouvelles, et vérifie que le schéma obtenu est identique à celui d'une installation neuve ;
5. charge `tests/donnees_test.sql` et lance `tests/smoke.sh`, qui ouvre chaque page de l'application ;
6. publie un rapport (nouvelles migrations, résultat de chaque vérification, schéma obtenu) dans le résumé de l'exécution et dans un commentaire de la pull request, mis à jour à chaque passage. Le commentaire n'est posté que si la pull request touche aux migrations ou si une vérification échoue.

Pour empêcher la fusion d'une pull request quand le bot échoue, ajouter la vérification « Vérifier les migrations » aux règles de protection de la branche `main` (Settings → Branches).

## Pistes d'amélioration

- Dans `employe.php`, le matricule est inséré directement dans la requête SQL : il faudrait utiliser un paramètre lié (`?` ou `:matricule`) pour se protéger réellement des injections SQL.
- La fonction `execute()` de `utils.php` n'est pas utilisée et ne reçoit pas `$connexion` ni `$sql` en paramètres.
- Les identifiants de connexion par défaut sont écrits dans `config.php` : en production, les donner plutôt par variables d'environnement.

_Laureline_
