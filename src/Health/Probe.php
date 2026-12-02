<?php
declare(strict_types=1);

namespace Lcobucci\JWT\Health;

final class Probe
{
    public function respond(string $method): Response
    {
        return $method === 'GET' ? Response::ok() : Response::methodNotAllowed();
    }
}
