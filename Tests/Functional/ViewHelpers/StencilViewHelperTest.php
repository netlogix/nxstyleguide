<?php

declare(strict_types=1);

namespace Netlogix\Nxstyleguide\Tests\Functional\ViewHelpers;

use DOMDocument;
use LogicException;
use Netlogix\Nxstyleguide\ViewHelpers\StencilViewHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContext;

final class StencilViewHelperTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/nxstyleguide/Tests/Functional/Fixtures/Extensions/nxwebsite',
    ];

    #[Test]
    public function initializeArguments_should_registerArguments_and_registerUniversalTagAttributes(): void
    {
        $subject = $this->createSubject('registerArgument');

        $subject
            ->expects($this->exactly(6))
            ->method('registerArgument')
            ->willReturnCallback(
                static fn(
                    $name,
                    $type,
                    $description,
                    $required,
                    $defaultValue = null,
                ): StencilViewHelper => match (true) {
                    $name === 'resourcesUrl' && $type === 'string' && $description === '' && $required === true
                        => $subject,
                    $name === 'stencilNamespace' && $type === 'string' && $description === '' && $required === true
                        => $subject,
                    $name === 'components' &&
                        $type === 'array' &&
                        $description === 'Components to preload' &&
                        $required === false &&
                        $defaultValue === []
                        => $subject,
                    // default attributes
                    in_array($name, ['additionalAttributes', 'data', 'aria'], true) => $subject,
                    default => throw new LogicException($name),
                },
            );

        $subject->initializeArguments();
    }

    #[Test]
    public function render_should_return_script_elements_for_stencil_with_cdn_base(): void
    {
        $site = new Site('example', 1, [
            'cdnBase' => 'https://cdn.example.com',
        ]);

        $subject = $this->createSubject('getUrl');
        $subject->setRenderingContext($this->createRenderingContext($site));

        $subject
            ->expects($this->once())
            ->method('getUrl')
            ->willReturnCallback(static function (string $url): string|false|null {
                if (str_contains($url, 'Build/Scripts/styleguide.esm.js')) {
                    return GeneralUtility::getUrl(
                        GeneralUtility::getFileAbsFileName(
                            'EXT:nxwebsite/Resources/Public/Build/Scripts/styleguide.esm.js',
                        ),
                    );
                }

                return null;
            });

        $subject->setArguments([
            'resourcesUrl' => 'EXT:nxwebsite/Resources/Public/Build/Scripts/',
            'stencilNamespace' => 'styleguide',
        ]);

        $subject->initializeArguments();

        $result = $subject->render();

        $doc = new DOMDocument();
        $doc->loadHTML($result);

        $scriptTags = $doc->getElementsByTagName('script');
        $this->assertCount(2, $scriptTags);

        $this->assertEquals('module', $scriptTags->item(0)->getAttribute('type'));
        $this->assertEquals(
            'https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/',
            $scriptTags->item(0)->getAttribute('data-resources-url'),
        );
        $this->assertEquals('styleguide', $scriptTags->item(0)->getAttribute('data-stencil-namespace'));

        $this->assertEquals('', $scriptTags->item(1)->getAttribute('nomodule'));
        $this->assertEquals(
            'https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/styleguide.js',
            $scriptTags->item(1)->getAttribute('src'),
        );

        $this->assertStringContainsString(
            'export{hello as hello1}from"https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/hello.js"',
            $result,
        );
        $this->assertStringContainsString(
            'import{world as world1}from"https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/world.js"',
            $result,
        );
        $this->assertStringContainsString(
            'import"https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/foo.js"',
            $result,
        );

        $linkTags = $doc->getElementsByTagName('link');
        $this->assertCount(3, $linkTags);

        $this->assertEquals(
            'https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/hello.js',
            $linkTags->item(0)->getAttribute('href'),
        );
        $this->assertEquals(
            'https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/world.js',
            $linkTags->item(1)->getAttribute('href'),
        );
        $this->assertEquals(
            'https://cdn.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/foo.js',
            $linkTags->item(2)->getAttribute('href'),
        );
    }

    #[Test]
    public function render_should_return_script_elements_for_stencil(): void
    {
        $site = new Site('example', 1, [
            'base' => 'https://www.example.com',
        ]);

        $subject = $this->createSubject('getUrl');
        $subject->setRenderingContext($this->createRenderingContext($site));

        $subject
            ->expects($this->once())
            ->method('getUrl')
            ->willReturnCallback(static function (string $url): string|false|null {
                if (str_contains($url, 'Build/Scripts/styleguide.esm.js')) {
                    return GeneralUtility::getUrl(
                        GeneralUtility::getFileAbsFileName(
                            'EXT:nxwebsite/Resources/Public/Build/Scripts/styleguide.esm.js',
                        ),
                    );
                }

                return null;
            });

        $subject->setArguments([
            'resourcesUrl' => 'EXT:nxwebsite/Resources/Public/Build/Scripts/',
            'stencilNamespace' => 'styleguide',
        ]);

        $subject->initializeArguments();

        $result = $subject->render();

        $doc = new DOMDocument();
        $doc->loadHTML($result);

        $scriptTags = $doc->getElementsByTagName('script');
        $this->assertCount(2, $scriptTags);

        $this->assertEquals('module', $scriptTags->item(0)->getAttribute('type'));
        $this->assertEquals(
            'https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/',
            $scriptTags->item(0)->getAttribute('data-resources-url'),
        );
        $this->assertEquals('styleguide', $scriptTags->item(0)->getAttribute('data-stencil-namespace'));

        $this->assertEquals('', $scriptTags->item(1)->getAttribute('nomodule'));
        $this->assertEquals(
            'https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/styleguide.js',
            $scriptTags->item(1)->getAttribute('src'),
        );

        $this->assertStringContainsString(
            'export{hello as hello1}from"https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/hello.js"',
            $result,
        );
        $this->assertStringContainsString(
            'import{world as world1}from"https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/world.js"',
            $result,
        );
        $this->assertStringContainsString(
            'import"https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/foo.js"',
            $result,
        );

        $linkTags = $doc->getElementsByTagName('link');
        $this->assertCount(3, $linkTags);

        $this->assertEquals(
            'https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/hello.js',
            $linkTags->item(0)->getAttribute('href'),
        );
        $this->assertEquals(
            'https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/world.js',
            $linkTags->item(1)->getAttribute('href'),
        );
        $this->assertEquals(
            'https://www.example.com/typo3conf/ext/nxwebsite/Resources/Public/Build/Scripts/foo.js',
            $linkTags->item(2)->getAttribute('href'),
        );
    }

    private function createSubject(string $mockedMethod): StencilViewHelper&MockObject
    {
        return $this->getMockBuilder(StencilViewHelper::class)
            ->onlyMethods([$mockedMethod])
            ->setConstructorArgs([
                $this->get(SystemResourceFactory::class),
                $this->get(SystemResourcePublisherInterface::class),
            ])
            ->getMock();
    }

    private function createRenderingContext(Site $site): RenderingContext
    {
        $serverParams = ['HTTP_HOST' => 'www.example.com', 'HTTPS' => 'on', 'SCRIPT_NAME' => '/index.php'];
        $request = (new ServerRequest('https://www.example.com/', 'GET', 'php://input', [], $serverParams))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('site', $site)
            ->withAttribute('normalizedParams', NormalizedParams::createFromServerParams($serverParams));

        $renderingContext = new RenderingContext();
        $renderingContext->setAttribute(ServerRequestInterface::class, $request);

        return $renderingContext;
    }
}
