<?php

namespace App\Exception;

class AccountLockedException extends \RuntimeException
{
    private ?\DateTimeInterface $lockedUntil;

    public function __construct(?\DateTimeInterface $lockedUntil = null, string $message = 'Account is locked', int $code = 0)
    {
        $this->lockedUntil = $lockedUntil;
        parent::__construct($message, $code);
    }

    public function getLockedUntil(): ?\DateTimeInterface
    {
        return $this->lockedUntil;
    }
}
