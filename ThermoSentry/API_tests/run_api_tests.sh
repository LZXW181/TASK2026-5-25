#!/bin/bash

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "============================================"
echo "  ThermoSentry API Test Runner"
echo "============================================"
echo ""

PASSED=0
FAILED=0
ERRORS=0
TESTS_RUN=0

run_test_file() {
    local test_file="$1"
    local file_name="$(basename "$test_file")"
    echo "--------------------------------------------"
    echo "Running: $file_name"
    echo "--------------------------------------------"

    bash "$test_file"
    local result=$?

    if [ $result -eq 0 ]; then
        PASSED=$((PASSED + 1))
    else
        FAILED=$((FAILED + 1))
    fi
    TESTS_RUN=$((TESTS_RUN + 1))
    echo ""
}

TEST_FILES=(
    "$SCRIPT_DIR/test_auth_api.sh"
    "$SCRIPT_DIR/test_zone_api.sh"
    "$SCRIPT_DIR/test_rack_api.sh"
    "$SCRIPT_DIR/test_sensor_api.sh"
    "$SCRIPT_DIR/test_alert_api.sh"
    "$SCRIPT_DIR/test_user_api.sh"
    "$SCRIPT_DIR/test_report_api.sh"
)

for test_file in "${TEST_FILES[@]}"; do
    if [ ! -f "$test_file" ]; then
        echo "[SKIP] $test_file not found"
        ERRORS=$((ERRORS + 1))
        continue
    fi
    run_test_file "$test_file"
done

echo "============================================"
echo "  Test Summary"
echo "============================================"
echo "  Files run:    $TESTS_RUN"
echo "  Passed:       $PASSED"
echo "  Failed:       $FAILED"
echo "  Missing:      $ERRORS"
echo "============================================"

if [ $FAILED -gt 0 ] || [ $ERRORS -gt 0 ]; then
    exit 1
fi

exit 0
