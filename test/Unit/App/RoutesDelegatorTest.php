<?php

declare(strict_types=1);

namespace LightTest\Unit\App;

use Light\App\Handler\GetIndexViewHandler;
use Light\App\RoutesDelegator;
use LightTest\Unit\Fixture\InMemoryContainer;
use Mezzio\Application;
use Mezzio\Router\Route;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;

class RoutesDelegatorTest extends TestCase
{
    public function testRegistersHomeRoute(): void
    {
        $route = new Route('/', $this->createStub(MiddlewareInterface::class), ['GET'], 'app::index');

        $app = $this->createMock(Application::class);
        $app->expects($this->once())
            ->method('get')
            ->with('/', [GetIndexViewHandler::class], 'app::index')
            ->willReturn($route);

        $callback = static fn (): Application => $app;
        $result   = (new RoutesDelegator())(new InMemoryContainer(), Application::class, $callback);

        $this->assertSame($app, $result);
    }
}
