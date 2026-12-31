<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AnalysisFactory;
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
 * @property string|null $context
 * @property string $status
 * @property string $ai_status
 * @property string|null $ai_error
 * @property CarbonInterface|null $ai_retry_after_at
 * @property CarbonInterface|null $ai_consent_at
 * @property string|null $error_message
 * @property CarbonInterface|null $hidden_at
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $finished_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Analysis extends Model
{
    /** @use HasFactory<AnalysisFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'source_id', 'config_id', 'label', 'context', 'status', 'ai_status', 'ai_error', 'ai_retry_after_at', 'ai_consent_at', 'error_message', 'hidden_at', 'started_at', 'finished_at'];

    protected $hidden = [];

    protected $casts = [
        'ai_retry_after_at' => 'datetime',
        'ai_consent_at' => 'datetime',
        'hidden_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Source, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /** @return BelongsTo<Config, $this> */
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
