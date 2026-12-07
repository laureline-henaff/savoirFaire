<?php
// Échapper une valeur avant de l'afficher dans la page
function e($valeur){
  return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// Petites icônes SVG utilisées dans l'interface
function icone($nom){
  $icones = array(
    'logo'        => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/>',
    'employes'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'competences' => '<path d="M12 2l3 6 6 .9-4.5 4.3 1 6.3L12 16.5 6.5 19.5l1-6.3L3 8.9 9 8z"/>',
    'fleche'      => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
    'retour'      => '<path d="M19 12H5"/><path d="M11 18l-6-6 6-6"/>',
    'vide'        => '<circle cx="12" cy="12" r="9"/><path d="M8 15s1.5-2 4-2 4 2 4 2"/><path d="M9 9h.01M15 9h.01"/>',
  );
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
    .$icones[$nom].'</svg>';
}

// Haut de page commun : <head>, barre de navigation, début du contenu
function afficherEntete($titre, $actif = ''){
  $liens = array(
    'employes'    => array('employes.php', 'Employés'),
    'competences' => array('competences.php', 'Compétences'),
  );
  echo '<!DOCTYPE html>';
  echo '<html lang="fr" dir="ltr">';
  echo '<head>';
  echo '<meta charset="utf-8">';
  echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
  echo '<link rel="stylesheet" type="text/css" href="style.css">';
  echo '<title>savoirFaire - '.e($titre).'</title>';
  echo '</head>';
  echo '<body>';
  echo '<header class="topbar"><div class="topbar-inner">';
  echo '<a class="brand" href="index.php"><span class="brand-mark">'.icone('logo').'</span>savoirFaire</a>';
  echo '<nav class="nav">';
  foreach($liens as $cle => $lien){
    $classe = ($cle == $actif) ? ' class="active"' : '';
    echo '<a href="'.$lien[0].'"'.$classe.'>'.$lien[1].'</a>';
  }
  echo '</nav>';
  echo '</div></header>';
  echo '<main class="page">';
}

// Bas de page commun
function afficherPied(){
  echo '</main>';
  echo '<footer class="footer"><span class="hand">savoirFaire</span> · gestion des employés et de leurs compétences</footer>';
  echo '</body>';
  echo '</html>';
}

// Première lettre d'un texte, en majuscule
function premiereLettre($texte){
  if(function_exists('mb_substr')){
    return mb_strtoupper(mb_substr((string) $texte, 0, 1, 'UTF-8'), 'UTF-8');
  }
  return strtoupper(substr((string) $texte, 0, 1));
}

// Message affiché quand une liste est vide
function afficherVide($titre, $texte){
  echo '<div class="empty">';
  echo '<div class="empty-icon">'.icone('vide').'</div>';
  echo '<div class="empty-title">'.e($titre).'</div>';
  echo '<div>'.e($texte).'</div>';
  echo '</div>';
}

function afficherCompetences($competences){
  echo '<div class="table-wrap"><table class="table">';
  echo '<thead><tr><th>Code</th><th>Compétence</th></tr></thead><tbody>';
  foreach($competences as $c){
    echo '<tr>';
    echo '<td><span class="code">'.e($c['codeC']).'</span></td>';
    echo '<td><span class="person-name">'.e($c['nomC']).'</span></td>';
    echo '</tr>';
  }
  echo '</tbody></table></div>';
}

function afficherEmployes($employes){
  echo '<div class="table-wrap"><table class="table">';
  echo '<thead><tr><th>Employé</th><th>Matricule</th><th></th></tr></thead><tbody>';
  foreach($employes as $e){
    echo '<tr>';
    echo '<td><div class="person">';
    echo '<span class="avatar">'.e(premiereLettre($e['prenom']).premiereLettre($e['nom'])).'</span>';
    echo '<span class="person-name">'.e($e['prenom']).' '.e($e['nom']).'</span>';
    echo '</div></td>';
    echo '<td><span class="code">'.e($e['matricule']).'</span></td>';
    echo '<td class="actions">';
    echo '<form action="employe.php" method="post">';
    echo '<input type="hidden" name="matricule" value="'.e($e['matricule']).'">';
    echo '<button type="submit" class="btn btn-soft btn-sm" aria-label="Compétences"><span class="btn-label">Compétences</span> '.icone('fleche').'</button>';
    echo '</form>';
    echo '</td>';
    echo '</tr>';
  }
  echo '</tbody></table></div>';
}

function afficherEmploye($employe){
  echo '<div class="chips">';
  foreach($employe as $emp){
    echo '<span class="chip"><span class="code">'.e($emp['codeC']).'</span>'.e($emp['nomC']).'</span>';
  }
  echo '</div>';
}
?>
