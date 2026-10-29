# Centric API for PHP and WordPress

PHP client for the [Centric Dataplatform](https://dataplatform.centric.eu), the OData API on top of Centric CLO (Leefomgeving). Modelled on [owc/zgw-api](https://github.com/OpenWebconcept/owc-zgw-api).

The Dataplatform is **read-only**. Use this library to show vergunningsaanvragen in a Mijn-omgeving (see [owc-mijn-vergunningen](https://github.com/OpenWebconcept/plugin-owc-mijn-vergunningen)). You can't create zaken or upload documents with it.

## Client support

| Client         | Source                                                        | Auth                                  |
| -------------- | ------------------------------------------------------------- | ------------------------------------- |
| `maatwerkview` | Municipality-specific view, e.g. `[apiportalv02].[Zaakoverview]` | OAuth password grant + client certificate |

The `OData/` layer has no knowledge of the view, so a client on the standard `apiviews.*` (for municipalities without a maatwerkview) or for other Centric products can be added later as another directory under `Clients/`.

## Installation

```sh
composer require owc/centric-api
```

## Usage

### WordPress

Register the providers, for example from a plugin:

```php
$manager = new \OWC\Centric\ApiClientManager();
$manager->container()->get(\OWC\Centric\WordPress\SettingsProvider::class)->register();
$manager->container()->get(\OWC\Centric\WordPress\ClientProvider::class)->register();
```

This adds **Settings → Centric API instellingen** (requires CMB2), where you configure one client per municipality: tenant, token endpoint, credentials, client certificate and the name of the view. After saving, use **Controleer $metadata** to compare the fields of the view with the fields this library expects, and to see their data types.

### Retrieving zaken

```php
use OWC\Centric\Repositories\VergunningRepository;
use function OWC\Centric\apiClient;

$repository = new VergunningRepository(apiClient('roosendaal'));

$zaken = $repository->forBsn($bsn);            // Overview fields only.
$zaak = $repository->find($bsn, '2025OPA045703'); // All fields, including Adviezen.

foreach ($zaak->adviezen() as $advies) {
    echo $advies->Adviestype;
}
```

### Without WordPress

```php
use OWC\Centric\ApiCredentials;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\ApiClientManager;
use OWC\Centric\Clients\Maatwerkview\Client;

$manager = new ApiClientManager();
$manager->container()->set('http.client', fn ($c) => $c->make(\OWC\Centric\Http\Curl\CurlRequestClient::class));

$manager->addClient(
    'roosendaal',
    Client::class,
    (new ApiCredentials())
        ->setUsername('…')->setPassword('…')
        ->setClientId('…')->setClientSecret('…')
        ->setPublicCertificate('/path/outside/webroot/client.crt')
        ->setPrivateCertificate('/path/outside/webroot/client.key'),
    (new ApiUrlCollection())
        ->setTokenEndpoint('https://…/token')
        ->setBaseUrl(ApiUrlCollection::buildBaseUrl('roo-portal'))
);
```

## Privacy and security

The service account can probably read every zaak in the view, so filtering on BSN is entirely the responsibility of this code:

- Every query on the view filters server-side on `Burgerservicenummer`, and rows that don't belong to the BSN are discarded afterwards.
- `OData\FilterExpression` validates field names and renders values as escaped OData literals. There is no way to add a raw expression, which prevents OData injection.
- `Http\Logger\FilterBsnProcessor` masks BSNs in log records. Push it onto every logger that receives request URLs.
- Tokens are cached per client under a hashed key, about 55 minutes. On a 401 the token is discarded and the request is retried once.
- The `Adviezen` field contains an HTML table as text. `Support\AdviezenHtmlParser` only extracts cell text, so the HTML is never passed on (XSS). An empty or broken table results in an empty list.
- `@odata.nextLink` is only followed to the same host.

## Tests

```sh
composer install
composer test
```

The fixtures in `tests/Fixtures` are **synthetic**: they are based on the field list communicated by Roosendaal, not on recorded responses. Replace them with recorded (and anonymised) responses of the test dossiers and a snapshot of `$metadata` once there is access (phase 1).

## Open points

- Verify the field list and data types against `$metadata` (date format, whether `Legesbedrag` is a number or text, whether `Burgerservicenummer` is text or a number).
- The casts accept ISO 8601 and Dutch date notations and both numeric and textual amounts until the data types are known.
