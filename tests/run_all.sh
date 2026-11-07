#!/usr/bin/env bash
# Roda todos os testes a partir da raiz do projeto: bash tests/run_all.sh
# O teste do servidor PHP (test_servidor.py) só roda se JUVENIS_URL estiver definida, por exemplo:
#   JUVENIS_URL=http://localhost/juvenis-projeto/ JUVENIS_LOGIN=... JUVENIS_SENHA=... bash tests/run_all.sh
set -e
cd "$(dirname "$0")/.."
mkdir -p tests/out
export PYTHONUTF8=1   # no Windows o Python abre arquivos em cp1252 sem isso
PY=python3
if ! $PY --version >/dev/null 2>&1; then PY=python; fi
$PY build.py
node tools/check_syntax.js dist/plataforma.html dist/index.html dist/plataforma.servidor.html
for t in test_platform test_tv_mode test_legacy_tv test_verse_modes test_repetition test_balance test_tv_fit; do
  echo "== $t"; $PY tests/$t.py 2>&1 | grep -vE '^\s|DeprecationWarning'
done
if [ -n "$JUVENIS_URL" ]; then
  echo "== test_servidor"; $PY tests/test_servidor.py 2>&1 | grep -vE '^\s|DeprecationWarning'
fi
