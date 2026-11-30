<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ClientAddress\Test\Unit\Model;

use Hryvinskyi\ClientAddress\Model\IpAnonymiser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * IPv4 keeps 24 bits, IPv6 48, an IPv4-mapped address is its IPv4 address, and nothing else is an address
 */
class IpAnonymiserTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function addresses(): array
    {
        return [
            'IPv4' => ['203.0.113.77', '203.0.113.0'],
            'IPv4 already anonymised' => ['203.0.113.0', '203.0.113.0'],
            'IPv4 broadcast' => ['255.255.255.255', '255.255.255.0'],
            'IPv6 shortened' => ['2001:db8:abcd:12::1', '2001:db8:abcd::'],
            'IPv6 shortened inside the host part' => ['2001:db8:1:2:3::4', '2001:db8:1::'],
            'IPv6 written out' => ['2001:0db8:abcd:0012:0000:0000:0000:0001', '2001:db8:abcd::'],
            'IPv6 in upper case' => ['2001:DB8:ABCD:12::1', '2001:db8:abcd::'],
            'IPv6 with the host part in the third group' => ['2001:db8:ab:ffff:ffff:ffff:ffff:ffff', '2001:db8:ab::'],
            'IPv6 loopback' => ['::1', '::'],
            'IPv4-mapped IPv6' => ['::ffff:203.0.113.77', '203.0.113.0'],
            'IPv4-mapped IPv6 in hexadecimal' => ['::ffff:cb00:714d', '203.0.113.0'],
            'IPv4-mapped IPv6 written out' => ['0:0:0:0:0:ffff:203.0.113.77', '203.0.113.0'],
        ];
    }

    #[DataProvider('addresses')]
    public function testAnAddressKeepsOnlyItsNetworkPart(string $address, string $anonymised): void
    {
        $anonymiser = new IpAnonymiser();

        self::assertSame($anonymised, $anonymiser->anonymise($address));
        self::assertTrue($anonymiser->isAnonymised($anonymised));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notAddresses(): array
    {
        return [
            'a host name' => ['shop.example.com'],
            'localhost' => ['localhost'],
            'an empty string' => [''],
            'a list of addresses' => ['203.0.113.77, 198.51.100.1'],
            'a list without a space' => ['203.0.113.77,198.51.100.1'],
            'an address with a port' => ['203.0.113.77:443'],
            'an address with surrounding spaces' => [' 203.0.113.77 '],
            'an IPv6 address with a zone' => ['fe80::1%eth0'],
            'an IPv6 address in brackets' => ['[2001:db8::1]'],
            'an IPv4 address with a missing part' => ['203.0.113'],
            'an IPv4 address with a part over 255' => ['203.0.113.256'],
            'an address with a network length' => ['203.0.113.0/24'],
            'an address with a line break' => ["203.0.113.77\n"],
        ];
    }

    #[DataProvider('notAddresses')]
    public function testWhatIsNotOneAddressIsNull(string $text): void
    {
        $anonymiser = new IpAnonymiser();

        self::assertNull($anonymiser->anonymise($text));
        self::assertFalse($anonymiser->isAnonymised($text));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fullAddresses(): array
    {
        return [
            'an IPv4 address with its host part' => ['203.0.113.77'],
            'an IPv6 address with its host part' => ['2001:db8:abcd:12::1'],
            'an anonymised IPv6 address spelled otherwise' => ['2001:0db8:abcd::'],
            'an anonymised IPv4-mapped address' => ['::ffff:203.0.113.0'],
        ];
    }

    #[DataProvider('fullAddresses')]
    public function testOnlyTheAnonymisersOwnAnswerCountsAsAnonymised(string $address): void
    {
        self::assertFalse((new IpAnonymiser())->isAnonymised($address));
    }
}
