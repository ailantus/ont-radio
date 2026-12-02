#!/usr/bin/env bash
# ONT RADIO SITE — uçtan uca duman testi (yerel PHP sunucusuna karşı)
set -u
BASE="${BASE:-http://127.0.0.1:8000}"
JAR=/tmp/opencode/smoke-cookies.txt
rm -f "$JAR"
pass=0; fail=0

say(){ printf '%s\n' "$*"; }
ok(){ pass=$((pass+1)); say "  ✓ $1"; }
bad(){ fail=$((fail+1)); say "  ✗ $1"; }

check_code(){ # name url expected [curlargs...]
  local name="$1" url="$2" expect="$3"; shift 3
  local code
  code=$(curl -s -o /tmp/opencode/smoke-body.txt -w '%{http_code}' "$@" "$BASE$url")
  if [ "$code" = "$expect" ]; then ok "$name ($code)"; else bad "$name (got $code want $expect) :: $(head -c 200 /tmp/opencode/smoke-body.txt)"; fi
}

say "== genel =="
check_code "ana sayfa" / 200
check_code "radyo" /radyo 200
check_code "top" /top 200
check_code "program" /program 200
check_code "haberler" /haberler 200
check_code "istek" /istek 200
check_code "sohbet" /sohbet 200
check_code "calma-listeleri" /calma-listeleri 200
check_code "hakkinda" /hakkinda 200
check_code "giris" /giris 200
check_code "kayit" /kayit 200
check_code "404" /boyle-bir-sayfa-yok 404
check_code "css" /assets/style.css 200
check_code "silence.mp3" /silence.mp3 200

say "== api =="
curl -s -c "$JAR" "$BASE/api/me" -o /tmp/opencode/smoke-me.json
CSRF=$(grep -oE '"csrf":"[a-f0-9]+"' /tmp/opencode/smoke-me.json | cut -d'"' -f4)
[ -n "$CSRF" ] && ok "csrf alındı" || { bad "csrf yok"; CSRF=""; }

check_code "api health" /api/health 200 -b "$JAR"
check_code "api state" /api/state 200 -b "$JAR"
check_code "api playlist" /api/playlist 200 -b "$JAR"
check_code "api stats" /api/stats 200 -b "$JAR"

# state kontrolü
if curl -s "$BASE/api/state" | grep -q '"tracks"'; then ok "state tracks"; else bad "state tracks"; fi
NTRACKS=$(curl -s "$BASE/api/playlist" | grep -o '"id"' | wc -l)
say "  i parça sayısı(approx): $NTRACKS"

say "== üyelik =="
# kayıt (CSRF)
code=$(curl -s -o /tmp/opencode/smoke-body.txt -w '%{http_code}' -b "$JAR" -c "$JAR" \
  -X POST "$BASE/kayit" \
  --data-urlencode "_csrf=$CSRF" \
  --data-urlencode "email=test@example.com" \
  --data-urlencode "username=testuser" \
  --data-urlencode "display_name=Test Üye" \
  --data-urlencode "password=parola1234" \
  --data-urlencode "password2=parola1234")
[ "$code" = 302 ] && ok "kayıt (302)" || bad "kayıt got $code :: $(head -c 200 /tmp/opencode/smoke-body.txt)"

# üye sayfaları
check_code "panel" /panel 200 -b "$JAR"
check_code "panel profil" /panel/profil 200 -b "$JAR"
check_code "panel sifre" /panel/sifre 200 -b "$JAR"
check_code "panel favoriler" /panel/favoriler 200 -b "$JAR"
check_code "panel calma listeleri" /panel/calma-listeleri 200 -b "$JAR"
check_code "panel istekler" /panel/istekler 200 -b "$JAR"
check_code "panel gecmis" /panel/gecmis 200 -b "$JAR"
check_code "panel bildirimler" /panel/bildirimler 200 -b "$JAR"
check_code "panel sohbet" /panel/sohbet 200 -b "$JAR"

# CSRF yenile (kayıt sonrası regenerate)
CSRF=$(curl -s -b "$JAR" "$BASE/api/me" | grep -oE '"csrf":"[a-f0-9]+"' | cut -d'"' -f4)

say "== shoutbox =="
code=$(curl -s -o /tmp/opencode/smoke-body.txt -w '%{http_code}' -b "$JAR" -X POST "$BASE/api/shoutbox" \
  -H 'Content-Type: application/json' -H "X-CSRF-Token: $CSRF" \
  -d '{"message":"Merhaba radyo!"}')
[ "$code" = 200 ] && ok "shout gönder" || bad "shout gönder got $code :: $(head -c 200 /tmp/opencode/smoke-body.txt)"
curl -s "$BASE/api/shoutbox" | grep -q "Merhaba radyo!" && ok "shout listede" || bad "shout listede değil"

