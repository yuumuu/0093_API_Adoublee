<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $analysis_id
 * @property int $user_id
 * @property string $title
 * @property string|null $notes
 * @property string|null $summary
 * @property int $duplicate_group_count
 * @property int $affected_row_count
 * @property string|null $ai_model
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $fillable = ['analysis_id', 'user_id', 'title', 'notes', 'summary', 'duplicate_group_count', 'affected_row_count', 'ai_model'];

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ReportGroup, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(ReportGroup::class);
    }

    /** @return HasOne<Share, $this> */
    public function share(): HasOne
    {
        return $this->hasOne(Share::class);
    }
}
