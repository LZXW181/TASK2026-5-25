<?php
declare(strict_types=1);

class AlertWorkflowTest {
    private int $passed = 0;
    private int $failed = 0;
    private array $auditLog = [];

    private const VALID_TRANSITIONS = [
        'open'         => ['acknowledged'],
        'acknowledged' => ['escalated', 'resolved'],
        'escalated'    => ['resolved'],
        'resolved'     => [],
    ];

    private function assert(bool $condition, string $message): void {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] $message\n";
        } else {
            $this->failed++;
            echo "  [FAIL] $message\n";
        }
    }

    private function isValidTransition(string $from, string $to): bool {
        return isset(self::VALID_TRANSITIONS[$from]) &&
               in_array($to, self::VALID_TRANSITIONS[$from]);
    }

    private function logTransition(string $alertId, string $from, string $to, string $userId): void {
        $this->auditLog[] = [
            'alert_id' => $alertId,
            'from' => $from,
            'to' => $to,
            'user_id' => $userId,
            'timestamp' => time(),
        ];
    }

    public function testStatusTransitions(): void {
        echo "Test: Status Transitions\n";

        $this->assert(
            $this->isValidTransition('open', 'acknowledged') === true,
            'open -> acknowledged is valid'
        );

        $this->assert(
            $this->isValidTransition('acknowledged', 'escalated') === true,
            'acknowledged -> escalated is valid'
        );

        $this->assert(
            $this->isValidTransition('escalated', 'resolved') === true,
            'escalated -> resolved is valid'
        );

        $this->assert(
            $this->isValidTransition('acknowledged', 'resolved') === true,
            'acknowledged -> resolved is valid'
        );

        $this->assert(
            $this->isValidTransition('open', 'escalated') === false,
            'open -> escalated is invalid (skip step)'
        );

        $this->assert(
            $this->isValidTransition('open', 'resolved') === false,
            'open -> resolved is invalid (skip step)'
        );

        $this->assert(
            $this->isValidTransition('resolved', 'open') === false,
            'resolved -> open is invalid (no reopen)'
        );
    }

    public function testAuditLogging(): void {
        echo "Test: Audit Logging on Transitions\n";

        $this->auditLog = [];

        $this->logTransition('ALT-001', 'open', 'acknowledged', 'user-ops-1');
        $this->logTransition('ALT-001', 'acknowledged', 'escalated', 'user-ops-1');
        $this->logTransition('ALT-001', 'escalated', 'resolved', 'user-admin-1');

        $this->assert(
            count($this->auditLog) === 3,
            'Three transitions logged'
        );

        $this->assert(
            $this->auditLog[0]['alert_id'] === 'ALT-001' &&
            $this->auditLog[0]['from'] === 'open' &&
            $this->auditLog[0]['to'] === 'acknowledged',
            'First transition logged correctly'
        );

        $this->assert(
            $this->auditLog[2]['user_id'] === 'user-admin-1',
            'Escalation recorded with correct user'
        );

        $this->assert(
            isset($this->auditLog[0]['timestamp']) && is_int($this->auditLog[0]['timestamp']),
            'Each log entry has timestamp'
        );
    }

    public function run(): int {
        echo "=== Alert Workflow Tests ===\n";
        $this->testStatusTransitions();
        $this->testAuditLogging();

        echo "\nResults: {$this->passed} passed, {$this->failed} failed\n\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$test = new AlertWorkflowTest();
exit($test->run());
