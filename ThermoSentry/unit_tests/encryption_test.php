<?php
declare(strict_types=1);

class EncryptionTest {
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

    private function deriveKey(string $appSecret): string {
        return hash('sha256', $appSecret, true);
    }

    private function encrypt(string $plaintext, string $key): string {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }

    private function decrypt(string $ciphertext, string $key): string {
        $decoded = base64_decode($ciphertext);
        $iv = substr($decoded, 0, 16);
        $encrypted = substr($decoded, 16);
        return openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    }

    public function testAES256EncryptDecrypt(): void {
        echo "Test: AES-256 Encrypt/Decrypt\n";

        $key = random_bytes(32);
        $plaintext = 'Sensitive server data: 192.168.1.100';

        $ciphertext = $this->encrypt($plaintext, $key);
        $this->assert(
            $ciphertext !== $plaintext,
            'Ciphertext differs from plaintext'
        );

        $decrypted = $this->decrypt($ciphertext, $key);
        $this->assert(
            $decrypted === $plaintext,
            'Decrypted matches original plaintext'
        );

        $wrongKey = random_bytes(32);
        $decryptedWrong = $this->decrypt($ciphertext, $wrongKey);
        $this->assert(
            $decryptedWrong !== $plaintext,
            'Wrong key fails to decrypt'
        );
    }

    public function testKeyDerivation(): void {
        echo "Test: Key Derivation from APP_SECRET\n";

        $appSecret = 'my-super-secret-app-key-2024';
        $key1 = $this->deriveKey($appSecret);
        $key2 = $this->deriveKey($appSecret);

        $this->assert(
            strlen($key1) === 32,
            'Derived key is 32 bytes (256 bits)'
        );

        $this->assert(
            $key1 === $key2,
            'Same secret produces same key'
        );

        $different = $this->deriveKey('different-secret');
        $this->assert(
            $key1 !== $different,
            'Different secret produces different key'
        );
    }

    public function run(): int {
        echo "=== Encryption Tests ===\n";
        $this->testAES256EncryptDecrypt();
        $this->testKeyDerivation();

        echo "\nResults: {$this->passed} passed, {$this->failed} failed\n\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$test = new EncryptionTest();
exit($test->run());
