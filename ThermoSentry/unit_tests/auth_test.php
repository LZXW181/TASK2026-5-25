<?php
declare(strict_types=1);

class AuthTest {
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

    private function validatePassword(string $password): bool {
        if (strlen($password) < 10) return false;
        if (!preg_match('/[A-Z]/', $password)) return false;
        if (!preg_match('/[a-z]/', $password)) return false;
        if (!preg_match('/[0-9]/', $password)) return false;
        return true;
    }

    private function checkAccountLockout(int $failedAttempts): bool {
        return $failedAttempts >= 5;
    }

    private function createSession(string $userId): array {
        return [
            'user_id' => $userId,
            'token' => bin2hex(random_bytes(32)),
            'created_at' => time(),
            'expires_at' => time() + 3600
        ];
    }

    public function testPasswordValidation(): void {
        echo "Test: Password Validation\n";

        $this->assert(
            $this->validatePassword('Abcdef1234') === true,
            'Valid password accepted'
        );

        $this->assert(
            $this->validatePassword('short1A') === false,
            'Password too short rejected'
        );

        $this->assert(
            $this->validatePassword('alllowercase1') === false,
            'Password without uppercase rejected'
        );

        $this->assert(
            $this->validatePassword('ALLUPPERCASE1') === false,
            'Password without lowercase rejected'
        );

        $this->assert(
            $this->validatePassword('NoDigitsHere!') === false,
            'Password without digit rejected'
        );
    }

    public function testAccountLockout(): void {
        echo "Test: Account Lockout\n";

        $this->assert(
            $this->checkAccountLockout(4) === false,
            'Not locked out after 4 attempts'
        );

        $this->assert(
            $this->checkAccountLockout(5) === true,
            'Locked out after 5 attempts'
        );

        $this->assert(
            $this->checkAccountLockout(6) === true,
            'Still locked out after 6 attempts'
        );
    }

    public function testSessionCreation(): void {
        echo "Test: Session Creation\n";

        $session = $this->createSession('user123');

        $this->assert(
            isset($session['user_id']) && $session['user_id'] === 'user123',
            'Session contains correct user_id'
        );

        $this->assert(
            isset($session['token']) && strlen($session['token']) === 64,
            'Session has valid 64-char hex token'
        );

        $this->assert(
            isset($session['created_at']) && is_int($session['created_at']),
            'Session has created_at timestamp'
        );

        $this->assert(
            isset($session['expires_at']) && $session['expires_at'] === $session['created_at'] + 3600,
            'Session expires in 1 hour'
        );
    }

    public function run(): int {
        echo "=== Auth Tests ===\n";
        $this->testPasswordValidation();
        $this->testAccountLockout();
        $this->testSessionCreation();

        echo "\nResults: {$this->passed} passed, {$this->failed} failed\n\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$test = new AuthTest();
exit($test->run());
