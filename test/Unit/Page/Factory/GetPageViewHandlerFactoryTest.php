<?php

declare(strict_types=1);

namespace LightTest\Unit\Page\Factory;

use Laminas\Diactoros\ServerRequest;
use Light\Page\Factory\GetPageViewHandlerFactory;
use Light\Page\Handler\GetPageViewHandler;
use LightTest\Unit\Fixture\InMemoryContainer;
use Mezzio\Router\Route;
use Mezzio\Router\RouteResult;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;

class GetPageViewHandlerFactoryTest extends TestCase
{
    public function testInvokeCreatesHandlerWithRendererFromContainer(): void
    {
        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with('page::about')
            ->willReturn('<p>about</p>');
        $container = new InMemoryContainer([TemplateRendererInterface::class => $template]);

        $handler = (new GetPageViewHandlerFactory())($container, GetPageViewHandler::class);

        $route   = new Route('/page/about', $this->createStub(MiddlewareInterface::class), ['GET'], 'page::about');
        $request = (new ServerRequest())->withAttribute(RouteResult::class, RouteResult::fromRoute($route));

        $this->assertSame('<p>about</p>', (string) $handler->handle($request)->getBody());
    }
}
