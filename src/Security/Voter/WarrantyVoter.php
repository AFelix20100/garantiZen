<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Entity\Warranty;
use Symfony\Component\Config\Exception\LogicException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

final class WarrantyVoter extends Voter
{
    public const EDIT = 'WARRANTY_EDIT';
    public const VIEW = 'WARRANTY_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        // replace with your own logic
        // https://symfony.com/doc/current/security/voters.html
        return in_array($attribute, [self::EDIT, self::VIEW])
            && $subject instanceof Warranty;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        /**@var User $user */
        $user = $token->getUser();
        // if the user is anonymous, do not grant access
        if (!$user instanceof UserInterface) {
            return false;
        }

        /**@var Warranty $warranty */
        $warranty = $subject;

        return match($attribute) {
            self::VIEW => $this->canView($warranty, $user),
            self::EDIT => $this->canEdit($warranty, $user),
            default => throw new LogicException('This code should not be reached!')
        };

    }

    private function canView(Warranty $warranty, User $user): bool
    {
        return $this->canEdit($warranty, $user);
    }

    private function canEdit(Warranty $warranty, User $user): bool
    {
        return $user === $warranty->getUser();
    }
}
