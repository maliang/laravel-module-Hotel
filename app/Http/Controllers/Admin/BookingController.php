<?php

namespace Modules\Hotel\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Tag, DatePicker};
use Lartrix\Schema\Components\Business\{CrudPage};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Hotel;

class BookingController extends CrudController
{
    protected function getModelClass(): string
    {
        return Booking::class;
    }

    protected function getResourceName(): string
    {
        return '预订';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['hotel', 'roomType', 'user'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('booking_no', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('guest_name', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('guest_phone', 'like', "%{$request->input('keyword')}%");
            });
        }

        if ($request->filled('hotel_id')) {
            $query->where('hotel_id', $request->input('hotel_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('check_in_date')) {
            $query->whereDate('check_in_date', $request->input('check_in_date'));
        }
    }

    protected function getHotelOptions(): array
    {
        return Hotel::platform()->active()->ordered()
            ->get(['id', 'name'])
            ->map(fn($h) => ['label' => $h->name, 'value' => $h->id])
            ->toArray();
    }

    public function confirm(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);

        if (!$booking->confirm()) {
            return error('确认失败，当前状态不允许确认');
        }

        return success('确认成功');
    }

    public function checkIn(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);

        if (!$booking->checkIn()) {
            return error('入住失败，当前状态不允许入住');
        }

        return success('入住成功');
    }

    public function checkOut(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);

        if (!$booking->checkOut()) {
            return error('退房失败，当前状态不允许退房');
        }

        return success('退房成功');
    }

    protected function listUi(): array
    {
        $hotelOptions = $this->getHotelOptions();

        $statusOptions = [
            ['label' => '待确认', 'value' => 'pending'],
            ['label' => '已确认', 'value' => 'confirmed'],
            ['label' => '已入住', 'value' => 'checked_in'],
            ['label' => '已退房', 'value' => 'checked_out'],
            ['label' => '已取消', 'value' => 'cancelled'],
        ];

        $statusColors = [
            'pending' => 'warning',
            'confirmed' => 'info',
            'checked_in' => 'success',
            'checked_out' => 'default',
            'cancelled' => 'error',
        ];

        $schema = CrudPage::make('预订管理')
            ->apiPrefix('/api/admin/hotel/bookings')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'booking_no', 'title' => '预订单号', 'width' => 180],
                ['key' => 'hotel.name', 'title' => '酒店', 'width' => 150],
                ['key' => 'roomType.name', 'title' => '房型', 'width' => 120],
                ['key' => 'guest_name', 'title' => '入住人', 'width' => 100],
                ['key' => 'guest_phone', 'title' => '电话', 'width' => 120],
                ['key' => 'check_in_date', 'title' => '入住日期', 'width' => 110],
                ['key' => 'check_out_date', 'title' => '退房日期', 'width' => 110],
                ['key' => 'nights', 'title' => '晚数', 'width' => 60],
                ['key' => 'room_count', 'title' => '房数', 'width' => 60],
                ['key' => 'total_amount', 'title' => '总金额', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => 'warning'])->children('¥{{ slotData.row.total_amount }}'),
                ]],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()
                        ->props(['type' => '{{ {pending:"warning",confirmed:"info",checked_in:"success",checked_out:"default",cancelled:"error"}[slotData.row.status] }}'])
                        ->children('{{ {pending:"待确认",confirmed:"已确认",checked_in:"已入住",checked_out:"已退房",cancelled:"已取消"}[slotData.row.status] }}'),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 200, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->type('primary')
                            ->if('slotData.row.status === "pending"')
                            ->on('click',
                                FetchAction::make('/api/admin/hotel/bookings/{{ slotData.row.id }}/confirm')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['确认成功']), CallAction::make('loadData')])
                            )->text('确认'),
                        Button::make()->size('small')->type('success')
                            ->if('slotData.row.status === "confirmed"')
                            ->on('click',
                                FetchAction::make('/api/admin/hotel/bookings/{{ slotData.row.id }}/check-in')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['入住成功']), CallAction::make('loadData')])
                            )->text('入住'),
                        Button::make()->size('small')->type('info')
                            ->if('slotData.row.status === "checked_in"')
                            ->on('click',
                                FetchAction::make('/api/admin/hotel/bookings/{{ slotData.row.id }}/check-out')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['退房成功']), CallAction::make('loadData')])
                            )->text('退房'),
                    ]),
                ]],
            ])
            ->scrollX(1600)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '单号/姓名/电话', 'clearable' => true])],
                ['酒店', 'hotel_id', Select::make()->props([
                    'placeholder' => '选择酒店',
                    'clearable' => true,
                    'options' => $hotelOptions,
                ])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '选择状态',
                    'clearable' => true,
                    'options' => $statusOptions,
                ])],
            ]);

        return success($schema->build());
    }
}
