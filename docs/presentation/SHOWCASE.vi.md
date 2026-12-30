<p align="center"><img src="images/banner-vi.png" alt="HiTechCloud Reseller Core cho FOSSBilling"></p>

# Showcase: HiTechCloud Reseller Core cho FOSSBilling

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Mã PHP dùng chung của các loại sản phẩm và registrar HiTechCloud cho FOSSBilling.

Tải về: [PowerPoint](hitechcloud-fossbilling-core-vi.pptx) · [PDF](hitechcloud-fossbilling-core-vi.pdf)

## Một loại dịch vụ cho chín nhóm sản phẩm

| Trước đây | Với dự án này |
| --- | --- |
| Mỗi nhóm sản phẩm sẽ cần cả một extension riêng | Bộ sinh ghi ra một module mỏng dựa trên BaseService |
| Khách có thể thử mở dịch vụ của khách khác | API khách chỉ tới được đơn của khách đang đăng nhập |
| Thao tác nhà cung cấp không có lại hiện như thành công | Thao tác không hỗ trợ báo lỗi rõ ràng |

## Thư viện cung cấp những gì

<img src="images/features-vi.png" alt="Loại dịch vụ; API quản trị và khách; Registrar adapter; Nhập sản phẩm; Sinh module; Bộ test dùng chung">

## Đơn hàng thành dịch vụ thế nào

<img src="images/flow-vi.png" alt="FOSSBilling → BaseService → Engine đại lý → User API">

## Trong repo có gì

| Thành phần | Nhiệm vụ |
| --- | --- |
| src/BaseService.php | Loại dịch vụ và nhập sản phẩm |
| src/AdminApiTrait.php, ClientApiTrait.php | Các phương thức API quản trị và API khách |
| src/RegistrarBridge.php | Thao tác tên miền cho registrar adapter |
| templates/ + bin/generate-module | Khung mẫu và bộ sinh |
| src/Testing/ | CSDL giả, API giả lập, stub và test dùng chung |

## Làm việc với thư viện

1. Clone repo rồi chạy composer update
2. Chạy PHPUnit, PHPStan và PHP_CodeSniffer
3. Sinh module bằng bin/generate-module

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

## Hành vi và tình trạng

- **Chưa trả là báo lỗi.** Hoá đơn chưa trả làm kích hoạt hoặc gia hạn báo lỗi; chạy lại sẽ trả tiếp, không đặt lần hai
- **Không phải module nào cũng đã cài thử.** Cloud Server, Storage và Tên miền đã chạy trên FOSSBilling 0.8.9 với OTE; các module khác dùng chung mã này
- **Yêu cầu.** PHP 8.3 trở lên, Composer; các module dành cho FOSSBilling 0.8.x

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-fossbilling-core-vi.pdf)
