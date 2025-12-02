<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Exception\ValidationException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityNotFoundException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/v1/api/users', name: 'api_users_')]
class UserController extends AbstractController
{
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ROOT', null, 'Access Denied');

        $data = json_decode($request->getContent(), true);

        if (!isset($data['login'], $data['phone'], $data['pass'])) {
            return new JsonResponse(['error' => 'Missing required fields'], Response::HTTP_BAD_REQUEST);
        }

        /* @var User $user */
        $user = $this->createUser($data, $em, $validator);

        return new JsonResponse([
            'id' => $user->getId(),
            'login' => $user->getLogin(),
            'phone' => $user->getPhone(),
            'pass' => $user->getPass(),
        ], Response::HTTP_CREATED);
    }

    #[Route('', name: 'get', methods: ['GET'])]
    public function get(Request $request, UserRepository $repository): JsonResponse
    {
        /* @var User $user */
        $user = $this->findUser($request, $repository);
        $this->checkOwnershipOrRoot($user->getId());

        return new JsonResponse([
            'login' => $user->getLogin(),
            'phone' => $user->getPhone(),
            'pass' => $user->getPass(),
        ]);
    }

    #[Route('', name: 'update', methods: ['PUT'])]
    public function update(Request $request, EntityManagerInterface $em, ValidatorInterface $validator, UserRepository $repository): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $user = $this->findUser($request, $repository);
        $this->checkOwnershipOrRoot($user->getId());

        if (!isset($data['login'], $data['phone'], $data['pass'])) {
            return new JsonResponse(['error' => 'Missing required fields'], Response::HTTP_BAD_REQUEST);
        }

        /* @var User $user */
        $user
            ->setLogin($data['login'])
            ->setPhone($data['phone'])
            ->setPass($data['pass'])
        ;

        $errors = $validator->validate($user);

        if (count($errors) > 0) {
            throw new ValidationException($errors);
        }

        $em->flush();

        return new JsonResponse(['id' => $user->getId()]);
    }

    #[Route('', name: 'delete', methods: ['DELETE'])]
    public function delete(Request $request, EntityManagerInterface $em, UserRepository $repository): JsonResponse
    {
        $user = $this->findUser($request, $repository);

        $this->denyAccessUnlessGranted('ROLE_ROOT', null, 'Access Denied');

        $em->remove($user);
        $em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function checkOwnershipOrRoot(int $id): void
    {
        $currentUser = $this->getUser();
        if (!in_array('ROLE_ROOT', $currentUser->getRoles(), true) && $currentUser->getId() !== $id) {
            throw $this->createAccessDeniedException('You can only access your own data');
        }
    }

    private function findUser($request, UserRepository $repo): UserInterface|JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $id = is_array($data) && array_key_exists('id', $data) ? $data['id'] : 0;

        $user = $repo->find($id);

        if (!$user) {
            throw new EntityNotFoundException('User not found', Response::HTTP_NOT_FOUND);
        }

        return $user;
    }

    private function createUser(array $data, EntityManagerInterface $em, ValidatorInterface $validator): UserInterface
    {
        $user = new User();
        $user
            ->setLogin($data['login'])
            ->setPhone($data['phone'])
            ->setPass($data['pass'])
        ;

        $errors = $validator->validate($user);

        if (count($errors) > 0) {
            throw new ValidationException($errors);
        }

        $em->persist($user);
        $em->flush();

        return $user;
    }
}
