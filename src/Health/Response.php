<?php
declare(strict_types=1);

namespace Lcobucci\JWT\Health;

final class Response
{
    /**
     * @var int
     */
    private $statusCode;

    /**
     * @var string[]
     */
    private $headers;

    /**
     * @var string
     */
    private $body;

    /**
     * @param string[] $headers
     */
    public function __construct(int $statusCode, array $headers, string $body)
    {
        $this->statusCode = $statusCode;
        $this->headers    = $headers;
        $this->body       = $body;
    }

    public static function ok(): self
    {
        return new self(200, ['Content-Type' => 'application/json'], '{"status":"ok"}');
    }

    public static function methodNotAllowed(): self
    {
        return new self(405, ['Allow' => 'GET'], '');
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return string[]
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function body(): string
    {
        return $this->body;
    }
}
