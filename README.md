# Client address for Magento 2

Two services for the address of the person who sent a request:

- `ClientAddressInterface` tells a module which address the visitor of the current request has. A limit per network, an alert that names where a sign-in came from, or a record of a request asks it, so every module of the store reads the address by one rule.
- `IpAnonymiserInterface` keeps only the network part of an address. A module that keeps a note of where a request came from — a consent record, a journal row — stores the network part only, never the host part that identifies one connection.

## The visitor's address

- **One header the store trusts.** Behind a proxy, every request reaches Magento from the proxy's address, and the proxy writes the visitor's address into a request header. **Visitor Address Header** names that header. Its value is the visitor's address while it holds exactly one IPv4 or IPv6 address.
- **Anything else is not trusted.** A header that holds a list of addresses, an address with a port, spaces or any other text, or a request that does not carry the header, gets the address Magento resolves.
- **No header named.** The address Magento resolves is the answer, as before this setting existed.
- **Nothing known.** The answer is an empty string.

### Why a store behind a proxy names its header

Magento resolves the address from `X-Forwarded-For` when the request carries one, and takes its first entry. A visitor writes that first entry: a proxy adds the address it saw at the end of the list and passes on what the visitor sent. A visitor who sends a new `X-Forwarded-For` value on each request then gets a new address on each request. A limit per network never trips, and a mail that names where a sign-in came from names an address the visitor chose.

Name a header the proxy in front of the store **sets** on every request, so that a value the visitor sends is overwritten. A header the proxy passes on unchanged gives the visitor the same choice as `X-Forwarded-For`. Do not name a header when the store is reached without a proxy: every visitor could then send it.

## Setting

**Stores > Configuration > General > Web > Visitor Address**, default scope only.

| Field | Default | What it does |
|---|---|---|
| **Visitor Address Header** | empty | The request header the proxy in front of the store sets to the visitor's address, as the proxy writes it (`X-Real-IP`, in any letter case). Empty: the address Magento resolves. |

The setting is `web/client_address/trusted_header`; `bin/magento config:set web/client_address/trusted_header X-Real-IP` sets it from the command line.

## The anonymiser

- **IPv4 keeps 24 bits.** `203.0.113.77` is kept as `203.0.113.0`.
- **IPv6 keeps 48 bits.** `2001:db8:1:2:3::4` is kept as `2001:db8:1::`.
- **An IPv4 address carried in IPv6 is the IPv4 address.** `::ffff:203.0.113.77` is kept as `203.0.113.0`.
- **One answer for every spelling.** The address is read as bytes, so `2001:0DB8:ABCD:0012::0001` and `2001:db8:abcd:12::1` give the same answer, written the one way PHP writes it (`2001:db8:abcd::`).
- **Only one address is an address.** A host name, a list of addresses, an address with a port, a zone or a network length, surrounding spaces and an empty text have no answer: `anonymise()` returns `null`.
- **Telling a kept address from a full one.** `isAnonymised()` is true only for the anonymiser's own answer, so a store can refuse to keep a value that is a full address or an anonymised address spelled another way.

## Requirements

- Magento Open Source or Adobe Commerce, PHP 8.1 to 8.5 (the range `composer.json` allows).
- `magento/framework` and the platform's Backend, Config and Store modules.

## Installation

Run from the Magento root.

```bash
composer require hryvinskyi/magento2-client-address
bin/magento module:enable Hryvinskyi_ClientAddress
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

The module creates no table.

## Using the services

```php
use Hryvinskyi\ClientAddress\Api\ClientAddressInterface;

public function __construct(private readonly ClientAddressInterface $clientAddress)
{
}

// '203.0.113.77', the address Magento resolves, or '' when neither is known.
$address = $this->clientAddress->current();
```

```php
use Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface;

public function __construct(private readonly IpAnonymiserInterface $anonymiser)
{
}

// '203.0.113.0'; null when the text is not exactly one address.
$kept = $this->anonymiser->anonymise('203.0.113.77');

// true: '203.0.113.0' is what the anonymiser answers for itself.
$this->anonymiser->isAnonymised('203.0.113.0');
```

## Limits

- The anonymiser decides how much of an address is kept, not whether an address is kept at all. Whether a store keeps the anonymised address, the full one or none is the setting of the module that keeps it.
- The anonymiser takes the address as it is given; the caller decides which address it passes.
- `ClientAddressInterface` trusts one header, never a chain of proxies. A store behind two proxies names the header the outer one sets and has the inner one pass it on unchanged.
- Only modules that ask `ClientAddressInterface` follow the setting. A module that asks Magento's `RemoteAddress` directly still gets Magento's resolution.

## Registrations

| Where | What |
|---|---|
| preference `Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface` | `Hryvinskyi\ClientAddress\Model\IpAnonymiser` |
| preference `Hryvinskyi\ClientAddress\Api\ClientAddressInterface` | `Hryvinskyi\ClientAddress\Model\ClientAddress` |
| `etc/adminhtml/system.xml` | group `client_address` in the `web` section |

The module registers no route, command, cron job, event or plugin.

## Extension point

`ClientAddressInterface` and `IpAnonymiserInterface` are `@api` and replaceable by a preference. Every module that asks for one then follows the new rule. `ClientAddress` takes "exactly one address" from the anonymiser: a value `anonymise()` answers `null` for is never trusted.

```xml
<preference for="Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface" type="Vendor\Module\Model\IpAnonymiser"/>
```

## Tests

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/ClientAddress/phpunit.xml.dist`, run from the Magento root.
- Static analysis: PHPStan 2.x at level 10 with the package's `phpstan.neon.dist` (`phpstan analyse -c app/code/Hryvinskyi/ClientAddress/phpstan.neon.dist --level=10`), and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/ClientAddress/phpcs.xml.dist app/code/Hryvinskyi/ClientAddress`.
