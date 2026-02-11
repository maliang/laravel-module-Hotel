# Hotel 模块 - AI 代理开发指南

## 模块概述

**模块名称**: Hotel  
**模块类型**: Business（业务模块）  
**优先级**: 0  
**描述**: 酒店预订模块，提供酒店管理、房型配置、价格日历和预订流程

### 业务领域

酒店预订业务，包括：
- 酒店信息管理（星级、设施、位置）
- 房型管理（床型、面积、设施）
- 价格日历（按日期设置价格和库存）
- 预订流程（预订、确认、入住、退房）
- 库存管理（按日期管理房间库存）
- 会员中心扩展

### 多商户支持

- 酒店支持 `merchant_id` 字段
- `merchant_id = NULL` 表示平台级酒店
- 每个商户可以管理自己的酒店

## 目录结构

```
Hotel/
├── app/
│   ├── Adapters/
│   │   └── RoomTypePurchasableAdapter.php  # 房型可购买项适配器
│   ├── Console/
│   │   └── Commands/
│   │       ├── Install.php
│   │       └── Uninstall.php
│   ├── Extensions/
│   │   └── HotelMemberExtension.php        # 会员中心扩展
│   ├── Http/
│   │   └── Controllers/
│   │       ├── Admin/                      # 平台后台
│   │       ├── Merchant/                   # 商户后台
│   │       ├── BookingController.php       # 前台预订
│   │       ├── HotelController.php         # 前台酒店
│   │       └── RoomTypeController.php      # 前台房型
│   ├── Models/
│   │   ├── Booking.php                     # 预订模型
│   │   ├── Hotel.php                       # 酒店模型
│   │   ├── RoomPrice.php                   # 价格日历模型
│   │   └── RoomType.php                    # 房型模型
│   ├── Providers/
│   │   ├── HotelServiceProvider.php
│   │   └── RouteServiceProvider.php
│   └── Services/
│       ├── HotelFulfillment.php            # 订单履约服务
│       └── HotelPriceCalculator.php        # 价格计算服务
├── config/
├── database/migrations/
├── routes/
└── module.json
```

## 数据模型

### Hotel（酒店）

**表名**: `hotels`

**关键字段**:
- `merchant_id`: 商户 ID（NULL = 平台级）
- `name`: 酒店名称
- `slug`: URL 别名
- `star_rating`: 星级（1-5）
- `description`: 描述
- `cover`: 封面图
- `images`: 图片集（JSON）
- `province/city/district`: 省市区
- `address`: 详细地址
- `latitude/longitude`: 经纬度（decimal(10,7)）
- `phone`: 联系电话
- `check_in_time`: 入住时间（如 "14:00"）
- `check_out_time`: 退房时间（如 "12:00"）
- `facilities`: 设施列表（JSON，如 ["WiFi", "停车场"]）
- `policies`: 政策列表（JSON，如 ["禁止吸烟"]）
- `min_price`: 最低价格（decimal(10,2)）
- `room_count`: 房型数量
- `order_count`: 订单数量
- `rating`: 评分（decimal(3,2)）
- `review_count`: 评价数量
- `is_active`: 是否启用
- `is_recommend`: 是否推荐

**关联关系**:
- `belongsTo`: Merchant（商户）
- `hasMany`: RoomType（房型）
- `hasMany`: Booking（预订）

**Scope 方法**:
- `active()`: 启用的酒店
- `recommend()`: 推荐酒店
- `ordered()`: 按排序字段排序
- `byCity($city)`: 按城市查询
- `platform()`: 平台级酒店
- `byMerchant($merchantId)`: 商户的酒店

**计算属性**:
- `full_address`: 完整地址（省+市+区+详细地址）

**业务方法**:
- `updateMinPrice()`: 更新最低价格（从房型中计算）
- `updateRoomCount()`: 更新房型数量

**特性**: 软删除（SoftDeletes）

### RoomType（房型）

**表名**: `hotel_room_types`

**关键字段**:
- `hotel_id`: 酒店 ID
- `name`: 房型名称
- `slug`: URL 别名
- `description`: 描述
- `cover`: 封面图
- `images`: 图片集（JSON）
- `bed_type`: 床型（如 "大床"、"双床"）
- `bed_count`: 床数量
- `area`: 面积（平方米）
- `floor`: 楼层
- `max_guests`: 最大入住人数
- `facilities`: 设施列表（JSON）
- `base_price`: 基础价格（decimal(10,2)）
- `stock`: 库存数量
- `breakfast_included`: 是否含早餐
- `is_active`: 是否启用
- `sort`: 排序

**关联关系**:
- `belongsTo`: Hotel（酒店）
- `hasMany`: RoomPrice（价格日历）
- `hasMany`: Booking（预订）

