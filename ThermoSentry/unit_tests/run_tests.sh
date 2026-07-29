#!/bin/bash
# ThermoSentry Unit Test Runner
# Run all PHP test files and display summary

set -e

TEST_DIR="$(cd "$(dirname "$0")" && pwd)"
PASSED=0
FAILED=0
TOTAL=0

echo "========================================="
echo "  ThermoSentry Unit Test Suite"
echo "========================================="
echo ""

for test_file in "$TEST_DIR"/*_test.php; do
    if [ ! -f "$test_file" ]; then
        echo "No test files found."
        exit 1
    fi

    TOTAL=$((TOTAL + 1))
    filename=$(basename "$test_file")
    echo "--- Testing: $filename ---"

    if php "$test_file"; then
        PASSED=$((PASSED + 1))
        echo "[PASS] $filename"
    else
        FAILED=$((FAILED + 1))
        echo "[FAIL] $filename"
    fi
    echo ""
done

echo "========================================="
echo "  Test Summary"
echo "========================================="
echo "Total:  $TOTAL"
echo "Passed: $PASSED"
echo "Failed: $FAILED"
echo "========================================="

if [ $FAILED -gt 0 ]; then
    exit 1
fi

exit 0
