<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Repository\RoleRepository;
use App\Service\AuthService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/users')]
class UserController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private AuthService $authService,
    ) {
    }

    #[Route('', name: 'api_users_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $users = $this->userRepository->findAll();

        $result = [];
        foreach ($users as $user) {
            $result[] = [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'email' => $user->getEmail(),
                'role' => $user->getRole()?->getName(),
                'is_active' => $user->isIsActive(),
                'failed_login_attempts' => $user->getFailedLoginAttempts(),
                'locked_until' => $user->getLockedUntil()?->format('c'),
                'created_at' => $user->getCreatedAt()?->format('c'),
            ];
        }

        return $this->json($result, Response::HTTP_OK);
    }

    #[Route('', name: 'api_users_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['username', 'email', 'password', 'role'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                return $this->json(['error' => sprintf('%s is required', $field)], Response::HTTP_BAD_REQUEST);
            }
        }

        $username = trim($data['username']);
        $email = trim($data['email']);
        $password = $data['password'];
        $roleName = trim($data['role']);

        if (!$this->userRepository->isUsernameAvailable($username)) {
            return $this->json(['error' => 'Username already exists'], Response::HTTP_CONFLICT);
        }

        if (!$this->userRepository->isEmailAvailable($email)) {
            return $this->json(['error' => 'Email already exists'], Response::HTTP_CONFLICT);
        }

        $passwordErrors = $this->authService->validatePassword($password);
        if (!empty($passwordErrors)) {
            return $this->json(['error' => implode(', ', $passwordErrors)], Response::HTTP_BAD_REQUEST);
        }

        $role = $this->roleRepository->findOneBy(['name' => $roleName]);
        if ($role === null) {
            return $this->json(['error' => 'Invalid role'], Response::HTTP_BAD_REQUEST);
        }

        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setRole($role);
        $user->setIsActive(true);

        $hash = $this->passwordHasher->hashPassword($user, $password);
        $user->setPasswordHash($hash);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json([
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'role' => $user->getRole()?->getName(),
            'is_active' => $user->isIsActive(),
            'created_at' => $user->getCreatedAt()?->format('c'),
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_users_update', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $user = $this->userRepository->find($id);

        if ($user === null) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid request body'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['email'])) {
            $email = trim($data['email']);
            if (!$this->userRepository->isEmailAvailable($email, $id)) {
                return $this->json(['error' => 'Email already exists'], Response::HTTP_CONFLICT);
            }
            $user->setEmail($email);
        }

        if (isset($data['role'])) {
            $role = $this->roleRepository->findOneBy(['name' => $data['role']]);
            if ($role === null) {
                return $this->json(['error' => 'Invalid role'], Response::HTTP_BAD_REQUEST);
            }
            $user->setRole($role);
        }

        if (isset($data['is_active'])) {
            $user->setIsActive((bool) $data['is_active']);
        }

        if (isset($data['password'])) {
            $passwordErrors = $this->authService->validatePassword($data['password']);
            if (!empty($passwordErrors)) {
                return $this->json(['error' => implode(', ', $passwordErrors)], Response::HTTP_BAD_REQUEST);
            }
            $hash = $this->passwordHasher->hashPassword($user, $data['password']);
            $user->setPasswordHash($hash);
        }

        $this->entityManager->flush();

        return $this->json([
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'role' => $user->getRole()?->getName(),
            'is_active' => $user->isIsActive(),
            'created_at' => $user->getCreatedAt()?->format('c'),
        ], Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'api_users_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['error' => 'Admin access required'], Response::HTTP_FORBIDDEN);
        }

        $user = $this->userRepository->find($id);

        if ($user === null) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $currentUser = $this->getUser();
        if ($currentUser !== null && $currentUser->getId() === $id) {
            return $this->json(['error' => 'Cannot delete your own account'], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return $this->json(['message' => 'User deleted successfully'], Response::HTTP_OK);
    }
}
