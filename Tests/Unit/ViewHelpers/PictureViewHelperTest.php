<?php

declare(strict_types=1);

namespace Netlogix\Nxstyleguide\Tests\Unit\ViewHelpers;

use DOMDocument;
use DOMElement;
use Netlogix\Nxstyleguide\ViewHelpers\PictureViewHelper;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileType;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Extbase\Service\ImageService;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContext;

final class PictureViewHelperTest extends UnitTestCase
{
    #[Test]
    public function render_should_lazy_load_image_by_default(): void
    {
        $img = $this->renderImgTag(new ServerRequest('https://www.example.com/'));

        $this->assertSame('lazy', $img->getAttribute('loading'));
        $this->assertSame('async', $img->getAttribute('decoding'));
        $this->assertSame('low', $img->getAttribute('fetchpriority'));
    }

    #[Test]
    public function render_should_eager_load_image_if_requested(): void
    {
        $img = $this->renderImgTag(new ServerRequest('https://www.example.com/'), ['eager' => true]);

        $this->assertSame('eager', $img->getAttribute('loading'));
        $this->assertSame('high', $img->getAttribute('fetchpriority'));
        $this->assertFalse($img->hasAttribute('decoding'));
    }

    #[Test]
    public function render_should_eager_load_image_for_print_request_from_rendering_context(): void
    {
        $request = (new ServerRequest('https://www.example.com/'))->withAttribute(
            'routing',
            new PageArguments(1, '1644444444', []),
        );

        $img = $this->renderImgTag($request);

        $this->assertSame('eager', $img->getAttribute('loading'));
        $this->assertSame('high', $img->getAttribute('fetchpriority'));
    }

    private function renderImgTag(ServerRequestInterface $request, array $arguments = []): DOMElement
    {
        $image = $this->createStub(File::class);
        $image->method('getMimeType')->willReturn('image/jpeg');
        $image->method('getType')->willReturn(FileType::IMAGE->value);

        $processedImage = $this->createStub(ProcessedFile::class);
        $processedImage->method('getProperty')->willReturnMap([['width', 1120], ['height', 630]]);

        $imageService = $this->createStub(ImageService::class);
        $imageService->method('getImage')->willReturn($image);
        $imageService->method('applyProcessingInstructions')->willReturn($processedImage);
        $imageService->method('getImageUri')->willReturn('/image.jpg');

        $renderingContext = new RenderingContext();
        $renderingContext->setAttribute(ServerRequestInterface::class, $request);

        $subject = new PictureViewHelper($imageService);
        $subject->setRenderingContext($renderingContext);
        $subject->setRenderChildrenClosure(static fn(): string => '');
        $subject->setArguments(
            $arguments + [
                'path' => 'image.jpg',
                'pageData' => [],
                'image' => null,
                'imageTitle' => null,
                'src' => ['width' => 1120],
                'cropVariant' => 'default',
                'srcset' => [],
                'lazy' => true,
                'eager' => false,
                'fileExtension' => null,
                'aspectRatio' => null,
                'additionalAttributes' => [],
            ],
        );

        $doc = new DOMDocument();
        $doc->loadHTML($subject->render(), LIBXML_NOERROR);

        $img = $doc->getElementsByTagName('img')->item(0);
        $this->assertInstanceOf(DOMElement::class, $img);

        return $img;
    }
}
