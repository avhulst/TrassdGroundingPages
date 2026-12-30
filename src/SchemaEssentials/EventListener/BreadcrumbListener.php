<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\SchemaEssentials\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Routing\PageFinder;
use Contao\Input;
use Contao\Module;
use Contao\PageModel;
use Contao\StringUtil;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\ReaderItemResolverInterface;

/**
 * Läuft vor dem Bau von BreadcrumbList (ModuleBreadcrumb), wirkt also auf HTML
 * und Schema: absolute URLs für alle Stufen und auf Leserseiten der
 * Beitragstitel als letzte Stufe.
 *
 * Wie der Kern bei ?articles=: Verlangt die Seite ein Element (requireItem),
 * ersetzt der Titel ihre Stufe. Sonst (z. B. Liste und Leser auf derselben Seite)
 * bleibt die Seite als verlinkte Stufe stehen und der Titel folgt.
 */
#[AsHook('generateBreadcrumb')]
class BreadcrumbListener
{
    /**
     * @param iterable<ReaderItemResolverInterface> $resolvers
     */
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly PageFinder $pageFinder,
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $urlGenerator,
        #[AutowireIterator(ReaderItemResolverInterface::TAG)]
        private readonly iterable $resolvers,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    public function __invoke(array $items, Module $module): array
    {
        $request = $this->requestStack->getCurrentRequest();

        if (null === $request || [] === $items) {
            return $items;
        }

        foreach ($items as $index => $item) {
            $items[$index]['href'] = $this->absolute((string) ($item['href'] ?? ''), $request);
        }

        $lastIndex = array_key_last($items);

        if (!($items[$lastIndex]['isActive'] ?? false)) {
            return $items;
        }

        $page = $this->pageFinder->getCurrentPage();
        $title = null === $page ? null : $this->readerItemTitle($page);

        if (null === $title) {
            return $items;
        }

        $pageUrl = $page->requireItem ? null : $this->pageUrl($page);

        if (null !== $pageUrl) {
            $items[] = [
                'isRoot' => false,
                'isActive' => true,
                'href' => $items[$lastIndex]['href'],
                'title' => '',
                'link' => '',
                'data' => [],
            ];

            $items[$lastIndex]['isActive'] = false;
            $items[$lastIndex]['href'] = $pageUrl;
            $lastIndex = array_key_last($items);
        }

        $items[$lastIndex]['link'] = $title;
        $items[$lastIndex]['title'] = StringUtil::specialchars($title, true);

        return $items;
    }

    private function readerItemTitle(PageModel $page): string|null
    {
        $input = $this->framework->getAdapter(Input::class);

        // Artikel-Variante (?articles=): Der Kern zeigt den Artikel bereits als letzte Stufe.
        if (null !== $input->get('articles')) {
            return null;
        }

        $autoItem = $input->get('auto_item', false, true);

        if (!\is_string($autoItem) || '' === $autoItem) {
            return null;
        }

        foreach ($this->resolvers as $resolver) {
            $title = $resolver->resolveTitle((int) $page->id, $autoItem);

            if (null !== $title && '' !== $title) {
                return $title;
            }
        }

        return null;
    }

    private function pageUrl(PageModel $page): string|null
    {
        try {
            return $this->urlGenerator->generate($page, [], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (ExceptionInterface) {
            // Ohne URL keine eigene Stufe für die Seite; der Titel ersetzt sie dann.
            return null;
        }
    }

    private function absolute(string $href, Request $request): string
    {
        // Leer, schon absolut, protokollrelativ oder Insert-Tag: unverändert lassen.
        if ('' === $href || str_starts_with($href, '{{') || 1 === preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $href)) {
            return $href;
        }

        if (str_starts_with($href, '/')) {
            return $request->getSchemeAndHttpHost().$href;
        }

        return $request->getSchemeAndHttpHost().$request->getBasePath().'/'.$href;
    }
}
