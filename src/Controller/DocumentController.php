<?php

namespace App\Controller;

use App\Entity\Document;
use App\Form\DocumentType;
use App\Repository\DocumentRepository;
use App\Service\UploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/document')]
#[IsGranted('ROLE_USER')]
final class DocumentController extends AbstractController
{
    public function __construct(private readonly UploadService $fileUploader) {}

    #[Route(name: 'app_document_index', methods: ['GET'])]
    public function index(#[CurrentUser] $user, DocumentRepository $documentRepository): Response
    {
        return $this->render('document/index.html.twig', [
            'documents' => $documentRepository->findDocumentsByUser($user)
        ]);
    }

    #[Route('/new', name: 'app_document_new', methods: ['GET', 'POST'])]
    public function new(#[CurrentUser] $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $document = new Document();
        $form = $this->createForm(DocumentType::class, $document, ['user' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();

            if ($file){
                $options = [
                    'user' => $user->getId(),
                    'warranty' => $document->getWarranty()->getId()
                ];

                $file = $this->fileUploader->upload($file, $options);

                $document->setFileName($file['fileName']);
                $document->setOriginalFileName($file['originalFileName']);
            }

            $entityManager->persist($document);
            $entityManager->flush();

            return $this->redirectToRoute('app_document_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('document/new.html.twig', [
            'document' => $document,
            'form' => $form,
        ]);
    }

    #[IsGranted('DOCUMENT_VIEW', 'document')]
    #[Route('/{id}', name: 'app_document_show', methods: ['GET'])]
    public function show(Document $document): Response
    {
        return $this->render('document/show.html.twig', [
            'document' => $document,
        ]);
    }

    #[IsGranted('DOCUMENT_EDIT', 'document')]
    #[Route('/{id}/edit', name: 'app_document_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Document $document, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(DocumentType::class, $document);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_document_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('document/edit.html.twig', [
            'document' => $document,
            'form' => $form,
        ]);
    }

    #[IsGranted('DOCUMENT_EDIT', 'document')]
    #[Route('/{id}', name: 'app_document_delete', methods: ['POST'])]
    public function delete(Request $request, Document $document, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $document->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($document);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_document_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/download/{id}', name: 'app_document_download')]
    public function download(Document $document, #[CurrentUser] $user): BinaryFileResponse
    {
        // Vérifier si l'utilisateur connecté a le droit de télécharger le document
        if ($document->getWarranty()->getUser() !== $user) {
            // Si l'utilisateur n'a pas accès, on génère une exception d'accès refusé
            throw new AccessDeniedHttpException('Vous n\'avez pas l\'autorisation de télécharger ce document.');
        }

        // Définir le chemin complet vers le fichier
        $filePath = $this->getParameter('document_directory') . DIRECTORY_SEPARATOR .
            $document->getWarranty()->getUser()->getId() . DIRECTORY_SEPARATOR .
            $document->getWarranty()->getId() . DIRECTORY_SEPARATOR .
            $document->getFileName();

        // Vérifier si le fichier existe
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Fichier non trouvé.');
        }

        // Récupérer le nom original depuis la base de données
        $originalFilename = $document->getOriginalFileName();

        // Créer la réponse binaire pour le téléchargement du fichier
        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT, // Force le téléchargement
            $originalFilename // Nom du fichier tel qu'il doit apparaître pour l'utilisateur
        );

        return $response;
    }
}
