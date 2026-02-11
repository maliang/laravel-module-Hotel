@extends('layouts.app')

@section('title', '预订详情 - ' . $booking->booking_no)

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">预订详情</h1>

    @if(session('success'))
    <div class="bg-green-50 text-green-600 p-4 rounded-lg mb-6">
        {{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <!-- 状态栏 -->
        <div class="px-6 py-4 {{ [
            'pending' => 'bg-yellow-50',
            'confirmed' => 'bg-blue-50',
            'checked_in' => 'bg-green-50',
            'checked_out' => 'bg-gray-50',
            'cancelled' => 'bg-red-50',
        ][$booking->status] }}">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-lg font-semibold {{ [
                        'pending' => 'text-yellow-700',
                        'confirmed' => 'text-blue-700',
                        'checked_in' => 'text-green-700',
                        'checked_out' => 'text-gray-700',
                        'cancelled' => 'text-red-700',
                    ][$booking->status] }}">
                        {{ [
                            'pending' => '待确认',
                            'confirmed' => '已确认',
                            'checked_in' => '已入住',
                            'checked_out' => '已退房',
                            'cancelled' => '已取消',
                        ][$booking->status] }}
                    </span>
                    <p class="text-gray-500 text-sm mt-1">预订单号：{{ $booking->booking_no }}</p>
                </div>
                @if($booking->canCancel())
                <form action="{{ route('hotel.booking.cancel', $booking->booking_no) }}" method="POST" onsubmit="return confirm('确定要取消预订吗？')">
                    @csrf
                    <button type="submit" class="text-red-500 hover:text-red-700">取消预订</button>
                </form>
                @endif
            </div>
        </div>

        <!-- 酒店信息 -->
        <div class="p-6 border-b">
            <h2 class="text-lg font-semibold mb-4">酒店信息</h2>
            <div class="flex">
                @if($booking->hotel->cover)
                <img src="{{ $booking->hotel->cover }}" alt="{{ $booking->hotel->name }}" class="w-24 h-24 object-cover rounded-lg">
                @endif
                <div class="ml-4">
                    <h3 class="font-semibold">{{ $booking->hotel->name }}</h3>
                    <p class="text-gray-500 text-sm">{{ $booking->roomType->name }}</p>
                    <p class="text-gray-500 text-sm">{{ $booking->hotel->full_address }}</p>
                </div>
            </div>
        </div>

        <!-- 入住信息 -->
        <div class="p-6 border-b">
            <h2 class="text-lg font-semibold mb-4">入住信息</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <span class="text-gray-500">入住日期</span>
                    <p class="font-medium">{{ $booking->check_in_date->format('Y-m-d') }}</p>
                </div>
                <div>
                    <span class="text-gray-500">退房日期</span>
                    <p class="font-medium">{{ $booking->check_out_date->format('Y-m-d') }}</p>
                </div>
                <div>
                    <span class="text-gray-500">入住晚数</span>
                    <p class="font-medium">{{ $booking->nights }}晚</p>
                </div>
                <div>
                    <span class="text-gray-500">房间数量</span>
                    <p class="font-medium">{{ $booking->room_count }}间</p>
                </div>
            </div>
        </div>

        <!-- 入住人信息 -->
        <div class="p-6 border-b">
            <h2 class="text-lg font-semibold mb-4">入住人信息</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-gray-500">姓名</span>
                    <p class="font-medium">{{ $booking->guest_name }}</p>
                </div>
                <div>
                    <span class="text-gray-500">电话</span>
                    <p class="font-medium">{{ $booking->guest_phone }}</p>
                </div>
                <div>
                    <span class="text-gray-500">入住人数</span>
                    <p class="font-medium">{{ $booking->guest_count }}人</p>
                </div>
            </div>
            @if($booking->remark)
            <div class="mt-4">
                <span class="text-gray-500 text-sm">备注</span>
                <p class="text-sm">{{ $booking->remark }}</p>
            </div>
            @endif
        </div>

        <!-- 费用信息 -->
        <div class="p-6">
            <h2 class="text-lg font-semibold mb-4">费用信息</h2>
            <div class="flex justify-between items-center">
                <span class="text-gray-700">总金额</span>
                <span class="text-orange-500 text-2xl font-bold">¥{{ number_format($booking->total_amount, 2) }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
