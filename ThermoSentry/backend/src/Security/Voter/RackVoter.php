<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Rack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class RackVoter extends Voter
{
    public const VIEW = 'RACK_VIEW';
    public const EDIT = 'RACK_EDIT';
    public const DELETE = 'RACK_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])
            && $subject instanceof Rack;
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
            self::EDIT => $this->canEdit($user),
            self::DELETE => $this->canDelete($user),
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

    private function canEdit(User $user): bool
    {
        return $user->getRole()?->getName() === 'ROLE_FACILITY_ENGINEER';
    }

    private function canDelete(User $user): bool
    {
        return false;
    }
}
