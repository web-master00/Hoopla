# Clinic Record Services

PHP services extracted from a clinic application. They list session templates, queue medical-record generation, fill merge fields, and import students, staff, payers, and related records from Rethink.

## Files

| File | What it does |
| --- | --- |
| `DynamicTemplateService.php` | Lists and filters dynamic session templates. |
| `DynamicTemplateController.php` | HTTP entry points for those templates. |
| `MedicalRecordQueueService.php` | Lists medical records and queues generation jobs. |
| `MedicalRecordController.php` | HTTP entry points for the medical-record queue. |
| `MergeFieldResolver.php` | Resolves merge fields across session data before a record is rendered. |
| `RethinkDataImporterService.php` | Dispatches Rethink importers for agencies, students, staff, payers, services, and events. |

These classes depend on the surrounding Laravel models, jobs, and Rethink importer contracts. They are not a standalone app.
