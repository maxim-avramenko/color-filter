<?php

namespace App\Controller;

use App\Entity\OzonUsers;
use App\Repository\OzonUsersRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/ozon-users', defaults: ['_stateless' => true])]
final class OzonUsersController extends AbstractController
{
    public function __construct(
        private readonly OzonUsersRepository $ozonUsersRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'api_ozon_users_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $users = $this->ozonUsersRepository->findBy([], ['id' => 'ASC']);

        return new JsonResponse(array_map($this->serializeUser(...), $users));
    }

    #[Route('', name: 'api_ozon_users_save', methods: ['POST'])]
    public function save(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        if (!isset($data['order_id'])) {
            return new JsonResponse(['error' => 'order_id is required'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_numeric($data['order_id'])) {
            return new JsonResponse(['error' => 'order_id must be a number'], Response::HTTP_BAD_REQUEST);
        }

        $orderId = (string) $data['order_id'];
        $user = $this->ozonUsersRepository->findOneBy(['orderId' => $orderId]);
        $isNew = $user === null;
        $now = new \DateTimeImmutable();

        if ($isNew) {
            $user = new OzonUsers();
            $user->setOrderId($orderId);
            $user->setCreatedAt($now);
        } else {
            $user->setUpdatedAt($now);
        }

        $user->setFio(isset($data['fio']) ? (string) $data['fio'] : null);
        $user->setPhone(isset($data['phone']) ? (string) $data['phone'] : null);
        $user->setEmail(isset($data['email']) ? (string) $data['email'] : null);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return new JsonResponse(
            $this->serializeUser($user),
            $isNew ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    /**
     * @return array<string, int|string|null>
     */
    private function serializeUser(OzonUsers $user): array
    {
        return [
            'id' => $user->getId(),
            'order_id' => $user->getOrderId(),
            'fio' => $user->getFio(),
            'phone' => $user->getPhone(),
            'email' => $user->getEmail(),
            'created_at' => $user->getCreatedAt()?->format(\DateTimeInterface::ATOM),
            'updated_at' => $user->getUpdatedAt()?->format(\DateTimeInterface::ATOM),
        ];
    }
}
