<?php

declare(strict_types=1);

namespace LightTest\Unit\Page\Handler;

use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\ServerRequest;
use Light\Page\Handler\GetPageViewHandler;
use Mezzio\Router\Route;
use Mezzio\Router\RouteResult;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;
use RuntimeException;

class GetPageViewHandlerTest extends TestCase
{
    public function testHandleRendersTemplateNamedAfterMatchedRoute(): void
    {
        $routeName = 'page::about';
        $route     = new Route('/page/about', $this->createStub(MiddlewareInterface::class), ['GET'], $routeName);
        $request   = (new ServerRequest())->withAttribute(RouteResult::class, RouteResult::fromRoute($route));

        $template = $this->createMock(TemplateRendererInterface::class);
        $template->expects($this->once())
            ->method('render')
            ->with($routeName)
            ->willReturn('<p>' . $routeName . '</p>');

        $response = (new GetPageViewHandler($template))->handle($request);

        $this->assertInstanceOf(HtmlResponse::class, $response);
        $this->assertSame('<p>' . $routeName . '</p>', (string) $response->getBody());
    }

    public function testHandleThrowsWithoutRouteResult(): void
    {
        $handler = new GetPageViewHandler($this->createStub(TemplateRendererInterface::class));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The page handler needs a matched route.');

        $handler->handle(new ServerRequest());
    }

    public function testHandleThrowsWhenRoutingFailed(): void
    {
        $handler = new GetPageViewHandler($this->createStub(TemplateRendererInterface::class));
        $request = (new ServerRequest())->withAttribute(RouteResult::class, RouteResult::fromRouteFailure(null));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The page handler needs a matched route.');

        $handler->handle($request);
    }
}
