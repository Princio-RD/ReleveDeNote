#!/usr/bin/env bash
set -euo pipefail

BASE=${BASE:-http://127.0.0.1:8000/api/v1}
OUT=${1:?Indiquez le dossier de sortie}
: "${COOKIE:?Indiquez le cookie de session admin, sous la forme PHPSESSID=...}"
: "${CSRF:?Indiquez le jeton CSRF de la session}"
: "${ETUDIANT:?Indiquez un identifiant étudiant de test}"
: "${CLASSE:?Indiquez un identifiant de classe de test}"
DETAIL_ID=${DETAIL_ID:-1}
ANNEE=${ANNEE:-2047-2048}
mkdir -p "$OUT"

appel() {
    local nom=$1 methode=$2 chemin=$3
    shift 3
    local statut
    statut=$(curl -sS -X "$methode" -b "$COOKIE" -H "X-CSRF-Token: $CSRF" \
        -H 'Content-Type: application/json' -o "$OUT/$nom.json" \
        -w '%{http_code} %header{location}' "$@" "$BASE$chemin")
    printf '%s\n' "$statut" > "$OUT/$nom.status"
}

appel liste GET /inscriptions
appel detail GET "/inscriptions/$DETAIL_ID"
appel introuvable GET /inscriptions/999999999
appel creation POST /inscriptions --data-binary \
    "{\"id_etudiant\":$ETUDIANT,\"id_classe\":$CLASSE,\"annee_academique\":\"$ANNEE\",\"brouillon\":true}"
appel validation POST /inscriptions --data-binary '{"id_etudiant":-1}'
id=$(sed -n 's/.*"id":\([0-9][0-9]*\).*/\1/p' "$OUT/creation.json")
if [[ -z "$id" ]]; then
    echo 'La création de l’inscription de test a échoué.' >&2
    exit 1
fi
appel suppression DELETE "/inscriptions/$id"
