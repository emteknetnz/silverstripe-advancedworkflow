<?php

namespace Symbiote\AdvancedWorkflow\Api;

use SilverStripe\Admin\Api\ApiContext;
use SilverStripe\Admin\Api\SubResourceListHandler;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\RequestHandler;
use SilverStripe\ORM\DataObject;
use Symbiote\AdvancedWorkflow\Extensions\WorkflowEmbargoExpiryExtension;
use Symbiote\QueuedJobs\Api\JobHandler;
use Symbiote\QueuedJobs\DataObjects\QueuedJobDescriptor;

/**
 * GET <record>/schedule: the scheduled and requested dates and the addresses of the two jobs.
 */
class ScheduleStateHandler implements SubResourceListHandler
{
    public function appliesTo(DataObject $record): bool
    {
        return $record->hasExtension(WorkflowEmbargoExpiryExtension::class);
    }

    public function listSubResource(HTTPRequest $request, ApiContext $context, RequestHandler $controller): array
    {
        $record = $context->getRecord();
        return [
            'publishOn' => $this->formatDate($record->PublishOnDate),
            'unpublishOn' => $this->formatDate($record->UnPublishOnDate),
            'desiredPublishOn' => $this->formatDate($record->DesiredPublishDate),
            'desiredUnpublishOn' => $this->formatDate($record->DesiredUnPublishDate),
            'publishJob' => $this->createJobLink($record->PublishJobID),
            'unpublishJob' => $this->createJobLink($record->UnPublishJobID),
        ];
    }

    private function formatDate(?string $stored): ?string
    {
        return $stored ? str_replace(' ', 'T', $stored) : null;
    }

    private function createJobLink(mixed $jobID): ?string
    {
        if (!$jobID || !QueuedJobDescriptor::get()->byID($jobID)) {
            return null;
        }
        return (new JobHandler())->createLink($jobID);
    }
}
