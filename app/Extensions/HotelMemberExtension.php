<?php

namespace Modules\Hotel\Extensions;

use Modules\Member\Contracts\MemberExtension;
use Modules\Hotel\Models\Booking;

class HotelMemberExtension implements MemberExtension
{
    public function getIdentifier(): string
    {
        return 'hotel';
    }

    public function getSidebarMenus(): array
    {
        return [
            ['label' => '我的预订', 'url' => '/member/bookings', 'icon' => '🏨', 'order' => 15],
        ];
    }

    public function getProfileWidgets($member): array
    {
        if (!$member) {
            return [];
        }

        return [
            [
                'title' => '最近预订',
                'view' => 'hotel::widgets.recent-bookings',
                'data' => [
                    'bookings' => Booking::where('user_id', $member->id)
                        ->with(['hotel', 'roomType'])
                        ->orderByDesc('created_at')
                        ->limit(5)
                        ->get(),
                ],
                'order' => 15,
            ],
        ];
    }

    public function getStatistics($member): array
    {
        if (!$member) {
            return [];
        }

        $pendingCount = Booking::where('user_id', $member->id)
            ->where('status', 'pending')
            ->count();

        $confirmedCount = Booking::where('user_id', $member->id)
            ->where('status', 'confirmed')
            ->count();

        $checkedInCount = Booking::where('user_id', $member->id)
            ->where('status', 'checked_in')
            ->count();

        return [
            ['label' => '待确认', 'value' => $pendingCount, 'url' => '/member/bookings?status=pending', 'order' => 15],
            ['label' => '待入住', 'value' => $confirmedCount, 'url' => '/member/bookings?status=confirmed', 'order' => 16],
            ['label' => '入住中', 'value' => $checkedInCount, 'url' => '/member/bookings?status=checked_in', 'order' => 17],
        ];
    }
}
