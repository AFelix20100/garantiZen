<?php

namespace App\Controller;

use App\Repository\WarrantyRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
        ]);
    }

    #[Route('/contact', name: 'app_contact')]
    public function contact(): Response
    {
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
        ]);
    }

    #[Route('/mentions-legales', name: 'app_legales')]
    public function legales(): Response
    {
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
        ]);
    }

    #[Route('/mail', name: 'app_mail')]
    public function testMail(MailerInterface $mailerInterface): Response
    {
        $email = (new Email())
            ->from('test@gmail.com')
            ->to('toto@gmail.com')
            ->subject('Time for Symfony Mailer!')
            ->text('Sending emails is fun again!');

        $mailerInterface->send($email);

        return new Response('Email sent');
    }

    #[Route('/dashboard', name: 'app_dashboard')]
    #[IsGranted('ROLE_USER')]
    public function dashboard(WarrantyRepository $warrantyRepository): Response
    {
        $user = $this->getUser();
        return $this->render('home/dashboard.html.twig', [
            'total' => $warrantyRepository->countGarantiesByUser($user),
            'actives' => $warrantyRepository->countActiveGarantiesByUser($user),
            'expirees' => $warrantyRepository->countExpiredGarantiesByUser($user),
            'expiringSoon' => $warrantyRepository->findExpiringSoon($user),
            'recentWarranties' => $warrantyRepository->findBy(['user' => $user], ['id' => 'DESC'], 5),
        ]);
    }
}
