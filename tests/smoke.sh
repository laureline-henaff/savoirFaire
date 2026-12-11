#!/usr/bin/env bash
# Test de fumée : lance l'application avec le serveur intégré de PHP et vérifie
# que chaque page s'affiche avec les données de tests/donnees_test.sql.
# Utilisé par le bot de migrations ; peut aussi se lancer en local :
#   DB_HOST=127.0.0.1 DB_NAME=coursphp_test bash tests/smoke.sh
set -euo pipefail

cd "$(dirname "$0")/.."
PORT="${PORT:-8765}"
URL="http://127.0.0.1:${PORT}"
JOURNAL="$(mktemp)"

php -S "127.0.0.1:${PORT}" >"$JOURNAL" 2>&1 &
SERVEUR=$!
trap 'kill "$SERVEUR" 2>/dev/null || true; rm -f "$JOURNAL"' EXIT

for _ in $(seq 1 50); do
  curl -s -o /dev/null "$URL/index.php" && break
  sleep 0.1
done

echecs=0
verifier() { # verifier <description> <texte attendu> <curl args...>
  local description="$1" attendu="$2"; shift 2
  local page
  page="$(curl -sS --fail "$@")" || { echo "✗ $description : la page ne répond pas"; echecs=$((echecs + 1)); return; }
  if grep -qE 'Echec de (connexion|requête)|Fatal error|Warning:|Notice:|Deprecated:' <<<"$page"; then
    echo "✗ $description : erreur affichée dans la page"
    grep -oE '(Echec de (connexion|requête)|Fatal error|Warning:|Notice:|Deprecated:)[^<]*' <<<"$page" | head -3 | sed 's/^/    /'
    echecs=$((echecs + 1))
  elif ! grep -qF "$attendu" <<<"$page"; then
    echo "✗ $description : « $attendu » introuvable"
    echecs=$((echecs + 1))
  else
    echo "✓ $description"
  fi
}

verifier "Accueil"                     "Qui sait faire quoi"  "$URL/index.php"
verifier "Liste des employés"          "Élodie"               "$URL/employes.php"
verifier "Liste des compétences"       "Menuiserie"           "$URL/competences.php"
verifier "Compétences d'un employé"    "Soudure"              -d matricule=E001 "$URL/employe.php"

code="$(curl -s -o /dev/null -w '%{http_code}' "$URL/migrate.php")"
if [ "$code" = "404" ]; then
  echo "✓ migrate.php n'est pas accessible depuis le navigateur"
else
  echo "✗ migrate.php répond $code depuis le navigateur (404 attendu)"
  echecs=$((echecs + 1))
fi

if [ "$echecs" -gt 0 ]; then
  echo "Journal du serveur PHP :"; cat "$JOURNAL"
  exit 1
fi
