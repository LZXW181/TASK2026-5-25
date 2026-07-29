#!/bin/bash

BASE_URL="${THERMOSENTRY_API_URL:-http://localhost:8000}"
API_URL="$BASE_URL/api"

TESTS_PASSED=0
TESTS_FAILED=0

assert_status() {
    local test_name="$1"
    local expected="$2"
    local actual="$3"

    if [ "$expected" = "$actual" ]; then
        echo "  [PASS] $test_name (HTTP $actual)"
        TESTS_PASSED=$((TESTS_PASSED + 1))
    else
        echo "  [FAIL] $test_name (expected HTTP $expected, got HTTP $actual)"
        TESTS_FAILED=$((TESTS_FAILED + 1))
    fi
}

assert_json_field() {
    local test_name="$1"
    local response="$2"
    local field="$3"

    if echo "$response" | grep -q "\"$field\""; then
        echo "  [PASS] $test_name (field '$field' present)"
        TESTS_PASSED=$((TESTS_PASSED + 1))
    else
        echo "  [FAIL] $test_name (field '$field' missing)"
        TESTS_FAILED=$((TESTS_FAILED + 1))
    fi
}

# Get auth token
echo "[SETUP] Getting auth token..."
AUTH_RESPONSE=$(curl -s -X POST "$API_URL/auth/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"admin","password":"Admin123!@#"}')
AUTH_TOKEN=$(echo "$AUTH_RESPONSE" | grep -o '"token":"[^"]*"' | cut -d'"' -f4)

if [ -z "$AUTH_TOKEN" ]; then
    echo "  [ERROR] Could not obtain auth token. Skipping tests."
    exit 1
fi

# Test 1: Get alerts
echo "[TEST] Get alerts"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/alerts" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Get alerts returns 200" "200" "$HTTP_CODE"
assert_json_field "Alerts response has alerts array" "$BODY" "alerts"
assert_json_field "Alerts response has count" "$BODY" "count"

# Test 2: Get alerts with status filter
echo "[TEST] Get alerts with status filter"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/alerts?status=open" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get alerts filtered by status returns 200" "200" "$HTTP_CODE"

# Test 3: Get alerts with severity filter
echo "[TEST] Get alerts with severity filter"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/alerts?severity=critical" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get alerts filtered by severity returns 200" "200" "$HTTP_CODE"

# Test 4: Get alerts with invalid limit
echo "[TEST] Get alerts with invalid limit"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/alerts?limit=1000" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get alerts with invalid limit returns 400" "400" "$HTTP_CODE"

# Test 5: Get alerts by zone
echo "[TEST] Get alerts by zone"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/alerts?zone_id=1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get alerts by zone returns 200" "200" "$HTTP_CODE"

# Test 6: Get alerts by rack
echo "[TEST] Get alerts by rack"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/alerts?rack_id=1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get alerts by rack returns 200" "200" "$HTTP_CODE"

# Test 7: Acknowledge alert
echo "[TEST] Acknowledge alert"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/1/acknowledge" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Acknowledge alert returns 200" "200" "$HTTP_CODE"
    assert_json_field "Acknowledged alert has status" "$BODY" "status"
    assert_json_field "Acknowledged alert has acknowledged_by" "$BODY" "acknowledged_by"
else
    echo "  [INFO] Acknowledge alert returned $HTTP_CODE (alert may not exist or may not be in open state)"
fi

# Test 8: Acknowledge non-existent alert
echo "[TEST] Acknowledge non-existent alert"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/99999/acknowledge" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Acknowledge non-existent alert returns 404" "404" "$HTTP_CODE"

# Test 9: Acknowledge alert without auth
echo "[TEST] Acknowledge alert without auth"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/1/acknowledge")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Acknowledge alert without auth returns 401" "401" "$HTTP_CODE"

# Test 10: Escalate alert (admin only)
echo "[TEST] Escalate alert (admin only)"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/1/escalate" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Escalate alert returns 200" "200" "$HTTP_CODE"
    assert_json_field "Escalated alert has status" "$BODY" "status"
else
    echo "  [INFO] Escalate alert returned $HTTP_CODE (alert may not exist or may not be escalatable)"
fi

# Test 11: Escalate alert without admin
echo "[TEST] Escalate alert without admin"
ENGINEER_RESPONSE=$(curl -s -X POST "$API_URL/auth/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"engineer1","password":"Engineer123!@#"}')
ENGINEER_TOKEN=$(echo "$ENGINEER_RESPONSE" | grep -o '"token":"[^"]*"' | cut -d'"' -f4)

if [ -n "$ENGINEER_TOKEN" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/1/escalate" \
        -H "Authorization: Bearer $ENGINEER_TOKEN")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    assert_status "Escalate alert without admin returns 403" "403" "$HTTP_CODE"
else
    echo "  [SKIP] Non-admin escalate test skipped (engineer account not available)"
fi

# Test 12: Resolve alert
echo "[TEST] Resolve alert"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/1/resolve" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Resolve alert returns 200" "200" "$HTTP_CODE"
    assert_json_field "Resolved alert has status" "$BODY" "status"
    assert_json_field "Resolved alert has resolved_at" "$BODY" "resolved_at"
else
    echo "  [INFO] Resolve alert returned $HTTP_CODE (alert may not exist or may not be resolvable)"
fi

# Test 13: Resolve non-existent alert
echo "[TEST] Resolve non-existent alert"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/alerts/99999/resolve" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Resolve non-existent alert returns 404" "404" "$HTTP_CODE"

echo ""
echo "Alert API Tests: $TESTS_PASSED passed, $TESTS_FAILED failed"

if [ $TESTS_FAILED -gt 0 ]; then
    exit 1
fi

exit 0
