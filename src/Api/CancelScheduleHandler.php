<?php

namespace Symbiote\AdvancedWorkflow\Api;

use SilverStripe\Admin\Api\ApiContext;
use SilverStripe\Admin\Api\ApiException;
use Symbiote\AdvancedWorkflow\Extensions\WorkflowEmbargoExpiryExtension;

/**
 * Action cancel-schedule: clears both dates, and the write deletes the unfinished jobs.
 * The registry check is canPublish.
 */
class CancelScheduleHandler
{
    public function handle(ApiContext $context, array $data): void
    {
        $record = $context->getRecord();
        if (!$record->hasExtension(WorkflowEmbargoExpiryExtension::class)) {
            throw new ApiException(422, 'action_not_available', 'The action does not apply to this record.');
        }
        $record->PublishOnDate = null;
        $record->UnPublishOnDate = null;
        $record->write();
    }
}
