<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Warranty;
use App\Form\WarrantyType;
use App\Repository\WarrantyRepository;
use App\Service\WarrantyService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/warranty')]
#[IsGranted("ROLE_USER")]
final class WarrantyController extends AbstractController
{
    public function __construct(private readonly WarrantyService $warrantyService)
    {
    }

    #[Route(name: 'app_warranty_index', methods: ['GET'])]
    public function index(WarrantyRepository $warrantyRepository, #[CurrentUser] $user): Response
    {
        $total = $warrantyRepository->countGarantiesByUser($user);
        $actives = $warrantyRepository->countActiveGarantiesByUser($user);
        $expirees = $warrantyRepository->countExpiredGarantiesByUser($user);

        return $this->render('warranty/index.html.twig', [
            'warranties' => $warrantyRepository->findBy(["user" => $user]),
            'total' => $total,
            'actives' => $actives,
            'expirees' => $expirees,
        ]);
    }

    #[Route('/new', name: 'app_warranty_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, #[CurrentUser] $user): Response
    {
        $warranty = new Warranty();
        $form = $this->createForm(WarrantyType::class, $warranty, ['user' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $endDate = $this->warrantyService
                ->calculateExpirationDate(
                    $warranty->getStartDate(),
                    $warranty->getDuration(),
                    $warranty->getDurationUnit()
                );

            $warranty->setUser($user);
            $warranty->setEndDate($endDate);

            $entityManager->persist($warranty);
            $entityManager->flush();

            return $this->redirectToRoute('app_warranty_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('warranty/new.html.twig', [
            'warranty' => $warranty,
            'form' => $form,
        ]);
    }

    #[IsGranted('WARRANTY_VIEW', 'warranty')]
    #[Route('/{id}', name: 'app_warranty_show', methods: ['GET'])]
    public function show(Warranty $warranty): Response
    {
        $remainingTime = $this->warrantyService->calculateRemainingTime($warranty->getEndDate());

        return $this->render('warranty/show.html.twig', [
            'warranty' => $warranty,
            'remainingTime' => $remainingTime,
        ]);
    }

    #[IsGranted('WARRANTY_EDIT', 'warranty')]
    #[Route('/{id}/edit', name: 'app_warranty_edit', methods: ['GET', 'POST'])]
    public function edit(#[CurrentUser] $user, Request $request, Warranty $warranty, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(WarrantyType::class, $warranty, ['user' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $endDate = $this->warrantyService
                ->calculateExpirationDate(
                    $warranty->getStartDate(),
                    $warranty->getDuration(),
                    $warranty->getDurationUnit()
                );
            $warranty->setEndDate($endDate);
            $entityManager->flush();

            return $this->redirectToRoute('app_warranty_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('warranty/edit.html.twig', [
            'warranty' => $warranty,
            'form' => $form,
        ]);
    }

    #[IsGranted('WARRANTY_EDIT', 'warranty')]
    #[Route('/{id}', name: 'app_warranty_delete', methods: ['POST'])]
    public function delete(Request $request, Warranty $warranty, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$warranty->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($warranty);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_warranty_index', [], Response::HTTP_SEE_OTHER);
    }
}
