<?php

namespace App\Services\RethinkAPI;

use App\Services\RethinkAPI\Contracts\DataWareHouse\AbstractDataWareHouseImporter;
use App\Services\RethinkAPI\Importer\PayerInsuranceImport;
use App\Services\RethinkAPI\Importer\StudentAuthorizationServiceImporter;
use App\Services\RethinkAPI\Importer\StudentReferringProviderImporter;
use App\Services\RethinkAPI\Contracts\Rethink\AbstractRethinkImporter;
use DateTimeInterface;
use App\Modules\RethinkImport\Models\RethinkImporter;
use App\Services\RethinkAPI\Importer\PayerImporter;
use App\Services\RethinkAPI\Importer\StaffImporter;
use App\Services\RethinkAPI\Importer\StaffPayrollImporter;
use App\Services\RethinkAPI\Importer\ServiceImporter;
use App\Services\RethinkAPI\Importer\StudentImporter;
use App\Services\RethinkAPI\Exception\InvalidImporter;
use App\Services\RethinkAPI\Importer\LocationImporter;
use App\Services\RethinkAPI\Contracts\AbstractImporter;
use App\Services\RethinkAPI\Importer\AgencyImporter;
use App\Services\RethinkAPI\Importer\EventImporter;
use App\Services\RethinkAPI\Importer\ServiceLineImporter;
use App\Services\RethinkAPI\Importer\PayerServiceImporter;
use App\Services\RethinkAPI\Importer\StudentPayerImporter;
use App\Services\RethinkAPI\Importer\StudentStaffImporter;
use App\Services\RethinkAPI\Importer\PayerBillingCodeImporter;
use App\Services\RethinkAPI\Importer\PayerServiceLineImporter;
use App\Services\RethinkAPI\Importer\StudentAuthorizationImporter;
use App\Services\RethinkAPI\Importer\StudentContactImporter;
use App\Services\RethinkAPI\Importer\UserSessionLogImporter;
use App\Services\RethinkAPI\Importer\ReferringProviderImporter;

class RethinkDataImporterService
{
    protected array $map = [
        'staff' => StaffImporter::class,
        'staff_payroll' => StaffPayrollImporter::class,
        'service' => ServiceImporter::class,
        'service_line' => ServiceLineImporter::class,
        'payer' => PayerImporter::class,
        'payer_plan' => PayerInsuranceImport::class,
        'payer_service_line' => PayerServiceLineImporter::class,
        'payer_service' => PayerServiceImporter::class,
        'payer_billing_code' => PayerBillingCodeImporter::class,
        'location' => LocationImporter::class,
        'agency' => AgencyImporter::class,
        'student' => StudentImporter::class,
        'student_contact' => StudentContactImporter::class,
        'student_authorization' => StudentAuthorizationImporter::class,
        'student_authorization_service' => StudentAuthorizationServiceImporter::class,
        'student_payer' => StudentPayerImporter::class,
        'student_staff' => StudentStaffImporter::class,
        'event' => EventImporter::class,
        'event_filter' => EventImporter::class,
        'user_session_log' => UserSessionLogImporter::class,
        'referring_provider' => ReferringProviderImporter::class,
        'student_referring_provider' => StudentReferringProviderImporter::class
    ];

    /**
     * @param string $importerSlug
     * @param int $page
     * @param string|DateTimeInterface|null $fromDate
     * @param string|DateTimeInterface|null $toDate
     * @param int $pageSize
     * @return void
     * @throws InvalidImporter
     */
    public function boot(
        string                        $importerSlug,
        string|DateTimeInterface|null $fromDate = null,
        string|DateTimeInterface|null $toDate = null,
        array                         $additionalParams = [],
        int                           $pageSize = 500,

    ): void {
        $importer = $this->getImporter($importerSlug);
        $page = 1;
        $rethinkImporter = RethinkImporter::where('importer_slug', $importerSlug)->whereColumn('current_page', '<', 'total_pages')->first();

        if (!empty($rethinkImporter)) {
            $page = $rethinkImporter->current_page + 1;
            $importer->process($page, $fromDate, $toDate, $pageSize, $additionalParams);
            $currentPage = $importer->getCurrentPage();
            $rethinkImporter->update([
                'current_page' => $currentPage
            ]);
        } else {
            $importer->process($page, $fromDate, $toDate, $pageSize, $additionalParams);
            $totalRecord = $importer->getTotalRecords();
            $totalPage = $importer->getTotalPages();
            $currentPage = $importer->getCurrentPage();

            RethinkImporter::create([
                'current_page' => $currentPage,
                'total_record' => $totalRecord,
                'importer_slug' => $importerSlug,
                'total_pages' => $totalPage
            ]);
        }
    }

    /**
     * @param string $importerSlug
     * @return AbstractImporter|AbstractDataWareHouseImporter
     * @throws InvalidImporter
     */
    protected function getImporter(string $importerSlug): AbstractImporter|AbstractDataWareHouseImporter|AbstractRethinkImporter
    {
        if (array_key_exists($importerSlug, $this->map)) {
            return new $this->map[$importerSlug];
        }
        throw InvalidImporter::error($importerSlug);
    }

    /**
     * @return array
     */
    public function getSupportedMethods(): array
    {
        return array_keys($this->map);
    }

    /**
     * @param string $method
     * @return bool
     */
    public function hasMethod(string $method): bool
    {
        return array_key_exists($method, $this->map);
    }
}
