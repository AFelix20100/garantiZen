<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ChangePasswordType;
use App\Form\DeleteAccountType;
use App\Form\ProfileType;
use App\Service\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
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
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private MailerService $mailerService
    ) {}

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
            $this->mailerService->sendEmail($user->getEmail(), 'Modification de mot de passe', 'emails/change_password.html.twig');

            return $this->redirectToRoute('user_profile'); // Redirige vers une autre page après modification
        }

        return $this->render('user/change_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/delete-account', name: 'user_delete', methods: ['GET', 'POST'])]
    public function delete(#[CurrentUser] $user, Request $request, Security $security): Response
    {
        // Créer le formulaire de confirmation de suppression
        $form = $this->createForm(DeleteAccountType::class);

        // Gérer la soumission du formulaire
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($form->get('confirm')->isClicked()) {
                // Supprimer l'utilisateur de la base de données
                $this->entityManager->remove($user);
                $this->entityManager->flush();

                // Déconnexion de l'utilisateur
                $this->container->get('security.token_storage')->setToken(null);
                $request->getSession()->invalidate();

                // Ajouter un message flash pour informer l'utilisateur
                $this->addFlash('success', 'Votre compte a été supprimé avec succès.');
                $this->mailerService->sendEmail($user->getEmail(), 'Suppression de compte', 'emails/delete_account.html.twig');
                // Rediriger vers la page d'accueil après la suppression
                return $this->redirectToRoute('app_home');
            } else {
                // Si l'utilisateur a cliqué sur "Annuler", rediriger vers la page de profil
                return $this->redirectToRoute('user_profile');
            }
        }

        // Afficher le formulaire de confirmation de suppression
        return $this->render('user/delete.html.twig', [
            'form' => $form->createView(),
        ]);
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
