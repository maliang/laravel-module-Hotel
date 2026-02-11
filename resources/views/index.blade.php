@extends('layouts.app')

@section('title', '酒店预订')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- 推荐酒店 -->
    @if($recommendHotels->isNotEmpty())
    <section class="mb-12">
        <h2 class="text-2xl font-bold mb-6">推荐酒店</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($recommendHotels as $hotel)
            <a href="{{ route('hotel.show', $hotel->slug) }}" class="block bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                @if($hotel->cover)
                <img src="{{ $hotel->cover }}" alt="{{ $hotel->name }}" class="w-full h-48 object-cover">
                @else
                <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                    <span class="text-gray-400">暂无图片</span>
                </div>
                @endif
                <div class="p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-lg font-semibold">{{ $hotel->name }}</h3>
                        @if($hotel->star_rating)
                        <span class="text-yellow-500 text-sm">{{ $hotel->star_rating }}</span>
                        @endif
                    </div>
                    <p class="text-gray-500 text-sm mb-2">{{ $hotel->city }} {{ $hotel->district }}</p>
                    <div class="flex items-center justify-between">
                        <span class="text-orange-500 font-bold">¥{{ $hotel->min_price }}<span class="text-gray-400 text-sm font-normal">起</span></span>
                        @if($hotel->rating > 0)
                        <span class="text-blue-500">{{ $hotel->rating }}分</span>
                        @endif
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </section>
    @endif

    <!-- 全部酒店 -->
    <section>
        <h2 class="text-2xl font-bold mb-6">全部酒店</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @forelse($hotels as $hotel)
            <a href="{{ route('hotel.show', $hotel->slug) }}" class="block bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                @if($hotel->cover)
                <img src="{{ $hotel->cover }}" alt="{{ $hotel->name }}" class="w-full h-40 object-cover">
                @else
                <div class="w-full h-40 bg-gray-200 flex items-center justify-center">
                    <span class="text-gray-400">暂无图片</span>
                </div>
                @endif
                <div class="p-4">
                    <h3 class="text-lg font-semibold mb-1 truncate">{{ $hotel->name }}</h3>
                    <p class="text-gray-500 text-sm mb-2">{{ $hotel->city }} {{ $hotel->district }}</p>
                    <div class="flex items-center justify-between">
                        <span class="text-orange-500 font-bold">¥{{ $hotel->min_price }}<span class="text-gray-400 text-sm font-normal">起</span></span>
                        <span class="text-gray-400 text-sm">{{ $hotel->room_count }}种房型</span>
                    </div>
                </div>
            </a>
            @empty
            <div class="col-span-full text-center py-12 text-gray-500">
                暂无酒店
            </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $hotels->links() }}
        </div>
    </section>
</div>
@endsection
