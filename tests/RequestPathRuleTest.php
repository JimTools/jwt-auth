<?php

declare(strict_types=1);

namespace JimTools\JwtAuth\Test;

use JimTools\JwtAuth\Rules\RequestPathRule;
use Laminas\Diactoros\ServerRequestFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(RequestPathRule::class)]
final class RequestPathRuleTest extends TestCase
{
    public function testShouldAcceptArrayAndStringAsPath(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api'
        );

        $rule = new RequestPathRule(['/api']);
        self::assertTrue($rule($request));

        $rule = new RequestPathRule(['/api', '/foo']);
        self::assertTrue($rule($request));
    }

    public function testShouldAuthenticateEverything(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/'
        );

        $rule = new RequestPathRule();
        self::assertTrue($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api'
        );

        self::assertTrue($rule($request));
    }

    public function testShouldAuthenticateOnlyApi(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/'
        );

        $rule = new RequestPathRule(['/api']);
        self::assertFalse($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api'
        );

        self::assertTrue($rule($request));
    }

    public function testShouldIgnoreLogin(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api'
        );

        $rule = new RequestPathRule(['/api'], ['/api/login']);
        self::assertTrue($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api/login'
        );

        self::assertFalse($rule($request));
    }

    public function testShouldAuthenticateCreateAndList(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api'
        );

        // Should not authenticate
        $rule = new RequestPathRule(['/api/create', '/api/list']);
        self::assertFalse($rule($request));

        // Should authenticate
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api/create'
        );

        self::assertTrue($rule($request));

        // Should authenticate
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api/list'
        );

        self::assertTrue($rule($request));

        // Should not authenticate
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api/ping'
        );

        self::assertFalse($rule($request));
    }

    public function testShouldAuthenticateRegexp(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api/products/123/tickets/anything'
        );

        // Should authenticate
        $rule = new RequestPathRule(['/api/products/(\d*)/tickets']);
        self::assertTrue($rule($request));

        // Should not authenticate
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/api/products/xxx/tickets'
        );

        self::assertFalse($rule($request));
    }

    public function testBug50ShouldAuthenticateMultipleSlashes(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/'
        );

        $rule = new RequestPathRule(['/v1/api']);
        self::assertFalse($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/v1/api'
        );

        self::assertTrue($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/v1//api'
        );

        self::assertTrue($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com/v1//////api'
        );

        self::assertTrue($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com//v1/api'
        );

        self::assertTrue($rule($request));

        $request = (new ServerRequestFactory())->createServerRequest(
            'GET',
            'https://example.com//////v1/api'
        );

        self::assertTrue($rule($request));
    }

    #[DataProvider('provideShouldHandleEncodingCorrectlyCases')]
    public function testShouldHandleEncodingCorrectly(string $uri, bool $expected): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', $uri);

        $rule = new RequestPathRule(['/admin'], ['/admin/public']);

        self::assertSame($expected, $rule($request));
    }

    public static function provideShouldHandleEncodingCorrectlyCases(): iterable
    {
        return [
            ['https://example.com/%61dmin/users', true],
            ['https://example.com/admin%2Fusers', true],
            ['https://example.com/adm%69n/users', true],
            ['https://example.com/admin/public/%2e%2e/users', true],
            ['https://example.com/admin/public%2F..%2Fusers', true],
            ['https://example.com/admin/%70ublic/info', false],
        ];
    }
}
