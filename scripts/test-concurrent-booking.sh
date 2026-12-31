#!/usr/bin/env bash
set -euo pipefail

# Fires two simultaneous POST /api/v1/bookings requests for the exact same chair & slot.
# Asserts that EXACTLY ONE succeeds (201) and ONE is rejected (409).
#
# Usage:
#   BASE_URL=http://localhost:8080/api/v1 \
#   TOKEN_1=<client1_sanctum_token> \
#   TOKEN_2=<client2_sanctum_token> \
#   SHOP_ID=1 CHAIR_ID=1 SERVICE_ID=1 STARTS_AT=2027-02-01T15:00:00Z \
#   ./scripts/test-concurrent-booking.sh

: "${BASE_URL:=http://localhost:8080/api/v1}"
: "${TOKEN_1:?Set TOKEN_1}"
: "${TOKEN_2:?Set TOKEN_2}"
: "${SHOP_ID:?Set SHOP_ID}"
: "${CHAIR_ID:?Set CHAIR_ID}"
: "${SERVICE_ID:?Set SERVICE_ID}"
: "${STARTS_AT:?Set STARTS_AT (UTC ISO-8601)}"

PAYLOAD="{\"shop_id\":${SHOP_ID},\"chair_id\":${CHAIR_ID},\"service_id\":${SERVICE_ID},\"starts_at\":\"${STARTS_AT}\"}"

TMP1=$(mktemp)
TMP2=$(mktemp)
trap 'rm -f "$TMP1" "$TMP2"' EXIT

curl -sS -o "$TMP1.body" -w "%{http_code}" \
  -X POST "${BASE_URL}/bookings" \
  -H "Authorization: Bearer ${TOKEN_1}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "$PAYLOAD" > "$TMP1" &
PID1=$!

curl -sS -o "$TMP2.body" -w "%{http_code}" \
  -X POST "${BASE_URL}/bookings" \
  -H "Authorization: Bearer ${TOKEN_2}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "$PAYLOAD" > "$TMP2" &
PID2=$!

wait "$PID1" "$PID2"

CODE1=$(cat "$TMP1")
CODE2=$(cat "$TMP2")
echo "Request 1 HTTP: ${CODE1}"
echo "Request 2 HTTP: ${CODE2}"

if { [[ "$CODE1" == "201" && "$CODE2" == "409" ]]; } || { [[ "$CODE1" == "409" && "$CODE2" == "201" ]]; }; then
  echo "PASS: Exactly one concurrent request succeeded (201) and one was rejected (409)."
  exit 0
fi

echo "FAIL: Expected one 201 and one 409, got ${CODE1} and ${CODE2}."
cat "$TMP1.body" || true
echo ""
cat "$TMP2.body" || true
echo ""
exit 1
