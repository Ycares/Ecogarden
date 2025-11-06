<?php

namespace App\Controller;

use App\Entity\User;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class MeteoController extends AbstractController
{
    public function __construct(
        private HttpClientInterface $http,
        private CacheItemPoolInterface $cache,
        private string $apiKey
    ) {}

    #[Route('/meteo', name: 'meteo_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
        }

        $city = trim((string) $user->getCity());
        $country = $user->getCountryCode() ?: 'FR';

        if ($city === '') {
            return $this->json(['error' => 'La ville de votre profil est vide'], Response::HTTP_BAD_REQUEST);
        }

        return $this->fetchWeather($city, $country);
    }

    #[Route('/meteo/{ville}', name: 'meteo_city', methods: ['GET'])]
    public function city(string $ville): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $country = $user?->getCountryCode();

        
        if ($ville === '') {
            return $this->json(['error' => 'Le paramètre ville est requis'], Response::HTTP_BAD_REQUEST);
        }

        return $this->fetchWeather($ville, $country);
    }

    private function fetchWeather(string $city, string $country): JsonResponse
    {
        $limit = 1;
        $ttlGeocode = 600;
        $ttlWeather = 300;

        $geoKey = sprintf('ow_geocode_%s_%s_limit_%d',
            strtolower(trim($city)),
            strtoupper(trim($country)),
            $limit
        );

        $geoItem = $this->cache->getItem($geoKey);
        if (!$geoItem->isHit()) {
            try {
                $geoResults = $this->http->request(
                    'GET',
                    'https://api.openweathermap.org/geo/1.0/direct',
                    [
                        'query' => [
                            'q'     => trim($city . ',' . $country),
                            'limit' => $limit,
                            'appid' => $this->apiKey,
                        ],
                        'timeout' => 10,
                    ]
                )->toArray(false);

                if (count($geoResults) === 0) {
                    return $this->json(['error' => 'Ville introuvable'], Response::HTTP_NOT_FOUND);
                }

                $geoItem->set($geoResults);
                $geoItem->expiresAfter($ttlGeocode);
                $this->cache->save($geoItem);
            } catch (\Throwable $e) {
                return $this->json(['error' => 'Erreur géocodage OpenWeather'], Response::HTTP_BAD_GATEWAY);
            }
        } else {
             $geoResults = $geoItem->get();
        }

        $lat = $geoResults[0]['lat'] ?? null;
        $lon = $geoResults[0]['lon'] ?? null;

        if ($lat === null || $lon === null) {
            return $this->json(['error' => 'Coordonnées indisponibles'], Response::HTTP_BAD_GATEWAY);
        }

        $weatherKey = sprintf('ow_weather_%s_%s', $lat, $lon);
        $weatherItem = $this->cache->getItem($weatherKey);

        if (!$weatherItem->isHit()) {
            try {
                $weather = $this->http->request(
                    'GET',
                    'https://api.openweathermap.org/data/2.5/weather',
                    [
                        'query' => [
                            'lat'   => $lat,
                            'lon'   => $lon,
                            'appid' => $this->apiKey,
                            'units' => 'metric',
                            'lang'  => 'fr',
                        ],
                        'timeout' => 10,
                    ]
                )->toArray(false);

                if (!is_array($weather) || !isset($weather['main'])) {
                    return $this->json(['error' => 'Météo indisponible'], Response::HTTP_BAD_GATEWAY);
                }

                $weatherItem->set($weather);
                $weatherItem->expiresAfter($ttlWeather);
                $this->cache->save($weatherItem);
            } catch (\Throwable $e) {
                return $this->json(['error' => 'Erreur OpenWeather'], Response::HTTP_BAD_GATEWAY);
            }
        } else {
            $weather = $weatherItem->get();
        }

        $out = [
            'location' => [
                'name' => $geoResults[0]['name'] ?? $city,
                'country' => $country
            ],
            'weather' => [
                'Température'       => $weather['main']['temp']        ?? null,
                'Ressenti'          => $weather['main']['feels_like']  ?? null,
                'Humidité'          => $weather['main']['humidity']    ?? null,
                'Description'       => $weather['weather'][0]['description'] ?? null,
                'Lever de soleil'   => $weather['sys']['sunrise']      ?? null,
                'Coucher de soleil' => $weather['sys']['sunset']       ?? null,
            ]
        ];

        return $this->json($out, Response::HTTP_OK);
    }

}
