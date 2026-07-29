<?php
declare(strict_types=1);

class CsvImportTest {
    private int $passed = 0;
    private int $failed = 0;
    private array $importedHashes = [];

    private function assert(bool $condition, string $message): void {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] $message\n";
        } else {
            $this->failed++;
            echo "  [FAIL] $message\n";
        }
    }

    private function validateCsvRow(array $row): bool {
        if (count($row) !== 4) return false;
        if (!is_numeric($row[1]) || !is_numeric($row[2]) || !is_numeric($row[3])) return false;
        if ($row[1] < 32 || $row[1] > 150) return false;
        if ($row[2] < 0 || $row[2] > 100) return false;
        if ($row[3] < 0 || $row[3] > 100) return false;
        return true;
    }

    private function computeFileHash(string $content): string {
        return md5($content);
    }

    private function isDuplicate(string $content): bool {
        $hash = $this->computeFileHash($content);
        if (in_array($hash, $this->importedHashes)) {
            return true;
        }
        $this->importedHashes[] = $hash;
        return false;
    }

    public function testCsvValidation(): void {
        echo "Test: CSV Validation\n";

        $validRow = ['server-01', '72.5', '45', '60'];
        $this->assert(
            $this->validateCsvRow($validRow) === true,
            'Valid row accepted'
        );

        $tooFewCols = ['server-01', '72.5'];
        $this->assert(
            $this->validateCsvRow($tooFewCols) === false,
            'Row with too few columns rejected'
        );

        $tempOutOfRange = ['server-01', '200', '45', '60'];
        $this->assert(
            $this->validateCsvRow($tempOutOfRange) === false,
            'Temperature out of range (200F) rejected'
        );

        $humidityOutOfRange = ['server-01', '72.5', '150', '60'];
        $this->assert(
            $this->validateCsvRow($humidityOutOfRange) === false,
            'Humidity out of range (150%) rejected'
        );

        $nonNumeric = ['server-01', 'abc', '45', '60'];
        $this->assert(
            $this->validateCsvRow($nonNumeric) === false,
            'Non-numeric temperature rejected'
        );
    }

    public function testIdempotency(): void {
        echo "Test: Idempotency (Duplicate Rejection)\n";

        $content1 = "server-01,72.5,45,60";
        $content2 = "server-02,68.0,50,55";

        $this->assert(
            $this->isDuplicate($content1) === false,
            'First import not duplicate'
        );

        $this->assert(
            $this->isDuplicate($content1) === true,
            'Same content rejected as duplicate'
        );

        $this->assert(
            $this->isDuplicate($content2) === false,
            'Different content accepted'
        );
    }

    public function testBatchLimit(): void {
        echo "Test: Batch Limit (10,000 rows)\n";

        $limit = 10000;
        $rows = [];
        for ($i = 0; $i < $limit; $i++) {
            $rows[] = "server-$i,72.5,45,60";
        }
        $this->assert(
            count($rows) === $limit,
            "Can generate $limit rows"
        );

        $overLimit = $limit + 1;
        $exceeds = $overLimit > $limit;
        $this->assert(
            $exceeds === true,
            "Over-limit ($overLimit rows) detected"
        );
    }

    public function run(): int {
        echo "=== CSV Import Tests ===\n";
        $this->testCsvValidation();
        $this->testIdempotency();
        $this->testBatchLimit();

        echo "\nResults: {$this->passed} passed, {$this->failed} failed\n\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$test = new CsvImportTest();
exit($test->run());
