<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ClientAddress\Test\Unit\Model;

use Hryvinskyi\ClientAddress\Model\ClientAddress;
use Hryvinskyi\ClientAddress\Model\IpAnonymiser;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\App\Request\Http;
use PHPUnit\Framework\TestCase;

/**
 * Only the header the store names is trusted, and only while it holds exactly one address; otherwise the address
 * Magento resolves is the answer, and an empty string when Magento resolves none
 */
class ClientAddressTest extends TestCase
{
    private const SETTING = 'web/client_address/trusted_header';
    private const RESOLVED = '192.0.2.10';

    public function testTheNamedHeaderHoldingOneAddressIsTheAnswer(): void
    {
        $address = $this->clientAddress(
            'X-Visitor-Address',
            ['HTTP_X_VISITOR_ADDRESS' => '203.0.113.77', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1']
        );

        self::assertSame('203.0.113.77', $address->current());
    }

    public function testTheNamedHeaderHoldingAnythingButOneAddressGivesWayToTheResolvedAddress(): void
    {
        $address = $this->clientAddress(
            'X-Visitor-Address',
            ['HTTP_X_VISITOR_ADDRESS' => '203.0.113.77, 198.51.100.1']
        );

        self::assertSame(self::RESOLVED, $address->current());
    }

    public function testANamedHeaderTheRequestLacksGivesWayToTheResolvedAddress(): void
    {
        self::assertSame(self::RESOLVED, $this->clientAddress('X-Visitor-Address', [])->current());
    }

    public function testWithNoHeaderNamedNoHeaderIsReadEvenWhenOneHoldsAnAddress(): void
    {
        $address = $this->clientAddress('', ['HTTP_X_VISITOR_ADDRESS' => '203.0.113.77']);

        self::assertSame(self::RESOLVED, $address->current());
    }

    public function testARequestThatIsNotAnHttpRequestGivesWayToTheResolvedAddress(): void
    {
        $address = new ClientAddress(
            $this->createStub(RequestInterface::class),
            $this->remoteAddress(self::RESOLVED),
            $this->setting('X-Visitor-Address'),
            new IpAnonymiser()
        );

        self::assertSame(self::RESOLVED, $address->current());
    }

    public function testWithNeitherTheHeaderNorAResolvedAddressTheAnswerIsEmpty(): void
    {
        $address = new ClientAddress(
            $this->request([]),
            $this->remoteAddress(false),
            $this->setting('X-Visitor-Address'),
            new IpAnonymiser()
        );

        self::assertSame('', $address->current());
    }

    /**
     * The client address of an HTTP request with these server values, Magento resolving self::RESOLVED
     *
     * @param string $header The header the store names, empty for none
     * @param array<string, string> $server
     * @return ClientAddress
     */
    private function clientAddress(string $header, array $server): ClientAddress
    {
        return new ClientAddress(
            $this->request($server),
            $this->remoteAddress(self::RESOLVED),
            $this->setting($header),
            new IpAnonymiser()
        );
    }

    /**
     * An HTTP request whose server values are fixed
     *
     * @param array<string, string> $server
     * @return Http
     */
    private function request(array $server): Http
    {
        $request = $this->createStub(Http::class);
        $request->method('getServer')->willReturnCallback(
            static fn (?string $name = null, mixed $default = null): mixed => $server[(string)$name] ?? $default
        );

        return $request;
    }

    /**
     * Magento's resolution of the request's address, false when it resolves none
     *
     * @param string|false $resolved
     * @return RemoteAddress
     */
    private function remoteAddress(string|false $resolved): RemoteAddress
    {
        $remoteAddress = $this->createStub(RemoteAddress::class);
        $remoteAddress->method('getRemoteAddress')->willReturn($resolved);

        return $remoteAddress;
    }

    /**
     * The store's configuration, naming a header or none
     *
     * @param string $header
     * @return ScopeConfigInterface
     */
    private function setting(string $header): ScopeConfigInterface
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn (string $path): ?string => $path === self::SETTING && $header !== '' ? $header : null
        );

        return $config;
    }
}
