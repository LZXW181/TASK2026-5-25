#!/bin/bash

BASE_URL="${THERMOSENTRY_API_URL:-http://localhost:8000}"
API_URL="$BASE_URL/api"

TESTS_PASSED=0
TESTS_FAILED=0
CREATED_USER_ID=""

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

# Test 1: Get users (admin only)
echo "[TEST] Get users (admin only)"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/users" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Get users as admin returns 200" "200" "$HTTP_CODE"
assert_json_field "Users response has id" "$BODY" "id"

# Test 2: Get users without auth
echo "[TEST] Get users without auth"
RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/users")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Get users without auth returns 401" "401" "$HTTP_CODE"

# Test 3: Get users without admin role
echo "[TEST] Get users without admin role"
ENGINEER_RESPONSE=$(curl -s -X POST "$API_URL/auth/login" \
    -H "Content-Type: application/json" \
    -d '{"username":"engineer1","password":"Engineer123!@#"}')
ENGINEER_TOKEN=$(echo "$ENGINEER_RESPONSE" | grep -o '"token":"[^"]*"' | cut -d'"' -f4)

if [ -n "$ENGINEER_TOKEN" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X GET "$API_URL/users" \
        -H "Authorization: Bearer $ENGINEER_TOKEN")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    assert_status "Get users without admin returns 403" "403" "$HTTP_CODE"
else
    echo "  [SKIP] Non-admin users test skipped (engineer account not available)"
fi

# Test 4: Create user
echo "[TEST] Create user"
TIMESTAMP=$(date +%s)
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/users" \
    -H "Authorization: Bearer $AUTH_TOKEN" \
    -H "Content-Type: application/json" \
    -d "{\"username\":\"testuser_$TIMESTAMP\",\"email\":\"testuser_$TIMESTAMP@example.com\",\"password\":\"TestUser123!@#\",\"role\":\"ROLE_FACILITY_ENGINEER\"}")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')
assert_status "Create user returns 201" "201" "$HTTP_CODE"
assert_json_field "Created user has id" "$BODY" "id"
assert_json_field "Created user has username" "$BODY" "username"
CREATED_USER_ID=$(echo "$BODY" | grep -o '"id":[0-9]*' | head -1 | cut -d':' -f2)

# Test 5: Create user with duplicate username
echo "[TEST] Create user with duplicate username"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/users" \
    -H "Authorization: Bearer $AUTH_TOKEN" \
    -H "Content-Type: application/json" \
    -d "{\"username\":\"admin\",\"email\":\"unique_$TIMESTAMP@example.com\",\"password\":\"TestUser123!@#\",\"role\":\"ROLE_FACILITY_ENGINEER\"}")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Create duplicate username returns 409" "409" "$HTTP_CODE"

# Test 6: Create user with missing fields
echo "[TEST] Create user with missing fields"
RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/users" \
    -H "Authorization: Bearer $AUTH_TOKEN" \
    -H "Content-Type: application/json" \
    -d '{"username":"testuser"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Create user with missing fields returns 400" "400" "$HTTP_CODE"

# Test 7: Create user without admin role
echo "[TEST] Create user without admin role"
if [ -n "$ENGINEER_TOKEN" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X POST "$API_URL/users" \
        -H "Authorization: Bearer $ENGINEER_TOKEN" \
        -H "Content-Type: application/json" \
        -d "{\"username\":\"unauthorized_$TIMESTAMP\",\"email\":\"unauth_$TIMESTAMP@example.com\",\"password\":\"TestUser123!@#\",\"role\":\"ROLE_FACILITY_ENGINEER\"}")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    assert_status "Create user without admin returns 403" "403" "$HTTP_CODE"
else
    echo "  [SKIP] Non-admin create test skipped (engineer account not available)"
fi

# Test 8: Update user
echo "[TEST] Update user"
if [ -n "$CREATED_USER_ID" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X PUT "$API_URL/users/$CREATED_USER_ID" \
        -H "Authorization: Bearer $AUTH_TOKEN" \
        -H "Content-Type: application/json" \
        -d "{\"email\":\"updated_$TIMESTAMP@example.com\"}")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    BODY=$(echo "$RESPONSE" | sed '$d')
    assert_status "Update user returns 200" "200" "$HTTP_CODE"
    assert_json_field "Updated user has id" "$BODY" "id"
else
    echo "  [SKIP] Update user test skipped (no user was created)"
fi

# Test 9: Update non-existent user
echo "[TEST] Update non-existent user"
RESPONSE=$(curl -s -w "\n%{http_code}" -X PUT "$API_URL/users/99999" \
    -H "Authorization: Bearer $AUTH_TOKEN" \
    -H "Content-Type: application/json" \
    -d '{"email":"nonexistent@example.com"}')
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Update non-existent user returns 404" "404" "$HTTP_CODE"

# Test 10: Delete user
echo "[TEST] Delete user"
if [ -n "$CREATED_USER_ID" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X DELETE "$API_URL/users/$CREATED_USER_ID" \
        -H "Authorization: Bearer $AUTH_TOKEN")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    BODY=$(echo "$RESPONSE" | sed '$d')
    assert_status "Delete user returns 200" "200" "$HTTP_CODE"
    assert_json_field "Delete response has message" "$BODY" "message"
else
    echo "  [SKIP] Delete user test skipped (no user was created)"
fi

# Test 11: Delete non-existent user
echo "[TEST] Delete non-existent user"
RESPONSE=$(curl -s -w "\n%{http_code}" -X DELETE "$API_URL/users/99999" \
    -H "Authorization: Bearer $AUTH_TOKEN")
HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
assert_status "Delete non-existent user returns 404" "404" "$HTTP_CODE"

# Test 12: Delete own account (should fail)
echo "[TEST] Delete own account (should fail)"
ADMIN_ID=$(curl -s -X GET "$API_URL/users" \
    -H "Authorization: Bearer $AUTH_TOKEN" | grep -o '"id":[0-9]*' | head -1 | cut -d':' -f2)
if [ -n "$ADMIN_ID" ]; then
    RESPONSE=$(curl -s -w "\n%{http_code}" -X DELETE "$API_URL/users/$ADMIN_ID" \
        -H "Authorization: Bearer $AUTH_TOKEN")
    HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
    assert_status "Delete own account returns 400" "400" "$HTTP_CODE"
else
    echo "  [SKIP] Delete own account test skipped (could not determine admin ID)"
fi

echo ""
echo "User API Tests: $TESTS_PASSED passed, $TESTS_FAILED failed"

if [ $TESTS_FAILED -gt 0 ]; then
    exit 1
fi

exit 0
