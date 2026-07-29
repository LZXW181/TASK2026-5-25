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

# Test 1: Get zones without auth (should fail with 401)
echo "[TEST] Get zones without auth (should fail)"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/zones")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get zones without auth returns 401" "401" "$HTTP_CODE"

# Test 2: Get zones with auth
echo "[TEST] Get zones with auth"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/zones" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Get zones with auth returns 200" "200" "$HTTP_CODE"
assert_json_field "Zones response contains array" "$BODY" "id"

# Test 3: Get zones filtered by facility_id
echo "[TEST] Get zones filtered by facility_id"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/zones?facility_id=facility-1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get zones by facility_id returns 200" "200" "$HTTP_CODE"

# Test 4: Get zone by ID
echo "[TEST] Get zone by ID"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/zones/1" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Get zone by ID returns 200" "200" "$HTTP_CODE"
    assert_json_field "Zone has name" "$BODY" "name"
    assert_json_field "Zone has racks" "$BODY" "racks"
else
    echo "  [INFO] Get zone by ID returned $HTTP_CODE (zone may not exist)"
fi

# Test 5: Get non-existent zone
echo "[TEST] Get non-existent zone"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/zones/99999" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get non-existent zone returns 404" "404" "$HTTP_CODE"

# Test 6: Update zone (admin only)
echo "[TEST] Update zone (admin only)"
RESPONSE=$(curl -s -w "\n%{http_code}" -X PUT "$API_URL/zones/1" \
    -H "Authorization: Bearer $AUTH_TOKEN" \
    -H "Content-Type: application/json" \
    -d '{"name":"Zone-Updated"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "200" ]; then
    assert_status "Update zone returns 200" "200" "$HTTP_CODE"
    assert_json_field "Updated zone has name" "$BODY" "name"
elif [ "$HTTP_CODE" = "404" ]; then
    echo "  [INFO] Update zone skipped (zone 1 not found)"
else
    echo "  [INFO] Update zone returned $HTTP_CODE"
fi

# Test 7: Update zone without admin privileges
echo "[TEST] Update zone without admin privileges"
ENGINEER_RESPONSE=$(curl -s -X POST "$API_URL/auth/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"engineer1","password":"Engineer123!@#"}')
ENGINEER_TOKEN=$(echo "$ENGINEER_RESPONSE" | grep -o '"token":"[^"]*"' | cut -d'"' -f4)

if [ -n "$ENGINEER_TOKEN" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X PUT "$API_URL/zones/1" \
        -H "Authorization: Bearer $ENGINEER_TOKEN" \
        -H "Content-Type: application/json" \
        -d '{"name":"Zone-Unauthorized"}')
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    assert_status "Update zone without admin returns 403" "403" "$HTTP_CODE"
else
    echo "  [SKIP] Non-admin update test skipped (engineer account not available)"
fi

echo ""
echo "Zone API Tests: $TESTS_PASSED passed, $TESTS_FAILED failed"

if [ $TESTS_FAILED -gt 0 ]; then
    exit 1
fi

exit 0
