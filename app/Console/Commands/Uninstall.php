<?php

namespace Modules\Hotel\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class Uninstall extends Command
{
    protected $signature = 'hotel:uninstall {--force : 强制执行}';
    protected $description = '卸载 Hotel 模块';

    protected array $tables = [
        'hotel_bookings',
        'hotel_room_prices',
        'hotel_room_types',
        'hotels',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Hotel module...');

        if (!$this->option('force') && !$this->confirm('This will delete all hotel data. Continue?')) {
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        $this->info('Hotel module uninstalled successfully!');
        return self::SUCCESS;
    }
}
