<?php

namespace Modules\Hotel\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, InputNumber, Rate, Tag};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Hotel\Models\Hotel;

class HotelController extends CrudController
{
    protected function getModelClass(): string
    {
        return Hotel::class;
    }

    protected function getResourceName(): string
    {
        return '酒店';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['merchant'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        // 只显示平台酒店
        $query->whereNull('merchant_id');

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('address', 'like', "%{$request->input('keyword')}%");
            });
        }

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

        if ($request->filled('star_rating')) {
            $query->where('star_rating', $request->input('star_rating'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:200|unique:hotels,slug',
            'star_rating' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'cover' => 'nullable|string',
            'images' => 'nullable|array',
            'province' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'district' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'check_in_time' => 'nullable|string|max:10',
            'check_out_time' => 'nullable|string|max:10',
            'facilities' => 'nullable|array',
            'policies' => 'nullable|array',
            'sort' => 'integer|min:0',
            'is_active' => 'boolean',
            'is_recommend' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        $rules = $this->getStoreRules();
        $rules['slug'] = "required|string|max:200|unique:hotels,slug,{$id}";
        return $rules;
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入酒店名称'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => 'URL标识'])],
                ['星级', 'star_rating', Select::make()->props([
                    'placeholder' => '请选择星级',
                    'clearable' => true,
                    'options' => [
                        ['label' => '经济型', 'value' => 'economy'],
                        ['label' => '舒适型', 'value' => 'comfort'],
                        ['label' => '三星级', 'value' => '3-star'],
                        ['label' => '四星级', 'value' => '4-star'],
                        ['label' => '五星级', 'value' => '5-star'],
                        ['label' => '豪华型', 'value' => 'luxury'],
                    ],
                ])],
                ['省份', 'province', Input::make()->props(['placeholder' => '省份'])],
                ['城市', 'city', Input::make()->props(['placeholder' => '城市'])],
                ['区县', 'district', Input::make()->props(['placeholder' => '区县'])],
                ['地址', 'address', Input::make()->props(['placeholder' => '详细地址'])],
                ['电话', 'phone', Input::make()->props(['placeholder' => '联系电话'])],
                ['入住时间', 'check_in_time', Input::make()->props(['placeholder' => '如 14:00']), '14:00'],
                ['退房时间', 'check_out_time', Input::make()->props(['placeholder' => '如 12:00']), '12:00'],
                ['封面图', 'cover', Input::make()->props(['placeholder' => '封面图URL'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'rows' => 4])],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['启用', 'is_active', SwitchC::make(), true],
                ['推荐', 'is_recommend', SwitchC::make(), false],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('酒店管理')
            ->apiPrefix('/api/admin/hotel/hotels')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => '名称', 'width' => 200],
                ['key' => 'star_rating', 'title' => '星级', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => 'info'])->children('{{ slotData.row.star_rating || "-" }}'),
                ]],
                ['key' => 'city', 'title' => '城市', 'width' => 100],
                ['key' => 'min_price', 'title' => '最低价', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => 'warning'])->children('¥{{ slotData.row.min_price }}'),
                ]],
                ['key' => 'room_count', 'title' => '房型数', 'width' => 80],
                ['key' => 'rating', 'title' => '评分', 'width' => 100],
                ['key' => 'is_active', 'title' => '状态', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/hotel/hotels/{{ slotData.row.id }}')
                                ->put()
                                ->body(['is_active' => '{{ $event }}'])
                                ->then([CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'is_recommend', 'title' => '推荐', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_recommend }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/hotel/hotels/{{ slotData.row.id }}')
                                ->put()
                                ->body(['is_recommend' => '{{ $event }}'])
                                ->then([CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'created_at', 'title' => '创建时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 200, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Button::make()->size('small')->type('info')->on('click', [
                            ['call' => 'navigateTo', 'args' => ['/admin/hotel/hotels/{{ slotData.row.id }}/rooms']],
                        ])->text('房型'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/hotel/hotels/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1400)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '酒店名称/地址', 'clearable' => true])],
                ['城市', 'city', Input::make()->props(['placeholder' => '城市', 'clearable' => true])],
                ['星级', 'star_rating', Select::make()->props([
                    'placeholder' => '星级',
                    'clearable' => true,
                    'options' => [
                        ['label' => '经济型', 'value' => 'economy'],
                        ['label' => '舒适型', 'value' => 'comfort'],
                        ['label' => '三星级', 'value' => '3-star'],
                        ['label' => '四星级', 'value' => '4-star'],
                        ['label' => '五星级', 'value' => '5-star'],
                    ],
                ])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增酒店'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/hotel/hotels/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/hotel/hotels')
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
            ->modal('form', '{{ editingId ? "编辑酒店" : "新增酒店" }}', $form);

        return success($schema->build());
    }
}