**Scope 方法**:
- `active()`: 启用的房型
- `ordered()`: 按排序字段排序

**业务方法**:
- `getPriceForDate($date)`: 获取指定日期的价格（优先使用价格日历，否则使用基础价格）
- `getStockForDate($date)`: 获取指定日期的库存
- `checkAvailability($checkIn, $checkOut, $roomCount)`: 检查日期范围内是否有足够库存
- `calculateTotalPrice($checkIn, $checkOut, $roomCount)`: 计算总价（累加每天的价格）

**特性**: 软删除（SoftDeletes）

### RoomPrice（价格日历）

**表名**: `hotel_room_prices`

**关键字段**:
- `room_type_id`: 房型 ID
- `date`: 日期（date 类型）
- `price`: 价格（decimal(10,2)）
- `stock`: 库存
- `price_type`: 价格类型（normal/special/holiday）

**关联关系**:
- `belongsTo`: RoomType（房型）

**Scope 方法**:
- `forDateRange($start, $end)`: 查询日期范围
- `byPriceType($type)`: 按价格类型查询

**用途**: 
- 为特定日期设置特殊价格（如节假日涨价）
- 按日期管理库存（每天独立库存）

### Booking（预订）

**表名**: `hotel_bookings`

**关键字段**:
- `booking_no`: 预订号（格式：HB + YmdHis + 4位随机数）
- `order_id`: 订单 ID
- `user_id`: 用户 ID
- `hotel_id`: 酒店 ID
- `room_type_id`: 房型 ID
- `check_in_date`: 入住日期（date）
- `check_out_date`: 退房日期（date）
- `nights`: 入住晚数
- `room_count`: 房间数量
- `guest_count`: 入住人数
- `guest_name`: 入住人姓名
- `guest_phone`: 入住人电话
- `guest_id_card`: 入住人身份证
- `room_price`: 房价（decimal(10,2)）
- `total_amount`: 总金额（decimal(10,2)）
- `remark`: 备注
- `status`: 状态（pending/confirmed/checked_in/checked_out/cancelled）
- `confirmed_at`: 确认时间
- `checked_in_at`: 入住时间
- `checked_out_at`: 退房时间
- `cancelled_at`: 取消时间
- `cancel_reason`: 取消原因

**关联关系**:
- `belongsTo`: Hotel（酒店）
- `belongsTo`: RoomType（房型）
- `belongsTo`: User（用户）

**Scope 方法**:
- `byUser($userId)`: 用户的预订
- `byHotel($hotelId)`: 酒店的预订
- `byStatus($status)`: 按状态查询
- `pending()`: 待确认
- `confirmed()`: 已确认
- `checkedIn()`: 已入住
- `checkedOut()`: 已退房
- `cancelled()`: 已取消

**业务方法**:
- `generateBookingNo()`: 生成预订号（静态方法）
- `confirm()`: 确认预订（pending → confirmed）
- `checkIn()`: 办理入住（confirmed → checked_in）
- `checkOut()`: 办理退房（checked_in → checked_out）
- `cancel($reason)`: 取消预订（→ cancelled）
- `canCancel()`: 是否可取消（pending/confirmed 状态）
- `canCheckIn()`: 是否可入住（confirmed 状态且入住日期为今天）

**状态流转**:
```
pending → confirmed → checked_in → checked_out
   ↓          ↓
cancelled  cancelled
```

**特性**: 软删除（SoftDeletes）

## 核心接口实现

### Purchasable 接口（可购买项）

**实现类**: `RoomTypePurchasableAdapter`  
**接口来源**: `Modules\Commerce\Contracts\Purchasable`

**构造参数**:
- `RoomType $roomType`: 房型
- `DateTimeInterface $checkIn`: 入住日期
- `DateTimeInterface $checkOut`: 退房日期
- `int $roomCount`: 房间数量（默认1）

**关键方法**:

```php
// 获取可购买项 ID（房型 ID）
getPurchasableId(): int

// 获取业务类型（返回 'hotel_room'）
getPurchasableType(): string

// 获取名称（酒店名 + 房型名）
getPurchasableName(): string

// 获取价格（计算入住期间的总价）
getPurchasablePrice(): float

// 获取图片（优先房型封面，否则酒店封面）
getPurchasableImage(): ?string

// 获取属性（用于订单项）
getPurchasableAttributes(): array

// 检查是否可购买（房型启用、酒店启用、库存充足）
checkPurchasable(int $quantity = 1): bool

// 获取商户 ID
getMerchantId(): ?int

// 获取业务类型（返回 'hotel'）
getBusinessType(): string
```

**属性结构**:

