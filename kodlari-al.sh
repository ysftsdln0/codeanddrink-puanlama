#!/bin/sh
# Reads the teams with a competing project of the most recently started event from the running Code and Drink database.
# Only names and code digests are written; teams keep logging in with the codes they already have.
set -eu
cd "$(dirname "$0")"
db=$(docker ps -q -f label=com.docker.compose.project=codeanddrink -f label=com.docker.compose.service=db)
[ -n "$db" ] || { echo 'Code and Drink veritabanı konteyneri çalışmıyor.' >&2; exit 1; }
mkdir -p config
docker exec "$db" psql -U codeanddrink -d codeanddrink -At -v ON_ERROR_STOP=1 -c "
  SELECT json_agg(json_build_object('name', t.name, 'hash', t.code_hash) ORDER BY lower(t.name))
  FROM teams t
  WHERE t.approved_version_id IS NOT NULL
    AND t.event_id = (SELECT id FROM events ORDER BY submissions_started_at DESC NULLS LAST, created_at DESC LIMIT 1)
" > config/teams.json.new
grep -q hash config/teams.json.new || { echo 'Projesi olan takım bulunamadı.' >&2; exit 1; }
mv config/teams.json.new config/teams.json
chmod 755 config && chmod 644 config/teams.json
echo "$(grep -o '"hash"' config/teams.json | wc -l | tr -d ' ') takım yazıldı."
