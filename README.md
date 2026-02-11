# Hotel 酒店预订模块

## 模块简介

Hotel 模块提供完整的酒店预订解决方案，支持酒店管理、房型配置、价格日历、库存管理和预订流程。支持多商户模式，每个商户可以管理自己的酒店。

### 核心功能

- **酒店管理**：酒店信息、星级、设施、入住政策
- **房型管理**：房型配置、床型、面积、设施
- **价格日历**：按日期设置房价和库存
- **预订管理**：预订创建、确认、入住、退房
- **库存管理**：按日期管理房间库存
- **会员集成**：扩展会员中心，显示预订记录

## 安装

### 1. 启用模块

```bash
php artisan module:enable Hotel
```

### 2. 运行安装命令

```bash
php artisan hotel:install
```

安装命令会自动执行：
- 运行数据库迁移
- 发布配置文件
- 创建默认数据

### 3. 发布资源（可选）

```bash
php artisan vendor:publish --tag=hotel-config
php artisan vendor:publish --tag=hotel-views
```

## 配置说明

配置文件位于 `Modules/Hotel/config/hotel.php`

```php
return [
    // 默认入住/退房时间
    'default_check_in_time' => '14:00',
    'default_check_out_time' => '12:00',
    
    // 预订提前天数
    'booking_advance_days' => 180,
    
    // 取消政策
    'cancellation_policy' => [
        'free_days' => 1, // 入住前1天免费取消
        'penalty_rate' => 0.5, // 取消扣除50%
    ],
];
```

## 使用示例

### 创建酒店

```php
use Modules\Hotel\Models\Hotel;

$hotel = Hotel::create([
    'merchant_id' => 1,
    'name' => '希尔顿酒店',
    'star_rating' => 5,
    'province' => '广东省',
    'city' => '深圳市',
    'district' => '南山区',
    'address' => '科技园南路88号',
    'latitude' => 22.5431,
    'longitude' => 114.0579,
    'phone' => '0755-12345678',
    'check_in_time' => '14:00',
    'check_out_time' => '12:00',
    'facilities' => ['WiFi', '停车场', '健身房', '游泳池'],
    'policies' => ['禁止吸烟', '可带宠物'],
    'is_active' => true,
]);
```

### 创建房型

```php
use Modules\Hotel\Models\RoomType;

$roomType = RoomType::create([
    'hotel_id' => $hotel->id,
    'name' => '豪华大床房',
    'bed_type' => '大床',
    'bed_count' => 1,
    'area' => 35,
    'max_guests' => 2,
    'facilities' => ['WiFi', '空调', '电视', '浴缸'],
    'base_price' => 599.00,
    'stock' => 10,
    'breakfast_included' => true,
    'is_active' => true,
]);
```

### 设置价格日历

```php
use Modules\Hotel\Models\RoomPrice;

// 设置特定日期的价格和库存
RoomPrice::create([
    'room_type_id' => $roomType->id,
    'date' => '2024-02-14', // 情人节
    'price' => 899.00,
    'stock' => 10,
    'price_type' => 'special',
]);

// 批量设置价格
$startDate = new DateTime('2024-03-01');
$endDate = new DateTime('2024-03-31');
$current = clone $startDate;

while ($current <= $endDate) {
    RoomPrice::updateOrCreate(
        [
            'room_type_id' => $roomType->id,
            'date' => $current->format('Y-m-d'),
        ],
        [
            'price' => 699.00,
            'stock' => 10,
            'price_type' => 'normal',
        ]
    );
    $current->modify('+1 day');
}
```

### 查询可用房型

```php
$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$roomCount = 2;

// 查询指定日期可用的房型
$availableRooms = RoomType::active()
    ->where('hotel_id', $hotel->id)
    ->get()
    ->filter(function ($roomType) use ($checkIn, $checkOut, $roomCount) {
        return $roomType->checkAvailability($checkIn, $checkOut, $roomCount);
    });

// 计算总价
foreach ($availableRooms as $roomType) {
    $totalPrice = $roomType->calculateTotalPrice($checkIn, $checkOut, $roomCount);
    echo "{$roomType->name}: ¥{$totalPrice}\n";
}
```

### 创建预订

```php
use Modules\Hotel\Adapters\RoomTypePurchasableAdapter;

$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$roomCount = 1;

// 创建可购买项适配器
$purchasable = new RoomTypePurchasableAdapter(
    $roomType,
    $checkIn,
    $checkOut,
    $roomCount
);

// 检查是否可预订
if ($purchasable->checkPurchasable($roomCount)) {
    // 添加到购物车或直接创建订单
    $totalPrice = $purchasable->getPurchasablePrice();
    $attributes = $purchasable->getPurchasableAttributes();
    
    // 创建订单...
}
```

### 预订管理

```php
use Modules\Hotel\Models\Booking;

// 查询用户的预订
$bookings = Booking::byUser($userId)
    ->with(['hotel', 'roomType'])
    ->orderByDesc('created_at')
    ->paginate(20);

// 确认预订
$booking = Booking::find($bookingId);
$booking->confirm();

// 办理入住
if ($booking->canCheckIn()) {
    $booking->checkIn();
}

// 办理退房
$booking->checkOut();

// 取消预订
if ($booking->canCancel()) {
    $booking->cancel('用户主动取消');
}
```

