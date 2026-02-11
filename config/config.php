<?php

return [
    'name' => 'Hotel',
    'path' => '/hotel',

    // 预订设置
    'booking' => [
        'min_advance_days' => 0,      // 最少提前预订天数
        'max_advance_days' => 90,     // 最多提前预订天数
        'check_in_time' => '14:00',   // 入住时间
        'check_out_time' => '12:00',  // 退房时间
    ],

    // 价格设置
    'price' => [
        'weekend_rate' => 1.2,        // 周末价格倍率
        'holiday_rate' => 1.5,        // 节假日价格倍率
    ],

    // 取消政策
    'cancellation' => [
        'free_cancel_hours' => 24,    // 免费取消时限（小时）
        'penalty_rate' => 0.5,        // 取消扣款比例
    ],
];
