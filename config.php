<?php
  // Paramètres de connexion à la base, partagés par l'application (utils.php)
  // et par l'outil de migrations (migrate.php).
  // Chaque valeur peut être remplacée par une variable d'environnement
  // (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD) : c'est ce que fait le bot
  // de migrations dans GitHub Actions. Sans variable, les valeurs par défaut
  // ci-dessous sont utilisées (installation locale type XAMPP / WAMP / MAMP).
  function configBdd(){
    $valeur = function($nom, $defaut){
      $v = getenv($nom);
      return ($v === false || $v === '') ? $defaut : $v;
    };
    return array(
      'serveur'     => $valeur('DB_HOST', 'localhost'),
      'port'        => $valeur('DB_PORT', '3306'),
      'bdd'         => $valeur('DB_NAME', 'coursphp'),
      'identifiant' => $valeur('DB_USER', 'root'),
      'password'    => $valeur('DB_PASSWORD', 'root'),
    );
  }
?>
