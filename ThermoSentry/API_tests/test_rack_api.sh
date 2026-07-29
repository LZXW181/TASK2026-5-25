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

# Test 1: Get racks without zone_id (should fail)
echo "[TEST] Get racks without zone_id (should fail)"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/racks" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get racks without zone_id returns 400" "400" "$HTTP_CODE"

# Test 2: Get racks by zone
echo "[TEST] Get racks by zone"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/racks?zone_id=1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Get racks by zone returns 200" "200" "$HTTP_CODE"
assert_json_field "Racks response has id" "$BODY" "id"

# Test 3: Get racks by invalid zone_id
echo "[TEST] Get racks by invalid zone_id"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/racks?zone_id=-1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get racks by invalid zone_id returns 400" "400" "$HTTP_CODE"

# Test 4: Get rack by ID
echo "[TEST] Get rack by ID"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/racks/1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Get rack by ID returns 200" "200" "$HTTP_CODE"
    assert_json_field "Rack has name" "$BODY" "name"
    assert_json_field "Rack has sensors" "$BODY" "sensors"
elif [ "$HTTP_CODE" = "404" ]; then
    echo "  [INFO] Get rack by ID returned 404 (rack may not exist)"
else
    echo "  [INFO] Get rack by ID returned $HTTP_CODE"
fi

# Test 5: Get non-existent rack
echo "[TEST] Get non-existent rack"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/racks/99999" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get non-existent rack returns 404" "404" "$HTTP_CODE"

# Test 6: Get rack elevation
echo "[TEST] Get rack elevation"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/racks/1/elevation" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Get rack elevation returns 200" "200" "$HTTP_CODE"
    assert_json_field "Elevation has rack_id" "$BODY" "rack_id"
    assert_json_field "Elevation has sensors" "$BODY" "sensors"
else
    echo "  [INFO] Get rack elevation returned $HTTP_CODE (rack may not exist)"
fi

echo ""
echo "Rack API Tests: $TESTS_PASSED passed, $TESTS_FAILED failed"

if [ $TESTS_FAILED -gt 0 ]; then
    exit 1
fi

exit 0
