<?php

namespace Symbiote\AdvancedWorkflow\Api;

use SilverStripe\Admin\Api\ApiContext;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Admin\Api\ApiException;
use Symbiote\AdvancedWorkflow\Services\ExistingWorkflowException;
use Symbiote\AdvancedWorkflow\Services\WorkflowService;

/**
 * Action workflow-start: starts a workflow on the record. The registry check is canEdit.
 */
class StartWorkflowHandler
{
    public function handle(ApiContext $context, array $data): void
    {
        $definition = $data['definition'] ?? null;
        if ($definition !== null && !is_int($definition)) {
            throw new ApiException(422, 'invalid_value', 'definition must be an integer ID.', 'definition');
        }
        try {
            Injector::inst()->get(WorkflowService::class)->startWorkflow(
                $context->getRecord(),
                $definition ?: null
            );
        } catch (ExistingWorkflowException) {
            throw new ApiException(422, 'workflow_running', 'The record already has a workflow running.');
        }
    }
}
