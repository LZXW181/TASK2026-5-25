<?php

namespace App\Security\Firewall;

use App\Entity\User;
use App\Exception\AccountLockedException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Event\AuthenticationFailureEvent;
use Symfony\Component\Security\Http\SecurityEvents;

class LoginThrottlingListener implements EventSubscriberInterface
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_DURATION_MINUTES = 15;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            SecurityEvents::AUTHENTICATION_FAILURE => ['onAuthenticationFailure'],
        ];
    }

    public function onAuthenticationFailure(AuthenticationFailureEvent $event): void
    {
        $request = $event->getRequest();
        $data = json_decode($request->getContent(), true);
        $username = $data['username'] ?? null;

        if ($username === null) {
            return;
        }

        $user = $this->entityManager->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        if (!$user instanceof User) {
            return;
        }

        if ($user->getLockedUntil() !== null && $user->getLockedUntil() > new \DateTimeImmutable()) {
            throw new AccountLockedException($user->getLockedUntil());
        }

        $user->setFailedLoginAttempts($user->getFailedLoginAttempts() + 1);

        if ($user->getFailedLoginAttempts() >= self::MAX_FAILED_ATTEMPTS) {
            $lockUntil = (new \DateTimeImmutable())->modify(sprintf('+%d minutes', self::LOCKOUT_DURATION_MINUTES));
            $user->setLockedUntil($lockUntil);
        }

        $this->entityManager->flush();
    }
}
