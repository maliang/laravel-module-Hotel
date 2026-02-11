# Hotel 模块 - Claude 开发指令

## 工作流偏好

### 1. 阅读优先原则

在修改代码前，**必须先阅读**以下文件：

```bash
# 理解模块结构
cat Modules/Hotel/module.json
cat Modules/Hotel/AGENTS.md

# 理解数据模型
cat Modules/Hotel/app/Models/Hotel.php
cat Modules/Hotel/app/Models/RoomType.php
cat Modules/Hotel/app/Models/RoomPrice.php
cat Modules/Hotel/app/Models/Booking.php

# 理解适配器实现
cat Modules/Hotel/app/Adapters/RoomTypePurchasableAdapter.php

# 理解服务层
cat Modules/Hotel/app/Services/HotelFulfillment.php
cat Modules/Hotel/app/Services/HotelPriceCalculator.php
```

### 2. 测试驱动开发

修改功能时的顺序：

1. **先读测试**（如果存在）
2. **理解预期行为**
3. **修改实现代码**
4. **运行测试验证**

```bash
# 查找相关测试
find Modules/Hotel/tests -name "*Test.php"

# 运行测试
php artisan test --filter=Hotel
```

### 3. 数据库迁移

添加字段或修改表结构：

```bash
# 创建迁移
php artisan make:migration add_field_to_hotels --path=Modules/Hotel/database/migrations

# 运行迁移
php artisan migrate --path=Modules/Hotel/database/migrations

# 回滚
php artisan migrate:rollback --path=Modules/Hotel/database/migrations
```

## 特定约束

### 1. 不要自动提交代码

**禁止**在未经用户明确要求的情况下执行：

```bash
# ❌ 不要自动执行
git add .
git commit -m "..."
git push
```

### 2. 日期处理规范

**强制规则**: 入住日期包含，退房日期不包含

```php
// ✅ 正确：3月15日-3月17日 = 2晚
$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$nights = $checkIn->diff($checkOut)->days; // 2

// 遍历日期时使用 < 而不是 <=
$current = clone $checkIn;
while ($current < $checkOut) { // 不包含退房日期
    // 处理当前日期
    $current->modify('+1 day');
}

// ❌ 错误：使用 <= 会多计算一天
while ($current <= $checkOut) { // 错误！
    $current->modify('+1 day');
}
```

### 3. 库存操作必须按日期

**规则**: 库存按日期独立管理

```php
// ✅ 正确：扣减每个入住日期的库存
$current = clone $checkIn;
while ($current < $checkOut) {
    RoomPrice::where('room_type_id', $roomTypeId)
        ->where('date', $current->format('Y-m-d'))
        ->decrement('stock', $roomCount);
    
    $current->modify('+1 day');
}

// ❌ 错误：直接扣减房型库存（不支持按日期管理）
$roomType->decrement('stock', $roomCount);
```

### 4. 价格计算规范

**规则**: 累加每天的价格

```php
// ✅ 正确：按日期累加价格
$total = 0;
$current = clone $checkIn;
while ($current < $checkOut) {
    $total += $roomType->getPriceForDate($current) * $roomCount;
    $current->modify('+1 day');
}

// ❌ 错误：简单乘以天数（忽略了每天价格可能不同）
$total = $roomType->base_price * $nights * $roomCount;
```

### 5. 状态流转验证

**规则**: 严格验证状态流转

```php
// ✅ 正确：验证当前状态
public function confirm(): bool
{
    if ($this->status !== 'pending') {
        return false;
    }
    
    return $this->update([
        'status' => 'confirmed',
        'confirmed_at' => now(),
    ]);
}

// ❌ 错误：不验证状态直接更新
public function confirm(): bool
{
    return $this->update(['status' => 'confirmed']);
}
```

### 6. 预订号格式

**格式**: `HB + YmdHis + 4位随机数`

```php
// ✅ 正确
$bookingNo = 'HB' . date('YmdHis') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
// 示例：HB202403151430001234

// ❌ 错误：格式不统一
$bookingNo = 'BOOKING-' . time();
```

## 常用命令

### 开发命令

```bash
# 安装模块
php artisan hotel:install

# 卸载模块
php artisan hotel:uninstall

# 清除缓存
php artisan cache:clear
php artisan config:clear
php artisan route:clear

# 重新加载模块
php artisan module:enable Hotel
php artisan module:disable Hotel
```

### 数据库命令

```bash
# 运行迁移
php artisan migrate --path=Modules/Hotel/database/migrations

# 回滚迁移
php artisan migrate:rollback --path=Modules/Hotel/database/migrations

# 查看迁移状态
php artisan migrate:status
```

### 调试命令

```bash
# 查看路由
php artisan route:list | grep hotel

# 进入 Tinker 调试
php artisan tinker
>>> $hotel = \Modules\Hotel\Models\Hotel::first();
>>> $hotel->roomTypes;
>>> $roomType = $hotel->roomTypes->first();
>>> $roomType->getPriceForDate(new DateTime('2024-03-15'));
```

