<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Zone;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ZoneVoter extends Voter
{
    public const VIEW = 'ZONE_VIEW';
    public const EDIT = 'ZONE_EDIT';
    public const DELETE = 'ZONE_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])
            && $subject instanceof Zone;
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
            self::VIEW => $this->canView($user, $subject),
            self::EDIT => $this->canEdit($user, $subject),
            self::DELETE => $this->canDelete($user),
            default: false,
        };
    }

    private function isAdmin(User $user): bool
    {
        return in_array('ROLE_ADMIN', $user->getRoles());
    }

    private function canView(User $user, Zone $zone): bool
    {
        return in_array($user->getRole()?->getName(), ['ROLE_FACILITY_ENGINEER', 'ROLE_VIEWER'])
            || $user->getRole()?->getName() === 'ROLE_ADMIN';
    }

    private function canEdit(User $user, Zone $zone): bool
    {
        return $user->getRole()?->getName() === 'ROLE_FACILITY_ENGINEER'
            || $user->getRole()?->getName() === 'ROLE_ADMIN';
    }

    private function canDelete(User $user): bool
    {
        return $user->getRole()?->getName() === 'ROLE_ADMIN';
    }
}
