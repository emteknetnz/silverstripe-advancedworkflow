<?php

namespace Symbiote\AdvancedWorkflow\Api;

use SilverStripe\Admin\Api\ApiContext;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Admin\Api\ApiException;
use Symbiote\AdvancedWorkflow\DataObjects\WorkflowAction;
use Symbiote\AdvancedWorkflow\Services\WorkflowService;

/**
 * Action workflow-transition: moves the running workflow along one transition.
 *
 * The registry check is canEditWorkflow. WorkflowService::executeTransition() checks neither that nor
 * WorkflowTransition::canExecute(), so the transition is checked against validTransitions() here.
 */
class TransitionHandler
{
    public function handle(ApiContext $context, array $data): void
    {
        $record = $context->getRecord();
        $instance = Injector::inst()->get(WorkflowService::class)->getWorkflowFor($record);
        $transitionID = $data['transition'] ?? null;
        $valid = is_int($transitionID) && $instance && $instance->validTransitions()->byID($transitionID);
        if (!$valid) {
            throw new ApiException(422, 'transition_not_available', 'The transition is not available.', 'transition');
        }
        if (array_key_exists('comment', $data)) {
            $action = $instance->CurrentAction();
            // A fresh query: BaseAction() can come from the DataList record cache and miss a changed AllowCommenting
            if (!WorkflowAction::get()->byID($action->BaseActionID)?->AllowCommenting) {
                throw new ApiException(422, 'field_not_writable', 'This step does not allow a comment.', 'comment');
            }
            $action->Comment = (string) $data['comment'];
            $action->write();
        }
        Injector::inst()->get(WorkflowService::class)->executeTransition($record, $transitionID);
    }
}
