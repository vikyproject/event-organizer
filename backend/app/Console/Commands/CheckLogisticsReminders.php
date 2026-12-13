<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LogisticsItem;
use App\Models\VendorContract;
use App\Models\NotificationLog;
use App\Mail\EventNotification;
use Illuminate\Support\Facades\Mail;

class CheckLogisticsReminders extends Command
{
    protected $signature = 'logistics:check-reminders';
    protected $description = 'Cek item logistik & kontrak yang mendekati deadline';

    public function handle()
    {
        $this->checkOverdueItems();
        $this->checkContractDueDates();
        $this->info('Pengecekan reminder logistik selesai.');
    }

    private function checkOverdueItems()
    {
        $items = LogisticsItem::whereNotIn('status', ['returned'])
            ->whereNotNull('return_due_date')
            ->where('return_due_date', '<=', now()->addDays(2))
            ->with('event')
            ->get();

        foreach ($items as $item) {
            if ($item->return_due_date->isPast() && $item->status !== 'overdue') {
                $item->update(['status' => 'overdue']);
                $this->warn("Item '{$item->item_name}' sudah overdue!");
            } else {
                $this->info("Item '{$item->item_name}' deadline mendekat: {$item->return_due_date->format('d M Y')}");
            }
        }
    }

    private function checkContractDueDates()
    {
        $contracts = VendorContract::where('payment_status', '!=', 'paid')
            ->whereNotNull('due_date')
            ->where('due_date', '<=', now()->addDays(3))
            ->with('vendor')
            ->get();

        foreach ($contracts as $contract) {
            $this->warn("Kontrak '{$contract->title}' jatuh tempo: {$contract->due_date->format('d M Y')}");
        }
    }
}