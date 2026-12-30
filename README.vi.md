<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="HiTechCloud Reseller Core cho FOSSBilling: Mã PHP dùng chung của các loại sản phẩm và registrar HiTechCloud cho FOSSBilling"></p>

# HiTechCloud Reseller Core cho FOSSBilling

[English](README.md) · **Tiếng Việt**

Thư viện cho các module HiTechCloud dành cho [FOSSBilling](https://fossbilling.org), bảng tính cước mã nguồn mở. Thư viện chứa loại dịch vụ, API quản trị và API khách, registrar adapter, chức năng nhập sản phẩm; phần đặt đơn do engine [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php) thực hiện qua User API công khai của [my.hitechcloud.vn](https://my.hitechcloud.vn). Zip của từng module đã có sẵn, không cần cài riêng.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/hitechcloud-fossbilling-core-vi.pptx), [PDF](docs/presentation/hitechcloud-fossbilling-core-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Thư viện cung cấp những gì: Loại dịch vụ; API quản trị và khách; Registrar adapter; Nhập sản phẩm; Sinh module; Bộ test dùng chung"></p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="FOSSBilling → BaseService → Engine đại lý → User API"></p>

## Module theo nhóm dịch vụ

| Module | Nhóm | Sản phẩm |
|---|---|---|
| [hitechcloud-fossbilling-cloudserver](https://github.com/hitechcloudvn/hitechcloud-fossbilling-cloudserver) | Cloud Server | Cloud Server 2026, AMD EPYC, Cloud VDS, OpenClaw, Hermes Agent, VMware, Private Cloud, VPS trả theo mức dùng |
| [hitechcloud-fossbilling-gpu](https://github.com/hitechcloudvn/hitechcloud-fossbilling-gpu) | Cloud GPU | GPU Instance, NVIDIA B300/DGX B200/DGX H100/DGX Spark, GPU Clusters, AI Platform |
| [hitechcloud-fossbilling-dedicated](https://github.com/hitechcloudvn/hitechcloud-fossbilling-dedicated) | Máy chủ riêng & Colocation | Dedicated Server VN/VX1/Singapore, Bare Metal GPU, Colocation |
| [hitechcloud-fossbilling-storage](https://github.com/hitechcloudvn/hitechcloud-fossbilling-storage) | Lưu trữ & Sao lưu | vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS, Cloud Backup |
| [hitechcloud-fossbilling-hostingemail](https://github.com/hitechcloudvn/hitechcloud-fossbilling-hostingemail) | Hosting & Email | V-Hosting, HiTechMail, vMail, Email Server, Google Workspace, Email Relay |
| [hitechcloud-fossbilling-ssl](https://github.com/hitechcloudvn/hitechcloud-fossbilling-ssl) | Chứng chỉ SSL | Chứng chỉ SSL Sectigo và các hãng khác |
| [hitechcloud-fossbilling-dns](https://github.com/hitechcloudvn/hitechcloud-fossbilling-dns) | DNS Hosting | HiTechCloud Managed DNS và các vùng DNS |
| [hitechcloud-fossbilling-licenses](https://github.com/hitechcloudvn/hitechcloud-fossbilling-licenses) | Bản quyền phần mềm | cPanel, DirectAdmin, Plesk, CloudLinux, Imunify360, JetBackup, LiteSpeed, Softaculous, Microsoft |
| [hitechcloud-fossbilling-services](https://github.com/hitechcloudvn/hitechcloud-fossbilling-services) | Dịch vụ quản lý & Mạng | vKS/vMKS Kubernetes, cơ sở dữ liệu vDB, vWAF/vCWAF, vMonitor, vCDN, VPN, dải IP |
| [hitechcloud-fossbilling-domains](https://github.com/hitechcloudvn/hitechcloud-fossbilling-domains) | Tên miền | Đăng ký, chuyển về và gia hạn tên miền (.vn và quốc tế) |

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

## Cách lõi xử lý

Thao tác không hỗ trợ báo lỗi rõ ràng (ví dụ tạm ngưng dịch vụ lưu trữ, rút yêu cầu huỷ, xoá tên miền). Hoá đơn gốc chưa trả được thì kích hoạt/gia hạn báo lỗi kèm lý do; thử lại chỉ trả hoá đơn đang mở, không đặt đơn lần hai.

## Phát triển

```bash
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/generate-module cloudserver /tmp/out
```

## Giấy phép

MIT

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.vi.md)
