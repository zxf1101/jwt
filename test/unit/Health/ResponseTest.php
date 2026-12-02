<?php
declare(strict_types=1);

namespace Lcobucci\JWT\Health;

use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    /**
     * @test
     *
     * @covers \Lcobucci\JWT\Health\Response::__construct
     * @covers \Lcobucci\JWT\Health\Response::ok
     * @covers \Lcobucci\JWT\Health\Response::statusCode
     * @covers \Lcobucci\JWT\Health\Response::headers
     * @covers \Lcobucci\JWT\Health\Response::body
     */
    public function okShouldBuildTheSuccessContract(): void
    {
        $response = Response::ok();

        self::assertSame(200, $response->statusCode());
        self::assertSame(['Content-Type' => 'application/json'], $response->headers());
        self::assertSame('{"status":"ok"}', $response->body());
    }

    /**
     * @test
     *
     * @covers \Lcobucci\JWT\Health\Response::__construct
     * @covers \Lcobucci\JWT\Health\Response::methodNotAllowed
     * @covers \Lcobucci\JWT\Health\Response::statusCode
     * @covers \Lcobucci\JWT\Health\Response::headers
     * @covers \Lcobucci\JWT\Health\Response::body
     */
    public function methodNotAllowedShouldBuildTheErrorContract(): void
    {
        $response = Response::methodNotAllowed();

        self::assertSame(405, $response->statusCode());
        self::assertSame(['Allow' => 'GET'], $response->headers());
        self::assertSame('', $response->body());
    }
}
