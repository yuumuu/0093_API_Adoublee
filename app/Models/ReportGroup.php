<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $report_id
 * @property string $key_value
 * @property array $row_numbers
 * @property int $row_count
 * @property \Carbon\CarbonInterface $created_at
 * @property \Carbon\CarbonInterface $updated_at
 */
class ReportGroup extends Model
{
    /** @use HasFactory<\Database\Factories\ReportGroupFactory> */
    use HasFactory;

    #[Fillable(['report_id', 'key_value', 'row_numbers', 'row_count'])]

    protected $casts = [
        'row_numbers' => 'array',
        'row_count' => 'integer',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