# CSRF olmadan POST reddedilmeli
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -X POST "$BASE/api/shoutbox" -H 'Content-Type: application/json' -d '{"message":"x"}')
[ "$code" = 419 ] && ok "CSRF koruması" || bad "CSRF koruması got $code"

say "== şarkı isteği =="
code=$(curl -s -o /tmp/opencode/smoke-body.txt -w '%{http_code}' -b "$JAR" -X POST "$BASE/api/request" \
  -H 'Content-Type: application/json' -H "X-CSRF-Token: $CSRF" \
  -d '{"title":"Test Şarkısı","artist":"Test Sanatçı","message":"lütfen"}')
[ "$code" = 200 ] && ok "istek gönder" || bad "istek gönder got $code :: $(head -c 200 /tmp/opencode/smoke-body.txt)"

say "== streaming =="
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/stream?id=1")
{ [ "$code" = 200 ] || [ "$code" = 502 ]; } && ok "stream (fallback $code)" || bad "stream got $code"
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/silence.mp3")
[ "$code" = 200 ] && ok "silence.mp3" || bad "silence.mp3 got $code"

say "== admin =="
# admin giriş
AJAR=/tmp/opencode/smoke-admin.txt; rm -f "$AJAR"
ACSRF=$(curl -s -c "$AJAR" "$BASE/api/me" | grep -oE '"csrf":"[a-f0-9]+"' | cut -d'"' -f4)
code=$(curl -s -o /tmp/opencode/smoke-body.txt -w '%{http_code}' -b "$AJAR" -c "$AJAR" -X POST "$BASE/giris" \
  --data-urlencode "_csrf=$ACSRF" --data-urlencode "login=admin@example.com" --data-urlencode "password=admin12345" --data-urlencode "next=/admin")
[ "$code" = 302 ] && ok "admin giriş" || bad "admin giriş got $code :: $(head -c 200 /tmp/opencode/smoke-body.txt)"
ACSRF=$(curl -s -b "$AJAR" "$BASE/api/me" | grep -oE '"csrf":"[a-f0-9]+"' | cut -d'"' -f4)

check_code "admin panel" /admin 200 -b "$AJAR"
check_code "admin radyo" /admin/radyo 200 -b "$AJAR"
check_code "admin parcalar" /admin/parcalar 200 -b "$AJAR"
check_code "admin uyeler" /admin/uyeler 200 -b "$AJAR"
check_code "admin istekler" /admin/istekler 200 -b "$AJAR"
check_code "admin sohbet" /admin/sohbet 200 -b "$AJAR"
check_code "admin haberler" /admin/haberler 200 -b "$AJAR"
check_code "admin program" /admin/program 200 -b "$AJAR"
check_code "admin ayarlar" /admin/ayarlar 200 -b "$AJAR"
check_code "admin istatistik" /admin/istatistik 200 -b "$AJAR"

# üye admin sayfasına girememeli
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/admin")
[ "$code" = 403 ] && ok "üye admin engeli" || bad "üye admin engeli got $code"

# radyo kontrol (admin) — CSRF + rol
code=$(curl -s -o /tmp/opencode/smoke-body.txt -w '%{http_code}' -b "$AJAR" -X POST "$BASE/api/control" \
  -H 'Content-Type: application/json' -H "X-CSRF-Token: $ACSRF" -d '{"action":"next"}')
[ "$code" = 200 ] && ok "control next" || bad "control next got $code :: $(head -c 200 /tmp/opencode/smoke-body.txt)"

# üye kontrol deniyememeli
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -X POST "$BASE/api/control" \
  -H 'Content-Type: application/json' -H "X-CSRF-Token: $CSRF" -d '{"action":"next"}')
[ "$code" = 403 ] && ok "üye kontrol engeli" || bad "üye kontrol engeli got $code"

# istek onayı (admin)
RID=$(curl -s -b "$AJAR" "$BASE/admin/istekler" | grep -oE 'istekler/[0-9]+/onayla' | head -1 | grep -oE '[0-9]+')
if [ -n "${RID:-}" ]; then
  code=$(curl -s -o /dev/null -w '%{http_code}' -b "$AJAR" -X POST "$BASE/admin/istekler/$RID/onayla" --data-urlencode "_csrf=$ACSRF")
  [ "$code" = 302 ] && ok "istek onay" || bad "istek onay got $code"
else
  bad "istek onay bulunamadı"
fi

say "== sonuç =="
say "geçti: $pass, kaldı: $fail"
[ "$fail" = 0 ]
