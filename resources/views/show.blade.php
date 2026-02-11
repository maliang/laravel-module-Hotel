@extends('layouts.app')

@section('title', $hotel->name)

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- 酒店信息 -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-8">
        <div class="md:flex">
            @if($hotel->cover)
            <div class="md:w-1/3">
                <img src="{{ $hotel->cover }}" alt="{{ $hotel->name }}" class="w-full h-64 md:h-full object-cover">
            </div>
            @endif
            <div class="p-6 md:w-2/3">
                <div class="flex items-center justify-between mb-4">
                    <h1 class="text-2xl font-bold">{{ $hotel->name }}</h1>
                    @if($hotel->star_rating)
                    <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm">{{ $hotel->star_rating }}</span>
                    @endif
                </div>

                <div class="space-y-2 text-gray-600 mb-4">
                    <p><span class="font-medium">地址：</span>{{ $hotel->full_address }}</p>
                    @if($hotel->phone)
                    <p><span class="font-medium">电话：</span>{{ $hotel->phone }}</p>
                    @endif
                    <p><span class="font-medium">入住/退房：</span>{{ $hotel->check_in_time }} / {{ $hotel->check_out_time }}</p>
                </div>

                @if($hotel->rating > 0)
                <div class="flex items-center mb-4">
                    <span class="text-2xl font-bold text-blue-500">{{ $hotel->rating }}</span>
                    <span class="text-gray-500 ml-2">{{ $hotel->review_count }}条评价</span>
                </div>
                @endif

                @if($hotel->description)
                <p class="text-gray-600">{{ $hotel->description }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- 设施服务 -->
    @if($hotel->facilities)
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-xl font-bold mb-4">设施服务</h2>
        <div class="flex flex-wrap gap-2">
            @foreach($hotel->facilities as $facility)
            <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm">{{ $facility }}</span>
            @endforeach
        </div>
    </div>
    @endif

    <!-- 房型列表 -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold mb-6">房型选择</h2>

        @forelse($hotel->roomTypes as $roomType)
        <div class="border-b last:border-b-0 py-6 first:pt-0 last:pb-0">
            <div class="md:flex">
                @if($roomType->cover)
                <div class="md:w-1/4 mb-4 md:mb-0">
                    <img src="{{ $roomType->cover }}" alt="{{ $roomType->name }}" class="w-full h-40 object-cover rounded-lg">
                </div>
                @endif
                <div class="md:flex-1 md:px-6">
                    <h3 class="text-lg font-semibold mb-2">{{ $roomType->name }}</h3>
                    <div class="text-gray-600 text-sm space-y-1 mb-4">
                        @if($roomType->bed_type)
                        <p>床型：{{ $roomType->bed_type }} x {{ $roomType->bed_count }}</p>
                        @endif
                        @if($roomType->area)
                        <p>面积：{{ $roomType->area }}㎡</p>
                        @endif
                        <p>最多入住：{{ $roomType->max_guests }}人</p>
                        @if($roomType->breakfast_included)
                        <p class="text-green-600">含早餐</p>
                        @endif
                    </div>
                    @if($roomType->facilities)
                    <div class="flex flex-wrap gap-1">
                        @foreach(array_slice($roomType->facilities, 0, 5) as $facility)
                        <span class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs">{{ $facility }}</span>
                        @endforeach
                    </div>
                    @endif
                </div>
                <div class="md:w-1/4 md:text-right mt-4 md:mt-0">
                    <div class="text-orange-500 text-2xl font-bold mb-2">¥{{ $roomType->base_price }}</div>
                    <p class="text-gray-400 text-sm mb-4">剩余 {{ $roomType->stock }} 间</p>
                    <a href="{{ route('hotel.booking.create', ['hotel_id' => $hotel->id, 'room_type_id' => $roomType->id, 'check_in' => date('Y-m-d'), 'check_out' => date('Y-m-d', strtotime('+1 day'))]) }}"
                       class="inline-block bg-orange-500 text-white px-6 py-2 rounded-lg hover:bg-orange-600 transition">
                        预订
                    </a>
                </div>
            </div>
        </div>
        @empty
        <p class="text-gray-500 text-center py-8">暂无可预订房型</p>
        @endforelse
    </div>
</div>
@endsection
