<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicalRecord\RegenerateMedicalRecordRequest;
use App\Http\Requests\MedicalRecord\StoreMedicalRecordRequest;
use App\Services\MedicalRecords\MedicalRecordQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MedicalRecordController extends Controller
{
    public function __construct(
        protected MedicalRecordQueueService $medicalRecordService
    ) {

    }

    /**
     * Display a listing of medical records.
     *
     * @param  Request      $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'report_id',
            'status',
            'funder_id',
            'student_id',
            'year-month',
            'sort_by',
            'sort_order',
            'per_page',
        ]);

        $records = $this->medicalRecordService->list($filters);

        return response()->json($records);
    }

    /**
     * Create a new medical record.
     *
     * @param  StoreMedicalRecordRequest $request
     * @return JsonResponse
     * @throws \Exception
     */
    public function store(StoreMedicalRecordRequest $request): JsonResponse
    {
        $medicalRecord = $this->medicalRecordService->create(
            $request->validated(),
            auth()->id()
        );

        return response()->json($medicalRecord->refresh(), 201);
    }

    /**
     * Display the specified medical record.
     *
     * @param  int          $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $record = $this->medicalRecordService->get($id);

        return response()->json($record);
    }

    /**
     * Remove the specified medical record (soft delete).
     *
     * @param  int          $id
     * @return JsonResponse
     * @throws \Exception
     */
    public function destroy(int $id): JsonResponse
    {
        $this->medicalRecordService->delete($id);

        return response()->json([
            'message' => 'Medical record deleted successfully.',
        ]);
    }

    /**
     * Mass regenerate medical records with the same parameters.
     *
     * @param  RegenerateMedicalRecordRequest $request
     * @return JsonResponse
     * @throws \Exception
     */
    public function regenerate(RegenerateMedicalRecordRequest $request): JsonResponse
    {
        $result = $this->medicalRecordService->regenerate(
            $request->validated()['ids'],
            auth()->id()
        );

        $message = count($result['success']).' record(s) regenerated successfully.';
        if (count($result['failed']) > 0) {
            $message .= ' '.count($result['failed']).' record(s) failed.';
        }

        return response()->json(['message' => $message], 201);
    }

    /**
     * Generate a temporary URL for a medical record PDF stored in S3.
     *
     * @param  Request      $request
     * @return JsonResponse|string
     */
    public function generateTempUrl(Request $request): JsonResponse
    {
        $path = $request->input('path');
        if (!$path) {
            return response()->json(['error' => 'Path is required'], 400);
        }

        $tempUrl = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(15));

        return response()->json(['url' => $tempUrl]);
    }
}
