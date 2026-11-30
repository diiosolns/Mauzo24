#!/usr/bin/env bash
# Prove that `php artisan migrate` is additive-only on a COPY of production.
#
#   1. Restore a production backup into a scratch database, e.g. mauzo_verify.
#   2. DB_HOST=127.0.0.1 DB_USERNAME=... DB_PASSWORD=... \
#        scripts/verify-nondestructive-migration.sh mauzo_verify
#
# Never point this at the live database: it runs migrations.
set -euo pipefail

DB="${1:?usage: $0 <scratch-database-name>}"
case "$DB" in
  *prod*|nizyxhmy_mauzo24) echo "Refusing: '$DB' looks like production. Use a restored copy."; exit 2 ;;
esac

H="${DB_HOST:-127.0.0.1}"; U="${DB_USERNAME:-root}"; P="${DB_PASSWORD:-}"
MYSQL=(mysql -h"$H" -u"$U"); [ -n "$P" ] && MYSQL+=(-p"$P")
DUMP=(mysqldump -h"$H" -u"$U" --no-data --skip-dump-date); [ -n "$P" ] && DUMP+=(-p"$P")
TMP="$(mktemp -d)"
LEGACY_TABLES=$("${MYSQL[@]}" -N "$DB" -e "SHOW TABLES" | grep -vE '^(business_user|audit_logs|migrations|platform_user_roles|business_status_history|access_reset_tokens|subscription_plans|subscription_plan_prices|subscription_plan_features|business_subscriptions|subscription_invoices|payment_transactions|payment_refunds|subscription_events|notifications|notification_preferences|platform_announcements|platform_settings|permissions|roles|permission_role|business_role_assignments|permission_changes|rbac_managed_users)$' | tr '\n' ' ')

# Fingerprint of every PRE-EXISTING column's data (new columns added by migrations are excluded),
# so the check proves that no existing value changed, even when columns are appended to a table.
declare -A COLS
for t in $LEGACY_TABLES; do
  COLS[$t]=$("${MYSQL[@]}" -N "$DB" -e "SELECT GROUP_CONCAT(CONCAT('COALESCE(CAST(\`',COLUMN_NAME,'\` AS CHAR),''<NULL>'')') ORDER BY ORDINAL_POSITION SEPARATOR ',') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='$DB' AND TABLE_NAME='$t'")
done
checksum() { for t in $LEGACY_TABLES; do
    echo "$t $("${MYSQL[@]}" -N "$DB" -e "SELECT COUNT(*), COALESCE(SUM(CRC32(CONCAT_WS(CHAR(31), ${COLS[$t]}))),0), COALESCE(BIT_XOR(CRC32(CONCAT_WS(CHAR(31), ${COLS[$t]}))),0) FROM \`$t\`")"
  done; }

snapshot() { for t in $LEGACY_TABLES; do
    "${MYSQL[@]}" -N "$DB" -e "SHOW CREATE TABLE \`$t\`" | cut -f2- | sed 's/\\n/\n/g' | sed -E 's/ AUTO_INCREMENT=[0-9]+//; s/,$//' > "$1/$t.sql"
  done; }

mkdir -p "$TMP/before" "$TMP/after"
snapshot "$TMP/before"
checksum > "$TMP/data_before.txt"

DB_CONNECTION=mysql DB_DATABASE="$DB" php artisan migrate --force

snapshot "$TMP/after"
checksum > "$TMP/data_after.txt"

if diff -q "$TMP/data_before.txt" "$TMP/data_after.txt" >/dev/null; then
  echo "OK: data in every pre-existing column of every legacy table is unchanged (row count + CRC32 sum/xor per table)"
else
  echo "FAIL: legacy data changed"; diff "$TMP/data_before.txt" "$TMP/data_after.txt"; exit 1
fi

# Every line of every legacy table definition must still exist unchanged (columns, keys, charset).
fail=0
for t in $LEGACY_TABLES; do
  missing=$(grep -vxF -f "$TMP/after/$t.sql" "$TMP/before/$t.sql" || true)
  if [ -n "$missing" ]; then echo "FAIL: $t changed/lost:"; echo "$missing"; fail=1; fi
  added=$(grep -vxF -f "$TMP/before/$t.sql" "$TMP/after/$t.sql" || true)
  [ -n "$added" ] && echo "  + $t: $(echo "$added" | tr -s ' ' | tr '\n' ';')"
done
[ "$fail" = 0 ] && echo "OK: every legacy table definition preserved; changes above are additions only."
exit $fail
