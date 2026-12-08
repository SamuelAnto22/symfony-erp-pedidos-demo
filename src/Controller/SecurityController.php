<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

class SecurityController extends AbstractController
{
    #[Route('/switch-profile/{role}', name: 'app_switch_profile', methods: ['GET'])]
    public function switchProfile(string $role, Request $request): RedirectResponse
    {
        $users = [
            'admin' => ['email' => 'admin@nexus-erp.es', 'roles' => ['ROLE_ADMIN'], 'name' => 'Admin ERP'],
            'almacen' => ['email' => 'almacen@nexus-erp.es', 'roles' => ['ROLE_ALMACEN'], 'name' => 'Operario Almacén'],
            'postventa' => ['email' => 'postventa@nexus-erp.es', 'roles' => ['ROLE_POSTVENTA'], 'name' => 'Agente Postventa'],
        ];

        if (!isset($users[$role])) {
            $role = 'admin';
        }

        $userData = $users[$role];
        $user = new InMemoryUser($userData['email'], '', $userData['roles']);

        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
        $this->container->get('security.token_storage')->setToken($token);
        $request->getSession()->set('_security_main', serialize($token));

        $referer = $request->headers->get('referer') ?: $this->generateUrl('app_dashboard');
        return $this->redirect($referer);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
?>
