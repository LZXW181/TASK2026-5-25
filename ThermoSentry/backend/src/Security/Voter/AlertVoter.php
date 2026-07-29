<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Alert;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class AlertVoter extends Voter
{
    public const VIEW = 'ALERT_VIEW';
    public const ACKNOWLEDGE = 'ALERT_ACKNOWLEDGE';
    public const RESOLVE = 'ALERT_RESOLVE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::ACKNOWLEDGE, self::RESOLVE])
            && $subject instanceof Alert;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        return match ($attribute) {
            self::VIEW => $this->canView($user),
            self::ACKNOWLEDGE => $this->canAcknowledge($user),
            self::RESOLVE => $this->canResolve($user),
            default: false,
        };
    }

    private function isAdmin(User $user): bool
    {
        return in_array('ROLE_ADMIN', $user->getRoles());
    }

    private function canView(User $user): bool
    {
        return in_array($user->getRole()?->getName(), ['ROLE_FACILITY_ENGINEER', 'ROLE_VIEWER']);
    }

    private function canAcknowledge(User $user): bool
    {
        return in_array($user->getRole()?->getName(), ['ROLE_FACILITY_ENGINEER', 'ROLE_VIEWER']);
    }

    private function canResolve(User $user): bool
    {
        return $user->getRole()?->getName() === 'ROLE_FACILITY_ENGINEER';
    }
}
