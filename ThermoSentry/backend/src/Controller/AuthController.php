<?php

namespace App\Controller;

use App\Exception\AccountLockedException;
use App\Service\AuthService;
use App\Service\AuditService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

#[Route('/api/auth')]
class AuthController extends AbstractController
{
    public function __construct(
        private AuthService $authService,
        private AuditService $auditService,
    ) {
    }

    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['username']) || !isset($data['password'])) {
            return $this->json(['error' => 'Username and password are required'], Response::HTTP_BAD_REQUEST);
        }

        $username = trim($data['username']);
        $password = $data['password'];

        if ($username === '' || $password === '') {
            return $this->json(['error' => 'Username and password cannot be empty'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $user = $this->authService->authenticate($username, $password, $request->getClientIp());

            $token = bin2hex(random_bytes(32));
            $user->setApiToken($token);
            $this->getDoctrine()->getManager()->flush();

            $this->auditService->log(
                $user->getId(),
                'SESSION_CREATED',
                'User',
                $user->getId(),
                ['token_prefix' => substr($token, 0, 8)],
                $request->getClientIp(),
            );

            return $this->json([
                'token' => $token,
                'user' => [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'email' => $user->getEmail(),
                    'role' => $user->getRole()?->getName(),
                ],
            ], Response::HTTP_OK);
        } catch (AccountLockedException $e) {
            return $this->json([
                'error' => 'Account is locked',
                'locked_until' => $e->getLockedUntil()?->format('c'),
            ], Response::HTTP_FORBIDDEN);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_UNAUTHORIZED);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Internal server error'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/logout', name: 'api_auth_logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $user = $this->getUser();

        if ($user !== null) {
            $this->auditService->log(
                $user->getId(),
                'LOGOUT',
                'User',
                $user->getId(),
                null,
                $request->getClientIp(),
            );
        }

        return $this->json(['message' => 'Logged out successfully'], Response::HTTP_OK);
    }
}
