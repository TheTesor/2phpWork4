<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\CityNotFoundException;
use App\Exception\WeatherApiUnavailableException;
use App\Service\WeatherService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class WeatherController
{
    public function __construct(private readonly WeatherService $weatherService)
    {
    }

    #[Route('/api/weather', name: 'api_weather', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $city = trim((string) $request->query->get('city', ''));

        if ($city == '') {
            return new JsonResponse([
                'message' => 'Query parameter "city" is required',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        try {
            $weather = $this->weatherService->getWeatherByCity($city);

            return new JsonResponse($weather, JsonResponse::HTTP_OK);
        } catch (CityNotFoundException) {
            return new JsonResponse([
                'message' => 'City not found',
            ], JsonResponse::HTTP_BAD_REQUEST);
        } catch (WeatherApiUnavailableException) {
            return new JsonResponse([
                'message' => 'Weather API is unavailable',
            ], JsonResponse::HTTP_SERVICE_UNAVAILABLE);
        }
    }
}
