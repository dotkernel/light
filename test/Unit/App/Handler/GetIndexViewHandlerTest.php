<?php

declare(strict_types=1);

namespace LightTest\Unit\App\Handler;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\App\Handler\GetIndexViewHandler;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\TestCase;

class GetIndexViewHandlerTest extends TestCase
{
    public function testHandleRendersIndexTemplate(): void
    {
        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('app::index')
            ->willReturn('<p>index</p>');

        $response = (new GetIndexViewHandler($template))->handle(new ServerRequest());

        $this->assertInstanceOf(HtmlResponse::class, $response);
        $this->assertSame('<p>index</p>', (string) $response->getBody());
    }
}
