<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\BigScreenData;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/bigscreen')]
final class BigScreenController extends AbstractController
{
    public function __construct(
        private readonly BigScreenData $bigScreenData,
    ) {}

    #[Route('/summary', name: 'api_bigscreen_summary', methods: ['GET'])]
    public function summary(Request $request): JsonResponse
    {
        $expectedKey = $_ENV['BIGSCREEN_API_KEY'] ?? $_SERVER['BIGSCREEN_API_KEY'] ?? '';
        if ($expectedKey !== '') {
            $providedKey = (string) $request->headers->get('X-BigScreen-Key', '');
            if (!hash_equals($expectedKey, $providedKey)) {
                return new JsonResponse(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
            }
        }

        $response = new JsonResponse($this->bigScreenData->getSummary());
        $response->setPublic();
        $response->setMaxAge(60);

        return $response;
    }
}
