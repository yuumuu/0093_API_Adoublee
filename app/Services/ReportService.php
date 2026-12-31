<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

class ReportService
{
    public function index(User $user, array $filters): Builder
    {
        $query = Report::query()->with('analysis');
        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%'.$filters['search'].'%');
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->latest();
    }

    public function show(User $user, Report $report): Report
    {
        return $report->load('groups');
    }

    public function update(Report $report, array $data): Report
    {
        $payload = [];
        if (isset($data['title'])) {
            $payload['title'] = $data['title'];
        }
        if (isset($data['notes'])) {
            $payload['notes'] = $data['notes'];
        }

        $report->update($payload);

        return $report->fresh();
    }

    public function destroy(Report $report): void
    {
        $report->delete();
    }

    public function groups(Report $report, int $perPage): CursorPaginator
    {
        return $report->groups()->orderBy('id')->cursorPaginate($perPage);
    }

    public function export(Report $report, string $format): string
    {
        if ($format !== 'csv') {
            throw new \InvalidArgumentException('Format unduhan yang didukung hanya csv.');
        }

        $groups = $report->groups()->orderBy('id')->get();

        $csv = "key_value,match_type,row_count,row_numbers,reason\n";
        foreach ($groups as $group) {
            $safeKey = $this->escapeCsvCell((string) $group->key_value);
            $matchType = $group->match_type ?? 'exact';
            $safeReason = $this->escapeCsvCell((string) ($group->reason ?? ''));
            $csv .= '"'.str_replace('"', '""', $safeKey).'",'
                .'"'.str_replace('"', '""', $matchType).'",'
                .$group->row_count.','
                .'"'.implode(' ', $group->row_numbers).'",'
                .'"'.str_replace('"', '""', $safeReason).'"'."\n";
        }

        return $csv;
    }

    protected function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
