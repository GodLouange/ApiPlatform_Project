<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model;
use App\Repository\MediaRepository;
use App\State\MediaUploadProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Attribute\Groups;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

/**
 * Photo d'une boisson (upload géré par VichUploader).
 *
 * POST /api/medias en multipart/form-data avec un champ "file".
 */
#[Vich\Uploadable]
#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ApiResource(
    shortName: 'Media',
    types: ['https://schema.org/MediaObject'],
    normalizationContext: ['groups' => ['media:read']],
    forceEager: false,
    operations: [
        new GetCollection(
            uriTemplate: '/medias',
            security: "is_granted('ROLE_BARMAN') or is_granted('ROLE_SERVEUR') or is_granted('ROLE_PATRON')",
            securityMessage: 'Vous devez être connecté pour voir les médias.',
        ),
        new Get(
            uriTemplate: '/medias/{id}',
            security: "is_granted('ROLE_BARMAN') or is_granted('ROLE_SERVEUR') or is_granted('ROLE_PATRON')",
            securityMessage: 'Vous devez être connecté pour voir ce média.',
        ),
        new Post(
            uriTemplate: '/medias',
            inputFormats: ['multipart' => ['multipart/form-data']],
            deserialize: false,
            validate: false,
            processor: MediaUploadProcessor::class,
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut ajouter une photo.',
            openapi: new Model\Operation(
                summary: 'Upload d\'une photo (champ "file" en multipart/form-data)',
                requestBody: new Model\RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'file' => ['type' => 'string', 'format' => 'binary'],
                                ],
                            ],
                        ],
                    ])
                )
            ),
        ),
        new Delete(
            uriTemplate: '/medias/{id}',
            security: "is_granted('ROLE_BARMAN')",
            securityMessage: 'Seul un barman peut supprimer une photo.',
        ),
    ],
)]
class Media
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['media:read', 'boisson:read'])]
    private ?int $id = null;

    /** Nom du fichier enregistré dans public/uploads/medias (nullable pour que la suppression fonctionne). */
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['media:read'])]
    private ?string $filePath = null;

    /** Fichier reçu lors de l'upload (non enregistré en base). */
    #[Vich\UploadableField(mapping: 'media_object', fileNameProperty: 'filePath')]
    public ?File $file = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(?string $filePath): static
    {
        $this->filePath = $filePath;

        return $this;
    }

    /** URL publique de l'image, ex : /uploads/medias/mojito-65a1f.png */
    #[ApiProperty(types: ['https://schema.org/contentUrl'])]
    #[Groups(['media:read', 'boisson:read'])]
    public function getContentUrl(): ?string
    {
        return $this->filePath ? '/uploads/medias/'.$this->filePath : null;
    }
}
