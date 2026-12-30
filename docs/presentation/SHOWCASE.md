<p align="center"><img src="images/banner-en.png" alt="HiTechCloud Reseller Core for FOSSBilling"></p>

# HiTechCloud Reseller Core for FOSSBilling: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

Shared PHP code of the HiTechCloud product types and registrar for FOSSBilling.

Download: [PowerPoint](hitechcloud-fossbilling-core-en.pptx) · [PDF](hitechcloud-fossbilling-core-en.pdf)

## One service type for nine product groups

| Before | With this project |
| --- | --- |
| Each product group would need its own full extension | The generator writes a thin module on BaseService |
| A client could try to open another client's service | The client API reaches only the orders of the signed-in client |
| An action the supplier lacks looks successful | Unsupported operations fail with a clear message |

## What the library provides

<img src="images/features-en.png" alt="Service type; Admin and client API; Registrar adapter; Product import; Module generator; Shared tests">

## How an order becomes a service

<img src="images/flow-en.png" alt="FOSSBilling → BaseService → Reseller engine → User API">

## What is in the repository

| Part | What it does |
| --- | --- |
| src/BaseService.php | Service type and product import |
| src/AdminApiTrait.php, ClientApiTrait.php | Admin and client API methods |
| src/RegistrarBridge.php | Domain operations for the registrar adapter |
| templates/ + bin/generate-module | Skeletons and the generator |
| src/Testing/ | Fake database, mock API, stubs and shared test cases |

## Work on the library

1. Clone the repository and run composer update
2. Run PHPUnit, PHPStan and PHP_CodeSniffer
3. Generate a module with bin/generate-module

```bash
git clone \
  https://github.com/hitechcloudvn/hitechcloud-fossbilling-core
cd hitechcloud-fossbilling-core
composer update
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/phpcs

# generate the module of one group
bin/generate-module cloudserver /tmp/out
```

## Behaviour and status

- **Unpaid means failed.** An unpaid invoice fails activation or renewal; a retry pays it and never orders twice
- **Not every module was installed.** Cloud Server, Storage and Domains ran on FOSSBilling 0.8.9 with OTE; the others share this code
- **Requirements.** PHP 8.3 or newer, Composer; modules target FOSSBilling 0.8.x

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](hitechcloud-fossbilling-core-en.pdf)
