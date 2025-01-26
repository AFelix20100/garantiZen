<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ChangePasswordType;
use App\Form\DeleteAccountType;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted("ROLE_USER")]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/profile')]
class UserController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    #[Route('/', name: 'user_profile', methods: ['GET', 'POST'])]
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
    public function changePassword(#[CurrentUser] $user, Request $request, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $currentPassword = $form->get('currentPassword')->getData();
            $newPassword = $form->get('newPassword')->getData();

            // Vérifie que le mot de passe actuel est correct
            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('danger', 'Le mot de passe actuel est incorrect.');
                return $this->redirectToRoute('user_change_password');
            }

            // Hash et met à jour le mot de passe
            $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
            $user->setPassword($hashedPassword);

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $this->addFlash('success', 'Votre mot de passe a été modifié avec succès.');
            return $this->redirectToRoute('user_profile'); // Redirige vers une autre page après modification
        }

        return $this->render('user/change_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/delete-account', name: 'user_delete', methods: ['GET', 'POST'])]
    public function delete(Request $request): Response
    {
        // Créer le formulaire
        $form = $this->createForm(DeleteAccountType::class, null, [
            'csrf_token' => $this->container->get('security.csrf.token_manager')->getToken('delete_account'),
        ]);

        // Gérer la soumission du formulaire
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
        dd($request->request);
            // Vérification du token CSRF
            if (!$this->isCsrfTokenValid('delete_account', $request->request->get('_token'))) {
                return $this->redirectToRoute('app_home'); // Redirige si le token est invalide
            }

            // Supprimer l'utilisateur de la base de données
            $entityManager->remove($user);
            $entityManager->flush();

            // Invalider la session après suppression
            $this->container->get('security.token_storage')->setToken(null);
            $request->getSession()->invalidate();

            // Ajouter un message flash et rediriger vers la page d'accueil
            $this->addFlash('success', 'Votre compte a été supprimé avec succès.');
            return $this->redirectToRoute('app_home');
        }

        return $this->render('user/delete.html.twig', [
            'form' => $form->createView(),
        ]);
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
