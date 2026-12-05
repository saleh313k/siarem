#!/usr/bin/env bash
# تست سرتاسری ایزوله‌سازی مستأجر روی سرور در حال اجرا با DEPLOYMENT_MODE=saas
#   PLATFORM_USER=root PLATFORM_PW=... tests/tenant_isolation_http.sh http://127.0.0.1:8082
# دو مستأجر تازه از طریق پنل پلتفرم می‌سازد (هر دو با مدیری به نام «owner») و حمله‌ی بین‌مستأجری را امتحان می‌کند.
B="${1:-http://127.0.0.1:8082}"; PASS=0; FAIL=0
: "${PLATFORM_USER:?}" "${PLATFORM_PW:?}"
ok()  { PASS=$((PASS+1)); echo "  PASS $1"; }
bad() { FAIL=$((FAIL+1)); echo "  FAIL $1 (got: $2)"; }
expect() { [ "$2" = "$3" ] && ok "$1" || bad "$1" "$2"; }
tok() { curl -s -b "$1" -c "$1" "$B$2" | grep -o 'name="_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code() { curl -s -o /dev/null -w "%{http_code}" -b "$1" -c "$1" "$B$2"; }
post() { local j=$1 p=$2; shift 2; curl -s -o /dev/null -w "%{http_code}" -b "$j" -c "$j" "$@" "$B$p"; }
R=$RANDOM; S1="iso1$R"; S2="iso2$R"; PW="Ow${RANDOM}${RANDOM}xY"   # رمز تصادفی برای هر اجرا (در مخزن ثابت نیست)

echo "پنل پلتفرم و ساخت مستأجرها"
rm -f /tmp/iso_x /tmp/iso_y /tmp/iso_z /tmp/iso_a /tmp/iso_b; PJ=/tmp/iso_p; rm -f $PJ; T=$(tok $PJ /platform/login)
expect "ورود مدیر پلتفرم" "$(post $PJ /platform/login -d "_token=$T&username=$PLATFORM_USER&password=$PLATFORM_PW")" 302
expect "ورود با رمز اشتباه رد می‌شود (صفحه‌ی ورود دوباره)" "$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/iso_x -c /tmp/iso_x -d "_token=$(tok /tmp/iso_x /platform/login)&username=$PLATFORM_USER&password=wrong" $B/platform/login | grep -c platform/login)" 1
for S in $S1 $S2; do
  T=$(tok $PJ /platform/tenants/create)
  post $PJ /platform/tenants --data-urlencode "_token=$T" -d "name=Co $S&slug=$S&admin_name=Owner $S&admin_username=owner&admin_password=$PW&admin_password_confirmation=$PW" >/dev/null
done
curl -s -b $PJ $B/platform | grep -c "<code>$S1</code>\|<code>$S2</code>" | xargs -I{} bash -c '[ {} -ge 2 ] && echo "  PASS هر دو مستأجر در فهرست پلتفرم" || echo "  FAIL tenants not listed"' 
T=$(tok $PJ /platform/tenants/create)
expect "slug تکراری رد می‌شود (بازگشت به فرم)" "$(curl -s -o /dev/null -w '%{redirect_url}' -b $PJ -c $PJ --data-urlencode "_token=$T" -d "name=dup&slug=$S1&admin_name=Dup Admin&admin_username=dupadmin&admin_password=$PW&admin_password_confirmation=$PW" $B/platform/tenants | grep -c 'tenants/create')" 1

login() { rm -f "$4"; local t; t=$(tok "$4" /login); curl -s -o /dev/null -w "%{http_code}" -b "$4" -c "$4" -d "_token=$t&tenant=$1&username=$2&password=$3" $B/login; }
echo "ورود با «کد شرکت»"
expect "ورود owner@$S1" "$(login $S1 owner $PW /tmp/iso_a)" 302
expect "ورود owner@$S2 (همان نام کاربری)" "$(login $S2 owner $PW /tmp/iso_b)" 302
curl -s -b /tmp/iso_a $B/dashboard -o /dev/null -w "  داشبورد A: %{http_code}\n"
expect "کد شرکت اشتباه: ورود رد می‌شود" "$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/iso_z -c /tmp/iso_z -d "_token=$(tok /tmp/iso_z /login)&tenant=nope-co&username=owner&password=$PW" $B/login | grep -c '/login')" 1

mklead() { # jar name phone -> echo lead id
  local t sid; t=$(tok "$1" /leads/create); sid=$(curl -s -b "$1" $B/leads/create | grep -o '<select class="form-select[^"]*" id="pipeline_stage_id"[^>]*>.*' | grep -o 'value="[0-9]*"' | head -1 | tr -dc 0-9)
  curl -s -o /dev/null -D /tmp/iso_h -b "$1" -c "$1" --data-urlencode "_token=$t" --data-urlencode "customer_name=$2" -d "phone=$3&lead_source=Website&request_type=Other&priority=high&pipeline_stage_id=$sid" $B/leads
  grep -i '^location' /tmp/iso_h | grep -o '[0-9]*' | tail -1
}
echo "ساخت داده در هر مستأجر (تلفن مشترک)"
L1=$(mklead /tmp/iso_a "سرنخ A" 09120001111); L2=$(mklead /tmp/iso_b "سرنخ B" 09120001111)
[ -n "$L1" ] && [ -n "$L2" ] && [ "$L1" != "$L2" ] && ok "سرنخ‌ها ساخته شدند ($L1 / $L2)" || bad "ساخت سرنخ" "$L1/$L2"
for X in a:$L1 b:$L2; do j=/tmp/iso_${X%%:*}; id=${X##*:}; t=$(tok $j /leads/$id); post $j /followups --data-urlencode "_token=$t" -d "lead_id=$id&description=fu&return_lead=$id" --data-urlencode "follow_up_at=1406/02/10 10:00" >/dev/null; done
F1=$(curl -s -b /tmp/iso_a $B/leads/$L1 | grep -o '/followups/[0-9]*/complete' | head -1 | tr -dc 0-9); F2=$(curl -s -b /tmp/iso_b $B/leads/$L2 | grep -o '/followups/[0-9]*/complete' | head -1 | tr -dc 0-9)
[ -n "$F1" ] && [ -n "$F2" ] && ok "پیگیری‌ها ساخته شدند ($F1 / $F2)" || bad "ساخت پیگیری" "$F1/$F2"

echo "حمله‌ی بین‌مستأجری: کاربر B به داده‌ی A (با حدس شناسه)"
expect "GET /leads/A → 404" "$(code /tmp/iso_b /leads/$L1)" 404
expect "GET /leads/A/edit → 404" "$(code /tmp/iso_b /leads/$L1/edit)" 404
expect "GET /customers/A → 404" "$(code /tmp/iso_b /customers/$L1)" 404
T=$(tok /tmp/iso_b /pipeline)
expect "PUT /leads/A → 404" "$(post /tmp/iso_b /leads/$L1 -d "_token=$T&_method=PUT&customer_name=HACK&phone=09120001111&lead_source=Website&request_type=Other&priority=low&pipeline_stage_id=1")" 404
expect "DELETE /leads/A → 404" "$(post /tmp/iso_b /leads/$L1 -d "_token=$T&_method=DELETE")" 404
expect "POST /leads/A/stage → 404" "$(post /tmp/iso_b /leads/$L1/stage -d "_token=$T&stage_id=2")" 404
expect "POST /leads/A/activities → 404" "$(post /tmp/iso_b /leads/$L1/activities -d "_token=$T&activity_type=note&description=hack")" 404
expect "POST /pipeline/move (JSON) سرنخ A → 422 (در مستأجر B وجود ندارد)" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/iso_b -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' -d "{\"lead_id\":$L1,\"stage_id\":2}" $B/pipeline/move)" 422
expect "POST /followups/A/complete → بی‌اثر (ریدایرکت)" "$(post /tmp/iso_b /followups/$F1/complete -d "_token=$T&note=hack")" 302
expect "DELETE /followups/A → بی‌اثر" "$(post /tmp/iso_b /followups/$F1 -d "_token=$T&_method=DELETE")" 302
expect "POST /followups برای سرنخ A → رد (ریدایرکت با خطای اعتبارسنجی)" "$(post /tmp/iso_b /followups --data-urlencode "_token=$T" -d "lead_id=$L1" --data-urlencode "follow_up_at=1406/03/01 10:00")" 302
UA=$(curl -s -b /tmp/iso_a $B/users | grep -o '/users/[0-9]*/edit' | head -1 | tr -dc 0-9)
expect "GET /users/{کاربر A}/edit → 404" "$(code /tmp/iso_b /users/$UA/edit)" 404
expect "POST /users/{کاربر A}/toggle → 404" "$(post /tmp/iso_b /users/$UA/toggle -d "_token=$T")" 404
expect "DELETE /users/{کاربر A} → 404" "$(post /tmp/iso_b /users/$UA -d "_token=$T&_method=DELETE")" 404
echo "نشت داده در فهرست‌ها"
expect "فهرست سرنخ‌های B شامل سرنخ A نیست" "$(curl -s -b /tmp/iso_b "$B/leads" | grep -c 'سرنخ A')" 0
expect "جست‌وجوی «سرنخ A» در B بی‌نتیجه" "$(curl -s -G -b /tmp/iso_b --data-urlencode 'q=سرنخ A' $B/leads | grep -c 'leads/'"$L1"'"')" 0
expect "قیف فروش B شامل سرنخ A نیست" "$(curl -s -b /tmp/iso_b $B/pipeline | grep -c 'سرنخ A')" 0
expect "مشتریان B فقط ۱ مشتری (تلفن مشترک نشت نمی‌کند)" "$(curl -s -b /tmp/iso_b "$B/customers?type=all" | grep -c 'customers/'"$L1"'"')" 0
expect "پیگیری‌های B شامل A نیست" "$(curl -s -b /tmp/iso_b "$B/followups?tab=upcoming" | grep -c 'سرنخ A')" 0
expect "لاگ ممیزی B شامل رویدادهای A نیست" "$(curl -s -b /tmp/iso_b $B/audit | grep -c "lead/$L1\|lead #$(echo $L1 | sed 's/[0-9]/[۰-۹]/')" )" 0
expect "داده‌ی A دست‌نخورده (نام سرنخ)" "$(curl -s -b /tmp/iso_a $B/leads/$L1 | grep -c 'HACK')" 0
expect "کاربر مستأجر به /platform دسترسی ندارد (ریدایرکت)" "$(code /tmp/iso_a /platform)" 302

echo "تعلیق مستأجر"
T=$(tok $PJ /platform); TID2=$(curl -s -b $PJ $B/platform | grep -A14 "<code>$S2</code>" | grep -o 'tenants/[0-9]*/status' | head -1 | tr -dc 0-9)
expect "تعلیق مستأجر B توسط پلتفرم" "$(post $PJ /platform/tenants/$TID2/status -d "_token=$T&status=suspended")" 302
expect "نشست جاری کاربر B بلافاصله بسته می‌شود" "$(code /tmp/iso_b /dashboard)" 302
expect "ورود دوباره‌ی B رد می‌شود" "$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/iso_y -c /tmp/iso_y -d "_token=$(tok /tmp/iso_y /login)&tenant=$S2&username=owner&password=$PW" $B/login | grep -c '/login')" 1
expect "مستأجر A همچنان کار می‌کند" "$(code /tmp/iso_a /leads)" 200
T=$(tok $PJ /platform); post $PJ /platform/tenants/$TID2/status -d "_token=$T&status=active" >/dev/null
expect "پس از فعال‌سازی، ورود B ممکن است" "$(login $S2 owner $PW /tmp/iso_b)" 302

echo; echo "نتیجه: $PASS موفق، $FAIL ناموفق"; [ "$FAIL" -eq 0 ]