### 批量设置价格日历

```bash
# 进入 Tinker
php artisan tinker

# 批量设置一个月的价格
>>> $roomType = \Modules\Hotel\Models\RoomType::find(1);
>>> $start = new DateTime('2024-03-01');
>>> $end = new DateTime('2024-03-31');
>>> $current = clone $start;
>>> while ($current <= $end) {
...     $isWeekend = in_array($current->format('N'), [6, 7]);
...     $price = $isWeekend ? 799 : 599;
...     \Modules\Hotel\Models\RoomPrice::updateOrCreate(
...         ['room_type_id' => $roomType->id, 'date' => $current->format('Y-m-d')],
...         ['price' => $price, 'stock' => 10, 'price_type' => $isWeekend ? 'weekend' : 'normal']
...     );
...     $current->modify('+1 day');
... }
```

## 代码风格

### 1. 命名规范

```php
// 模型：单数，PascalCase
class Hotel extends Model {}
class RoomType extends Model {}
class Booking extends Model {}

// 表名：复数或描述性，snake_case
protected $table = 'hotels';
protected $table = 'hotel_room_types';
protected $table = 'hotel_bookings';

// 方法：camelCase
public function checkAvailability(): bool {}
public function calculateTotalPrice(): float {}

// 变量：camelCase
$checkInDate = '2024-03-15';
$roomCount = 2;
```

### 2. 类型声明

**强制使用类型声明**：

```php
// ✅ 正确：声明参数和返回类型
public function checkAvailability(
    \DateTimeInterface $checkIn,
    \DateTimeInterface $checkOut,
    int $roomCount = 1
): bool {
    // ...
}

// ❌ 错误：缺少类型声明
public function checkAvailability($checkIn, $checkOut, $roomCount = 1)
{
    // ...
}
```

### 3. 日期类型使用

**优先使用 DateTimeInterface**：

```php
// ✅ 正确：使用接口类型
public function getPriceForDate(\DateTimeInterface $date): float
{
    // ...
}

// ✅ 正确：使用 Carbon（实现了 DateTimeInterface）
use Carbon\Carbon;
$date = Carbon::parse('2024-03-15');

// ❌ 错误：使用字符串
public function getPriceForDate(string $date): float
{
    // ...
}
```

### 4. 文档注释

**关键方法必须添加注释**：

```php
/**
 * 检查指定日期范围内是否有足够库存
 * 
 * 遍历入住日期范围（不包含退房日期），检查每天的库存
 * 
 * @param \DateTimeInterface $checkIn 入住日期
 * @param \DateTimeInterface $checkOut 退房日期
 * @param int $roomCount 房间数量
 * @return bool 是否有足够库存
 */
public function checkAvailability(
    \DateTimeInterface $checkIn,
    \DateTimeInterface $checkOut,
    int $roomCount = 1
): bool {
    // ...
}
```

### 5. 异常处理

```php
// ✅ 正确：抛出有意义的异常
if (!$this->is_active) {
    throw new \Exception('房型已下架');
}

if (!$this->hotel->is_active) {
    throw new \Exception('酒店已下架');
}

// ✅ 正确：返回布尔值
public function canCancel(): bool
{
    return in_array($this->status, ['pending', 'confirmed']);
}
```

## 集成测试检查清单

修改代码后，必须验证以下集成点：

### 1. Commerce 模块集成

```php
// 测试 Purchasable 适配器
$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$purchasable = new RoomTypePurchasableAdapter($roomType, $checkIn, $checkOut, 1);
$canPurchase = $purchasable->checkPurchasable(1);
$price = $purchasable->getPurchasablePrice();

// 测试价格计算器
$calculator = new HotelPriceCalculator();
$total = $calculator->calculateTotal($cartItems);

// 测试订单履约
$fulfillment = new HotelFulfillment();
$fulfillment->fulfill($order);
```

### 2. Member 模块集成

```php
// 测试会员扩展
$extension = new HotelMemberExtension();
$menus = $extension->getSidebarMenus();
$widgets = $extension->getProfileWidgets($member);
$stats = $extension->getStatistics($member);
```

### 3. 数据一致性

```bash
# 检查外键约束
# 检查 merchant_id 是否存在
# 检查 hotel_id 是否存在
# 检查 room_type_id 是否存在
```

## 性能优化建议

### 1. 预加载关联

```php
// ✅ 正确：预加载关联
$hotels = Hotel::with(['roomTypes', 'roomTypes.prices'])
    ->active()
    ->paginate(20);

// ❌ 错误：N+1 查询问题
$hotels = Hotel::active()->paginate(20);
foreach ($hotels as $hotel) {
    foreach ($hotel->roomTypes as $roomType) {
        echo $roomType->prices->count(); // 每次都查询数据库
    }
}
```

### 2. 价格日历查询优化

