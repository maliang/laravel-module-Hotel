@extends('layouts.app')

@section('title', '确认预订 - ' . $hotel->name)

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">确认预订</h1>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- 预订表单 -->
        <div class="lg:col-span-2">
            <form action="{{ route('hotel.booking.store') }}" method="POST" class="bg-white rounded-lg shadow-md p-6">
                @csrf
                <input type="hidden" name="hotel_id" value="{{ $hotel->id }}">
                <input type="hidden" name="room_type_id" value="{{ $roomType->id }}">
                <input type="hidden" name="check_in" value="{{ $checkIn->format('Y-m-d') }}">
                <input type="hidden" name="check_out" value="{{ $checkOut->format('Y-m-d') }}">
                <input type="hidden" name="room_count" value="{{ $roomCount }}">

                <h2 class="text-lg font-semibold mb-4">入住信息</h2>

                @if($errors->any())
                <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-4">
                    @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                    @endforeach
                </div>
                @endif

                <div class="space-y-4">
                    <div>
                        <label class="block text-gray-700 mb-2">入住人姓名 <span class="text-red-500">*</span></label>
                        <input type="text" name="guest_name" value="{{ old('guest_name') }}" required
                               class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-gray-700 mb-2">联系电话 <span class="text-red-500">*</span></label>
                        <input type="tel" name="guest_phone" value="{{ old('guest_phone') }}" required
                               class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-gray-700 mb-2">身份证号</label>
                        <input type="text" name="guest_id_card" value="{{ old('guest_id_card') }}"
                               class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-gray-700 mb-2">入住人数</label>
                        <input type="number" name="guest_count" value="{{ old('guest_count', 1) }}" min="1" max="{{ $roomType->max_guests * $roomCount }}"
                               class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div>
                        <label class="block text-gray-700 mb-2">备注</label>
                        <textarea name="remark" rows="3"
                                  class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-orange-500">{{ old('remark') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="w-full bg-orange-500 text-white py-3 rounded-lg mt-6 hover:bg-orange-600 transition font-semibold">
                    提交预订
                </button>
            </form>
        </div>

        <!-- 预订信息 -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                <h2 class="text-lg font-semibold mb-4">预订详情</h2>

                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">酒店</span>
                        <span class="font-medium">{{ $hotel->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">房型</span>
                        <span class="font-medium">{{ $roomType->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">入住日期</span>
                        <span class="font-medium">{{ $checkIn->format('Y-m-d') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">退房日期</span>
                        <span class="font-medium">{{ $checkOut->format('Y-m-d') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">入住晚数</span>
                        <span class="font-medium">{{ $nights }}晚</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">房间数量</span>
                        <span class="font-medium">{{ $roomCount }}间</span>
                    </div>
                </div>

                <div class="border-t mt-4 pt-4">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-700 font-medium">总价</span>
                        <span class="text-orange-500 text-2xl font-bold">¥{{ number_format($totalPrice, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
