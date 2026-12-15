<?php

// src/EventListener/RequestListener.php
namespace BCedric\SymfonyWorkflowDynamicBundle\EventListener;

use BCedric\SymfonyWorkflowDynamicBundle\Entity\WorkflowEntity;
use BCedric\SymfonyWorkflowDynamicBundle\Service\DynamicWorkflowLoader;
use BCedric\SymfonyWorkflowDynamicBundle\Service\DynamicWorkflowServiceFactory;
use Exception;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class RequestListener
{
    private $wfLoaded = false;

    public function __construct(
        private readonly DynamicWorkflowServiceFactory $dynamicWorkflowServiceFactory,
        private readonly DynamicWorkflowLoader $dynamicWorkflowLoader
    ) {}

    #[AsEventListener()]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$this->wfLoaded) {
            $this->dynamicWorkflowLoader->loadWorkflows();
            $this->wfLoaded = true;
        }
    }

    #[AsEventListener()]
    public function checkTargetIsWorkflowable(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (str_starts_with($request->getPathInfo(), '/workflow/')) {

            $target = $request->attributes->get('target');
            if ($target == null) {
                $body = json_decode($request->getContent(), true);
                if (array_key_exists('target', $body)) {
                    $target = json_decode($request->getContent(), true)['target'];
                }
            }

            if ($target != null) {
                $targetInstance = new $target();
                if (!$targetInstance instanceof WorkflowEntity) {
                    throw new Exception("The target entity is not implementing WorkflowEntity class");
                }
            }
        }
    }
}
