<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\EventListener;

use Contao\FrontendTemplate;
use Contao\System;
use Contao\TestCase\ContaoTestCase;
use Contao\UserModel;
use Symfony\Component\DependencyInjection\Container;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorPersonFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\NewsAuthorSchemaListener;

class NewsAuthorSchemaListenerTest extends ContaoTestCase
{
    private const array PERSON = [
        '@type' => 'Person',
        '@id' => 'https://www.example.de/autoren/anna#person',
        'name' => 'Anna Muster',
        'url' => 'https://www.example.de/autoren/anna',
        'jobTitle' => 'Redakteurin',
    ];

    private const array ORIGINAL = [
        '@type' => 'NewsArticle',
        'identifier' => '#/schema/news/1',
        'headline' => 'Titel',
        'image' => ['@type' => 'ImageObject', 'contentUrl' => '/files/a.jpg'],
        'author' => ['@type' => 'Person', 'name' => 'Anna Muster'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        System::setContainer($this->getContainerWithContaoConfiguration());
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_CONFIG']);
        System::setContainer(new Container());

        parent::tearDown();
    }

    public function testReplacesOnlyTheAuthorAndKeepsEverythingElse(): void
    {
        $template = $this->template('news_full', withAuthor: true);

        $this->listener(self::PERSON)($template);

        $this->assertSame([...self::ORIGINAL, 'author' => self::PERSON], $template->getData()['getSchemaOrgData']());
    }

    public function testExposesAuthorProfileForBylines(): void
    {
        $template = $this->template('news_latest', withAuthor: true);

        $this->listener(self::PERSON)($template);

        $this->assertSame(
            ['name' => 'Anna Muster', 'url' => 'https://www.example.de/autoren/anna', 'jobTitle' => 'Redakteurin'],
            $template->getData()['authorProfile'],
        );
    }

    public function testAuthorProfileJobTitleIsNullWithoutJobTitle(): void
    {
        $template = $this->template('news_full', withAuthor: true);
        $person = self::PERSON;
        unset($person['jobTitle']);

        $this->listener($person)($template);

        $this->assertNull($template->getData()['authorProfile']['jobTitle']);
    }

    public function testLeavesTemplateUntouchedWithoutAuthorPage(): void
    {
        $template = $this->template('news_full', withAuthor: true);

        $this->listener(null)($template);

        $this->assertSame(self::ORIGINAL, $template->getData()['getSchemaOrgData']());
        $this->assertArrayNotHasKey('authorProfile', $template->getData());
    }

    public function testLeavesTemplateUntouchedWithoutClosure(): void
    {
        $factory = $this->createMock(AuthorPersonFactory::class);
        $factory
            ->expects($this->never())
            ->method('create')
        ;
        $listener = new NewsAuthorSchemaListener($factory);

        $missing = $this->template('news_full', withAuthor: true);
        $data = $missing->getData();
        unset($data['getSchemaOrgData']);
        $missing->setData($data);

        $notClosure = $this->template('news_full', withAuthor: true);
        $notClosure->getSchemaOrgData = self::ORIGINAL;

        $listener($missing);
        $listener($notClosure);

        $this->assertArrayNotHasKey('authorProfile', $missing->getData());
        $this->assertSame(self::ORIGINAL, $notClosure->getData()['getSchemaOrgData']);
        $this->assertArrayNotHasKey('authorProfile', $notClosure->getData());
    }

    public function testIgnoresOtherTemplatesAndNewsWithoutAuthor(): void
    {
        $factory = $this->createMock(AuthorPersonFactory::class);
        $factory
            ->expects($this->never())
            ->method('create')
        ;
        $listener = new NewsAuthorSchemaListener($factory);

        $listener($this->template('event_full', withAuthor: true));
        $listener($this->template('news_full', withAuthor: false));
    }

    private function template(string $name, bool $withAuthor): FrontendTemplate
    {
        $template = new FrontendTemplate($name);
        $template->getSchemaOrgData = static fn (): array => self::ORIGINAL;

        if ($withAuthor) {
            $template->authorModel = $this->createClassWithPropertiesStub(UserModel::class, ['id' => 3]);
        }

        return $template;
    }

    /**
     * @param array<string, mixed>|null $person
     */
    private function listener(array|null $person): NewsAuthorSchemaListener
    {
        $factory = $this->createStub(AuthorPersonFactory::class);
        $factory
            ->method('create')
            ->willReturn($person)
        ;

        return new NewsAuthorSchemaListener($factory);
    }
}
