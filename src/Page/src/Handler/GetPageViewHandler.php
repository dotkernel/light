<?php

declare(strict_types=1);

namespace Light\Page\Handler;

use Laminas\Diactoros\Response\HtmlResponse;
use Mezzio\Router\RouteResult;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

class GetPageViewHandler implements RequestHandlerInterface
{
    public function __construct(
        protected TemplateRendererInterface $template,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $routeResult = $request->getAttribute(RouteResult::class);
        $routeName   = $routeResult instanceof RouteResult ? $routeResult->getMatchedRouteName() : false;
        if ($routeName === false || $routeName === '') {
            throw new RuntimeException('The page handler needs a matched route. Route the request before dispatch.');
        }

        return new HtmlResponse(
            $this->template->render($routeName)
        );
    }
}
