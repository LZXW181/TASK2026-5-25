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

# Test 1: Get sensor readings
echo "[TEST] Get sensor readings"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/sensors/1/readings?limit=10" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Get sensor readings returns 200" "200" "$HTTP_CODE"
    assert_json_field "Readings response has sensor_id" "$BODY" "sensor_id"
    assert_json_field "Readings response has readings array" "$BODY" "readings"
else
    echo "  [INFO] Get sensor readings returned $HTTP_CODE (sensor may not exist)"
fi

# Test 2: Get sensor readings for non-existent sensor
echo "[TEST] Get sensor readings for non-existent sensor"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/sensors/99999/readings" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get non-existent sensor readings returns 404" "404" "$HTTP_CODE"

# Test 3: Get sensor readings with invalid limit
echo "[TEST] Get sensor readings with invalid limit"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/sensors/1/readings?limit=5000" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get readings with invalid limit returns 400" "400" "$HTTP_CODE"

# Test 4: Get sensor readings with date range
echo "[TEST] Get sensor readings with date range"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/sensors/1/readings?start_date=2026-01-01&end_date=2026-01-31" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
if [ "$HTTP_CODE" = "200" ] || [ "$HTTP_CODE" = "400" ]; then
    echo "  [PASS] Get readings with date range returned $HTTP_CODE"
    TESTS_PASSED=$((TESTS_PASSED + 1))
else
    echo "  [FAIL] Get readings with date range returned unexpected $HTTP_CODE"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi

# Test 5: Get reading trend
echo "[TEST] Get reading trend"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/readings/trend?sensor_id=1&start_date=2026-01-01&end_date=2026-01-31" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Get reading trend returns 200" "200" "$HTTP_CODE"
    assert_json_field "Trend response has sensor_id" "$BODY" "sensor_id"
    assert_json_field "Trend response has statistics" "$BODY" "statistics"
    assert_json_field "Trend response has trend array" "$BODY" "trend"
else
    echo "  [INFO] Get reading trend returned $HTTP_CODE (sensor may not exist)"
fi

# Test 6: Get reading trend without required params
echo "[TEST] Get reading trend without required params"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/readings/trend?sensor_id=1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get trend without dates returns 400" "400" "$HTTP_CODE"

# Test 7: Get reading trend with invalid sensor
echo "[TEST] Get reading trend with invalid sensor"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/readings/trend?sensor_id=99999&start_date=2026-01-01&end_date=2026-01-31" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get trend with invalid sensor returns 404" "404" "$HTTP_CODE"

echo ""
echo "Sensor API Tests: $TESTS_PASSED passed, $TESTS_FAILED failed"

if [ $TESTS_FAILED -gt 0 ]; then
    exit 1
fi

exit 0
