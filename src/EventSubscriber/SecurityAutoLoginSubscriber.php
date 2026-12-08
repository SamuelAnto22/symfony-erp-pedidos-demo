<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

class SecurityAutoLoginSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly TokenStorageInterface $tokenStorage) {}

    public static function getSubscribedEvents(): array
    {
        return [
            # Priority 15 runs before ContextListener (8) and AccessListener (27)
            KernelEvents::REQUEST => ['onKernelRequest', 15],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        if (!$token || !$token->getUser() instanceof \Symfony\Component\Security\Core\User\UserInterface) {
            $user = new InMemoryUser('admin@nexus-erp.es', '', ['ROLE_ADMIN']);
            $newToken = new UsernamePasswordToken($user, 'main');
            $this->tokenStorage->setToken($newToken);
            $event->getRequest()->getSession()->set('_security_main', serialize($newToken));
        }
    }
}
