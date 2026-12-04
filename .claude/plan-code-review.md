# Plan: dotkernel/light 1.6.0

This plan covers the next release of Dotkernel Light, a Mezzio skeleton application. The work branch is `upgrade`, and the base is branch `1.0` at commit `aaf20d1` (`git describe --tags`: `1.5.0-17-gaaf20d1`). The maintainer asked for 1.6.0 if the release has no backward-incompatible changes, and for 2.0.0 otherwise. After the second review, the target is 1.6.0. The plan was first written on 2026-12-04 and checked again on the same day with PHP 8.5.13. Implementation started on 2026-12-04. The status table shows the state of each item.

## Implementation status

| Item | State | Notes |
| --- | --- | --- |
| V1 `composer.json` requirements | Done by maintainer | Uncommitted. `dot-errorhandler` is now `^5.1.0 \|\| ^6.0.0` |
| V2 PHP 8.6 in the workflows | Done | Qodana matrix has 8.6. The PHPStan job id is `phpstan` |
| V3 PHPStan level 8 | Done | `composer static-analysis`: no errors |
| V4 PHPUnit major version | Decision: stay on 12 | PHPUnit 13 needs PHP `>=8.4.1` |
| V5 `phpunit.xml` flags | Done | `failOn*` flags added, `stopOnError` and `<coverage/>` removed |
| V6 Release line | No change | 1.6.0 is released from branch `1.0` |
| V7 Node.js 20 in the build matrix | Open, optional | Needs a check of the Node.js release schedule |
| V8 Debug lines in `public/index.php` | Done by maintainer | `git diff public/index.php` is empty |
| F1 Page handler without a matched route | Done | Two new tests |
| F2 Page routes only in `local.php` | Done | Without `local.php`, all three routes exist. With the old `local.php`, the site works |
| F3 Cookies written unmasked to the error log | Done | A forced error gives status 500 and `PHPSESSID=******` in the log |
| F4 Unused `PageService` | Decision: keep | No change |
| F5 Stale config cache after `composer update` | Done by maintainer | Verified: `composer update` deleted `data/cache/config-cache.php` |
| F6 Tests double final classes | Done | `PageHandlerTest.php` renamed to `GetPageViewHandlerTest.php` with `git mv` |
| F7 Factories use `assert()` | Open, waits for a decision | Not implemented |
| F8 Malformed docblocks in the config providers | Done | |
| F9 Outdated docs link in `error-handling.global.php` | Done | Link points to v6. Published URL not verified |
| F10 Test coverage gaps | Done | 20 tests, 57 assertions. Fixture container in `test/Unit/Fixture` |
| T20 Remove `laminas-servicemanager` | Not applicable | See [V9](#v9-laminas-servicemanager-is-a-runtime-requirement) |
| CHANGELOG | Done | 1.3.0, 1.4.0, 1.5.0 and 1.6.0 added. 1.6.0 date is `TBD` |
| README | Done | PHP 8.6, route location, automatic cache clearing |
| D1 to D11 documentation | Done | Branch `upgrade-1.6` in `light-documentation`. `mkdocs build` not run, because `mkdocs` is not installed |

## Decision: version 1.6.0

Light is a skeleton. Users run `composer create-project` and then merge later upstream changes into their own project. A change is breaking when a project made from 1.5.0 must change its own code or config to take the change.

The first version of this plan chose 2.0.0 for two reasons. Both reasons are now gone:

1. The maintainer keeps `PageService` (F4). No class, config key, route or template of Light is removed.
2. The maintainer changed the range to `"dotkernel/dot-errorhandler": "^5.1.0 || ^6.0.0"`. A project that cannot take `dot-errorhandler` 6 yet can stay on 5.1 with the same Light release. The Light config works without changes on 6.0.0. The default config uses a boolean `loggerEnabled` and a PSR-3 logger (`Dot\Log\Logger` extends `AbstractLogger`). It does not subclass any `dot-errorhandler` class.

The changes in this plan are additive or internal:

- New direct requirements (`dot-log`, `laminas-diactoros`, `laminas-servicemanager`) were already installed through `dot-errorhandler` 5.
- PHP 8.6 is added. No PHP version is removed.
- F2 moves the page routes into `Light\Page\ConfigProvider`. The config aggregator merges the routes from an existing `local.php`, so they still work.
- F1 replaces a PHP `Error` with a `RuntimeException` for a request without a matched route. Such a request does not reach the handler in the default pipeline.

The project has a precedent. Light 1.5.0 raised `dot-errorhandler` from 4 to 5 and removed PHP 8.2 in a minor release (`light-documentation`, `docs/book/v1/upgrading/UPGRADE-1.5.md`).

Two risks remain. Write them in the upgrade page (D10):

- `composer update` selects `dot-errorhandler` 6 by default. A project with its own error handler code must check the `dot-errorhandler` 6 upgrade guide, or pin `^5.1`.
- After F2, a project that removed a page route from its `local.php` gets the route back from `Light\Page\ConfigProvider`, if the project merges that file without review.

Verified on 2026-12-04: the maintainer installed `dot-errorhandler` 5.1.0 for a test. With 5.1.0, the container builds `ErrorHandlerInterface` as `Dot\ErrorHandler\LogErrorHandler` with the `Dot\Log\Logger` service. `/` and `/page/about` return 200, and `/missing` returns 404. `composer static-analysis` and `composer test` show only the two known F6 errors, the same as with 6.0.0. A forced error with a written log line was not tested.

## Baseline

Commands were run on branch `upgrade` after the maintainer's `composer update`.

| Check | Result |
| --- | --- |
| `php -v` | PHP 8.5.13. No other PHP version is installed (`/usr/bin/php` only) |
| `git describe --tags` | `1.5.0-17-gaaf20d1` |
| `composer cs-check` | Pass |
| `composer twig-cs-check` | Pass, 7 files |
| `composer static-analysis` | **Fail.** 2 errors, both `method.unresolvableReturnType` |
| `composer test` | **Fail.** `ClassIsFinalException` in `PageHandlerTest::testHandle`. `stopOnError="true"` hides the second error in `RoutesDelegatorTest::testWillInvoke` |
| `curl http://localhost:8080` | `/`, `/page/about` and `/page/who-we-are` return 200. `/missing` returns 404 |
| `data/cache/config-cache.php` | Deleted by the new `@clear-config-cache` script |
| Coverage driver | None. `php -m` shows no `pcov` and no `xdebug` |
| Mutation testing | Not installed |

Installed versions that matter for this plan: `mezzio/mezzio` 3.29.0, `mezzio/mezzio-router` 4.3.0, `laminas/laminas-servicemanager` 4.6.0, `dotkernel/dot-errorhandler` 6.0.0, `dotkernel/dot-log` 5.4.0, `phpunit/phpunit` 12.5.47 and `phpstan/phpstan` 2.4.0.

What could not be checked here:

- PHP 8.3, 8.4 and 8.6. Only 8.5 is installed. CI covers the others.
- The lowest dependency versions, except `dot-errorhandler` 5.1.0, which the maintainer installed for a test.
- The `mezzio-router` version that 1.5.0 used. `composer.lock` is in `.gitignore`, so git has no record of it. Thus it is unknown whether 1.5.0 already had the final `Route` and `RouteResult` classes.
- A Laminas backward-compatibility check does not apply. Light is a `project`, not a library. The decision above comes from a manual review.

## Done by the maintainer

These uncommitted edits exist in the working tree. Do not repeat them or revert them:

```diff
-        "php": "~8.3.0 || ~8.4.0 || ~8.5.0",
-        "dotkernel/dot-errorhandler": "^5.0.0",
+        "php": "~8.3.0 || ~8.4.0 || ~8.5.0 || ~8.6.0",
+        "dotkernel/dot-log": "^5.4.0 || ^6.0.0",
+        "dotkernel/dot-errorhandler": "^5.1.0 || ^6.0.0",
+        "laminas/laminas-diactoros": "^3.10.0",
+        "laminas/laminas-servicemanager": "^4.6.0",
...
         "post-update-cmd": [
-            "php bin/composer-post-install-script.php"
+            "php bin/composer-post-install-script.php",
+            "@clear-config-cache"
+        ],
+        "post-install-cmd": [
+            "@clear-config-cache"
```

The edits also raise the lower bounds of the other requirements, and they add `- "8.6"` to the PHP matrix of `codecov.yml` and `static-analysis.yml`. The debug lines in `public/index.php` are removed.

The maintainer kept `"dotkernel/dot-log": "^5.4.0 || ^6.0.0"`. Today, `^6.0.0` matches only `6.0.x-dev`, which Composer does not install with the default `minimum-stability`. Check the range again when `dot-log` 6.0.0 is released.

No edits are still needed in `composer.json`.

## Findings

### V1. Dependency review

Location: `composer.json`.

Evidence: each claim comes from `vendor/*/composer.json` or `composer show -a`.

| Requirement | State | Comment |
| --- | --- | --- |
| `php` `~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0` | Correct | All Mezzio packages in `vendor/` allow the same range |
| `dotkernel/dot-errorhandler` `^5.1.0 \|\| ^6.0.0` | Correct, both majors tested | 5.1.0 requires PHP `~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0`, `dot-log ^5.3` and `laminas-diactoros ^3.8.0`. 6.0.0 is installed. Its `CHANGELOG.md` still says `6.0.0 - TBD`. Report this to the package |
| `dotkernel/dot-log` `^5.4.0 \|\| ^6.0.0` | Correct | `config/autoload/error-handling.global.php` uses `Dot\Log\Logger` and `Dot\Log\Formatter\Json`. See the note about `^6.0.0` above |
| `laminas/laminas-diactoros` `^3.10.0` | Needed | `GetIndexViewHandler` and `GetPageViewHandler` use `Laminas\Diactoros\Response\HtmlResponse` |
| `laminas/laminas-servicemanager` `^4.6.0` | Needed | `config/container.php` creates `Laminas\ServiceManager\ServiceManager` |
| `mezzio/mezzio-router` | Not declared, correct | Four Mezzio packages require it. The code uses only `RouteResult::getMatchedRouteName()`, which exists in 3.x and 4.x |
| `phpunit/phpunit` `^12.5.23` | Correct | See V4 |
| `roave/security-advisories` `dev-master` | Correct | |

Declared but unused: none found. `laminas-component-installer` is a Composer plugin, and `config.allow-plugins` lists it.

### V2. Workflows

Location: `.github/workflows/qodana_code_quality.yml`.

Evidence: the matrix stops at PHP 8.5, but the other workflows test 8.6. `continuous-integration.yml` uses `laminas/workflow-continuous-integration`, which reads the PHP range from `composer.json`. The repository has no `.laminas-ci.json`. The action versions are already `actions/checkout@v7`, `actions/cache@v6`, `codecov/codecov-action@v7` and `actions/setup-node@v7`.

Before:

```yaml
        php-versions: [ '8.3', '8.4', '8.5' ]
```

After:

```yaml
        php-versions: [ '8.3', '8.4', '8.5', '8.6' ]
```

Why: all supported PHP versions get the same checks.

Also in `static-analysis.yml`, the job id is `mutation`, but the job runs PHPStan. Rename it to `phpstan`. This change does not affect the badge, because the badge uses the workflow file name.

### V3. PHPStan level 8

Location: `phpstan.neon`.

Evidence: the level is already 8. `composer static-analysis` reports two errors:

| File | Line | Identifier | Fix |
| --- | --- | --- | --- |
| `test/Unit/Page/Handler/PageHandlerTest.php` | 36 | `method.unresolvableReturnType` | F6: use a real `RouteResult` |
| `test/Unit/Page/RoutesDelegatorTest.php` | 36 | `method.unresolvableReturnType` | F6: use a real `Route` |

Why: PHPStan cannot resolve a stub of a final class. Both errors have the same cause as the test failures. No ignores or baseline are necessary.

### V4. PHPUnit major version

Location: `composer.json`, `require-dev`.

Evidence: `composer show -a phpunit/phpunit 13.5.1` requires `php >=8.4.1`. Version 12.5.47 requires `php >=8.3`.

Decision: stay on `^12.5.23`. PHPUnit 13 would remove PHP 8.3 support. The tests already use no annotations and no data providers. So no syntax migration is necessary now. Close the open Renovate branch `renovate/phpunit-phpunit-13.x`, or let it wait until PHP 8.3 support ends.

### V5. `phpunit.xml` flags

Location: `phpunit.xml`.

Evidence: `stopOnError="true"` hid the second test error in the baseline. The file has no `failOn*` flags, and it has an empty `<coverage/>` element.

Before:

```xml
         displayDetailsOnPhpunitDeprecations="true"
         stopOnError="true">
```

After:

```xml
         displayDetailsOnPhpunitDeprecations="true"
         failOnDeprecation="true"
         failOnNotice="true"
         failOnWarning="true"
         failOnRisky="true"
         failOnPhpunitDeprecation="true">
```

Also remove `<coverage/>`. The `<source>` element already sets the coverage scope.

Why: all failures are visible in one run, and CI fails on deprecations. This includes deprecations from vendor code on PHP 8.6. If a vendor deprecation blocks CI on 8.6, report it upstream. Do not turn off the flag.

Not verified: no PHP 8.6 is installed here, so the vendor deprecations on 8.6 are unknown.

### V6. Release line

1.6.0 is a minor release, so it comes from branch `1.0`. The README badges (`?branch=1.0`), the LICENSE link (`blob/1.0`), the Qodana branch list, `SECURITY.md` (`1.x` supported) and `OSSMETADATA` (`osslifecycle=active`) stay the same.

### V7. Node.js 20 in the build matrix

Location: `.github/workflows/build-assets.yml`, README.

Evidence: the matrix is `["20", "22", "24", "26"]`. The installed Vite 8.0.14 requires Node.js `^20.19.0 || >=22.12.0`, and `package.json` copies that range.

Recommendation: I am not certain of the current Node.js 20 status. You may want to verify it on the Node.js release page. If Node.js 20 is end of life, remove it from the matrix and change the README range. Keep `engines` the same as Vite's range.

### V8. Debug lines in `public/index.php`

Done by the maintainer. `git diff public/index.php` is empty.

### V9. `laminas-servicemanager` is a runtime requirement

Location: `composer.json`, `config/container.php`.

Evidence: the skill item T20 removes `laminas-servicemanager` from packages. Light is an application, and `config/container.php` creates the container with `new ServiceManager($dependencies)`. Also, `dotkernel/dot-log` 5.4.0 and `laminas/laminas-validator` 3.21.0 require `laminas/laminas-servicemanager` `^4.0` and `^4.4.0`.

Decision: do not remove it. An application must have one container, and the dependencies install the Service Manager in all cases. Keep it declared, because the application uses it directly.

### F1. Page handler fails without a matched route

Severity: low. In the current pipeline, `DispatchMiddleware` calls the handler only after a route matched.

Location: `src/Page/src/Handler/GetPageViewHandler.php:24`.

Evidence: a scratch script called the handler with real objects:

```text
no RouteResult: Error: Call to a member function getMatchedRouteName() on null
failed RouteResult: TypeError: ...render(): Argument #1 ($name) must be of type string, false given
```

`RouteResult::getMatchedRouteName()` returns `false|string`, and `TemplateRendererInterface::render()` takes a `non-empty-string`.

Before:

```php
public function handle(ServerRequestInterface $request): ResponseInterface
{
    $template = $request->getAttribute(RouteResult::class)->getMatchedRouteName();

    return new HtmlResponse(
        $this->template->render($template)
    );
}
```

After:

```php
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
```

Why: the error message names the cause. The prototype passes PHPStan level 8 and phpcs, and the scratch script then shows `RuntimeException` in both cases.

### F2. Page routes exist only in `local.php`

Severity: medium.

Location: `config/autoload/local.php.dist`, `src/Page/src/RoutesDelegator.php:27`.

Evidence: the `routes` key is set only in `local.php.dist`. `local.php` is git-ignored, and `bin/composer-post-install-script.php` does not overwrite an existing copy. A scratch script built the container twice:

```text
with local routes: /, /page/about, /page/who-we-are
without local routes: /
```

Effects:

- A deployment without the same `local.php` has no page routes, and the pages return 404.
- A new page in `local.php.dist` does not reach installations that already have a `local.php`.

Before (`config/autoload/local.php.dist`):

```php
return [
    'application' => [
        'url' => $baseUrl,
    ],
    'routes'      => [
        'page' => [
            'about'      => 'about',
            'who-we-are' => 'who-we-are',
        ],
    ],
];
```

After (`config/autoload/local.php.dist`):

```php
return [
    'application' => [
        'url' => $baseUrl,
    ],
];
```

After (`src/Page/src/ConfigProvider.php`):

```php
public function __invoke(): array
{
    return [
        'dependencies' => $this->getDependencies(),
        'routes'       => $this->getRoutes(),
        'templates'    => $this->getTemplates(),
    ];
}

/**
 * @return array{page: array<non-empty-string, non-empty-string>}
 */
public function getRoutes(): array
{
    return [
        'page' => [
            'about'      => 'about',
            'who-we-are' => 'who-we-are',
        ],
    ];
}
```

Why: routes are part of the application, not of the environment. The config aggregator merges arrays, so the routes in an existing `local.php` still work. I also checked a collision with the Mezzio `routes` key: `ApplicationConfigInjectionDelegator::injectRoutesFromConfig()` skips entries without `path` and `middleware`, and Light does not register that delegator. No defect was found there.

### F3. Cookies are written unmasked to the error log

Severity: high for projects that add sessions or authentication.

Location: `config/autoload/error-handling.global.php`, `ServerProvider`.

Evidence: `log/error-log-2026-12-04.log`, line 1, contains the full `HTTP_COOKIE` value, including `cookie_consent_user_consent_token`. A scratch script ran the provider with the current config and with the recommended config:

```text
current Light config (no processor): {"HTTP_COOKIE":"PHPSESSID=abc123; theme=dark","PHP_AUTH_PW":"secret"}
recommended: {"HTTP_COOKIE":"PHPSESSID=******; theme=dark","PHP_AUTH_PW":"******"}
```

Before:

```php
ServerProvider::class  => [
    'enabled' => true,
//                'processor' => [
//                    ...
//                ],
],
```

After:

```php
ServerProvider::class  => [
    'enabled'   => true,
    'processor' => [
        'class'               => ServerProcessor::class,
        'replacementStrategy' => ReplacementStrategy::Full,
        'sensitiveParameters' => [
            'phpsessid',
            'php_auth_pw',
            'http_authorization',
            'http_proxy_authorization',
        ],
    ],
],
```

Also copy the 6.0 dist defaults for the disabled providers: real `use` statements in place of the commented FQCNs, and `authorization` and `proxy-authorization` in the `HeaderProvider` `sensitiveParameters`. Another option is to disable `ServerProvider`, as the 6.0 dist file does.

Why: logs often go to other systems, and a session id in a log can be used to take over a session. The `ServerProcessor` masks each cookie name that is in `sensitiveParameters`. Names are compared in lower case.

Verified with `dot-errorhandler` 5.1.0 too: the same config gives `{"HTTP_COOKIE":"PHPSESSID=***; theme=dark","PHP_AUTH_PW":"*"}`. The mask has the length of the original value in both versions.

### F4. `PageService` is unused

Decision by the maintainer: keep `PageService`, `PageServiceInterface`, `PageServiceFactory` and their test. No change.

### F5. Stale config cache after `composer update`

Done by the maintainer. The `post-update-cmd` and `post-install-cmd` scripts now run `@clear-config-cache`. After the maintainer's `composer update`, `data/cache/` contains only `.gitignore` and `twig/`, and the site works.

### F6. Tests double final classes

Severity: high for the release. `composer check` fails.

Location: `test/Unit/Page/Handler/PageHandlerTest.php`, `test/Unit/Page/RoutesDelegatorTest.php`.

Evidence: `Mezzio\Router\RouteResult` and `Mezzio\Router\Route` are `final` in `mezzio-router` 4.3.0. PHPUnit throws `ClassIsFinalException`, and PHPStan reports `method.unresolvableReturnType`.

Also in `PageHandlerTest`:

- `testWillInstantiate` makes a stub of the class under test. The test checks PHPUnit, not the handler.
- The file name does not match the class name `GetPageViewHandler`.

Before (`PageHandlerTest::testHandle`, part):

```php
$routeResult = $this->createStub(RouteResult::class);
$routeResult
    ->method('getMatchedRouteName')
    ->willReturn($routeName);
```

After: rename the file to `test/Unit/Page/Handler/GetPageViewHandlerTest.php`.

```php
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
```

Before (`RoutesDelegatorTest`, part):

```php
$app->method('get')->willReturn($this->createStub(Route::class));
$app
    ->expects($this->exactly(1))
    ->method('get')
    ->willReturnCallback(function (...$args) use ($routeUri, $templateName) {
        $this->assertSame($routeUri, $args[0]);
        $this->assertSame([GetPageViewHandler::class], [$args[1]]);
        $this->assertSame($templateName, $args[2]);
    });
```

After:

```php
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
```

Why: real value objects remove the doubles of final classes. `with()` replaces the callback, so a wrong argument now fails with a clear diff. Both prototypes pass PHPUnit 12.5.47 (2 tests, 9 assertions) and PHPStan level 8 in a scratch directory.

### F7. Factories use `assert()` as a type check

Severity: low.

Location: `src/App/src/Factory/GetIndexViewHandlerFactory.php:25`, `src/Page/src/Factory/GetPageViewHandlerFactory.php:25`, `src/App/src/RoutesDelegator.php:18`, `src/Page/src/RoutesDelegator.php:25`.

Evidence: with `zend.assertions=-1`, which is the usual production value, PHP does not run `assert()`. The typed constructor parameters still stop a wrong service with a `TypeError`. Thus no bug exists, but the check in the factory is not the real check. `dot-errorhandler` 6 made the same change ("Service checks no longer depend on `zend.assertions`").

Before:

```php
$template = $container->get(TemplateRendererInterface::class);
assert($template instanceof TemplateRendererInterface);
```

After:

```php
$template = $container->get(TemplateRendererInterface::class);
if (! $template instanceof TemplateRendererInterface) {
    throw new InvalidArgumentException(
        sprintf('Service "%s" must implement %s', TemplateRendererInterface::class, TemplateRendererInterface::class)
    );
}
```

Why: the error names the service, and the check runs in every environment. This is optional. If the maintainer rejects it, keep the current code.

### F8. Malformed docblocks in the config providers

Severity: nit.

Location: `src/App/src/ConfigProvider.php:14`, `src/Page/src/ConfigProvider.php:17,31,56`.

Evidence: the line after `/**` starts with `@return array{`, without a leading `*`.

Before:

```php
    /**
    @return array{
```

After:

```php
    /**
     * @return array{
```

Why: the other docblocks in the same files use this form.

Not verified: I did not test whether PHPStan reads these tags.

### F9. Outdated docs link in `error-handling.global.php`

Severity: nit.

Location: `config/autoload/error-handling.global.php:9`.

Before:

```php
 * Read more about providers/processors here: https://docs.dotkernel.org/dot-errorhandler/v4/extra/introduction/
```

After:

```php
 * Read more about providers/processors here: https://docs.dotkernel.org/dot-errorhandler/v6/extra/introduction/
```

Not verified: the package has `docs/book/v6/extra/`, but I did not check that the published URL exists. The range also allows 5.1, so a link to the versions overview is another option.

### F10. Test coverage gaps

Location: `test/Unit`.

Evidence: 14 tests in 5 files. No test covers these classes:

| Class | Branches without a test |
| --- | --- |
| `Light\App\RoutesDelegator` | Registers `/` with the name `app::index` |
| `Light\App\Handler\GetIndexViewHandler` | Renders `app::index` |
| `Light\App\Factory\GetIndexViewHandlerFactory` | Builds the handler from the container |
| `Light\Page\Factory\GetPageViewHandlerFactory` | Builds the handler from the container |
| `Light\Page\Handler\GetPageViewHandler` | F1: no `RouteResult`, and a failed `RouteResult` |
| `Light\Page\ConfigProvider` | F2: the `routes` key |

Recommendations:

- Add one test for each row. Use real objects (`ServerRequest`, `Route`, `RouteResult`) and a small PSR-11 fixture container in `test/Unit/Fixture`. Use mocks only for `TemplateRendererInterface`.
- Rename the `setup()` methods in both `ConfigProviderTest` files to `setUp()`. PHP method names are case-insensitive, so the current code works.
- Install `pcov` locally for coverage. CI already uses `coverage: pcov`.
- Optional: add `infection/infection` in a later release.

## Documentation

### This repository

| File | Required change |
| --- | --- |
| `README.md`, Requirements | `PHP 8.3, 8.4, 8.5 or 8.6 (~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0)`. "All four versions are covered by CI" |
| `README.md`, Installing | Remove "the page routes are defined here and nowhere else" (F2) |
| `README.md`, Running the Application | Say that `composer install` and `composer update` now clear the config cache (F5) |
| `README.md`, What's Inside | Nothing. The table already names Laminas Service Manager and Diactoros |
| `README.md`, Node.js | Only if V7 removes Node.js 20 |
| `SECURITY.md` | Nothing. `1.x` stays supported |
| `config/autoload/error-handling.global.php` | F3 and F9 |

### Repository `light-documentation`

Location: `/var/www/html/dotkernel/light-documentation`, branch `main`, commit `370ed55`. The repository has one version folder, `docs/book/v1`. Because the release is 1.6.0, keep `current_version: v1` and add no `v2` folder. The repository also has an untracked `AUDIT.md` (510 lines) from 2026-09-18 about the 1.5.0 content. This plan does not repeat its items.

| Id | Page | Required change |
| --- | --- | --- |
| D1 | `docs/book/index.md` | The file is not a symlink. It contains only the text `# ../../README.md`, and the repository has no root `README.md`. Thus the home page shows that path as its title. Replace it with real content, or with a symlink to a file that exists |
| D2 | `v1/introduction/server-requirements.md` | Heading `## PHP: 8.3, 8.4 or 8.5` and the FAQ answer: add 8.6. The note "the versions declared by `composer.json` in Dotkernel Light 1.5.0" becomes 1.6.0, with "PHP 8.6 was added in release 1.6.0" |
| D3 | `v1/introduction/packages.md` | "The six direct Composer dependencies" becomes nine. Add `dotkernel/dot-log`, `laminas/laminas-diactoros` and `laminas/laminas-servicemanager`. Change the FAQ answer "Six" to "Nine" |
| D4 | `v1/introduction/request-lifecycle.md`, step 6 | The snippet `$request->getAttribute(RouteResult::class)->getMatchedRouteName()` changes with F1. Show the new check, or describe it in one sentence |
| D5 | `v1/how-tos/routing.md` | "Those are being declared in the file `config/autoload/local.php`" and the FAQ answer: the routes are in `src/Page/src/ConfigProvider.php`, `getRoutes()` (F2). Say that `local.php` can still add routes |
| D6 | `v1/how-tos/create-pages.md` | "Open `config/autoload/local.php` and locate the **routes** key" and the FAQ answer: change to `src/Page/src/ConfigProvider.php` (F2) |
| D7 | `v1/introduction/file-structure.md` | `composer-post-install-script.php` line: the hook list now also clears the config cache. `local.php.dist` line: "overwrite application name and URL" is wrong already, because the file sets only `application.url`. Change it to "set the application URL" |
| D8 | `v1/installation/running-the-application.md` | Add that `composer install` and `composer update` clear the config cache. Keep the note about `sudo` |
| D9 | `v1/installation/composer.md`, `faq.md` | No change found by the search. Read both again after D5 to D8 |
| D10 | New `v1/upgrading/UPGRADE-1.6.md` | Same structure as `UPGRADE-1.5.md`: Summary, Details, Important updates, Other updates. Content: the table below |
| D11 | `mkdocs.yml` | Add `"Upgrading from 1.5 to 1.6": v1/upgrading/UPGRADE-1.6.md` under `Upgrading` |

Content for D10:

| Change | Symptom | Fix |
| --- | --- | --- |
| PHP 8.6 support added | None | None |
| `dot-log`, `laminas-diactoros` and `laminas-servicemanager` are direct requirements | None, they were installed before | Copy the three lines into your `composer.json` |
| `dot-errorhandler` range is `^5.1.0 \|\| ^6.0.0`, and `composer update` selects 6 | `InvalidArgumentException` from `LogErrorHandlerFactory`, only with custom error handler code or config | Follow the `dot-errorhandler` v6 upgrade guide, or pin `^5.1` |
| Page routes moved to `Light\Page\ConfigProvider` (F2) | A route that you removed from `local.php` comes back | Remove it from `getRoutes()` in your copy |
| Composer clears the config cache after install and update (F5) | None | Copy the two scripts into your `composer.json` |
| `ServerProvider` masks session and authorization values (F3) | Masked values in new log lines | Add your own cookie names to `sensitiveParameters` |

## CHANGELOG

Add these sections above `## 1.2.0`, newest first. The file uses `*` bullets. Keep that style. Renovate updates are grouped in one line per release.

```markdown
## 1.6.0 - TBD

### Changed

* Widened `dotkernel/dot-errorhandler` to `^5.1.0 || ^6.0.0`
* Bumped the lower bounds of `laminas/*`, `mezzio/*` and dev dependencies
* Moved the page routes from `local.php.dist` to `Light\Page\ConfigProvider`
* `GetPageViewHandler` throws a `RuntimeException` when no route matched
* Masked session and authorization values in the error log
* Composer clears the configuration cache after install and update
* Tests use real `Route` and `RouteResult` objects
* PHPUnit fails on deprecations, notices, warnings and risky tests
* Vite config and npm vulnerability fixes by [@georgeStan](https://github.com/georgeStan) in [#120](https://github.com/dotkernel/light/pull/120) and [#123](https://github.com/dotkernel/light/pull/123)
* Aligned README with dotkernel.com wording by [@arhimede](https://github.com/arhimede) in [#119](https://github.com/dotkernel/light/pull/119)
* Renovate dependency and action updates in #118 to #127

### Added

* Support for PHP 8.6
* `dotkernel/dot-log`, `laminas/laminas-diactoros` and `laminas/laminas-servicemanager` as direct requirements
* Tests for the App module, the factories and the page routes

### Deprecated

* Nothing

### Removed

* Nothing

### Fixed

* `composer check` failed because the tests doubled final `mezzio-router` classes

## 1.5.0 - 2026-08-03

### Changed

* Issue [#72](https://github.com/dotkernel/light/issues/72): Bumped `phpunit/phpunit` to `^12.5.23` by [@OStefan2001](https://github.com/OStefan2001) in [#73](https://github.com/dotkernel/light/pull/73)
* Updated the Qodana action by [@arhimede](https://github.com/arhimede) in [#71](https://github.com/dotkernel/light/pull/71) and [#74](https://github.com/dotkernel/light/pull/74)
* Updated README and `package.json` by [@bidi47](https://github.com/bidi47) in [#95](https://github.com/dotkernel/light/pull/95)
* Cleaned branch `1.0` by [@georgeStan](https://github.com/georgeStan) in [#114](https://github.com/dotkernel/light/pull/114)
* Fixed ambiguities in README by [@arhimede](https://github.com/arhimede) in [#116](https://github.com/dotkernel/light/pull/116)
* Renovate dependency and action updates in #76 to #113

### Added

* Issue [#97](https://github.com/dotkernel/light/issues/97): Workflow that builds the JS and CSS assets by [@alexmerlin](https://github.com/alexmerlin) in [#98](https://github.com/dotkernel/light/pull/98)
* Renovate configuration in [#75](https://github.com/dotkernel/light/pull/75)

### Deprecated

* Nothing

### Removed

* Nothing

### Fixed

* Nothing

## 1.4.0 - 2025-10-31

### Changed

* Issue [#61](https://github.com/dotkernel/light/issues/61): Increased PHPStan level by [@Howriq](https://github.com/Howriq) in [#63](https://github.com/dotkernel/light/pull/63)
* Updated the Qodana workflow by [@arhimede](https://github.com/arhimede) in [#64](https://github.com/dotkernel/light/pull/64)
* Updated the Mezzio version by [@arhimede](https://github.com/arhimede) in [#65](https://github.com/dotkernel/light/pull/65)
* Updated the Packagist dependency badge by [@arhimede](https://github.com/arhimede) in [#66](https://github.com/dotkernel/light/pull/66)

### Added

* Support for PHP 8.5 by [@arhimede](https://github.com/arhimede) in [#68](https://github.com/dotkernel/light/pull/68)

### Deprecated

* Nothing

### Removed

* Nothing

### Fixed

* Nothing

## 1.3.0 - 2025-04-29

### Changed

* Replaced webpack with Vite by [@georgeStan](https://github.com/georgeStan) in [#50](https://github.com/dotkernel/light/pull/50)
* Updated the title and added PSR-15 on the index page by [@arhimede](https://github.com/arhimede) in [#54](https://github.com/dotkernel/light/pull/54)
* Updated `.gitignore` by [@alexmerlin](https://github.com/alexmerlin) in [#55](https://github.com/dotkernel/light/pull/55)
* Updated the README section about static modules by [@bidi47](https://github.com/bidi47) in [#60](https://github.com/dotkernel/light/pull/60)

### Added

* Nothing

### Deprecated

* Nothing

### Removed

* Removed `.DS_Store` files by [@arhimede](https://github.com/arhimede) in [#56](https://github.com/dotkernel/light/pull/56) and [#57](https://github.com/dotkernel/light/pull/57)

### Fixed

* Nothing
```

## Rollout order

1. Fix the tests (F6). `composer check` must pass from here on.
2. Change `phpunit.xml` (V5). Run `composer test`.
3. Fix the page handler and add its tests (F1, F10).
4. Move the page routes (F2) and add the `ConfigProvider` route test.
5. Mask the error log values (F3). Check a log line by hand after a forced error.
6. Optional: F7, F8 and F9.
7. Workflows (V2) and, if confirmed, Node.js (V7).
8. README and CHANGELOG.
9. Documentation repository: D1 to D11, on its own branch.
10. Maintainer: restore the `dot-errorhandler` range (see the checklist), then tag `1.6.0` on branch `1.0`.

## Verification checklist

- [x] `composer cs-check` passes
- [x] `composer twig-cs-check` passes
- [x] `composer static-analysis` passes at level 8 without ignores or baseline
- [x] `composer test` passes with the new `failOn*` flags
- [x] `composer check` passes
- [x] Without `local.php`, the container registers `/page/about` (scratch script, 2026-12-04)
- [x] A forced error writes a log line with `PHPSESSID=******`
- [ ] `composer update` deletes `data/cache/config-cache.php` (verified once on 2026-12-04)
- [ ] `public/index.php` has no `ini_set` lines (verified on 2026-12-04)
- [x] Every changed `.md` file in both repositories passes `npx --yes markdownlint-cli2 --config ~/.claude/.markdownlint.jsonc`
- [ ] `mkdocs build` in `light-documentation` shows no warnings for missing pages
- [x] `dot-errorhandler` 5.1.0: container, pages and F3 masking work (2026-12-04)
- [x] Restore `"dotkernel/dot-errorhandler": "^5.1.0 || ^6.0.0"` in `composer.json` after the 5.1 test, then run `composer update`
- [ ] Unverified here: a forced error with `dot-errorhandler` 5.1.0 writes a log line
- [ ] Unverified here, check in CI: PHP 8.3, 8.4 and 8.6
- [ ] Unverified here, check in CI: vendor deprecations on PHP 8.6 with `failOnDeprecation`
- [ ] Unverified here, check in CI: coverage with `pcov`
- [ ] Unverified here: lowest dependency versions (`composer update --prefer-lowest`, then `composer check`)
- [ ] Unverified here: Node.js 20 status (V7)
- [ ] Unverified here: published URL in F9
