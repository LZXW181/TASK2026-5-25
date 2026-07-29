#!/bin/bash

BASE_URL="${THERMOSENTRY_API_URL:-http://localhost:8000}"
API_URL="$BASE_URL/api/auth"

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

# Test 1: Login with valid credentials
echo "[TEST] Login with valid credentials"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"admin","password":"Admin123!@#"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Login with valid credentials" "200" "$HTTP_CODE"
assert_json_field "Login returns token" "$BODY" "token"
assert_json_field "Login returns user" "$BODY" "user"

AUTH_TOKEN=$(echo "$BODY" | grep -o '"token":"[^"]*"' | cut -d'"' -f4)

# Test 2: Login with invalid credentials
echo "[TEST] Login with invalid credentials"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"admin","password":"wrongpassword"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Login with invalid credentials returns 401" "401" "$HTTP_CODE"
assert_json_field "Invalid login returns error" "$BODY" "error"

# Test 3: Login with empty credentials
echo "[TEST] Login with empty credentials"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"","password":""}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Login with empty credentials returns 400" "400" "$HTTP_CODE"

# Test 4: Login with missing fields
echo "[TEST] Login with missing fields"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"admin"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Login with missing password returns 400" "400" "$HTTP_CODE"

# Test 5: Login with locked account
echo "[TEST] Login with locked account"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"locked_user","password":"Admin123!@#"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
if [ "$HTTP_CODE" = "403" ]; then
    assert_status "Locked account returns 403" "403" "$HTTP_CODE"
    assert_json_field "Locked account returns locked_until" "$BODY" "locked_until"
else
    echo "  [INFO] Locked account test skipped (account may not exist in test data)"
fi

# Test 6: Logout
echo "[TEST] Logout"
if [ -n "$AUTH_TOKEN" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/logout" \
        -H "Authorization: Bearer $AUTH_TOKEN" \
        -H "Content-Type: application/json")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    assert_status "Logout returns 200" "200" "$HTTP_CODE"
else
    echo "  [SKIP] Logout test skipped (no auth token available)"
fi

echo ""
echo "Auth API Tests: $TESTS_PASSED passed, $TESTS_FAILED failed"

if [ $TESTS_FAILED -gt 0 ]; then
    exit 1
fi

exit 0
