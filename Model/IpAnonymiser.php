<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ClientAddress\Model;

use Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface;

/**
 * Zeroes the host part of an address on its packed bytes, never on its text
 *
 * Working on the bytes is what makes every spelling of one address give one answer: the answer is the platform's
 * own spelling of the zeroed bytes.
 */
class IpAnonymiser implements IpAnonymiserInterface
{
    private const IPV4_BYTES = 4;
    private const IPV4_KEPT_BYTES = 3;
    private const IPV6_KEPT_BYTES = 6;
    private const IPV6_BYTES = 16;

    /** The first twelve bytes of an IPv4-mapped IPv6 address */
    private const IPV4_MAPPED_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    /**
     * @inheritDoc
     */
    public function anonymise(string $address): ?string
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $packed = inet_pton($address);
        if ($packed === false) {
            return null;
        }
        if (strlen($packed) === self::IPV6_BYTES
            && str_starts_with($packed, self::IPV4_MAPPED_PREFIX)
        ) {
            $packed = substr($packed, strlen(self::IPV4_MAPPED_PREFIX));
        }

        $kept = strlen($packed) === self::IPV4_BYTES ? self::IPV4_KEPT_BYTES : self::IPV6_KEPT_BYTES;
        $zeroed = substr($packed, 0, $kept) . str_repeat("\0", strlen($packed) - $kept);
        $text = inet_ntop($zeroed);

        return $text === false ? null : $text;
    }

    /**
     * @inheritDoc
     */
    public function isAnonymised(string $address): bool
    {
        return $this->anonymise($address) === $address;
    }
}