```php
// ✅ 正确：一次查询获取日期范围内的所有价格
$prices = RoomPrice::where('room_type_id', $roomTypeId)
    ->whereBetween('date', [$checkIn->format('Y-m-d'), $checkOut->format('Y-m-d')])
    ->get()
    ->keyBy('date');

$current = clone $checkIn;
while ($current < $checkOut) {
    $dateStr = $current->format('Y-m-d');
    $price = $prices[$dateStr]->price ?? $roomType->base_price;
    $total += $price;
    $current->modify('+1 day');
}

// ❌ 错误：每个日期都查询一次数据库
$current = clone $checkIn;
while ($current < $checkOut) {
    $price = RoomPrice::where('room_type_id', $roomTypeId)
        ->where('date', $current->format('Y-m-d'))
        ->first();
    $current->modify('+1 day');
}
```

### 3. 缓存使用

```php
// 缓存热门酒店
$hotHotels = Cache::remember('hotel.hot_hotels', 1800, function () {
    return Hotel::recommend()->active()->limit(10)->get();
});

// 缓存城市列表
$cities = Cache::remember('hotel.cities', 3600, function () {
    return Hotel::active()->distinct()->pluck('city');
});
```

## 安全注意事项

### 1. 权限检查

```php
// 控制器中必须检查权限
public function update(Request $request, $id)
{
    $hotel = Hotel::findOrFail($id);
    
    // 检查是否是酒店所属商户
    if ($hotel->merchant_id !== auth()->user()->merchant_id) {
        abort(403, '无权操作');
    }
    
    // ...
}
```

### 2. 输入验证

```php
// 必须验证所有输入
$validated = $request->validate([
    'hotel_id' => 'required|exists:hotels,id',
    'room_type_id' => 'required|exists:hotel_room_types,id',
    'check_in_date' => 'required|date|after:today',
    'check_out_date' => 'required|date|after:check_in_date',
    'room_count' => 'required|integer|min:1|max:10',
    'guest_name' => 'required|string|max:50',
    'guest_phone' => 'required|string|max:20',
]);
```

### 3. 库存并发控制

```php
// ✅ 正确：使用数据库事务和行锁
DB::transaction(function () use ($roomTypeId, $checkIn, $checkOut, $roomCount) {
    $current = clone $checkIn;
    while ($current < $checkOut) {
        $affected = RoomPrice::where('room_type_id', $roomTypeId)
            ->where('date', $current->format('Y-m-d'))
            ->where('stock', '>=', $roomCount)
            ->lockForUpdate()
            ->decrement('stock', $roomCount);
        
        if ($affected === 0) {
            throw new \Exception('库存不足');
        }
        
        $current->modify('+1 day');
    }
});
```

## 故障排查

### 常见问题

1. **价格计算错误**
   - 检查是否正确遍历日期范围（不包含退房日期）
   - 检查价格日历是否正确设置
   - 检查是否使用了正确的价格优先级

2. **库存扣减失败**
   - 检查是否按日期扣减库存
   - 检查是否使用了数据库事务
   - 检查日期范围是否正确

3. **预订状态错误**
   - 检查状态流转是否验证了当前状态
   - 检查是否使用了正确的状态常量

4. **日期计算错误**
   - 检查是否使用了 `<` 而不是 `<=`
   - 检查是否正确 clone 了日期对象
   - 检查时区设置是否正确

### 日志查看

```bash
# 查看应用日志
tail -f storage/logs/laravel.log

# 查看 SQL 查询日志
# 在 .env 中设置
DB_LOG_QUERIES=true
```

### 调试技巧

```php
// 调试日期范围
$checkIn = new DateTime('2024-03-15');
$checkOut = new DateTime('2024-03-17');
$current = clone $checkIn;

echo "入住日期: {$checkIn->format('Y-m-d')}\n";
echo "退房日期: {$checkOut->format('Y-m-d')}\n";
echo "入住晚数: " . $checkIn->diff($checkOut)->days . "\n";
echo "计算价格的日期:\n";

while ($current < $checkOut) {
    echo "  - {$current->format('Y-m-d')}\n";
    $current->modify('+1 day');
}
```

## 业务规则

### 1. 取消政策

```php
// 根据入住日期计算退款金额
public function calculateRefund(Booking $booking): float
{
    $now = now();
    $checkIn = $booking->check_in_date;
    $daysBeforeCheckIn = $now->diffInDays($checkIn, false);
    
    // 入住前1天以上：全额退款
    if ($daysBeforeCheckIn >= 1) {
        return $booking->total_amount;
    }
    
    // 入住前1天以内：扣除50%
    if ($daysBeforeCheckIn >= 0) {
        return $booking->total_amount * 0.5;
    }
    
    // 已入住：不可退款
    return 0;
}
```

### 2. 价格类型

- `normal`: 正常价格
- `special`: 特价
- `weekend`: 周末价格
- `holiday`: 节假日价格

### 3. 预订限制

- 提前预订天数：最多180天
- 最少入住晚数：1晚
- 最多预订房间数：10间
