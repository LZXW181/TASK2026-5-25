<?php
declare(strict_types=1);

class CoolingEfficiencyTest {
    private int $passed = 0;
    private int $failed = 0;

    private function assert(bool $condition, string $message): void {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] $message\n";
        } else {
            $this->failed++;
            echo "  [FAIL] $message\n";
        }
    }

    private function calculateCEI(float $coldAisleAvg, float $hotAisleAvg): float {
        if ($hotAisleAvg == 0) return 0;
        return $coldAisleAvg / $hotAisleAvg;
    }

    private function shouldAlert(float $cei): bool {
        return $cei < 0.65;
    }

    public function testCEICalculation(): void {
        echo "Test: CEI Calculation\n";

        $cei = $this->calculateCEI(65.0, 80.0);
        $this->assert(
            abs($cei - 0.8125) < 0.001,
            'CEI = cold/hot (65/80 = 0.8125)'
        );

        $cei2 = $this->calculateCEI(52.0, 80.0);
        $this->assert(
            abs($cei2 - 0.65) < 0.001,
            'CEI = 0.65 (threshold boundary)'
        );

        $cei3 = $this->calculateCEI(0.0, 0.0);
        $this->assert(
            $cei3 === 0.0,
            'CEI = 0 when both aisles are 0'
        );
    }

    public function testAlertGeneration(): void {
        echo "Test: Alert Generation\n";

        $this->assert(
            $this->shouldAlert(0.50) === true,
            'Alert when CEI = 0.50 (< 0.65)'
        );

        $this->assert(
            $this->shouldAlert(0.64) === true,
            'Alert when CEI = 0.64 (< 0.65)'
        );

        $this->assert(
            $this->shouldAlert(0.65) === false,
            'No alert when CEI = 0.65 (threshold)'
        );

        $this->assert(
            $this->shouldAlert(0.80) === false,
            'No alert when CEI = 0.80 (healthy)'
        );
    }

    public function run(): int {
        echo "=== Cooling Efficiency Tests ===\n";
        $this->testCEICalculation();
        $this->testAlertGeneration();

        echo "\nResults: {$this->passed} passed, {$this->failed} failed\n\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$test = new CoolingEfficiencyTest();
exit($test->run());
