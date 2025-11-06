<?php

namespace App\Controller;

use App\Repository\ConseilRepository;
use App\Entity\Conseil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ConseilControlleur extends AbstractController
{
    public function __construct(private ConseilRepository $repo, private EntityManagerInterface $em) {}

    #[Route('/conseil', name: 'conseil_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $date = new \DateTimeZone('Europe/Paris');
        $currentMonth = (new \DateTimeImmutable('now', $date))->format('n');

        $items = $this->repo->findByMonth($currentMonth);

        return $this->json([
            'month' => $currentMonth,
            'count' => count($items),
            'conseils' => array_map(fn(Conseil $c) => [
                'id'      => $c->getId(),
                'content' => $c->getContent(),
            ], $items)
        ], Response::HTTP_OK);
    }

    #[Route('/conseil/{mois}', name: 'conseil_by_month', requirements: ['mois' => '\\d+'], methods: ['GET'])]
    public function byMonth(string $mois): JsonResponse
    {
        $month = (int) $mois;

        if ($month < 1 || $month > 12) {
            return $this->json([
                'error' => 'Le paramètre mois doit être un entier entre 1 et 12.'
            ], Response::HTTP_BAD_REQUEST);
        }

        $items = $this->repo->findByMonth($month);

        return $this->json([
            'month' => $month,
            'count' => count($items),
            'conseils' => array_map(fn(Conseil $c) => [
                'id'      => $c->getId(),
                'content' => $c->getContent(),
            ], $items)
        ], Response::HTTP_OK);
    }

    #[Route('/conseil', name: 'conseil_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Payload JSON invalide'], Response::HTTP_BAD_REQUEST);
        }

        $content = trim((string)($data['content'] ?? ''));
        $months  = $data['months'] ?? [];

        if ($content === '') {
            return $this->json(['error' => 'Le champ content est requis'], Response::HTTP_BAD_REQUEST);
        }
        if (!is_array($months) || empty($months)) {
            return $this->json(['error' => 'Le champ month doit être un tableau non vide'], Response::HTTP_BAD_REQUEST);
        }

        $months = array_values(array_unique(array_map('intval', $months)));
        foreach ($months as $m) {
            if ($m < 1 || $m > 12) {
                return $this->json(['error' => 'Chaque mois doit être entre 1 et 12'], Response::HTTP_BAD_REQUEST);
            }
        }

        $conseil = (new Conseil())
            ->setContent($content)
            ->setMonths($months)
            ->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($conseil);
        $this->em->flush();

        return $this->json([
            'id'      => $conseil->getId(),
            'content' => $conseil->getContent(),
            'months'  => $conseil->getMonths(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/conseil/{id}', name: 'conseil_update', requirements: ['id' => '\\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $conseil = $this->repo->find($id);
        if (!$conseil) {
            return $this->json(['error' => 'Conseil non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Payload JSON invalide'], Response::HTTP_BAD_REQUEST);
        }

        if (array_key_exists('content', $data)) {
            $content = trim((string)($data['content'] ?? ''));
            if ($content === '') {
                return $this->json(['error' => 'Le champ content ne peut pas être vide'], Response::HTTP_BAD_REQUEST);
            }
            $conseil->setContent($content);
        }

        if (array_key_exists('months', $data)) {
            $months = $data['months'];
            if (!is_array($months) || empty($months)) {
                return $this->json(['error' => 'Le champ months doit être un tableau non vide'], Response::HTTP_BAD_REQUEST);
            }
            $months = array_values(array_unique(array_map('intval', $months)));
            foreach ($months as $m) {
                if ($m < 1 || $m > 12) {
                    return $this->json(['error' => 'Chaque mois doit être un entier entre 1 et 12'], Response::HTTP_BAD_REQUEST);
                }
            }
            $conseil->setMonths($months);
        }

        $conseil->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();

        return $this->json([
            'id'      => $conseil->getId(),
            'content' => $conseil->getContent(),
            'months'  => $conseil->getMonths(),
        ], Response::HTTP_OK);
    }

    #[Route('/conseil/{id}', name: 'conseil_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
      if (!is_numeric($id) || $id <= 0) {
        return $this->json(['error' => 'L’ID doit être un entier positif'], Response::HTTP_BAD_REQUEST);
      }
      $conseil = $this->repo->find($id);

      if (!$conseil) {
          return $this->json(['error' => 'Conseil non trouvé'], Response::HTTP_NOT_FOUND);
      }

      $this->em->remove($conseil);
      $this->em->flush();

      return $this->json(
          ['message' => 'Conseil supprimé avec succès'],
          Response::HTTP_NO_CONTENT
      );
    }

}
