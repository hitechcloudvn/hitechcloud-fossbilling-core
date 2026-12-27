# HiTechCloud reseller modules for FOSSBilling — core

[Tiếng Việt](README.vi.md)

Shared code of the HiTechCloud reseller modules for [FOSSBilling](https://fossbilling.org): resell services of [my.hitechcloud.vn](https://my.hitechcloud.vn) through the public HiTechCloud User API. One module per service group; this package is bundled inside each module's release zip, you do not install it separately.

| Module | Group | Products |
|---|---|---|
| [hitechcloud-fossbilling-cloudserver](https://github.com/hitechcloudvn/hitechcloud-fossbilling-cloudserver) | Cloud Server | Cloud Server 2026, AMD EPYC, Cloud VDS, OpenClaw, Hermes Agent, VMware, Private Cloud, pay-as-you-go VPS |
| [hitechcloud-fossbilling-gpu](https://github.com/hitechcloudvn/hitechcloud-fossbilling-gpu) | Cloud GPU | GPU Instance, NVIDIA B300/DGX B200/DGX H100/DGX Spark, GPU Clusters, AI Platform |
| [hitechcloud-fossbilling-dedicated](https://github.com/hitechcloudvn/hitechcloud-fossbilling-dedicated) | Dedicated Server & Colocation | Dedicated Server VN/VX1/Singapore, Bare Metal GPU, Colocation |
| [hitechcloud-fossbilling-storage](https://github.com/hitechcloudvn/hitechcloud-fossbilling-storage) | Storage & Backup | vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS, Cloud Backup |
| [hitechcloud-fossbilling-hostingemail](https://github.com/hitechcloudvn/hitechcloud-fossbilling-hostingemail) | Hosting & Email | V-Hosting, HiTechMail, vMail, Email Server, Google Workspace, Email Relay |
| [hitechcloud-fossbilling-ssl](https://github.com/hitechcloudvn/hitechcloud-fossbilling-ssl) | SSL Certificates | Sectigo and other SSL certificates |
| [hitechcloud-fossbilling-dns](https://github.com/hitechcloudvn/hitechcloud-fossbilling-dns) | DNS Hosting | HiTechCloud Managed DNS and DNS zones |
| [hitechcloud-fossbilling-licenses](https://github.com/hitechcloudvn/hitechcloud-fossbilling-licenses) | Software Licenses | cPanel, DirectAdmin, Plesk, CloudLinux, Imunify360, JetBackup, LiteSpeed, Softaculous, Microsoft |
| [hitechcloud-fossbilling-services](https://github.com/hitechcloudvn/hitechcloud-fossbilling-services) | Managed & Network Services | vKS/vMKS Kubernetes, vDB managed databases, vWAF/vCWAF, vMonitor, vCDN, VPN, IP ranges |
| [hitechcloud-fossbilling-domains](https://github.com/hitechcloudvn/hitechcloud-fossbilling-domains) | Domains | Domain registration, transfer and renewal (.vn and international TLDs) |

## What is in here

| Path | Purpose |
|---|---|
| `src/BaseService.php` | FOSSBilling third-party service type: `install`, `create`, `activate`, `renew`, `suspend`, `unsuspend`, `cancel`, `uncancel`, `delete`, `toApiArray`, product import with markup |
| `src/AdminApiTrait.php`, `src/ClientApiTrait.php` | `admin/<module>/test_connection, upstream_products, import, info, action, change_package`; `client/<module>/info, action` (a client only reaches their own orders) |
| `src/RegistrarBridge.php`, `templates/registrar/` | Registrar adapter `Registrar_Adapter_HiTechCloud` |
| `templates/module/` | Module skeleton (Service, API, manifest, Twig templates) |
| `bin/generate-module` | Generates the module of one group |
| `src/Testing/` | Fake DB, mock HTTP API, FOSSBilling stubs and a shared lifecycle test-suite used by every module's CI |

Provisioning itself lives in the platform-neutral engine [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php) on top of the official [PHP SDK](https://github.com/hitechcloudvn/hitechcloud-sdk).

## Honest behaviour

Unsupported operations fail with a clear message (for example suspension of storage services, withdrawing a cancellation, deleting a domain). Unpaid upstream invoices make activation/renewal fail with the reason; a retry pays the open invoice and never orders twice.

## Development

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## License

MIT
