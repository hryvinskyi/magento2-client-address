<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ClientAddress\Api;

/**
 * The address of the visitor who sent the current request
 *
 * A store behind a proxy names, in configuration, the one request header that proxy sets to the visitor's address.
 * That header is trusted only when it holds exactly one valid IPv4 or IPv6 address. Otherwise — no header named, the
 * header absent, or a value that is a list, carries a port or is not an address — the answer is the address Magento
 * resolves for the request. A client can send any header it likes, so no other header is ever read here.
 *
 * @api
 */
interface ClientAddressInterface
{
    /**
     * The address of the visitor who sent the current request
     *
     * The trusted header's value when it holds exactly one address, otherwise the address Magento resolves; an empty
     * string when neither is known.
     *
     * @return string
     */
    public function current(): string;
}
