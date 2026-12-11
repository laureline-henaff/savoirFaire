<?php
/*
 * savoirFaire – outil de gestion des migrations de la base MySQL / MariaDB.
 *
 * Sans dépendance (PHP + PDO MySQL), à lancer en ligne de commande :
 *
 *   php migrate.php status              État de chaque migration (appliquée / en attente)
 *   php migrate.php up [--dry-run]      Applique les migrations en attente, dans l'ordre
 *   php migrate.php create <description> Crée un nouveau fichier de migration vide
 *   php migrate.php lint                Vérifie les fichiers sans toucher à la base
 *   php migrate.php verify              Vérifie que les migrations appliquées n'ont pas été modifiées
 *   php migrate.php schema              Affiche le schéma actuel de la base (SHOW CREATE TABLE)
 *
 * Options : --dir=<dossier> pour lire les migrations ailleurs que dans ./migrations
 * (aussi possible avec la variable d'environnement MIGRATIONS_DIR).
 * Connexion : voir config.php (variables DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD).
 *
 * Les migrations sont des fichiers SQL nommés AAAAMMJJHHMMSS_description.sql.
 * Chaque migration appliquée est enregistrée dans la table `schema_migrations`
 * avec l'empreinte SHA-256 du fichier : une migration appliquée ne doit plus être modifiée.
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

require_once __DIR__.'/config.php';

const TABLE_SUIVI = 'schema_migrations';
const MOTIF_NOM   = '/^(\d{14})_([a-z0-9]+(?:_[a-z0-9]+)*)\.sql$/';
const VERROU      = 'savoirfaire_migrations';

// ---------------------------------------------------------------------------
// Affichage
// ---------------------------------------------------------------------------

// str_pad qui compte les caractères accentués comme un seul caractère
function colonne($texte, $largeur){
  return $texte.str_repeat(' ', max(1, $largeur - preg_match_all('/./us', $texte)));
}
function sortie($texte = ''){ fwrite(STDOUT, $texte.PHP_EOL); }
function erreur($texte){ fwrite(STDERR, $texte.PHP_EOL); }
function arreter($texte, $code = 1){ erreur('Erreur : '.$texte); exit($code); }

function aide(){
  sortie('Utilisation : php migrate.php <commande> [options]');
  sortie();
  sortie('Commandes :');
  sortie('  status                 État de chaque migration');
  sortie('  up [--dry-run]         Applique les migrations en attente');
  sortie('  create <description>   Crée un fichier de migration (ex. : create ajouter_table_services)');
  sortie('  lint                   Vérifie les fichiers de migration (sans base)');
  sortie('  verify                 Compare les migrations appliquées aux fichiers');
  sortie('  schema                 Affiche le schéma actuel de la base');
  sortie();
  sortie('Options : --dir=<dossier>  (ou MIGRATIONS_DIR) dossier des migrations');
}

// ---------------------------------------------------------------------------
// Fichiers de migration
// ---------------------------------------------------------------------------

function dossierMigrations($options){
  if (isset($options['dir'])) return rtrim($options['dir'], '/');
  $env = getenv('MIGRATIONS_DIR');
  return ($env !== false && $env !== '') ? rtrim($env, '/') : __DIR__.'/migrations';
}

// Liste des fichiers .sql du dossier, triés par version.
// Renvoie [version => ['version', 'nom', 'fichier', 'chemin', 'checksum']]
// et remplit $problemes avec les fichiers mal nommés ou en double.
function lireMigrations($dossier, &$problemes = array()){
  $problemes = array();
  $migrations = array();
  if (!is_dir($dossier)) return $migrations;

  $fichiers = scandir($dossier);
  sort($fichiers, SORT_STRING);
  foreach ($fichiers as $fichier) {
    if ($fichier[0] === '.' || is_dir($dossier.'/'.$fichier)) continue;
    if (!preg_match(MOTIF_NOM, $fichier, $m)) {
      $problemes[] = $fichier.' : nom invalide (attendu : AAAAMMJJHHMMSS_description.sql, en minuscules, chiffres et _)';
      continue;
    }
    $version = $m[1];
    if (isset($migrations[$version])) {
      $problemes[] = $fichier.' : la version '.$version.' est déjà utilisée par '.$migrations[$version]['fichier'];
      continue;
    }
    $chemin = $dossier.'/'.$fichier;
    $migrations[$version] = array(
      'version'  => $version,
      'nom'      => $m[2],
      'fichier'  => $fichier,
      'chemin'   => $chemin,
      'checksum' => hash_file('sha256', $chemin),
    );
  }
  ksort($migrations, SORT_STRING);
  return $migrations;
}

// Découpe un script SQL en instructions, en ignorant les ';' placés dans
// les chaînes, les identifiants entre ` et les commentaires.
function decouperSql($sql){
  $instructions = array();
  $courante = '';
  $longueur = strlen($sql);
  $i = 0;
  while ($i < $longueur) {
    $c = $sql[$i];
    $suivant = ($i + 1 < $longueur) ? $sql[$i + 1] : '';

    // Commentaire de ligne : -- (suivi d'un espace) ou #
    if (($c === '-' && $suivant === '-' && ($i + 2 >= $longueur || ctype_space($sql[$i + 2]))) || $c === '#') {
      $fin = strpos($sql, "\n", $i);
      $i = ($fin === false) ? $longueur : $fin + 1;
      $courante .= "\n";
      continue;
    }
    // Commentaire de bloc /* ... */
    if ($c === '/' && $suivant === '*') {
      $fin = strpos($sql, '*/', $i + 2);
      $i = ($fin === false) ? $longueur : $fin + 2;
      $courante .= ' ';
      continue;
    }
    // Chaîne ou identifiant : on recopie jusqu'au délimiteur fermant
    if ($c === "'" || $c === '"' || $c === '`') {
      $j = $i + 1;
      while ($j < $longueur) {
        if ($sql[$j] === '\\' && $c !== '`') { $j += 2; continue; }
        if ($sql[$j] === $c) {
          if ($j + 1 < $longueur && $sql[$j + 1] === $c) { $j += 2; continue; } // '' doublé
          break;
        }
        $j++;
      }
      $courante .= substr($sql, $i, $j - $i + 1);
      $i = $j + 1;
      continue;
    }
    if ($c === ';') {
      if (trim($courante) !== '') $instructions[] = trim($courante);
      $courante = '';
      $i++;
      continue;
    }
    $courante .= $c;
    $i++;
  }
  if (trim($courante) !== '') $instructions[] = trim($courante);
  return $instructions;
}

