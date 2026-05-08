<?php

namespace App\Services\MedicalRecords;

use App\Jobs\MedicalRecords\GenerateMedicalRecord;
use App\Models\MedicalRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class MedicalRecordQueueService
{
    /**
     * Get paginated list of medical records with filters.
     *
     * @param  array                $filters
     * @return LengthAwarePaginator
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $query = MedicalRecord::query()
            ->with(['student:id,fname,lname', 'generatedBy:id,name,email', 'funder:id,name']);

        if (!empty($filters['report_id'])) {
            $query->where('id', $filters['report_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['funder_id'])) {
            $query->where('funder_id', $filters['funder_id']);
        }

        if (!empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }

        if (!empty($filters['year-month'])) {
            [$year, $month] = explode('-', $filters['year-month']);
            //            dd($year, $month);
            $query->where(function ($query) use ($year, $month) {
                $query->where(function ($query) use ($year, $month) {
                    $query->whereYear('start_date', '=', $year)
                        ->whereMonth('start_date', '=', $month);
                })->orWhere(function ($query) use ($year, $month) {
                    $query->whereYear('end_date', '=', $year)
                        ->whereMonth('end_date', '=', $month);
                });
            });
        }

        $sortBy    = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage);
    }

    /**
     * Create a new medical record and queue for processing.
     *
     * @param  array         $data
     * @param  int           $userId
     * @return MedicalRecord
     * @throws \Exception
     */
    public function create(array $data, int $userId): MedicalRecord
    {
        $data['generated_by'] = $userId;
        $data['status']       = MedicalRecord::STATUS_PENDING;

        $medicalRecord = MedicalRecord::create($data);

        if (!$medicalRecord) {
            Log::channel('medical-record')->error('Failed to create medical record.', [
                'data' => $data,
            ]);
            throw new \Exception('Failed to create medical record');
        }

        GenerateMedicalRecord::dispatch($medicalRecord->id)->onQueue('generate-medical-records');

        return $medicalRecord->load('student', 'generatedBy', 'funder');
    }

    /**
     * Get a single medical record with relationships.
     *
     * @param  int $id
     * @return \Illuminate\Database\Eloquent\Model
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function get(int $id): \Illuminate\Database\Eloquent\Model
    {
        return MedicalRecord::with('student', 'generatedBy', 'funder')
            ->findOrFail($id);
    }

    /**
     * Delete a medical record (soft delete).
     *
     * @param  int        $id
     * @return bool
     * @throws \Exception
     */
    public function delete(int $id): bool
    {
        $medicalRecord = MedicalRecord::findOrFail($id);

        Log::channel('medical-record')->info('Medical record deleted', [
            'id' => $medicalRecord->id,
        ]);

        return $medicalRecord->delete();
    }

    /**
     * Mass regenerate medical records.
     *
     * @param  array      $ids
     * @param  int        $userId
     * @return array
     * @throws \Exception
     */
    public function regenerate(array $ids, int $userId): array
    {
        $success = [];
        $failed  = [];

        $medicalRecords = MedicalRecord::whereIn('id', $ids)->get();

        foreach ($medicalRecords as $medicalRecord) {
            try {
                $newRecord = MedicalRecord::create([
                    'student_id'      => $medicalRecord->student_id,
                    'start_date'      => $medicalRecord->start_date,
                    'end_date'        => $medicalRecord->end_date,
                    'output_type'     => $medicalRecord->output_type,
                    'funder_id'       => $medicalRecord->funder_id,
                    'hcodes'          => $medicalRecord->hcodes,
                    'generation_type' => $medicalRecord->generation_type,
                    'max_page'        => $medicalRecord->max_page,
                    'interval'        => $medicalRecord->interval,
                    'include_graph'   => $medicalRecord->include_graph,
                    'graph_location'  => $medicalRecord->graph_location,
                    'graph_interval'  => $medicalRecord->graph_interval,
                    'generated_by'    => $userId,
                    'status'          => MedicalRecord::STATUS_PENDING,
                ]);

                GenerateMedicalRecord::dispatch($newRecord->id)->onQueue('generate-medical-records');

                $success[] = [
                    'original_id' => $medicalRecord->id,
                    'new_id'      => $newRecord->id,
                ];

                Log::channel('medical-record')->info('Medical record regenerated.', [
                    'original_id'  => $medicalRecord->id,
                    'new_id'       => $newRecord->id,
                    'generated_by' => $userId,
                ]);
            } catch (\Exception $e) {
                $failed[] = [
                    'id'    => $medicalRecord->id,
                    'error' => $e->getMessage(),
                ];

                Log::channel('medical-record')->error('Failed to regenerate medical record', [
                    'id'    => $medicalRecord->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => $success,
            'failed'  => $failed,
        ];
    }

    /**
     * Mark a medical record as processing.
     *
     * @param  MedicalRecord $medicalRecord
     * @return bool
     */
    public function markAsProcessing(MedicalRecord $medicalRecord): bool
    {
        return $medicalRecord->update(['status' => MedicalRecord::STATUS_PROCESSING]);
    }

    /**
     * Mark a medical record as completed
     *
     * @param  MedicalRecord $medicalRecord
     * @param  string        $fileName
     * @param  string        $filePath
     * @param  string|null   $logFile
     * @return bool
     */
    public function markAsCompleted(MedicalRecord $medicalRecord, string $fileName, string $filePath, ?string $logFile = null): bool
    {
        return $medicalRecord->update([
            'status'    => MedicalRecord::STATUS_COMPLETED,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'log_file'  => $logFile,
        ]);
    }

    /**
     * Mark a medical record as failed.
     *
     * @param  MedicalRecord $medicalRecord
     * @param  array         $errorResponse
     * @param  string|null   $logFile
     * @return bool
     */
    public function markAsFailed(MedicalRecord $medicalRecord, array $errorResponse, ?string $logFile = null): bool
    {
        return $medicalRecord->update([
            'status'   => MedicalRecord::STATUS_FAILED,
            'response' => $errorResponse,
            'log_file' => $logFile,
        ]);
    }

    /**
     * Mark a medical record as notified.
     *
     * @param  MedicalRecord $medicalRecord
     * @return bool
     */
    public function markAsNotified(MedicalRecord $medicalRecord): bool
    {
        return $medicalRecord->update(['is_notified' => true]);
    }
}
