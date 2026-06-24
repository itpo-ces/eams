<?php

namespace App\Exports;

use App\Models\ExamResult;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ExamResultsCombinedExport implements FromCollection, WithHeadings, WithMapping
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = ExamResult::with(['examinee', 'exam']);

        // Apply filters (except exam filter – we need both exams)
        if (!empty($this->filters)) {
            if ($this->filters['nameFilter'] != 'all') {
                $query->whereHas('examinee', function ($q) {
                    $q->where('id', $this->filters['nameFilter']);
                });
            }
            if ($this->filters['designationFilter'] != 'all') {
                $query->whereHas('examinee', function ($q) {
                    $q->where('designation', $this->filters['designationFilter']);
                });
            }
            if ($this->filters['unitFilter'] != 'all') {
                $query->whereHas('examinee', function ($q) {
                    $q->where('unit', $this->filters['unitFilter']);
                });
            }
        }

        // Order by exam_id (or you could use exam.created_at)
        $results = $query->orderBy('exam_id')->get();

        // Group by the full name (accessor from Examinee)
        $grouped = $results->groupBy(function ($result) {
            return $result->examinee->full_name;
        });

        $exportRows = collect();

        foreach ($grouped as $fullName => $resultsForName) {
            // Ensure the results are sorted (they already are, but just in case)
            $sorted = $resultsForName->sortBy('exam_id')->values();

            $first = $sorted->first();
            $last  = $sorted->last();

            $exportRows->push([
                'full_name'           => $fullName,
                'first_score'         => $first ? $first->score : null,
                'first_percentage'    => $first ? $first->percentage : null,
                'first_rating'        => $first ? $first->rating : null,
                'final_score'         => $last ? $last->score : null,
                'final_percentage'    => $last ? $last->percentage : null,
                'final_rating'        => $last ? $last->rating : null,
            ]);
        }

        return $exportRows;
    }

    public function headings(): array
    {
        return [
            'Name',
            'First Assessment Score',
            'First Assessment Percentage',
            'First Assessment Rating',
            'Final Assessment Score',
            'Final Assessment Percentage',
            'Final Assessment Rating',
        ];
    }

    public function map($row): array
    {
        return [
            $row['full_name'],
            $row['first_score'] ?? 'N/A',
            $row['first_percentage'] ? $row['first_percentage'] . '%' : 'N/A',
            $row['first_rating'] ?? 'N/A',
            $row['final_score'] ?? 'N/A',
            $row['final_percentage'] ? $row['final_percentage'] . '%' : 'N/A',
            $row['final_rating'] ?? 'N/A',
        ];
    }
}