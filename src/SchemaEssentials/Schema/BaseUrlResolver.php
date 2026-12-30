<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\Schema;

use Contao\PageModel;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Basis-URL eines Startpunkts: Schema und Domain, ohne URL-Präfix. Zwei
 * Sprach-Startpunkte derselben Domain teilen sich damit ihre @id.
 */
class BaseUrlResolver
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function resolve(PageModel $root): string
    {
        $dns = trim((string) $root->dns);

        if ('' !== $dns) {
            return ($root->useSSL ? 'https' : 'http').'://'.$dns.'/';
        }

        $request = $this->requestStack->getCurrentRequest();

        if (null === $request) {
            throw new \LogicException('Cannot resolve the base URL of a root page without a domain outside of a request.');
        }

        return $request->getSchemeAndHttpHost().'/';
    }
}
