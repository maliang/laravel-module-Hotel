<div class="bg-white rounded-lg shadow p-4">
    <h3 class="text-lg font-semibold mb-4">{{ $title ?? '最近预订' }}</h3>

    @if($bookings->isEmpty())
    <p class="text-gray-500 text-center py-4">暂无预订记录</p>
    @else
    <div class="space-y-3">
        @foreach($bookings as $booking)
        <a href="{{ route('hotel.booking.show', $booking->booking_no) }}" class="block p-3 border rounded-lg hover:bg-gray-50 transition">
            <div class="flex justify-between items-start">
                <div>
                    <h4 class="font-medium">{{ $booking->hotel->name }}</h4>
                    <p class="text-gray-500 text-sm">{{ $booking->roomType->name }}</p>
                    <p class="text-gray-400 text-xs mt-1">
                        {{ $booking->check_in_date->format('m-d') }} ~ {{ $booking->check_out_date->format('m-d') }}
                        · {{ $booking->nights }}晚
                    </p>
                </div>
                <span class="text-xs px-2 py-1 rounded {{ [
                    'pending' => 'bg-yellow-100 text-yellow-700',
                    'confirmed' => 'bg-blue-100 text-blue-700',
                    'checked_in' => 'bg-green-100 text-green-700',
                    'checked_out' => 'bg-gray-100 text-gray-700',
                    'cancelled' => 'bg-red-100 text-red-700',
                ][$booking->status] }}">
                    {{ [
                        'pending' => '待确认',
                        'confirmed' => '已确认',
                        'checked_in' => '已入住',
                        'checked_out' => '已退房',
                        'cancelled' => '已取消',
                    ][$booking->status] }}
                </span>
            </div>
        </a>
        @endforeach
    </div>

    <a href="/member/bookings" class="block text-center text-blue-500 text-sm mt-4 hover:underline">
        查看全部预订
    </a>
    @endif
</div>
