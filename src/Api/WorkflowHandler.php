<?php

namespace Symbiote\AdvancedWorkflow\Api;

use SilverStripe\Admin\Api\ApiContext;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Admin\Api\SubResourceListHandler;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\RequestHandler;
use SilverStripe\ORM\DataObject;
use Symbiote\AdvancedWorkflow\Extensions\WorkflowApplicable;
use Symbiote\AdvancedWorkflow\Services\WorkflowService;

/**
 * GET <record>/workflow: the definition that applies, the running instance and the transitions out of its step.
 */
class WorkflowHandler implements SubResourceListHandler
{
    public function appliesTo(DataObject $record): bool
    {
        return $record->hasExtension(WorkflowApplicable::class);
    }

    public function listSubResource(HTTPRequest $request, ApiContext $context, RequestHandler $controller): array
    {
        $record = $context->getRecord();
        $service = Injector::inst()->get(WorkflowService::class);
        $definition = $service->getDefinitionFor($record);
        $instance = $service->getWorkflowFor($record);
        $currentAction = $instance?->CurrentAction();
        $transitions = [];
        foreach ($instance ? $instance->validTransitions() : [] as $transition) {
            $transitions[] = ['ID' => $transition->ID, 'Title' => $transition->Title];
        }
        return [
            'definition' => $definition ? ['ID' => $definition->ID, 'Title' => $definition->Title] : null,
            'instance' => $instance ? [
                'ID' => $instance->ID,
                'WorkflowStatus' => $instance->WorkflowStatus,
                'currentAction' => [
                    'Title' => $currentAction->BaseAction()->Title,
                    'AllowCommenting' => (bool) $currentAction->BaseAction()->AllowCommenting,
                ],
            ] : null,
            'transitions' => $transitions,
        ];
    }
}