```php
[
    'hotel_id' => 1,
    'hotel_name' => '希尔顿酒店',
    'room_type_id' => 10,
    'room_type_name' => '豪华大床房',
    'check_in_date' => '2024-03-15',
    'check_out_date' => '2024-03-17',
    'nights' => 2,
    'room_count' => 1,
    'bed_type' => '大床',
    'breakfast_included' => true,
]
```

### PriceCalculator 接口（价格计算器）

**实现类**: `HotelPriceCalculator`  
**接口来源**: `Modules\Commerce\Contracts\PriceCalculator`

**关键方法**:

```php
// 计算购物车项价格
calculateItemPrice(Cart $cartItem): float

// 计算小计
calculateSubtotal(array $cartItems): float

// 计算优惠（酒店优惠券）
calculateDiscount(array $cartItems, ?string $couponCode = null): float

// 计算运费（酒店无运费，返回 0）
calculateShipping(array $cartItems, ?array $address = null): float

// 计算税费（如需要）
calculateTax(array $cartItems): float

// 计算总计
calculateTotal(array $cartItems, ?string $couponCode = null, ?array $address = null): float
```

### Fulfillable 接口（订单履约）

**实现类**: `HotelFulfillment`  
**接口来源**: `Modules\Commerce\Contracts\Fulfillable`

**关键方法**:

```php
// 履行订单（创建预订、扣减库存）
fulfill(Order $order): bool

// 取消订单（取消预订、恢复库存）
cancel(Order $order): bool

// 退款（由 Payment 模块处理）
refund(Order $order, float $amount): bool

// 获取履约状态
getStatus(Order $order): string
```

**履约流程**:

1. **支付成功后**:
   - 调用 `fulfill()` 方法
   - 创建 Booking 记录（状态为 confirmed）
   - 扣减每个入住日期的库存（`RoomPrice::decrement('stock')`）

2. **取消订单时**:
   - 调用 `cancel()` 方法
   - 更新 Booking 状态为 cancelled
   - 恢复每个入住日期的库存（`RoomPrice::increment('stock')`）

**库存扣减逻辑**:

```php
// 遍历入住日期范围（不包含退房日期）
$current = clone $checkIn;
while ($current < $checkOut) {
    RoomPrice::where('room_type_id', $roomTypeId)
        ->where('date', $current->format('Y-m-d'))
        ->decrement('stock', $roomCount);
    
    $current->modify('+1 day');
}
```

## 扩展点

### MemberExtension 接口（会员中心扩展）

**实现类**: `HotelMemberExtension`  
**接口来源**: `Modules\Member\Contracts\MemberExtension`

**扩展内容**:

1. **侧边栏菜单**:
   - 我的预订

2. **个人资料小部件**:
   - 最近预订列表（最近5条）

3. **统计数据**:
   - 待确认预订数
   - 待入住预订数
   - 入住中预订数

## 开发规范

### 1. 日期处理

**规则**: 入住日期包含，退房日期不包含

```php
// ✅ 正确：3月15日-3月17日 = 2晚
$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$nights = $checkIn->diff($checkOut)->days; // 2

// 计算价格时，只计算 3月15日 和 3月16日 的价格
$current = clone $checkIn;
while ($current < $checkOut) { // 注意是 < 不是 <=
    $total += $roomType->getPriceForDate($current);
    $current->modify('+1 day');
}
```

### 2. 库存管理

**规则**: 库存按日期独立管理

```php
// ✅ 正确：检查每个日期的库存
public function checkAvailability($checkIn, $checkOut, $roomCount): bool
{
    $current = clone $checkIn;
    while ($current < $checkOut) {
        if ($this->getStockForDate($current) < $roomCount) {
            return false; // 任意一天库存不足则不可预订
        }
        $current->modify('+1 day');
    }
    return true;
}
```

**库存优先级**:
1. 优先使用 `RoomPrice` 表中的库存
2. 如果没有设置价格日历，使用 `RoomType` 的 `stock` 字段

### 3. 价格计算

**规则**: 累加每天的价格

```php
// ✅ 正确：按日期累加价格
public function calculateTotalPrice($checkIn, $checkOut, $roomCount): float
{
    $total = 0;
    $current = clone $checkIn;
    while ($current < $checkOut) {
        $total += $this->getPriceForDate($current) * $roomCount;
        $current->modify('+1 day');
    }
    return $total;
}
```

**价格优先级**:
1. 优先使用 `RoomPrice` 表中的价格
2. 如果没有设置价格日历，使用 `RoomType` 的 `base_price` 字段

### 4. 预订号生成

**格式**: `HB + YmdHis + 4位随机数`

```php
// 示例：HB202403151430001234
public static function generateBookingNo(): string
{
    return 'HB' . date('YmdHis') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}
```

### 5. 状态流转验证

