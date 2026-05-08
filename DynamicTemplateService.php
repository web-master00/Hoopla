<?php

namespace App\Services\DynamicTemplate;

use App\Models\DynamicSessionTemplateHistory;
use App\Models\DynamicTemplate;
use App\Models\Service;
use App\Models\ServiceBillingCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DynamicTemplateService
{
    /**
     * Get paginated list of dynamic templates.
     *
     * @param  array                $filters
     * @return LengthAwarePaginator
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $sortField = $filters['sort_field_name'] ?? 'id';
        $sortBy    = $filters['sort_by'] ?? 'DESC';
        $perPage   = $filters['per_page'] ?? 50;
        $search    = $filters['search'] ?? null;
        $payers    = $filters['payers'] ?? null;
        $hcodes    = $filters['hcodes'] ?? null;

        if ($sortField === 'billing_code_details.billing_code') {
            $sortField = 'hcode';
        }

        return DynamicTemplate::with(['billing_code_details', 'service_details', 'funder'])
            ->when($search, fn ($q) => $q->where('hcode', 'like', "%{$search}%")
            ->orWhere('name', 'like', "%{$search}%"))
            ->when($payers, fn ($q) => $q->where('payerId', $payers))
            ->when($hcodes, fn ($q) => $q->whereIn('hcode', $hcodes))
            ->orderBy($sortField, $sortBy)
            ->paginate($perPage);
    }

    /**
     * Find template by ID with relations.
     *
     * @param  int                                                  $id
     * @return DynamicTemplate|null
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function show(int $id): ?DynamicTemplate
    {
        return DynamicTemplate::with(['billing_code_details', 'service_details', 'funder'])
            ->findOrFail($id);
    }

    /**
     * Create a new dynamic template.
     */
    public function create(array $data): DynamicTemplate
    {
        $serviceBillingCode = ServiceBillingCode::find($data['billing_code']);

        $data['hcode']                = $serviceBillingCode->billing_code;
        $data['service_billing_code'] = $serviceBillingCode->id;
        $data['service']              = $serviceBillingCode->serviceId;
        $data['type']                 = 'Single';

        $template = DynamicTemplate::create($data);

        // Save version in history table
        DynamicSessionTemplateHistory::create([
            'dst_id'    => $template->id,
            'json_data' => json_encode($data),
        ]);

        return $template;
    }

    /**
     * List services with billing codes.
     */
    public function listServices(): Collection
    {
        return Service::with(['billingCodes'])
            ->whereHas('billingCodes')
            ->orderBy('id')
            ->get();
    }

    /**
     * List all billing codes.
     */
    public function listBillingCodes(): Collection
    {
        return ServiceBillingCode::orderBy('billing_code')->get();
    }

    /**
     * Update an existing dynamic template.
     */
    public function update(int $id, array $data): DynamicTemplate
    {
        $template = DynamicTemplate::findOrFail($id);

        $serviceBillingCode = ServiceBillingCode::find($data['billing_code']);

        $data['hcode']                = $serviceBillingCode->billing_code;
        $data['service_billing_code'] = $serviceBillingCode->id;
        $data['service']              = $serviceBillingCode->serviceId;

        $template->update($data);

        DynamicSessionTemplateHistory::create([
            'dst_id'    => $id,
            'json_data' => json_encode($data),
        ]);

        return $template;
    }

    /**
     * Delete a dynamic template.
     */
    public function delete(int $id): bool
    {
        $template = DynamicTemplate::findOrFail($id);

        return $template->delete();
    }

    /**
     * Clone an existing template.
     */
    public function clone(int $id, array $data): DynamicTemplate
    {
        $sourceTemplate = DynamicTemplate::findOrFail($id);

        $serviceBillingCode = ServiceBillingCode::find($data['billing_code']);

        $newTemplateData = [
            'service'              => $serviceBillingCode->serviceId,
            'hcode'                => $serviceBillingCode->billing_code,
            'type'                 => $sourceTemplate->type,
            'service_billing_code' => $serviceBillingCode->id,
            'source_type'          => $data['source_type'] ?? config('settings.sourceType'),
            'template_html'        => $sourceTemplate->template_html,
            'name'                 => 'Clone of - '.$serviceBillingCode->billing_code,
            'category'             => $sourceTemplate->category ?? 'session',
            'skill_area'           => $sourceTemplate->skill_area ?? null,
        ];

        $newTemplate = DynamicTemplate::create($newTemplateData);

        return $newTemplate;
    }

    /**
     * Update template status.
     */
    public function updateStatus(int $id, array $data): DynamicTemplate
    {
        $template = DynamicTemplate::findOrFail($id);
        $template->update($data);

        return $template;
    }
}
