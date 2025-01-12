<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/user')]
class UserController extends AbstractController
{
    #[Route('/profile', name: 'user_profile', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('user/profile.html.twig');
    }

    #[Route('/edit', name: 'user_edit', methods: ['GET', 'POST'])]
    public function edit(): Response
    {
        return $this->render('user/edit.html.twig');
    }

    #[Route('/change-password', name: 'user_change_password', methods: ['GET', 'POST'])]
    public function changePassword(): Response
    {
        return $this->render('user/change_password.html.twig');
    }

    #[Route('/delete', name: 'user_delete', methods: ['POST'])]
    public function delete(): Response
    {
        return $this->render('user/delete.html.twig');
    }

    #[Route('change-email', name: 'user_change_email', methods: ['GET', 'POST'])]
    public function changeEmail(): Response
    {
        return $this->render('user/change_email.html.twig');
    }

    #[Route('notifications', name: 'user_notifications', methods: ['GET', 'POST'])]
    public function notifications(): Response
    {
        return $this->render('user/notifications.html.twig');
    }

    #[Route('verify-account', name: 'verify_account', methods: ['GET', 'POST'])]
    public function verifyAccount(): Response
    {
        return $this->render('user/verify_account.html.twig');
    }

}