**规则**: 严格验证状态流转

```php
// ✅ 正确：验证当前状态
public function confirm(): bool
{
    if ($this->status !== 'pending') {
        return false; // 只有待确认状态才能确认
    }
    
    return $this->update([
        'status' => 'confirmed',
        'confirmed_at' => now(),
    ]);
}

// ✅ 正确：验证入住条件
public function canCheckIn(): bool
{
    return $this->status === 'confirmed' 
        && $this->check_in_date->isToday();
}
```

## 依赖关系

### 依赖的模块

1. **Commerce 模块**（必需）
   - 订单管理
   - 支付处理
   - 购物车
   - 商户管理
   - 接口：`Purchasable`, `PriceCalculator`, `Fulfillable`

2. **Payment 模块**（必需）
   - 支付处理
   - 退款处理

3. **Review 模块**（可选）
   - 酒店评价
   - 评分统计

4. **Member 模块**（可选）
   - 会员中心扩展
   - 接口：`MemberExtension`

## 数据库关系图

```
┌─────────────┐
│  Merchant   │
└──────┬──────┘
       │
       │
┌──────▼──────┐
│    Hotel    │
└──────┬──────┘
       │
       │
┌──────▼──────┐
│  RoomType   │
└──────┬──────┘
       │
       ├─────────────┐
       │             │
┌──────▼──────┐ ┌───▼────────┐
│  RoomPrice  │ │  Booking   │
└─────────────┘ └────────────┘
```

## 常见任务

### 批量设置价格日历

```php
// 设置一个月的价格
$roomType = RoomType::find(1);
$startDate = new DateTime('2024-03-01');
$endDate = new DateTime('2024-03-31');
$current = clone $startDate;

while ($current <= $endDate) {
    // 周末涨价
    $isWeekend = in_array($current->format('N'), [6, 7]);
    $price = $isWeekend ? 799.00 : 599.00;
    
    RoomPrice::updateOrCreate(
        [
            'room_type_id' => $roomType->id,
            'date' => $current->format('Y-m-d'),
        ],
        [
            'price' => $price,
            'stock' => 10,
            'price_type' => $isWeekend ? 'weekend' : 'normal',
        ]
    );
    
    $current->modify('+1 day');
}
```

### 查询可用房型

```php
// 查询指定日期范围内可用的房型
$hotel = Hotel::find(1);
$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$roomCount = 2;

$availableRooms = $hotel->roomTypes()
    ->active()
    ->get()
    ->filter(function ($roomType) use ($checkIn, $checkOut, $roomCount) {
        return $roomType->checkAvailability($checkIn, $checkOut, $roomCount);
    })
    ->map(function ($roomType) use ($checkIn, $checkOut, $roomCount) {
        return [
            'room_type' => $roomType,
            'total_price' => $roomType->calculateTotalPrice($checkIn, $checkOut, $roomCount),
        ];
    });
```

### 处理预订取消

```php
// 取消预订并恢复库存
$booking = Booking::find($bookingId);

if ($booking->canCancel()) {
    // 计算退款金额（根据取消政策）
    $refundAmount = $this->calculateRefund($booking);
    
    // 取消预订
    $booking->cancel('用户主动取消');
    
    // 恢复库存（由 HotelFulfillment 处理）
    $fulfillment = new HotelFulfillment();
    $fulfillment->cancel($booking->order);
    
    // 处理退款
    // ...
}
```

## 测试建议

1. **日期计算测试**: 测试各种日期范围的价格和库存计算
2. **库存并发测试**: 模拟多个用户同时预订同一房型
3. **状态流转测试**: 测试预订状态的完整流程
4. **价格日历测试**: 测试特殊日期的价格覆盖
5. **取消政策测试**: 测试不同时间取消的退款计算

## 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

### 配置文件

`config/hotel.php`

### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

### 环境变量

| 变量名 | 说明 |
|--------|------|
| HOTEL_MERCHANT_MODEL | 自定义商户模型类 |

### 可配置关联的模型

以下模型的 `merchant()` 关联通过 `config()` 配置，支持自定义商户模型：

- `Hotel` - 酒店模型的 merchant() 关联可配置

### 配置示例

在 `.env` 文件中自定义商户模型：

```env
HOTEL_MERCHANT_MODEL=App\Models\CustomMerchant
```

或在 `config/hotel.php` 中直接配置：

```php
return [
    'models' => [
        'merchant' => \App\Models\CustomMerchant::class,
    ],
];
```

### 自定义模型要求

自定义的商户模型需要满足以下要求：

1. 实现与 `Modules\Commerce\Models\Merchant` 相同的接口
2. 包含必要的字段：`id`, `name` 等
3. 提供与酒店的反向关联关系
