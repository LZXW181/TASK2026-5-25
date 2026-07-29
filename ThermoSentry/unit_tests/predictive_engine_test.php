<?php
declare(strict_types=1);

class PredictiveEngineTest {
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

    private function linearRegression(array $x, array $y): array {
        $n = count($x);
        $sumX = array_sum($x);
        $sumY = array_sum($y);
        $sumXY = 0;
        $sumX2 = 0;
        for ($i = 0; $i < $n; $i++) {
            $sumXY += $x[$i] * $y[$i];
            $sumX2 += $x[$i] * $x[$i];
        }
        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        $intercept = ($sumY - $slope * $sumX) / $n;
        return ['slope' => $slope, 'intercept' => $intercept];
    }

    private function projectTemperature(array $x, array $y, int $futureStep): float {
        $reg = $this->linearRegression($x, $y);
        return $reg['slope'] * $futureStep + $reg['intercept'];
    }

    private function detectThreshold(float $projectedTemp, float $threshold): bool {
        return $projectedTemp >= $threshold;
    }

    public function testLinearRegression(): void {
        echo "Test: Linear Regression Calculation\n";

        $x = [1, 2, 3, 4, 5];
        $y = [70, 72, 74, 76, 78];
        $reg = $this->linearRegression($x, $y);

        $this->assert(
            abs($reg['slope'] - 2.0) < 0.001,
            'Slope = 2.0 for linear data'
        );

        $this->assert(
            abs($reg['intercept'] - 68.0) < 0.001,
            'Intercept = 68.0 for linear data'
        );

        $projected = $this->projectTemperature($x, $y, 6);
        $this->assert(
            abs($projected - 80.0) < 0.001,
            'Projected 80F at step 6'
        );
    }

    public function testThresholdDetection(): void {
        echo "Test: Threshold Detection (95F)\n";

        $this->assert(
            $this->detectThreshold(96.0, 95.0) === true,
            'Alert when projected 96F >= 95F threshold'
        );

        $this->assert(
            $this->detectThreshold(95.0, 95.0) === true,
            'Alert when projected exactly 95F'
        );

        $this->assert(
            $this->detectThreshold(94.9, 95.0) === false,
            'No alert when projected 94.9F < 95F'
        );

        $this->assert(
            $this->detectThreshold(80.0, 95.0) === false,
            'No alert when projected 80F (safe)'
        );
    }

    public function run(): int {
        echo "=== Predictive Engine Tests ===\n";
        $this->testLinearRegression();
        $this->testThresholdDetection();

        echo "\nResults: {$this->passed} passed, {$this->failed} failed\n\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$test = new PredictiveEngineTest();
exit($test->run());
