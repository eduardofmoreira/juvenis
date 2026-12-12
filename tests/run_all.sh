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
# Cada teste grava a saída em tests/out/<teste>.log. Mostra tudo, menos avisos de depreciação,
# e no fim sai com erro se algum teste falhou (o grep no meio não esconde mais o código de saída).
FALHAS=""
run(){
  echo "== $1"; local log="tests/out/$1.log" st
  set +e; $PY "tests/$1.py" >"$log" 2>&1; st=$?; set -e
  grep -vE 'DeprecationWarning|^\s+warnings\.warn' "$log" || true
  if [ "$st" -ne 0 ]; then echo "!! $1 falhou (saída $st)"; FALHAS="$FALHAS $1"; fi
}
for t in test_platform test_tv_mode test_legacy_tv test_verse_modes test_repetition test_balance test_tv_fit test_tv_speed; do run "$t"; done
if [ -n "$JUVENIS_URL" ]; then run test_servidor; fi
if [ -n "$FALHAS" ]; then echo "FALHARAM:$FALHAS"; exit 1; fi
echo "ok: todos os testes passaram"
