<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\CityNotFoundException;
use App\Exception\WeatherApiUnavailableException;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class WeatherService
{
    private const OPEN_WEATHER_URL = 'https://api.openweathermap.org/data/2.5/weather';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $openWeatherApiKey,
    ) {
    }

    /**
     * @return array{city: string, temperature: int, feels_like: int, humidity: int, description: string}
     */
    public function getWeatherByCity(string $city): array
    {
        try {
            $response = $this->httpClient->request('GET', self::OPEN_WEATHER_URL, [
                'query' => [
                    'q' => $city,
                    'appid' => $this->openWeatherApiKey,
                    'units' => 'metric',
                ],
            ]);
            $statusCode = $response->getStatusCode();
            if ($statusCode === 404) {
                throw new CityNotFoundException('City not found');
            }

            if ($statusCode >= 500) {
                throw new WeatherApiUnavailableException('Weather API is unavailable');
            }

            if ($statusCode >= 400) {
                throw new WeatherApiUnavailableException('Weather API request failed');
            }

            $data = $response->toArray(false);
        } catch (TransportExceptionInterface $exception) {
            throw new WeatherApiUnavailableException('Weather API is unavailable', 0, $exception);
        }

        if (isset($data['cod']) && (string) $data['cod'] === '404') {
            throw new CityNotFoundException('City not found');
        }

        if (!isset($data['main'], $data['weather'][0]['description'], $data['name'])) {
            throw new WeatherApiUnavailableException('Invalid response from weather API');
        }

        return [
            'city' => (string) $data['name'],
            'temperature' => (int) round((float) $data['main']['temp']),
            'feels_like' => (int) round((float) $data['main']['feels_like']),
            'humidity' => (int) $data['main']['humidity'],
            'description' => (string) $data['weather'][0]['description'],
        ];
    }
}
