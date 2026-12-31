<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ReportGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $report_id
 * @property string $key_value
 * @property array $row_numbers
 * @property int $row_count
 * @property string $match_type
 * @property string|null $reason
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class ReportGroup extends Model
{
    /** @use HasFactory<ReportGroupFactory> */
    use HasFactory;

    protected $fillable = ['report_id', 'key_value', 'row_numbers', 'row_count', 'match_type', 'reason'];

    protected $casts = [
        'row_numbers' => 'array',
        'row_count' => 'integer',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
