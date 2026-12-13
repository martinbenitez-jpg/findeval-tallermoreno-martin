#!/usr/bin/env bash
# Commit y push solo si no hay ficheros sensibles. Uso: commit-seguro.sh "mensaje"
set -u
cd "$HOME/findeval-tallermoreno-martin" || exit 1
git add .dockerignore deploy docs evidencias 2>/dev/null
if git diff --cached --name-only | grep -E '(\.key|\.p12|\.pem)$|(^|/)\.env$'; then
  echo "ABORTADO: hay ficheros sensibles en el commit"; git reset -q; exit 1
fi
if git diff --cached --quiet; then echo "Nada que commitear"; else git commit -q -m "$1" && echo "Commit: $(git log --oneline -1)"; fi
git push -q origin main && echo "Push OK" || echo "Push FALLO"
