#!/usr/bin/env bash
# End-to-end smoke test against a RUNNING installation with the demo seed data.
#   usage: tests/smoke_test.sh http://127.0.0.1:8080
# It logs in as each demo role and checks pages, permissions, CSRF and the lead/follow-up rules.
B="${1:-http://127.0.0.1:8080}"; PASS=0; FAIL=0
# رمزهای حساب‌های دمو را از متغیر محیطی بدهید (در مخزن ذخیره نمی‌شوند):
#   SMOKE_ADMIN_PW=... SMOKE_MANAGER_PW=... SMOKE_SALES_PW=... tests/smoke_test.sh http://127.0.0.1:8080
: "${SMOKE_ADMIN_PW:?SMOKE_ADMIN_PW لازم است}" "${SMOKE_MANAGER_PW:?SMOKE_MANAGER_PW لازم است}" "${SMOKE_SALES_PW:?SMOKE_SALES_PW لازم است}"
ok()  { PASS=$((PASS+1)); echo "  PASS $1"; }
bad() { FAIL=$((FAIL+1)); echo "  FAIL $1 (got: $2)"; }
expect() { [ "$2" = "$3" ] && ok "$1" || bad "$1" "$2"; }
tok() { curl -s -b "$1" -c "$1" "$B$2" | grep -o 'name="_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { rm -f "$3"; local t; t=$(tok "$3" /login); curl -s -o /dev/null -w "%{http_code}" -b "$3" -c "$3" -d "_token=$t&username=$1&password=$2" "$B/login"; }
code() { curl -s -o /dev/null -w "%{http_code}" -b "$1" "$B$2"; }

echo "Authentication"
expect "wrong password stays on login (302)" "$(login admin wrong /tmp/smk0)" 302
expect "dashboard requires login" "$(curl -s -o /dev/null -w '%{http_code}' $B/dashboard)" 302
expect "POST without CSRF token -> 419" "$(curl -s -o /dev/null -w '%{http_code}' -d 'username=admin&password=x' $B/login)" 419
login admin "$SMOKE_ADMIN_PW" /tmp/smkA >/dev/null; login manager "$SMOKE_MANAGER_PW" /tmp/smkM >/dev/null; login sales1 "$SMOKE_SALES_PW" /tmp/smkS >/dev/null

echo "Pages (admin)"
for p in /dashboard /leads /leads/create /leads/1 /leads/1/edit /customers /customers/22 /pipeline /followups "/followups?tab=overdue" /users /users/create /settings; do
  expect "GET $p" "$(code /tmp/smkA $p)" 200; done
expect "unknown route -> 404" "$(code /tmp/smkA /nope)" 404

echo "Role-based access"
expect "sales cannot open /users" "$(code /tmp/smkS /users)" 403
OTHER=$(curl -s -b /tmp/smkA "$B/leads?assigned_to=4" | grep -o '/leads/[0-9]*"' | head -1 | tr -dc 0-9)
expect "sales cannot open another user's lead" "$(code /tmp/smkS /leads/$OTHER)" 403
expect "manager cannot edit an admin" "$(code /tmp/smkM /users/1/edit)" 403
T=$(tok /tmp/smkS /pipeline)
expect "sales cannot delete leads" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/smkS -d "_token=$T&_method=DELETE" $B/leads/1)" 403

echo "Pipeline rules"
T=$(tok /tmp/smkA /pipeline)
R=$(curl -s -b /tmp/smkA -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' -d '{"lead_id":3,"stage_id":5}' -w ' %{http_code}' $B/pipeline/move)
expect "final stage without won/lost is rejected (422)" "${R##* }" 422
expect "invalid CSRF on JSON move -> 419" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/smkA -H 'X-CSRF-Token: bad' -H 'Content-Type: application/json' -d '{"lead_id":3,"stage_id":2}' $B/pipeline/move)" 419

echo; echo "Result: $PASS passed, $FAIL failed"; [ "$FAIL" -eq 0 ]
