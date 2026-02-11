<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 酒店表
        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id')->nullable()->index()->comment('商户ID');
            $table->string('name', 200)->comment('酒店名称');
            $table->string('slug', 200)->unique()->comment('URL标识');
            $table->string('star_rating', 20)->nullable()->comment('星级');
            $table->text('description')->nullable()->comment('酒店描述');
            $table->string('cover')->nullable()->comment('封面图');
            $table->json('images')->nullable()->comment('图片集');
            $table->string('province', 50)->nullable()->comment('省份');
            $table->string('city', 50)->nullable()->comment('城市');
            $table->string('district', 50)->nullable()->comment('区县');
            $table->string('address', 500)->nullable()->comment('详细地址');
            $table->decimal('latitude', 10, 7)->nullable()->comment('纬度');
            $table->decimal('longitude', 10, 7)->nullable()->comment('经度');
            $table->string('phone', 50)->nullable()->comment('联系电话');
            $table->string('check_in_time', 10)->default('14:00')->comment('入住时间');
            $table->string('check_out_time', 10)->default('12:00')->comment('退房时间');
            $table->json('facilities')->nullable()->comment('设施服务');
            $table->json('policies')->nullable()->comment('酒店政策');
            $table->decimal('min_price', 10, 2)->default(0)->comment('最低价格');
            $table->unsignedInteger('room_count')->default(0)->comment('房型数量');
            $table->unsignedInteger('order_count')->default(0)->comment('订单数量');
            $table->decimal('rating', 3, 2)->default(0)->comment('评分');
            $table->unsignedInteger('review_count')->default(0)->comment('评价数量');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->index()->comment('是否启用');
            $table->boolean('is_recommend')->default(false)->index()->comment('是否推荐');
            $table->timestamps();
            $table->softDeletes();
        });

        // 房型表
        Schema::create('hotel_room_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hotel_id')->index()->comment('酒店ID');
            $table->string('name', 200)->comment('房型名称');
            $table->string('slug', 200)->comment('URL标识');
            $table->text('description')->nullable()->comment('房型描述');
            $table->string('cover')->nullable()->comment('封面图');
            $table->json('images')->nullable()->comment('图片集');
            $table->string('bed_type', 100)->nullable()->comment('床型');
            $table->unsignedInteger('bed_count')->default(1)->comment('床数量');
            $table->unsignedInteger('area')->nullable()->comment('面积(平方米)');
            $table->unsignedInteger('floor')->nullable()->comment('楼层');
            $table->unsignedInteger('max_guests')->default(2)->comment('最大入住人数');
            $table->json('facilities')->nullable()->comment('房间设施');
            $table->decimal('base_price', 10, 2)->default(0)->comment('基础价格');
            $table->unsignedInteger('stock')->default(0)->comment('房间数量');
            $table->boolean('breakfast_included')->default(false)->comment('是否含早');
            $table->boolean('is_active')->default(true)->index()->comment('是否启用');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['hotel_id', 'slug']);
            $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
        });

        // 房型价格日历表
        Schema::create('hotel_room_prices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_type_id')->index()->comment('房型ID');
            $table->date('date')->comment('日期');
            $table->decimal('price', 10, 2)->comment('价格');
            $table->unsignedInteger('stock')->default(0)->comment('可用库存');
            $table->enum('price_type', ['normal', 'weekend', 'holiday', 'special'])->default('normal')->comment('价格类型');
            $table->timestamps();

            $table->unique(['room_type_id', 'date']);
            $table->foreign('room_type_id')->references('id')->on('hotel_room_types')->onDelete('cascade');
        });

        // 预订表
        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_no', 64)->unique()->comment('预订单号');
            $table->unsignedBigInteger('order_id')->nullable()->index()->comment('关联订单ID');
            $table->unsignedBigInteger('user_id')->index()->comment('用户ID');
            $table->unsignedBigInteger('hotel_id')->index()->comment('酒店ID');
            $table->unsignedBigInteger('room_type_id')->index()->comment('房型ID');
            $table->date('check_in_date')->comment('入住日期');
            $table->date('check_out_date')->comment('退房日期');
            $table->unsignedInteger('nights')->comment('入住晚数');
            $table->unsignedInteger('room_count')->default(1)->comment('房间数量');
            $table->unsignedInteger('guest_count')->default(1)->comment('入住人数');
            $table->string('guest_name', 100)->comment('入住人姓名');
            $table->string('guest_phone', 50)->comment('入住人电话');
            $table->string('guest_id_card', 50)->nullable()->comment('身份证号');
            $table->decimal('room_price', 10, 2)->comment('房间单价');
            $table->decimal('total_amount', 10, 2)->comment('总金额');
            $table->text('remark')->nullable()->comment('备注');
            $table->enum('status', ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'])->default('pending')->index()->comment('状态');
            $table->timestamp('confirmed_at')->nullable()->comment('确认时间');
            $table->timestamp('checked_in_at')->nullable()->comment('入住时间');
            $table->timestamp('checked_out_at')->nullable()->comment('退房时间');
            $table->timestamp('cancelled_at')->nullable()->comment('取消时间');
            $table->string('cancel_reason')->nullable()->comment('取消原因');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
            $table->foreign('room_type_id')->references('id')->on('hotel_room_types')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_bookings');
        Schema::dropIfExists('hotel_room_prices');
        Schema::dropIfExists('hotel_room_types');
        Schema::dropIfExists('hotels');
    }
};
