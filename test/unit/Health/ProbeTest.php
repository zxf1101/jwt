<?php
declare(strict_types=1);

namespace Lcobucci\JWT\Health;

use PHPUnit\Framework\TestCase;

final class ProbeTest extends TestCase
{
    /**
     * @test
     *
     * @covers \Lcobucci\JWT\Health\Probe::respond
     *
     * @uses \Lcobucci\JWT\Health\Response
     */
    public function respondShouldReturnOkForGetRequests(): void
    {
        $response = (new Probe())->respond('GET');

        self::assertSame(200, $response->statusCode());
        self::assertSame(['Content-Type' => 'application/json'], $response->headers());
        self::assertSame('{"status":"ok"}', $response->body());
    }

    /**
     * @test
     * @dataProvider nonGetMethods
     *
     * @covers \Lcobucci\JWT\Health\Probe::respond
     *
     * @uses \Lcobucci\JWT\Health\Response
     */
    public function respondShouldReturnMethodNotAllowedForNonGetRequests(string $method): void
    {
        $response = (new Probe())->respond($method);

        self::assertSame(405, $response->statusCode());
        self::assertSame(['Allow' => 'GET'], $response->headers());
        self::assertSame('', $response->body());
    }

    /**
     * @test
     *
     * @covers \Lcobucci\JWT\Health\Probe::respond
     *
     * @uses \Lcobucci\JWT\Health\Response
     */
    public function respondShouldBeIdempotentForTheSameMethod(): void
    {
        $probe = new Probe();

        self::assertEquals($probe->respond('GET'), $probe->respond('GET'));
    }

    /**
     * @return string[][]
     */
    public function nonGetMethods(): iterable
    {
        return [
            'POST'          => ['POST'],
            'PUT'           => ['PUT'],
            'PATCH'         => ['PATCH'],
            'DELETE'        => ['DELETE'],
            'HEAD'          => ['HEAD'],
            'lowercase get' => ['get'],
        ];
    }
}
