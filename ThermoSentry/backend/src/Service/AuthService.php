<?php

namespace App\Service;

use App\Entity\User;
use App\Exception\AccountLockedException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthService
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 30;

    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private AuditService $auditService,
        private LoggerInterface $logger,
    ) {
    }

    public function authenticate(string $username, string $password, ?string $ip = null): User
    {
        $user = $this->userRepository->findByUsername($username);

        if ($user === null) {
            $this->logger->warning('Login attempt for non-existent user', ['username' => $username]);
            throw new \InvalidArgumentException('Invalid credentials');
        }

        if (!$user->isIsActive()) {
            throw new \InvalidArgumentException('Account is disabled');
        }

        if ($user->getLockedUntil() !== null && $user->getLockedUntil() > new \DateTime()) {
            $this->auditService->log(
                $user->getId(),
                'LOGIN_LOCKED',
                'User',
                $user->getId(),
                ['reason' => 'Account locked'],
                $ip,
            );
            throw new AccountLockedException($user->getLockedUntil());
        }

        if (!$this->passwordHasher->isPasswordValid($user, $password)) {
            $this->handleFailedLogin($user, $ip);
            throw new \InvalidArgumentException('Invalid credentials');
        }

        $user->setFailedLoginAttempts(0);
        $user->setLockedUntil(null);
        $this->entityManager->flush();

        $this->auditService->log(
            $user->getId(),
            'LOGIN_SUCCESS',
            'User',
            $user->getId(),
            ['username' => $username],
            $ip,
        );

        $this->logger->info('User logged in successfully', ['userId' => $user->getId()]);

        return $user;
    }

    public function validatePassword(string $password): array
    {
        $errors = [];

        if (strlen($password) < 10) {
            $errors[] = 'Password must be at least 10 characters long';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one digit';
        }

        return $errors;
    }

    public function changePassword(User $user, string $newPassword, ?string $ip = null): void
    {
        $errors = $this->validatePassword($newPassword);
        if (!empty($errors)) {
            throw new \InvalidArgumentException(implode(', ', $errors));
        }

        $hash = $this->passwordHasher->hashPassword($user, $newPassword);
        $user->setPasswordHash($hash);
        $this->entityManager->flush();

        $this->auditService->log(
            $user->getId(),
            'PASSWORD_CHANGED',
            'User',
            $user->getId(),
            null,
            $ip,
        );
    }

    private function handleFailedLogin(User $user, ?string $ip): void
    {
        $attempts = $user->getFailedLoginAttempts() + 1;
        $user->setFailedLoginAttempts($attempts);

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            $lockout = new \DateTime('+' . self::LOCKOUT_MINUTES . ' minutes');
            $user->setLockedUntil($lockout);
            $this->logger->warning('Account locked due to failed login attempts', [
                'userId' => $user->getId(),
                'attempts' => $attempts,
            ]);
            $this->auditService->log(
                $user->getId(),
                'ACCOUNT_LOCKED',
                'User',
                $user->getId(),
                ['attempts' => $attempts, 'lockedUntil' => $lockout->format('c')],
                $ip,
            );
        } else {
            $this->auditService->log(
                $user->getId(),
                'LOGIN_FAILED',
                'User',
                $user->getId(),
                ['attempts' => $attempts],
                $ip,
            );
        }

        $this->entityManager->flush();
    }
}
