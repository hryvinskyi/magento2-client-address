<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ClientAddress\Model;

use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;
use Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\HTTP\PhpEnvironment\Request as HttpRequest;

/**
 * Reads the visitor's address from the one header the store names, and falls back to Magento's own resolution
 *
 * The header is read anew on every call, so nothing outlives the request. Whether its value is exactly one address is
 * the anonymiser's decision: a value it has no answer for — a list, an address with a port, a host name, surrounding
 * spaces — is not trusted.
 */
class ClientAddress implements ClientAddressInterface
{
    public const XML_PATH_TRUSTED_HEADER = 'web/client_address/trusted_header';

    /** The prefix PHP gives a request header among the server values */
    private const SERVER_HEADER_PREFIX = 'HTTP_';

    /**
     * @param RequestInterface $request The request being served
     * @param RemoteAddress $remoteAddress Magento's resolution of the request's address
     * @param ScopeConfigInterface $config
     * @param IpAnonymiserInterface $anonymiser Tells exactly one address from any other text
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RemoteAddress $remoteAddress,
        private readonly ScopeConfigInterface $config,
        private readonly IpAnonymiserInterface $anonymiser
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(): string
    {
        $trusted = $this->trustedHeaderValue();
        if ($trusted !== null && $this->anonymiser->anonymise($trusted) !== null) {
            return $trusted;
        }
        // Magento answers false, not a string, for a request whose address it cannot resolve
        return (string)$this->remoteAddress->getRemoteAddress();
    }

    /**
     * The value of the header the store names, or null when none is named or the request does not carry it
     *
     * @return string|null
     */
    private function trustedHeaderValue(): ?string
    {
        $setting = $this->config->getValue(self::XML_PATH_TRUSTED_HEADER);
        $header = is_string($setting) ? trim($setting) : '';
        if ($header === '' || !($this->request instanceof HttpRequest)) {
            return null;
        }
        $value = $this->request->getServer(self::SERVER_HEADER_PREFIX . strtoupper(str_replace('-', '_', $header)));

        return is_string($value) ? $value : null;
    }
}
