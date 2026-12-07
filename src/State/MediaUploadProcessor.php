<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Media;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Upload d'une photo : récupère le champ "file" du formulaire multipart,
 * puis VichUploader déplace le fichier dans public/uploads/medias au moment du persist.
 *
 * @implements ProcessorInterface<mixed, Media>
 */
final class MediaUploadProcessor implements ProcessorInterface
{
    private const MIME_AUTORISES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private readonly ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Media
    {
        $request = $context['request'] ?? null;
        $file = $request instanceof Request ? $request->files->get('file') : null;

        if (!$file instanceof UploadedFile) {
            throw new BadRequestHttpException('Le champ "file" est obligatoire (multipart/form-data).');
        }
        if (!\in_array($file->getMimeType(), self::MIME_AUTORISES, true)) {
            throw new BadRequestHttpException('Le fichier doit être une image (jpg, png, webp ou gif).');
        }

        $media = new Media();
        $media->file = $file;

        return $this->persistProcessor->process($media, $operation, $uriVariables, $context);
    }
}
