<?php

namespace App\Service;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class MailerService
{
    public function __construct(private readonly MailerInterface $mailer)
    {
    }

    public function sendEmail(string $recipientEmail, string $subject, string $template, array $context = []): bool
    {
        // Vérifier si l'email est valide
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address('no-reply@garantizen.fr', 'GarantiZen'))
                ->to(new Address($recipientEmail))
                ->subject($subject)
                ->htmlTemplate($template) // Fichier de template Twig (ex: 'emails/notification.html.twig')
                ->context($context);

            $this->mailer->send($email);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}