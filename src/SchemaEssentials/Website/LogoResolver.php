<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Website;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\File;
use Contao\FilesModel;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class LogoResolver
{
    private const array EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'];

    public function __construct(
        private readonly ContaoFramework $framework,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * @return array<string, int|string>|null
     */
    public function resolve(string|null $uuid, string $baseUrl): array|null
    {
        if (null === $uuid || '' === $uuid) {
            return null;
        }

        $file = $this->framework->getAdapter(FilesModel::class)->findByUuid($uuid);

        if (null === $file || 'file' !== $file->type) {
            return null;
        }

        $path = (string) $file->path;
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $absolutePath = $this->projectDir.'/'.$path;

        if (!\in_array($extension, self::EXTENSIONS, true) || !is_file($absolutePath) || !$this->isPublic($path)) {
            return null;
        }

        $logo = [
            '@type' => 'ImageObject',
            'url' => $baseUrl.implode('/', array_map(rawurlencode(...), explode('/', $path))),
        ];

        // Defekte oder leere Rasterdateien lösen sonst eine E_NOTICE aus (im
        // Debug-Modus eine Exception); ohne verlässliche Maße entfallen sie.
        $size = 'svg' === $extension ? false : @getimagesize($absolutePath);

        if (false !== $size && $size[0] > 0 && $size[1] > 0) {
            $logo['width'] = $size[0];
            $logo['height'] = $size[1];
        }

        return $logo;
    }

    /**
     * Contao 5 schützt Ordner, solange sie (oder ein Elternordner) nicht öffentlich
     * sind. Eine geschützte Datei ist unter ihrer URL nicht erreichbar.
     */
    private function isPublic(string $path): bool
    {
        return (new File($path))->isUnprotected();
    }
}
