<?php
namespace App\Services\MedicalRecords;

use App\Logging\ScopedLogger;
use App\Modules\MergeField\Helpers\MergeFieldHelper;
use App\Modules\MergeField\Models\Concerns\EnumPredefinedMergeFieldType;
use App\Modules\MergeField\Models\DynamicMergeField;

class MergeFieldResolver
{
    /**
     * Resolves merge fields for all sessions.
     *
     * @param array $data
     * @return array
     */
    public function resolveAll(array $data): array
    {
        ScopedLogger::info('Starting merge field resolution', [
            'sessions_count' => count($data)
        ]);

        //this resolver is not final, if some options need to be added they can be added here
        $mergeFieldValues = [];
        foreach ($data as $session) {
            $key = $session['id'] . ' ' . $session['date_of_session'] . ' ' . $session['start_time'];

            ScopedLogger::debug('Processing session for merge fields', [
                'session_id' => $session['id'] ?? null,
                'session_key' => $key
            ]);

            $mergeFieldValues[$key] = [
                'session_id' => $session['id'],
                'session_date' => $session['date_of_session'],
                'session_start_time' => $session['start_time'],
                'session_end_time' => $session['end_time'],
                'session_duration' => $session['duration'],
                'hcode' => $session['hcode'] ?? '',
                //'session_payer_id' => $session['funder_id'],
                'session_student_id' => $session['student']['id'],
                'session_funder_id' => $session['funder']['id'],

                'merge_fields' => $this->sessionMergeFields($session),
            ];
        }

        ScopedLogger::info('Merge field resolution completed', [
            'resolved_sessions_count' => count($mergeFieldValues)
        ]);

        return $mergeFieldValues;
    }

    /**
     * Resolves merge fields for a given session.
     *
     * @param array $session
     * @return array
     */
    public function sessionMergeFields(array $session): array
    {
        $mergeFields = DynamicMergeField::all();

        ScopedLogger::debug('Resolving session merge fields', [
            'session_id' => $session['id'] ?? null,
            'merge_fields_count' => $mergeFields->count()
        ]);

        $fields = [];
        $value = null;
        foreach ($mergeFields as $mergeField) {
            ScopedLogger::debug('Resolving merge field', [
                'merge_field_code' => $mergeField->code,
                'merge_field_type' => $mergeField->type,
                'session_id' => $session['id'] ?? null
            ]);

            try {
                $value = MergeFieldHelper::get($mergeField, $session[$mergeField->type]);

                ScopedLogger::debug('Merge field resolved successfully', [
                    'merge_field_code' => $mergeField->code,
                    'value' => $value
                ]);
            } catch (\Exception $exception) {
                ScopedLogger::error('Failed to resolve merge field', [
                    'merge_field_code' => $mergeField->code,
                    'merge_field_type' => $mergeField->type,
                    'session_id' => $session['id'] ?? null,
                    'error' => $exception->getMessage()
                ]);
            }

            $fields[$mergeField->code] = $value;
        }

        ScopedLogger::debug('Session merge fields resolved', [
            'session_id' => $session['id'] ?? null,
            'fields_resolved' => count($fields)
        ]);

        return $fields;
    }
}