## API 列表

### Hotel（酒店）

| 方法 | 说明 |
|------|------|
| `Hotel::active()` | 获取启用的酒店 |
| `Hotel::recommend()` | 获取推荐酒店 |
| `Hotel::byCity($city)` | 按城市查询 |
| `Hotel::byMerchant($id)` | 获取商户的酒店 |
| `Hotel::platform()` | 获取平台级酒店 |
| `$hotel->full_address` | 获取完整地址 |
| `$hotel->updateMinPrice()` | 更新最低价格 |
| `$hotel->updateRoomCount()` | 更新房型数量 |

### RoomType（房型）

| 方法 | 说明 |
|------|------|
| `RoomType::active()` | 获取启用的房型 |
| `$roomType->getPriceForDate($date)` | 获取指定日期价格 |
| `$roomType->getStockForDate($date)` | 获取指定日期库存 |
| `$roomType->checkAvailability($checkIn, $checkOut, $count)` | 检查可用性 |
| `$roomType->calculateTotalPrice($checkIn, $checkOut, $count)` | 计算总价 |

### Booking（预订）

| 方法 | 说明 |
|------|------|
| `Booking::byUser($userId)` | 获取用户的预订 |
| `Booking::byHotel($hotelId)` | 获取酒店的预订 |
| `Booking::byStatus($status)` | 按状态查询 |
| `Booking::pending()` | 待确认预订 |
| `Booking::confirmed()` | 已确认预订 |
| `Booking::checkedIn()` | 已入住预订 |
| `Booking::checkedOut()` | 已退房预订 |
| `Booking::cancelled()` | 已取消预订 |
| `Booking::generateBookingNo()` | 生成预订号 |
| `$booking->confirm()` | 确认预订 |
| `$booking->checkIn()` | 办理入住 |
| `$booking->checkOut()` | 办理退房 |
| `$booking->cancel($reason)` | 取消预订 |
| `$booking->canCancel()` | 是否可取消 |
| `$booking->canCheckIn()` | 是否可入住 |

### RoomPrice（价格日历）

| 方法 | 说明 |
|------|------|
| `RoomPrice::forDateRange($start, $end)` | 查询日期范围 |
| `RoomPrice::byPriceType($type)` | 按价格类型查询 |

## 数据库表结构

### hotels（酒店表）

- `merchant_id`: 商户 ID
- `name`: 酒店名称
- `star_rating`: 星级（1-5）
- `province/city/district`: 省市区
- `address`: 详细地址
- `latitude/longitude`: 经纬度
- `check_in_time/check_out_time`: 入住/退房时间
- `facilities`: 设施（JSON）
- `policies`: 政策（JSON）
- `min_price`: 最低价格
- `is_active`: 是否启用

### hotel_room_types（房型表）

- `hotel_id`: 酒店 ID
- `name`: 房型名称
- `bed_type`: 床型
- `area`: 面积（平方米）
- `max_guests`: 最大入住人数
- `base_price`: 基础价格
- `stock`: 库存数量
- `breakfast_included`: 是否含早餐
- `is_active`: 是否启用

### hotel_room_prices（价格日历表）

- `room_type_id`: 房型 ID
- `date`: 日期
- `price`: 价格
- `stock`: 库存
- `price_type`: 价格类型（normal/special/holiday）

### hotel_bookings（预订表）

- `booking_no`: 预订号
- `order_id`: 订单 ID
- `user_id`: 用户 ID
- `hotel_id`: 酒店 ID
- `room_type_id`: 房型 ID
- `check_in_date/check_out_date`: 入住/退房日期
- `nights`: 入住晚数
- `room_count`: 房间数量
- `guest_name/guest_phone`: 入住人信息
- `status`: 状态（pending/confirmed/checked_in/checked_out/cancelled）

## 预订状态流转

```
pending（待确认）
    ↓ confirm()
confirmed（已确认）
    ↓ checkIn()
checked_in（已入住）
    ↓ checkOut()
checked_out（已退房）

任意状态（除已入住/已退房/已取消）
    ↓ cancel()
cancelled（已取消）
```

## 配置

### 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

#### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

#### 环境变量

在 `.env` 文件中配置：

```env
HOTEL_MERCHANT_MODEL=App\Models\CustomMerchant
```

#### 配置文件

在 `config/hotel.php` 中配置：

```php
return [
    'models' => [
        'merchant' => \App\Models\CustomMerchant::class,
    ],
    'fields' => [
        'merchant' => [
            'name' => 'name',
            'display' => 'name',
        ],
    ],
    'features' => [
        'multi_merchant' => true,
    ],
];
```

## 依赖关系

- **Commerce 模块**：订单、支付、购物车
- **Payment 模块**：支付处理
- **Review 模块**：酒店评价
- **Member 模块**：会员中心扩展

## 注意事项

1. **价格单位**：价格字段使用 decimal(10,2) 存储，单位为元
2. **库存管理**：库存按日期管理，每个日期独立库存
3. **日期计算**：入住日期包含，退房日期不包含（如 3月15日-3月17日 = 2晚）
4. **库存扣减**：支付成功后扣减每个入住日期的库存
5. **取消政策**：根据入住日期和取消时间计算退款金额
6. **多商户**：酒店支持 `merchant_id`，NULL 表示平台级
