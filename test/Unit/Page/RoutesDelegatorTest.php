<?php

declare(strict_types=1);

namespace LightTest\Unit\Page;

use Light\Page\Handler\GetPageViewHandler;
use Light\Page\RoutesDelegator;
use Mezzio\Application;
use Mezzio\Router\Route;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;

class RoutesDelegatorTest extends TestCase
{
    public function testRegistersOneGetRoutePerConfiguredPage(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn([
            'routes' => [
                'page' => ['about' => 'about'],
            ],
        ]);

        $route = new Route(
            '/page/about',
            $this->createStub(MiddlewareInterface::class),
            ['GET'],
            'page::about'
        );

        $app = $this->createMock(Application::class);
        $app->expects($this->once())
            ->method('get')
            ->with('/page/about', GetPageViewHandler::class, 'page::about')
            ->willReturn($route);

        $result = (new RoutesDelegator())($container, Application::class, static fn (): Application => $app);

        $this->assertSame($app, $result);
    }
}
