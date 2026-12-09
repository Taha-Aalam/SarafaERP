<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingCampaign extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'title',
        'channel',
        'occasion',
        'target_group',
        'message',
        'status',
        'sent_count',
        'scheduled_at',
    ];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime'];
    }
}
