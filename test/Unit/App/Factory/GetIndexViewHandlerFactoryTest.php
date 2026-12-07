<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Factory;

use Laminas\Diactoros\ServerRequest;
use Light\App\Factory\GetIndexViewHandlerFactory;
use Light\App\Handler\GetIndexViewHandler;
use LightTest\Unit\Fixture\InMemoryContainer;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\TestCase;

class GetIndexViewHandlerFactoryTest extends TestCase
{
    public function testInvokeCreatesHandlerWithRendererFromContainer(): void
    {
        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('app::index')
            ->willReturn('<p>index</p>');
        $container = new InMemoryContainer([TemplateRendererInterface::class => $template]);

        $handler = (new GetIndexViewHandlerFactory())($container, GetIndexViewHandler::class);

        $this->assertSame('<p>index</p>', (string) $handler->handle(new ServerRequest())->getBody());
    }
}
