<?php
declare(strict_types=1);

namespace OrcaServices\Heartbeat\Middleware;

use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * IP Allowlist Middleware
 *
 * Restricts access to the IP addresses configured in `App.Heartbeat.allowedIps`.
 * This is to make sure that there is unauthenticated access to Heartbeat,
 * while still protecting possibly sensitive data towards the public
 */
class IpAllowlistMiddleware implements MiddlewareInterface
{
    /**
     * Reject requests from IP addresses that are not allowed.
     *
     * @param ServerRequestInterface $request The request.
     * @param RequestHandlerInterface $handler The request handler.
     * @return ResponseInterface The response.
     * @throws ForbiddenException If the client IP address is not allowed.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $allowedIps = Configure::read('App.Heartbeat.allowedIps', []);
        if (empty($allowedIps)) {
            return $handler->handle($request);
        }

        // Allow local IPs by default
        $allowedIps = array_merge((array)$allowedIps, ['127.0.0.1', '::1']);

        assert($request instanceof ServerRequest);
        if (!in_array($request->clientIp(), $allowedIps, true)) {
            throw new ForbiddenException();
        }

        return $handler->handle($request);
    }
}
