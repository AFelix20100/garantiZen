<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted("ROLE_USER")]
#[Route('/user')]
class UserController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    #[Route('/profile', name: 'user_profile', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $this->addFlash('success', 'Vos informations ont été mises à jour.');
            return $this->redirectToRoute('user_profile');
        }
        return $this->render('user/profile.html.twig',
        [
            'form' => $form->createView(),
        ]);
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
