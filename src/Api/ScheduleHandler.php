<?php

namespace Symbiote\AdvancedWorkflow\Api;

use DateTimeImmutable;
use SilverStripe\Admin\Api\ApiContext;
use SilverStripe\Admin\Api\ApiException;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\FieldType\DBDatetime;
use Symbiote\AdvancedWorkflow\Extensions\WorkflowEmbargoExpiryExtension;
use Symbiote\AdvancedWorkflow\Services\WorkflowService;

/**
 * Action schedule: sets PublishOnDate and UnPublishOnDate. The registry check is canPublish.
 *
 * The page write queues the jobs (WorkflowEmbargoExpiryExtension::onBeforeWrite()), so this class stores dates only.
 */
class ScheduleHandler
{
    private const INPUT_FORMAT = '!Y-m-d\TH:i:s';

    private const KEYS = ['publishOn' => 'PublishOnDate', 'unpublishOn' => 'UnPublishOnDate'];

    public function handle(ApiContext $context, array $data): void
    {
        $record = $context->getRecord();
        if (!$record->hasExtension(WorkflowEmbargoExpiryExtension::class)) {
            throw new ApiException(422, 'action_not_available', 'The action does not apply to this record.');
        }
        if (Injector::inst()->get(WorkflowService::class)->getDefinitionFor($record)) {
            throw new ApiException(422, 'workflow_in_effect', 'A workflow decides when this record is published.');
        }
        foreach (array_keys($data) as $key) {
            if (!isset(static::KEYS[$key])) {
                throw new ApiException(422, 'field_not_writable', "$key is not writable.", $key);
            }
        }
        $now = DBDatetime::now()->getTimestamp();
        $dates = [];
        foreach (static::KEYS as $key => $fieldName) {
            $dates[$key] = array_key_exists($key, $data)
                ? $this->readDate($data[$key], $key, $now)
                : ($record->$fieldName ?: null);
        }
        if ($dates['publishOn']
            && $dates['unpublishOn']
            && strtotime($dates['unpublishOn']) <= strtotime($dates['publishOn'])
        ) {
            throw new ApiException(422, 'invalid_schedule', 'unpublishOn must be later than publishOn.', 'unpublishOn');
        }
        foreach (static::KEYS as $key => $fieldName) {
            $record->$fieldName = $dates[$key];
        }
        $record->write();
    }

    private function readDate(mixed $value, string $key, int $now): ?string
    {
        if ($value === null) {
            return null;
        }
        $date = is_string($value) ? DateTimeImmutable::createFromFormat(static::INPUT_FORMAT, $value) : false;
        // createFromFormat() rolls 2026-02-30 over to March and only reports it as a warning.
        // getLastErrors() is false when clean.
        if (!$date || DateTimeImmutable::getLastErrors() !== false) {
            throw new ApiException(422, 'invalid_schedule', "$key must be a date as YYYY-MM-DDTHH:MM:SS.", $key);
        }
        if ($date->getTimestamp() <= $now) {
            throw new ApiException(422, 'invalid_schedule', "$key must be later than now.", $key);
        }
        return $date->format('Y-m-d H:i:s');
    }
}
