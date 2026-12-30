<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials\Website;

use Contao\FilesModel;
use Contao\System;
use Contao\TestCase\ContaoTestCase;
use Symfony\Component\DependencyInjection\Container;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\LogoResolver;

class LogoResolverTest extends ContaoTestCase
{
    // GIF-Header mit 2 × 3 Pixeln – getimagesize() liest nur den Header.
    private const string GIF = "GIF89a\x02\x00\x03\x00\x00\x00\x00;";

    protected function setUp(): void
    {
        parent::setUp();

        $dir = $this->getTempDir().'/files';

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($dir.'/.public', '');
        file_put_contents($dir.'/logo mit leerzeichen.gif', self::GIF);
        file_put_contents($dir.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        file_put_contents($dir.'/doc.pdf', '%PDF');
        file_put_contents($dir.'/empty.png', '');
        file_put_contents($dir.'/zero.gif', "GIF89a\x00\x00\x00\x00\x00\x00\x00;");

        $subDir = $this->getTempDir().'/files/unterordner';

        if (!is_dir($subDir)) {
            mkdir($subDir, 0777, true);
        }

        file_put_contents($subDir.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        // Ordner außerhalb von files/: geschützt, weil kein Elternordner eine
        // .public-Datei hat.
        $privateDir = $this->getTempDir().'/intern';

        if (!is_dir($privateDir)) {
            mkdir($privateDir, 0777, true);
        }

        file_put_contents($privateDir.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        System::setContainer($this->getContainerWithContaoConfiguration($this->getTempDir()));
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TL_CONFIG']);
        System::setContainer(new Container());

        parent::tearDown();
    }

    public function testRasterLogoGetsAbsoluteEncodedUrlAndDimensions(): void
    {
        $logo = $this->resolver('files/logo mit leerzeichen.gif')->resolve('uuid', 'https://www.example.de/');

        $this->assertSame(
            ['@type' => 'ImageObject', 'url' => 'https://www.example.de/files/logo%20mit%20leerzeichen.gif', 'width' => 2, 'height' => 3],
            $logo,
        );
    }

    public function testSvgLogoHasNoDimensions(): void
    {
        $this->assertSame(
            ['@type' => 'ImageObject', 'url' => 'https://www.example.de/files/logo.svg'],
            $this->resolver('files/logo.svg')->resolve('uuid', 'https://www.example.de/'),
        );
    }

    public function testReturnsNullForMissingOrNonImageFiles(): void
    {
        $this->assertNull($this->resolver('files/doc.pdf')->resolve('uuid', 'https://www.example.de/'));
        $this->assertNull($this->resolver('files/gone.png')->resolve('uuid', 'https://www.example.de/'));
        $this->assertNull($this->resolver(null)->resolve('uuid', 'https://www.example.de/'));
        $this->assertNull($this->resolver('files/logo.svg')->resolve(null, 'https://www.example.de/'));
    }

    public function testReturnsNullForLogoInProtectedFolder(): void
    {
        $this->assertNull($this->resolver('intern/logo.svg')->resolve('uuid', 'https://www.example.de/'));
    }

    public function testSubfolderOfPublicFolderIsPublic(): void
    {
        $this->assertSame(
            ['@type' => 'ImageObject', 'url' => 'https://www.example.de/files/unterordner/logo.svg'],
            $this->resolver('files/unterordner/logo.svg')->resolve('uuid', 'https://www.example.de/'),
        );
    }

    public function testUnreadableOrZeroSizedRasterLogoHasNoDimensionsAndRaisesNoNotice(): void
    {
        // Verhält sich wie Symfonys ErrorHandler im Debug-Modus: Jede nicht mit @
        // unterdrückte Meldung wird zur Exception. PHPUnit senkt error_reporting
        // während eines Tests, deshalb wird E_ALL für den Aufruf gesetzt.
        $errorReporting = error_reporting(E_ALL);

        set_error_handler(
            static function (int $errno, string $errstr): bool {
                if (0 === (error_reporting() & $errno)) {
                    return false;
                }

                throw new \ErrorException($errstr, 0, $errno);
            },
        );

        try {
            $empty = $this->resolver('files/empty.png')->resolve('uuid', 'https://www.example.de/');
            $zero = $this->resolver('files/zero.gif')->resolve('uuid', 'https://www.example.de/');
        } finally {
            restore_error_handler();
            error_reporting($errorReporting);
        }

        $this->assertSame(['@type' => 'ImageObject', 'url' => 'https://www.example.de/files/empty.png'], $empty);
        $this->assertSame(['@type' => 'ImageObject', 'url' => 'https://www.example.de/files/zero.gif'], $zero);
    }

    private function resolver(string|null $path): LogoResolver
    {
        $file = null === $path ? null : $this->createClassWithPropertiesStub(FilesModel::class, ['type' => 'file', 'path' => $path]);
        $framework = $this->createContaoFrameworkStub([
            FilesModel::class => $this->createConfiguredAdapterStub(['findByUuid' => $file]),
        ]);

        return new LogoResolver($framework, $this->getTempDir());
    }
}
