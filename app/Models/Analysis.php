<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $source_id
 * @property int|null $config_id
 * @property string $label
 * @property string $status
 * @property \Carbon\CarbonInterface|null $ai_consent_at
 * @property string|null $error_message
 * @property \Carbon\CarbonInterface|null $hidden_at
 * @property \Carbon\CarbonInterface|null $started_at
 * @property \Carbon\CarbonInterface|null $finished_at
 * @property \Carbon\CarbonInterface $created_at
 * @property \Carbon\CarbonInterface $updated_at
 */
class Analysis extends Model
{
    /** @use HasFactory<\Database\Factories\AnalysisFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'source_id', 'config_id', 'label', 'status', 'ai_consent_at', 'error_message', 'hidden_at', 'started_at', 'finished_at'];
    protected $hidden = [];

    protected $casts = [
        'ai_consent_at' => 'datetime',
        'hidden_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function config(): BelongsTo
    {
        return $this->belongsTo(Config::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }

    public function scopeVisible($query)
    {
        return $query->whereNull('hidden_at');
    }

    public function scopeQueuedOrProcessing($query)
    {
        return $query->whereIn('status', ['queued', 'processing']);
    }
}
