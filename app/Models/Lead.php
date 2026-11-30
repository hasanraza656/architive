<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One successful website inquiry (see the leads migration). lead_id = request number. */
class Lead extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'submitted_at' => 'datetime',
        'sheet_next_attempt_at' => 'datetime',
        'sheet_synced_at' => 'datetime',
        'ads_consent' => 'boolean',
    ];

    public function isTest(): bool
    {
        return $this->record_type === 'Test';
    }
}
