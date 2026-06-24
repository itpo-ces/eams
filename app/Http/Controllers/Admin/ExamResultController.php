<?php
namespace App\Http\Controllers\Admin;

use App\Exports\ExamResultsExport;
use App\Exports\ExamResultExport;
use App\Exports\ExamResultsCombinedExport;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Examinee;
use App\Models\ExamResult;
use App\Models\Token;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class ExamResultController extends Controller
{
    public function index()
    {
        $exams     = Exam::all();
        $examinees = Examinee::with('responses')->get()->map(function ($examinee) {
            $examinee->full_name = $examinee->rank . ' ' . $examinee->first_name . ' ' .
            $examinee->middle_name . ' ' . $examinee->last_name . ' ' .
            $examinee->qualifier;
            return $examinee;
        });

        // Get unique designations and units for filters
        $designations = Examinee::select('designation')->distinct()->get()->pluck('designation');
        $units        = Unit::whereIn('UnitId', Examinee::distinct()->pluck('unit'))
            ->pluck('OrderNumberPrefix', 'UnitId');

        $ratings = ExamResult::select('rating')->distinct()->get()->pluck('rating');

        return view('admin.results', compact('exams', 'examinees', 'designations', 'units', 'ratings'));
    }

    public function postResultsData(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'examFilter'        => 'nullable|string',
                'nameFilter'        => 'nullable|string',
                'designationFilter' => 'nullable|string',
                'unitFilter'        => 'nullable|string',
                'ratingFilter'      => 'nullable|string',
                'start'             => 'integer|min:0',
                'length'            => 'integer|min:1|max:1000',
                'draw'              => 'required|integer',
                'order'             => 'nullable|array',
                'order.0.column'    => 'nullable|integer',
                'order.0.dir'       => 'nullable|in:asc,desc',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            // Get the validated data
            $validated = $validator->validated();

            // Set memory limit and timeout for large queries
            ini_set('memory_limit', '512M');
            DB::statement('SET SESSION wait_timeout=120');
            set_time_limit(120);

            // Base query to get results with related data
            $query = ExamResult::with([
                'examinee.unit',
                'exam',
            ])->select('exam_results.*');

            // Apply filters
            if (($validated['examFilter'] ?? 'all') != 'all') {
                $query->where('exam_id', $validated['examFilter']);
            }

            if (($validated['nameFilter'] ?? 'all') != 'all') {
                $query->whereHas('examinee', function ($q) use ($validated) {
                    $q->where('id', $validated['nameFilter']);
                });
            }

            if (($validated['designationFilter'] ?? 'all') != 'all') {
                $query->whereHas('examinee', function ($q) use ($validated) {
                    $q->where('designation', $validated['designationFilter']);
                });
            }

            if (($validated['unitFilter'] ?? 'all') != 'all') {
                $query->whereHas('examinee', function ($q) use ($validated) {
                    $q->where('unit', $validated['unitFilter']);
                });
            }

            if (($validated['ratingFilter'] ?? 'all') != 'all') {
                $query->where('rating', $validated['ratingFilter']);
            }

            // Get total count before pagination
            $totalData = $query->count();

            // Pagination
            $start  = $validated['start'] ?? 0;
            $length = $validated['length'] ?? 20;

            if ($length == -1) {
                $results = $query->skip($start)->get();
            } else {
                $results = $query->skip($start)->take($length)->get();
            }

            // Format data for DataTables
            $data = $results->map(function ($result, $index) use ($start) {
                $examinee = $result->examinee;

                // Get the Description of unit
                $unitDescription = $examinee->unit_description;

                return [
                    'number'         => $start + $index + 1,
                    'id'             => $result->id,
                    'exam'           => $result->exam->title ?? 'N/A',
                    'name'           => $examinee->full_name,
                    'designation'    => $examinee->designation,
                    'unit'           => $examinee->unit_description,
                    'total_question' => $result->total_questions,
                    'score'          => $result->score,
                    'percentage'     => $result->percentage . '%',
                    'rating'         => $result->rating,
                    'action'         => $this->getActionButtons($result),
                ];
            });

            return response()->json([
                'draw'            => intval($validated['draw']),
                'recordsTotal'    => $totalData,
                'recordsFiltered' => $totalData,
                'data'            => $data,
            ]);

        } catch (\Exception $e) {
            Log::error('Error in postResultsData: ' . $e->getMessage());
            return response()->json([
                'message' => 'An error occurred while processing the request',
            ], 500);
        }
    }

    private function getActionButtons($result)
    {
        return '<div class="btn-group btn-group-sm">
            <a href="' . route('results.export', ['id' => $result->id, 'type' => 'excel']) . '"
                class="btn btn-outline-success">
                <i class="fas fa-file-excel"></i> Excel
            </a>
            <a href="' . route('results.export', ['id' => $result->id, 'type' => 'pdf']) . '"
                class="btn btn-outline-danger">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>';
    }

    // public function exportResult($id, $type = 'excel')
    // {
    //     try {

    //         $result = ExamResult::with([
    //             'examinee',
    //             'exam',
    //             'examinee.responses.question',
    //         ])->findOrFail($id);

    //         // Only responses belonging to the current exam
    //         $responses = $result->examinee->responses
    //             ->filter(function ($response) use ($result) {
    //                 return $response->question &&
    //                 $response->question->exam_id == $result->exam_id;
    //             })
    //             ->values();

    //         $filename = 'Exam_Result_' .
    //         str_replace(' ', '_', $result->examinee->full_name) .
    //         '_' .
    //         now()->format('Ymd_His');

    //         if ($type === 'pdf') {

    //             $pdf = Pdf::loadView(
    //                 'admin.exports.exam-result-pdf',
    //                 [
    //                     'result'    => $result,
    //                     'responses' => $responses,
    //                 ]
    //             );

    //             return $pdf->download($filename . '.pdf');
    //         }

    //         return Excel::download(
    //             new ExamResultExport($result),
    //             $filename . '.xlsx'
    //         );

    //     } catch (\Exception $e) {

    //         \Log::error(
    //             "Export failed for result ID {$id}: " .
    //             $e->getMessage()
    //         );

    //         return back()->with(
    //             'error',
    //             'Failed to generate export. Please try again.'
    //         );
    //     }
    // }

    public function exportResult($id, $type = 'excel')
    {
        try {
            $result = ExamResult::with([
                'examinee',
                'exam',
                'examinee.responses.question',
            ])->findOrFail($id);

            if (! $result->examinee) {
                throw new \Exception('Examinee not found for result ID ' . $id);
            }

            $responses = $result->examinee->responses
                ->filter(function ($response) use ($result) {
                    return $response->question && $response->question->exam_id == $result->exam_id;
                })->values();

            $filename = 'Exam_Result_' . str_replace(' ', '_', $result->examinee->full_name) . '_' . now()->format('Ymd_His');

            if ($type === 'pdf') {
                return $this->generatePdf($result, $responses, $filename);
            }

            return Excel::download(new ExamResultExport($result), $filename . '.xlsx');

        } catch (\Exception $e) {
            Log::error("Export failed for result ID {$id}: " . $e->getMessage());
            return back()->with('error', 'Failed to generate export. Please try again.');
        }
    }

    public function exportAllResults(Request $request)
    {
        try {
            $filters = [
                'examFilter'        => $request->input('examFilter', 'all'),
                'nameFilter'        => $request->input('nameFilter', 'all'),
                'designationFilter' => $request->input('designationFilter', 'all'),
                'unitFilter'        => $request->input('unitFilter', 'all'),
            ];

            $filename = 'Exam_Results_' . now()->format('Ymd_His');

            return Excel::download(
                new ExamResultsExport($filters),
                $filename . '.xlsx'
            );

        } catch (\Exception $e) {
            Log::error('Export all results failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to export results. Please try again.');
        }
    }

    public function exportCombinedResults(Request $request)
    {
        try {
            $filters = [
                'nameFilter'        => $request->input('nameFilter', 'all'),
                'designationFilter' => $request->input('designationFilter', 'all'),
                'unitFilter'        => $request->input('unitFilter', 'all'),
                // examFilter is intentionally omitted
            ];

            return Excel::download(
                new ExamResultsCombinedExport($filters),
                'Combined_Exam_Results_' . now()->format('Ymd_His') . '.xlsx'
            );
        } catch (\Exception $e) {
            Log::error('Export combined results failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to export combined results.');
        }
    }

    private function generatePdf($result, $responses, $filename)
    {
        $pdf = Pdf::loadView('admin.exports.exam-result-pdf', [
            'result'    => $result,
            'responses' => $responses,
        ]);
        return $pdf->download($filename . '.pdf');
    }

    // public function downloadByToken(Request $request)
    // {
    //     $request->validate([
    //         'token' => 'required|string',
    //     ]);

    //     $tokenString = $request->input('token');

    //     // Find the token record
    //     $token = Token::where('token', $tokenString)->first();
    //     if (! $token) {
    //         return back()->with('error', 'Invalid token. Please check and try again.');
    //     }

    //     // Find the examinee linked to this token
    //     $examinee = Examinee::where('token_id', $token->id)->first();
    //     if (! $examinee) {
    //         return back()->with('error', 'No examinee found for this token.');
    //     }

    //     // Get the most recent exam result for this examinee
    //     $result = ExamResult::where('examinee_id', $examinee->id)
    //         ->orderBy('created_at', 'desc')
    //         ->first();

    //     if (! $result) {
    //         return back()->with('error', 'No exam result found for this token.');
    //     }

    //     // Reuse the existing export logic for PDF
    //     return $this->exportResult($result->id, 'pdf');
    // }

    public function downloadByToken(Request $request)
    {
        $request->validate(['token' => 'required|string']);

        $token = Token::where('token', $request->token)->first();
        if (! $token) {
            return back()->with('error', 'Invalid token.');
        }

        $examinee = Examinee::where('token_id', $token->id)->first();
        if (! $examinee) {
            return back()->with('error', 'No examinee found for this token.');
        }

        $result = ExamResult::where('examinee_id', $examinee->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $result) {
            return back()->with('error', 'No exam result found.');
        }

        // Load relationships (if not already)
        $result->load(['exam', 'examinee.responses.question']);

        // Filter responses
        $responses = $result->examinee->responses
            ->filter(function ($response) use ($result) {
                return $response->question && $response->question->exam_id == $result->exam_id;
            })->values();

        $filename = 'Exam_Result_' . str_replace(' ', '_', $result->examinee->full_name) . '_' . now()->format('Ymd_His');

        // Generate PDF directly (reuse the private method)
        return $this->generatePdf($result, $responses, $filename);
    }
}
