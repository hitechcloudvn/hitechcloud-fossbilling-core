# Module đại lý HiTechCloud cho FOSSBilling — lõi

[English](README.md)

Mã dùng chung của bộ module đại lý HiTechCloud cho [FOSSBilling](https://fossbilling.org): bán lại dịch vụ của [my.hitechcloud.vn](https://my.hitechcloud.vn) qua User API công khai. Mỗi nhóm dịch vụ một module; gói này đã nằm sẵn trong zip phát hành của từng module, không cần cài riêng.

| Module | Nhóm | Sản phẩm |
|---|---|---|
| [hitechcloud-fossbilling-cloudserver](https://github.com/hitechcloudvn/hitechcloud-fossbilling-cloudserver) | Cloud Server | Cloud Server 2026, AMD EPYC, Cloud VDS, OpenClaw, Hermes Agent, VMware, Private Cloud, pay-as-you-go VPS |
| [hitechcloud-fossbilling-gpu](https://github.com/hitechcloudvn/hitechcloud-fossbilling-gpu) | Cloud GPU | GPU Instance, NVIDIA B300/DGX B200/DGX H100/DGX Spark, GPU Clusters, AI Platform |
| [hitechcloud-fossbilling-dedicated](https://github.com/hitechcloudvn/hitechcloud-fossbilling-dedicated) | Máy chủ riêng & Colocation | Dedicated Server VN/VX1/Singapore, Bare Metal GPU, Colocation |
| [hitechcloud-fossbilling-storage](https://github.com/hitechcloudvn/hitechcloud-fossbilling-storage) | Lưu trữ & Sao lưu | vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS, Cloud Backup |
| [hitechcloud-fossbilling-hostingemail](https://github.com/hitechcloudvn/hitechcloud-fossbilling-hostingemail) | Hosting & Email | V-Hosting, HiTechMail, vMail, Email Server, Google Workspace, Email Relay |
| [hitechcloud-fossbilling-ssl](https://github.com/hitechcloudvn/hitechcloud-fossbilling-ssl) | Chứng chỉ SSL | Sectigo and other SSL certificates |
| [hitechcloud-fossbilling-dns](https://github.com/hitechcloudvn/hitechcloud-fossbilling-dns) | DNS Hosting | HiTechCloud Managed DNS and DNS zones |
| [hitechcloud-fossbilling-licenses](https://github.com/hitechcloudvn/hitechcloud-fossbilling-licenses) | Bản quyền phần mềm | cPanel, DirectAdmin, Plesk, CloudLinux, Imunify360, JetBackup, LiteSpeed, Softaculous, Microsoft |
| [hitechcloud-fossbilling-services](https://github.com/hitechcloudvn/hitechcloud-fossbilling-services) | Dịch vụ quản lý & Mạng | vKS/vMKS Kubernetes, vDB managed databases, vWAF/vCWAF, vMonitor, vCDN, VPN, IP ranges |
| [hitechcloud-fossbilling-domains](https://github.com/hitechcloudvn/hitechcloud-fossbilling-domains) | Tên miền | Domain registration, transfer and renewal (.vn and international TLDs) |

## Thành phần

| Đường dẫn | Việc |
|---|---|
| `src/BaseService.php` | Loại dịch vụ bên thứ ba của FOSSBilling: `install`, `create`, `activate`, `renew`, `suspend`, `unsuspend`, `cancel`, `uncancel`, `delete`, `toApiArray`, nhập sản phẩm kèm markup |
| `src/AdminApiTrait.php`, `src/ClientApiTrait.php` | `admin/<module>/test_connection, upstream_products, import, info, action, change_package`; `client/<module>/info, action` (khách chỉ chạm được đơn của mình) |
| `src/RegistrarBridge.php`, `templates/registrar/` | Registrar adapter `Registrar_Adapter_HiTechCloud` |
| `templates/module/` | Khung module (Service, API, manifest, giao diện Twig) |
| `bin/generate-module` | Sinh module cho một nhóm |
| `src/Testing/` | DB giả, API HTTP giả lập, stub FOSSBilling và bộ kiểm thử vòng đời dùng chung cho CI của mọi module |

Phần cấp phát nằm ở lõi trung lập [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php), chạy trên [PHP SDK](https://github.com/hitechcloudvn/hitechcloud-sdk) chính thức.

## Hành vi trung thực

Thao tác không hỗ trợ báo lỗi rõ ràng (ví dụ tạm ngưng dịch vụ lưu trữ, rút yêu cầu huỷ, xoá tên miền). Hoá đơn gốc chưa trả được thì kích hoạt/gia hạn báo lỗi kèm lý do; thử lại chỉ trả hoá đơn đang mở, không đặt đơn lần hai.

## Phát triển

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## Giấy phép

MIT