// Contrôles d'un fichier de migration (sans base de données).
function verifierContenu($migration){
  $problemes = array();
  $sql = file_get_contents($migration['chemin']);
  if ($sql === false) return array('illisible');
  if (!preg_match('//u', $sql)) $problemes[] = "le fichier n'est pas encodé en UTF-8";
  if (preg_match('/^\s*DELIMITER\b/mi', $sql)) $problemes[] = "DELIMITER n'est pas pris en charge (commande du client mysql, pas du serveur)";
  if (preg_match('/^\s*(USE|CREATE\s+DATABASE|DROP\s+DATABASE)\b/mi', $sql)) $problemes[] = 'une migration ne doit pas choisir, créer ni supprimer la base (USE / CREATE DATABASE / DROP DATABASE)';
  if (preg_match('/\b'.TABLE_SUIVI.'\b/i', $sql)) $problemes[] = 'une migration ne doit pas toucher à la table '.TABLE_SUIVI;
  if (count(decouperSql($sql)) === 0) $problemes[] = 'aucune instruction SQL';
  return $problemes;
}

// ---------------------------------------------------------------------------
// Base de données
// ---------------------------------------------------------------------------

function connexionMigrations(){
  $config = configBdd();
  $options = array(
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  );
  $serveur = 'mysql:host='.$config['serveur'].';port='.$config['port'].';charset=utf8mb4';
  try {
    $pdo = new PDO($serveur, $config['identifiant'], $config['password'], $options);
  }
  catch (PDOException $e) {
    arreter('connexion impossible au serveur '.$config['serveur'].' : '.$e->getMessage());
  }
  // La base est créée si elle n'existe pas encore (première installation).
  $bdd = '`'.str_replace('`', '``', $config['bdd']).'`';
  $pdo->exec('CREATE DATABASE IF NOT EXISTS '.$bdd.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $pdo->exec('USE '.$bdd);
  $pdo->exec('CREATE TABLE IF NOT EXISTS `'.TABLE_SUIVI.'` (
      version      CHAR(14)     NOT NULL PRIMARY KEY,
      nom          VARCHAR(255) NOT NULL,
      checksum     CHAR(64)     NOT NULL,
      applique_le  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
      duree_ms     INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  return $pdo;
}

function migrationsAppliquees($pdo){
  $appliquees = array();
  foreach ($pdo->query('SELECT version, nom, checksum, applique_le FROM `'.TABLE_SUIVI.'` ORDER BY version') as $ligne) {
    $appliquees[$ligne['version']] = $ligne;
  }
  return $appliquees;
}

// Verrou MySQL : empêche deux exécutions simultanées de `up`.
function verrouiller($pdo){
  $ok = $pdo->query("SELECT GET_LOCK('".VERROU."', 30)")->fetchColumn();
  if ((string) $ok !== '1') arreter('une autre exécution des migrations est en cours (verrou '.VERROU.').');
}
function deverrouiller($pdo){
  $pdo->query("SELECT RELEASE_LOCK('".VERROU."')")->fetchAll();
}

// ---------------------------------------------------------------------------
// Commandes
// ---------------------------------------------------------------------------

function commandeLint($options){
  $dossier = dossierMigrations($options);
  $migrations = lireMigrations($dossier, $problemes);
  foreach ($migrations as $m) {
    foreach (verifierContenu($m) as $p) $problemes[] = $m['fichier'].' : '.$p;
  }
  if (!$migrations && !$problemes) sortie('Aucune migration dans '.$dossier.'.');
  if ($problemes) {
    foreach ($problemes as $p) erreur('✗ '.$p);
    erreur(count($problemes).' problème(s) trouvé(s).');
    return 1;
  }
  sortie('✓ '.count($migrations).' migration(s) valide(s) dans '.$dossier.'.');
  return 0;
}

function commandeStatus($options){
  $migrations = lireMigrations(dossierMigrations($options), $problemes);
  foreach ($problemes as $p) erreur('Attention : '.$p);
  $pdo = connexionMigrations();
  $appliquees = migrationsAppliquees($pdo);

  $enAttente = 0;
  $versions = array_unique(array_merge(array_keys($migrations), array_keys($appliquees)));
  sort($versions, SORT_STRING);
  if (!$versions) { sortie('Aucune migration.'); return 0; }

  sortie(colonne('ÉTAT', 12).colonne('VERSION', 16).colonne('APPLIQUÉE LE', 21).'NOM');
  foreach ($versions as $v) {
    $fichier = isset($migrations[$v]) ? $migrations[$v] : null;
    $base    = isset($appliquees[$v]) ? $appliquees[$v] : null;
    if ($fichier && $base) {
      $etat = ($fichier['checksum'] === $base['checksum']) ? 'appliquée' : 'MODIFIÉE';
    } elseif ($fichier) {
      $etat = 'en attente';
      $enAttente++;
    } else {
      $etat = 'ABSENTE';
    }
    $nom = $fichier ? $fichier['nom'] : $base['nom'];
    sortie(colonne($etat, 12).colonne($v, 16).colonne($base ? $base['applique_le'] : '-', 21).$nom);
  }
  sortie();
  sortie($enAttente.' migration(s) en attente.');
  return 0;
}

function commandeVerify($options){
  $migrations = lireMigrations(dossierMigrations($options), $problemes);
  $pdo = connexionMigrations();
  foreach (migrationsAppliquees($pdo) as $v => $base) {
    if (!isset($migrations[$v])) {
      $problemes[] = $v.'_'.$base['nom'].' : appliquée en base mais le fichier a disparu';
    } elseif ($migrations[$v]['checksum'] !== $base['checksum']) {
      $problemes[] = $migrations[$v]['fichier'].' : modifiée après avoir été appliquée (créez plutôt une nouvelle migration)';
    }
  }
  if ($problemes) {
    foreach ($problemes as $p) erreur('✗ '.$p);
    return 1;
  }
  sortie('✓ Les migrations appliquées correspondent aux fichiers.');
  return 0;
}

function commandeUp($options){
  $migrations = lireMigrations(dossierMigrations($options), $problemes);
  if ($problemes) {
    foreach ($problemes as $p) erreur('✗ '.$p);
    arreter('corrigez les fichiers de migration avant de les appliquer (php migrate.php lint).');
  }
  $simulation = isset($options['dry-run']);
  $pdo = connexionMigrations();
  verrouiller($pdo);
  try {
    $appliquees = migrationsAppliquees($pdo);

    // On refuse d'avancer si l'historique ne correspond plus aux fichiers.
    foreach ($appliquees as $v => $base) {
      if (isset($migrations[$v]) && $migrations[$v]['checksum'] !== $base['checksum']) {
        arreter($migrations[$v]['fichier'].' a été modifiée après avoir été appliquée. Annulez la modification et créez une nouvelle migration.');
      }
    }

    $aAppliquer = array_diff_key($migrations, $appliquees);
    if (!$aAppliquer) { sortie('✓ Base à jour : aucune migration en attente.'); return 0; }

    $derniere = $appliquees ? max(array_keys($appliquees)) : '';
    foreach ($aAppliquer as $m) {
      if ($m['version'] < $derniere) {
        sortie('Attention : '.$m['fichier'].' est plus ancienne que la dernière migration appliquée ('.$derniere.') ; elle sera appliquée quand même.');
      }
    }

    foreach ($aAppliquer as $m) {
      $instructions = decouperSql(file_get_contents($m['chemin']));
      if ($simulation) {
        sortie('[simulation] '.$m['fichier'].' ('.count($instructions).' instruction(s))');
        foreach ($instructions as $instruction) sortie('    '.preg_replace('/\s+/', ' ', $instruction).';');
        continue;
      }
      sortie('→ '.$m['fichier']);
      $debut = microtime(true);
      foreach ($instructions as $n => $instruction) {
        try {
          $pdo->exec($instruction);
        }
        catch (PDOException $e) {
          erreur('✗ Échec de l\'instruction '.($n + 1).'/'.count($instructions).' de '.$m['fichier'].' :');
          erreur('    '.preg_replace('/\s+/', ' ', $instruction));
          erreur('    '.$e->getMessage());
          if ($n > 0) erreur('    Attention : MySQL valide chaque instruction de structure (CREATE, ALTER…) immédiatement ; les '.$n.' instruction(s) précédente(s) restent appliquées.');
          arreter('migration interrompue. Les migrations suivantes n\'ont pas été appliquées.');
        }
      }
      $duree = (int) round((microtime(true) - $debut) * 1000);
      $enregistrer = $pdo->prepare('INSERT INTO `'.TABLE_SUIVI.'` (version, nom, checksum, duree_ms) VALUES (?, ?, ?, ?)');
      $enregistrer->execute(array($m['version'], $m['nom'], $m['checksum'], $duree));
      sortie('  ✓ appliquée en '.$duree.' ms');
    }
    sortie($simulation
      ? count($aAppliquer).' migration(s) seraient appliquées.'
      : '✓ '.count($aAppliquer).' migration(s) appliquée(s).');
    return 0;
  }
  finally {
    deverrouiller($pdo);
  }
}

function commandeCreate($arguments, $options){
  $description = strtolower(trim(implode('_', $arguments)));
  if (function_exists('iconv')) {
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $description);
    if ($ascii !== false) $description = strtolower($ascii);
  }
  $description = preg_replace('/[^a-z0-9]+/', '_', $description);
  $description = trim($description, '_');
  if ($description === '') arreter('indiquez une description, par exemple : php migrate.php create ajouter_table_services');

  $dossier = dossierMigrations($options);
  if (!is_dir($dossier) && !mkdir($dossier, 0775, true)) arreter('impossible de créer le dossier '.$dossier);

  // La version est l'horodatage UTC ; elle doit être plus récente que toutes les migrations existantes.
  $existantes = lireMigrations($dossier);
  $version = gmdate('YmdHis');
  if ($existantes && $version <= max(array_keys($existantes))) {
    $version = (string) (max(array_keys($existantes)) + 1);
  }
  $chemin = $dossier.'/'.$version.'_'.$description.'.sql';
  $modele = "-- Migration : ".str_replace('_', ' ', $description)."\n"
    ."-- Créée le ".gmdate('Y-m-d H:i:s')." UTC\n"
    ."--\n"
    ."-- Écrivez ici les instructions SQL, chacune terminée par ';'.\n"
    ."-- Une fois appliquée (et fusionnée sur main), cette migration ne doit plus être modifiée :\n"
    ."-- pour corriger, créez une nouvelle migration.\n\n";
  if (file_put_contents($chemin, $modele) === false) arreter('impossible d\'écrire '.$chemin);
  sortie('✓ Migration créée : '.$chemin);
  return 0;
}

function commandeSchema(){
  $pdo = connexionMigrations();
  $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_NUM);
  foreach ($tables as $t) {
    if ($t[0] === TABLE_SUIVI) continue;
    $creation = $pdo->query('SHOW CREATE TABLE `'.str_replace('`', '``', $t[0]).'`')->fetch(PDO::FETCH_NUM);
    // L'AUTO_INCREMENT courant dépend des données : on le retire pour un schéma stable.
    sortie(preg_replace('/ AUTO_INCREMENT=\d+/', '', $creation[1]).';');
    sortie();
  }
  return 0;
}

// ---------------------------------------------------------------------------
// Point d'entrée
// ---------------------------------------------------------------------------

$arguments = array();
$options = array();
foreach (array_slice($argv, 1) as $arg) {
  if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $arg, $m)) {
    $options[$m[1]] = isset($m[2]) ? $m[2] : true;
  } else {
    $arguments[] = $arg;
  }
}
$commande = $arguments ? array_shift($arguments) : 'help';
if (isset($options['help'])) $commande = 'help';

try {
  switch ($commande) {
    case 'status': exit(commandeStatus($options));
    case 'up':
    case 'migrate': exit(commandeUp($options));
    case 'create': exit(commandeCreate($arguments, $options));
    case 'lint': exit(commandeLint($options));
    case 'verify': exit(commandeVerify($options));
    case 'schema': exit(commandeSchema());
    case 'help':
    case '-h':
    case '--help': aide(); exit(0);
    default:
      erreur('Commande inconnue : '.$commande);
      aide();
      exit(1);
  }
}
catch (PDOException $e) {
  arreter($e->getMessage());
}
