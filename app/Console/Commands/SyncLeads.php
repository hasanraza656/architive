<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Services\Leads\SheetsSync;
use Illuminate\Console\Command;

/** Sends leads that are not yet in the Google Sheets CRM (first attempt failed, or the sheet was not configured yet). Scheduled every minute. */
class SyncLeads extends Command
{
    protected $signature = 'leads:sync {--lead= : Only this lead id, ignoring the wait time} {--retry-failed : Also retry leads marked failed}';

    protected $description = 'Send pending website leads to the Google Sheets CRM (idempotent, retried with growing waits)';

    public function handle(SheetsSync $sheets): int
    {
        if (! $sheets->configured()) {
            $this->line('LEAD_SHEET_URL / LEAD_SHEET_SECRET are not set: nothing to do.');

            return self::SUCCESS;
        }

        $q = Lead::query()->where('sheet_status', '!=', 'synced');
        if ($this->option('lead')) {
            $q->where('lead_id', $this->option('lead'));
        } else {
            if (! $this->option('retry-failed')) {
                $q->where('sheet_status', 'pending');
            }
            $q->where(fn ($w) => $w->whereNull('sheet_next_attempt_at')->orWhere('sheet_next_attempt_at', '<=', now()));
        }

        $ok = $bad = 0;
        foreach ($q->orderBy('id')->limit(50)->get() as $lead) {
            if ($this->option('retry-failed') && $lead->sheet_status === 'failed') {
                $lead->forceFill(['sheet_status' => 'pending', 'sheet_attempts' => 0])->save();
            }
            $sheets->attempt($lead) ? $ok++ : $bad++;
        }
        $this->info("Synced {$ok}, failed {$bad}.");

        return self::SUCCESS;
    }
}
