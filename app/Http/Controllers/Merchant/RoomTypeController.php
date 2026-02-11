<?php

namespace Modules\Hotel\Http\Controllers\Merchant;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, InputNumber, Tag};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Hotel\Models\RoomType;
use Modules\Hotel\Models\Hotel;

class RoomTypeController extends CrudController
{
    protected function getModelClass(): string
    {
        return RoomType::class;
    }

    protected function getResourceName(): string
    {
        return '房型';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
    }

    protected function getListWith(): array
    {
        return ['hotel'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        // 只显示当前商户的房型
        $merchantId = $request->user()->merchant_id ?? $request->user()->id;
        $hotelIds = Hotel::where('merchant_id', $merchantId)->pluck('id');
        $query->whereIn('hotel_id', $hotelIds);

        if ($request->filled('hotel_id')) {
            $query->where('hotel_id', $request->input('hotel_id'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'hotel_id' => 'required|exists:hotels,id',
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:200',
            'description' => 'nullable|string',
            'cover' => 'nullable|string',
            'images' => 'nullable|array',
            'bed_type' => 'nullable|string|max:100',
            'bed_count' => 'integer|min:1',
            'area' => 'nullable|integer|min:0',
            'floor' => 'nullable|integer',
            'max_guests' => 'integer|min:1',
            'facilities' => 'nullable|array',
            'base_price' => 'required|numeric|min:0',
            'stock' => 'integer|min:0',
            'breakfast_included' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer|min:0',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function afterStore($model, array $validated): void
    {
        $model->hotel->updateMinPrice();
        $model->hotel->updateRoomCount();
    }

    protected function afterUpdate($model, array $validated): void
    {
        $model->hotel->updateMinPrice();
        $model->hotel->updateRoomCount();
    }

    protected function afterDelete($model): void
    {
        $model->hotel->updateMinPrice();
        $model->hotel->updateRoomCount();
    }

    protected function getMerchantHotelOptions(): array
    {
        $merchantId = request()->user()->merchant_id ?? request()->user()->id;
        return Hotel::where('merchant_id', $merchantId)
            ->get(['id', 'name'])
            ->map(fn($h) => ['label' => $h->name, 'value' => $h->id])
            ->toArray();
    }

    protected function listUi(): array
    {
        $hotelOptions = $this->getMerchantHotelOptions();

        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['酒店', 'hotel_id', Select::make()->props([
                    'placeholder' => '请选择酒店',
                    'options' => $hotelOptions,
                ])],
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入房型名称'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => 'URL标识'])],
                ['床型', 'bed_type', Select::make()->props([
                    'placeholder' => '请选择床型',
                    'clearable' => true,
                    'options' => [
                        ['label' => '大床', 'value' => 'king'],
                        ['label' => '双床', 'value' => 'twin'],
                        ['label' => '单床', 'value' => 'single'],
                        ['label' => '榻榻米', 'value' => 'tatami'],
                    ],
                ])],
                ['床数', 'bed_count', InputNumber::make()->props(['min' => 1]), 1],
                ['面积(㎡)', 'area', InputNumber::make()->props(['min' => 0])],
                ['最大入住', 'max_guests', InputNumber::make()->props(['min' => 1]), 2],
                ['基础价格', 'base_price', InputNumber::make()->props(['min' => 0, 'precision' => 2]), 0],
                ['房间数量', 'stock', InputNumber::make()->props(['min' => 0]), 0],
                ['含早餐', 'breakfast_included', SwitchC::make(), false],
                ['封面图', 'cover', Input::make()->props(['placeholder' => '封面图URL'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'rows' => 3])],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['启用', 'is_active', SwitchC::make(), true],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('房型管理')
            ->apiPrefix('/api/merchant/hotel/room-types')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'hotel.name', 'title' => '酒店', 'width' => 150],
                ['key' => 'name', 'title' => '房型', 'width' => 150],
                ['key' => 'bed_type', 'title' => '床型', 'width' => 80],
                ['key' => 'max_guests', 'title' => '最大入住', 'width' => 80],
                ['key' => 'base_price', 'title' => '基础价格', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => 'warning'])->children('¥{{ slotData.row.base_price }}'),
                ]],
                ['key' => 'stock', 'title' => '房间数', 'width' => 80],
                ['key' => 'breakfast_included', 'title' => '含早', 'width' => 80, 'slot' => [
                    Tag::make()
                        ->props(['type' => '{{ slotData.row.breakfast_included ? "success" : "default" }}'])
                        ->children('{{ slotData.row.breakfast_included ? "是" : "否" }}'),
                ]],
                ['key' => 'is_active', 'title' => '状态', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/merchant/hotel/room-types/{{ slotData.row.id }}')
                                ->put()
                                ->body(['is_active' => '{{ $event }}'])
                                ->then([CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/merchant/hotel/room-types/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1100)
            ->search([
                ['酒店', 'hotel_id', Select::make()->props([
                    'placeholder' => '选择酒店',
                    'clearable' => true,
                    'options' => $hotelOptions,
                ])],
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '房型名称', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增房型'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/merchant/hotel/room-types/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/merchant/hotel/room-types')
                            ->post()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['创建成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑房型" : "新增房型" }}', $form);

        return success($schema->build());
    }
}
