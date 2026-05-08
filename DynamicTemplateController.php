<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\DynamicTemplate\CloneDynamicTemplateRequest;
use App\Http\Requests\DynamicTemplate\DynamicTemplateStoreRequest;
use App\Http\Requests\DynamicTemplate\DynamicTemplateUpdateRequest;
use App\Http\Requests\DynamicTemplate\UpdateStatusDynamicTemplateRequest;
use App\Models\DynamicTemplate;
use App\Services\DynamicTemplate\DynamicTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DynamicTemplateController extends Controller
{
    public function __construct(
        protected DynamicTemplateService $service
    ) {
    }

    /**
     * Display a listing of templates.
     *
     * @param  Request      $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $data = $this->service->list($request->all());

        return response()->json($data);
    }

    /**
     * Get skill area list.
     *
     * @return JsonResponse
     */
    public function getSkillAreaList(): JsonResponse
    {
        return response()->json([
            'Parent Goals',
            'Communication',
            'Maladaptive',
            'Social',
        ]);
    }

    /**
     * Get services list.
     *
     * @return JsonResponse
     */
    public function getServicesList(): JsonResponse
    {
        $data = $this->service->listServices();

        return response()->json($data);
    }

    /**
     * Get billing codes list.
     *
     * @return JsonResponse
     */
    public function getBillingCodes(): JsonResponse
    {
        $data = $this->service->listBillingCodes();

        return response()->json($data);
    }

    /**
     * Store a newly created template.
     *
     * @param  DynamicTemplateStoreRequest $request
     * @return JsonResponse
     */
    public function store(DynamicTemplateStoreRequest $request): JsonResponse
    {
        $template = $this->service->create($request->validated());

        return $this->show($template->id);
    }

    /**
     * Display the specified template.
     */
    public function show(int $id): JsonResponse
    {
        $data = $this->service->show($id);

        return response()->json($data);
    }

    /**
     * Update the specified template.
     */
    public function update(DynamicTemplateUpdateRequest $request, int $id): JsonResponse
    {
        $this->service->update($id, $request->validated());

        return $this->show($id);
    }

    /**
     * Remove the specified template.
     */
    public function destroy(int $id): JsonResponse
    {
        DynamicTemplate::destroy($id);

        return response()->json(['message' => 'Template deleted successfully!']);
    }

    /**
     * Clone an existing template.
     */
    public function clone(CloneDynamicTemplateRequest $request, int $id): JsonResponse
    {
        $template = $this->service->clone($id, $request->validated());

        return $this->show($template->id);
    }

    /**
     * Update the specified template status.
     */
    public function updateStatus(UpdateStatusDynamicTemplateRequest $request, int $id): JsonResponse
    {
        $this->service->updateStatus($id, $request->validated());

        return response()->json(['message' => 'Template status updated successfully.']);
    }

}
