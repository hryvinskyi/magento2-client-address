<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ClientAddress\Api;

/**
 * Keeps only the network part of a client's address: an IPv4 address keeps its first 24 bits, an IPv6 address its
 * first 48
 *
 * Every spelling of one address gives one answer, spelled the one way the platform spells it. An IPv6 address that
 * carries an IPv4 address (`::ffff:a.b.c.d`) is that IPv4 address. Anything that is not exactly one address — a host
 * name, a list, an address with a port or a zone, surrounding spaces, an empty string — has no answer.
 *
 * @api
 */
interface IpAnonymiserInterface
{
    /**
     * The address with its host part zeroed, or null when the text is not exactly one address
     *
     * @param string $address
     * @return string|null
     */
    public function anonymise(string $address): ?string;

    /**
     * Whether the text is already an anonymised address, spelled as this anonymiser spells it
     *
     * @param string $address
     * @return bool
     */
    public function isAnonymised(string $address): bool;
}
