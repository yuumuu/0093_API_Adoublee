<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReportService
{
    public function index(User $user, array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = Report::where('user_id', $user->id)->with('analysis');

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

    public function groups(Report $report, int $perPage): \Illuminate\Contracts\Pagination\CursorPaginator
    {
        return $report->groups()->orderBy('id')->cursorPaginate($perPage);
    }

    public function export(Report $report, string $format): string
    {
        if ($format !== 'csv') {
            throw new \InvalidArgumentException('Format unduhan yang didukung hanya csv.');
        }

        $groups = $report->groups()->orderBy('id')->get();

        $csv = "key_value,row_count,row_numbers\n";
        foreach ($groups as $group) {
            $csv .= '"'.str_replace('"', '""', $group->key_value).'",'.$group->row_count.',"'.implode(' ', $group->row_numbers).'"'."\n";
        }

        return $csv;
    }
}
