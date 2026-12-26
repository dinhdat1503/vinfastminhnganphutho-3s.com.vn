#!/usr/bin/env bash
set -uo pipefail

THEME_TESTS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
THEME_DIR="$(cd "$THEME_TESTS_DIR/.." && pwd)"
WP_ROOT="$(cd "$THEME_DIR/../../.." && pwd)"
PLUGIN_DIR="$WP_ROOT/wp-content/plugins/vf-vehicle-catalogue"

PHP_BIN="/home/dinhdat/.config/Local/lightning-services/php-8.2.29+0/bin/linux/bin/php"
export LD_LIBRARY_PATH="/home/dinhdat/.config/Local/lightning-services/php-8.2.29+0/bin/linux/shared-libs"
export PHPRC="/home/dinhdat/Local Sites/vinfast-minh-ngan/run/conf/php/php.ini"

TOTAL_FAIL=0
STAT_PASS=0
STAT_FAIL=0
stat_ok()   { STAT_PASS=$((STAT_PASS+1)); echo "PASS: $1"; }
stat_fail() { STAT_FAIL=$((STAT_FAIL+1)); TOTAL_FAIL=$((TOTAL_FAIL+1)); echo "FAIL: $1"; }

echo "=================================================================="
echo " BỘ KIỂM THỬ TOÀN DIỆN VINFAST MINH NGÂN (LOCAL LINUX :10011)"
echo "=================================================================="
echo "=== [SUITE 01] CHUẨN HÓA MÃ NGUỒN & TĨNH ==="

LINT_ERR=0
while IFS= read -r -d '' f; do
  OUT="$("$PHP_BIN" -l "$f" 2>&1)" || { echo "$OUT"; LINT_ERR=$((LINT_ERR+1)); }
done < <(find "$THEME_DIR" "$PLUGIN_DIR" -name "*.php" ! -path "*/tests/*" -print0)
[[ $LINT_ERR -eq 0 ]] && stat_ok "PHP lint toàn bộ theme + plugin vf-vehicle-catalogue" || stat_fail "PHP lint lỗi $LINT_ERR file"

if python3 -c "
import re, sys
for p in ['$THEME_DIR/style.css', '$THEME_DIR/assets/css/vehicle-detail-responsive.css']:
    text = open(p, encoding='utf-8', errors='replace').read()
    clean = re.sub(r'/\*[\s\S]*?\*/', lambda m: '\n' * m.group(0).count('\n'), text)
    d = 0
    for ch in clean:
        if ch == '{': d += 1
        elif ch == '}':
            d -= 1
            if d < 0: sys.exit(1)
    if d != 0: sys.exit(1)
"; then
  stat_ok "style.css & vehicle-detail-responsive.css cân bằng ngoặc {} hợp lệ"
else
  stat_fail "CSS bị lỗi ngoặc {}"
fi

if grep -rnE "VinFast Tân Á Châu|056[ .]?225[ .]?6256|upbhrveakklifbri|verify_peer|C:/Users" "$THEME_DIR" "$PLUGIN_DIR" --exclude-dir=docs --exclude-dir=tests >/dev/null; then
  stat_fail "Phát hiện chuỗi đại lý khác (Tân Á Châu), secret hoặc đường dẫn C:/Users"
else
  stat_ok "Sạch secret, đường dẫn C:/Users và không lẫn thương hiệu Tân Á Châu"
fi

UNSYNCED=()
for t in "$THEME_DIR/template-parts/product/"single-*.php; do
  if ! grep -qE "get_public_variants_pricing|vfvp_template_pricing_context|vfvp_template_starting_price|vf_product_context" "$t"; then
    UNSYNCED+=("$(basename "$t")")
  fi
done
[[ ${#UNSYNCED[@]} -eq 0 ]] && stat_ok "16/16 template xe trong template-parts/product/ đều đã nối kho xe" || stat_fail "Chưa nối kho xe: ${UNSYNCED[*]}"

echo "--- SUITE 01 SUMMARY: PASS=$STAT_PASS FAIL=$STAT_FAIL ---"
echo ""

echo "=== [SUITE 02] KIỂM THỬ ĐƠN VỊ/TÍCH HỢP CÓ SẴN CỦA MINH NGÂN ==="
for t in public-price-policy.php comparison-public-price.php accessory-mail.php; do
  echo "--- Running $t ---"
  "$PHP_BIN" "$WP_ROOT/tests/integration/$t" || TOTAL_FAIL=$((TOTAL_FAIL+1))
done
echo "--- Running catalogue-lifecycle.php ---"
"$PHP_BIN" -r "define('VF_CATALOGUE_TEST_DB', 'local'); require '$WP_ROOT/wp-load.php'; require '$WP_ROOT/tests/integration/catalogue-lifecycle.php';" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo "--- Running cf7-bootstrap.php ---"
"$PHP_BIN" -r "define('VF_CF7_BOOTSTRAP_TEST_DB', 'local'); require '$WP_ROOT/wp-load.php'; require '$WP_ROOT/tests/integration/cf7-bootstrap.php';" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

"$PHP_BIN" "$THEME_TESTS_DIR/01-minhngan-e2e.php" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

"$PHP_BIN" "$THEME_TESTS_DIR/03-minhngan-backend-stress.php" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

"$PHP_BIN" "$THEME_TESTS_DIR/04-minhngan-dealer-api-security.php" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

"$PHP_BIN" "$THEME_TESTS_DIR/05-minhngan-lead-webhook-security.php" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

"$PHP_BIN" "$THEME_TESTS_DIR/06-minhngan-vehicle-sync-security.php" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

python3 "$THEME_TESTS_DIR/02-minhngan-browser-ui.py" || TOTAL_FAIL=$((TOTAL_FAIL+1))
echo ""

echo "=================================================================="
if [[ $TOTAL_FAIL -eq 0 ]]; then
  echo " KẾT QUẢ CHUNG MINH NGÂN: TẤT CẢ MODULE ĐỀU PASS (0 LỖI)"
  exit 0
else
  echo " KẾT QUẢ CHUNG MINH NGÂN: CÓ $TOTAL_FAIL LỖI (XEM LOG Ở TRÊN)"
  exit 1
fi
