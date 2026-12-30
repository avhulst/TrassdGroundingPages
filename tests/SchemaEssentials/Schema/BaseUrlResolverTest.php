<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Schema;

use Contao\PageModel;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Trassd\Contao\GroundingPages\SchemaEssentials\Schema\BaseUrlResolver;

class BaseUrlResolverTest extends ContaoTestCase
{
    public function testUsesDnsAndSsl(): void
    {
        $resolver = new BaseUrlResolver(new RequestStack());

        $this->assertSame('https://www.example.de/', $resolver->resolve($this->root('www.example.de', true)));
        $this->assertSame('http://www.example.de/', $resolver->resolve($this->root('www.example.de', false)));
    }

    public function testFallsBackToRequestHostWithoutDns(): void
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('https://site.ddev.site/foo/bar'));

        $this->assertSame('https://site.ddev.site/', (new BaseUrlResolver($requestStack))->resolve($this->root('', true)));
    }

    public function testThrowsWithoutDnsAndRequest(): void
    {
        $this->expectException(\LogicException::class);

        (new BaseUrlResolver(new RequestStack()))->resolve($this->root('', true));
    }

    private function root(string $dns, bool $useSsl): PageModel
    {
        return $this->createClassWithPropertiesStub(PageModel::class, ['dns' => $dns, 'useSSL' => $useSsl]);
    }
}
