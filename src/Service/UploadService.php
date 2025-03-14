<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

readonly class UploadService
{
    public function __construct(
        private string           $targetDirectory,
        private SluggerInterface $slugger,
    ) {
    }

    public function upload(UploadedFile $file, array $options): array
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename).'.'.$file->guessExtension();
        $fileName = uniqid().'.'.$file->guessExtension();

        try {
            $file->move($this->getTargetDirectory() . DIRECTORY_SEPARATOR . $options['user'] . DIRECTORY_SEPARATOR . $options["warranty"], $fileName);
        } catch (FileException $e) {
            // ... handle exception if something happens during file upload
        }

        return [
            'fileName' => $fileName,
            'originalFileName' => $safeFilename,
        ];
    }

    public function getTargetDirectory(): string
    {
        return $this->targetDirectory;
    }

}