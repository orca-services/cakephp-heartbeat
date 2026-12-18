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
 *
 * This is to make sure that there is unauthenticated access to Heartbeat,
 * while still protecting possibly sensitive data towards the public.
 *
 * For applications behind a proxy, see
 * [Trusting Proxy Headers](https://book.cakephp.org/5.x/controllers/request-response.html#trusting-proxy-headers)
 */
class IpAllowlistMiddleware implements MiddlewareInterface
{
    /**
     * Loopback or localhost IPs for IPv4 & IPv6, which should never be blocked
     *
     * @var array<string>
     * @link https://en.wikipedia.org/wiki/List_of_reserved_IP_addresses
     * @link https://en.wikipedia.org/wiki/Loopback#Virtual_loopback_interface
     * @link https://en.wikipedia.org/wiki/Localhost
     */
    protected const LOOPBACK_IPS = ['127.0.0.1', '::1'];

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

        // Do not restrict access if no IPs are whitelisted
        if (empty($allowedIps)) {
            return $handler->handle($request);
        }

        // Allow local IPs by default
        $allowedIps = array_merge((array)$allowedIps, self::LOOPBACK_IPS);

        assert($request instanceof ServerRequest);
        if (in_array($request->clientIp(), $allowedIps, true)) {
            return $handler->handle($request);
        }

        throw new ForbiddenException('Access denied');
    }
}
