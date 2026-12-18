<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Where to go after a successful login:
 * - back to the protected page the user wanted, if there was one;
 * - otherwise an admin goes to the admin area and a client goes to the home page.
 */
class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    use TargetPathTrait;

    public function __construct(private readonly RouterInterface $router)
    {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        $targetPath = $this->getTargetPath($request->getSession(), 'main');
        if (null !== $targetPath) {
            $this->removeTargetPath($request->getSession(), 'main');

            return new RedirectResponse($targetPath);
        }

        if (\in_array('ROLE_ADMIN', $token->getRoleNames(), true)) {
            // Switch to 'admin_dashboard' once the dashboard (step 8g) exists.
            return new RedirectResponse($this->router->generate('admin_reservation_index'));
        }

        return new RedirectResponse($this->router->generate('app_home'));
    }
}