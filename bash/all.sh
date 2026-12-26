#!/bin/bash
# Commit di tutte le modifiche, push e poi segue il workflow di GitHub Actions.
# Uso: bash bash/all.sh [-n] [-m messaggio]
#   -n  non esegue "git add .": committa solo i file già in staging
#   -m  messaggio da aggiungere al commit

cd "$(dirname "$(readlink -f "$0")")/.." || exit 1

add=true
message=""
while getopts "nm:h" opt; do
    case $opt in
        n) add=false ;;
        m) message=" - $OPTARG" ;;
        h) sed -n '2,5s/^# //p' "$0"; exit 0 ;;
        *) exit 1 ;;
    esac
done

[[ "$add" == true ]] && git add .
git status
git commit -m "aggiornamento $(date '+%Y %m %d %H:%M')$message" || exit 1
git push || exit 1

# Ctrl+C smette di seguire il workflow senza fermare il deploy
bash bash/watch-run.sh
