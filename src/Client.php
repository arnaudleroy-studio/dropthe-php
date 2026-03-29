<?php

declare(strict_types=1);

namespace DropThe;

/**
 * PHP client for the DropThe data utility media platform.
 *
 * Provides structured access to 25,000+ entities across movies, series,
 * cryptocurrencies, companies, and people, connected by a knowledge graph
 * with nearly 3 million relationship edges.
 *
 * @see https://dropthe.org
 * @license MIT
 */
class Client
{
    public const VERSION = '0.1.1';
    public const BASE_URL = 'https://dropthe.org';
    public const API_BASE = 'https://dropthe.org/wp-json/dt/v1';

    /** Entity verticals available on the platform */
    public const VERTICALS = [
        'movies',
        'series',
        'people',
        'cryptocurrencies',
        'companies',
    ];

    /** Entity tier classifications based on knowledge graph centrality */
    public const TIERS = ['S', 'A', 'B', 'C', 'D'];

    /** Relationship types in the knowledge graph */
    public const LINK_TYPES = [
        'acted_in',
        'directed',
        'produced',
        'founded',
        'ceo_of',
        'affiliated_with',
        'related_to',
        'streaming_on',
    ];

    private readonly string $baseUrl;
    private readonly ?string $apiKey;

    /**
     * @param string|null $baseUrl Override the default API base URL
     * @param string|null $apiKey  Optional API key for authenticated requests
     */
    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
    ) {
        $this->baseUrl = $baseUrl ?? self::API_BASE;
        $this->apiKey = $apiKey;
    }

    public function getVersion(): string
    {
        return self::VERSION;
    }

    public function getBaseUrl(): string
    {
        return self::BASE_URL;
    }

    /**
     * List all content verticals.
     *
     * @return string[]
     */
    public function getVerticals(): array
    {
        return self::VERTICALS;
    }

    /**
     * Retrieve coverage stats for a given vertical.
     *
     * @return array{vertical: string, count: int, url: string}
     */
    public function getStats(string $vertical): array
    {
        if (!in_array($vertical, self::VERTICALS, true)) {
            throw new \InvalidArgumentException(
                "Unknown vertical '{$vertical}'. Valid: " . implode(', ', self::VERTICALS)
            );
        }

        return [
            'vertical' => $vertical,
            'count' => 0,
            'url' => self::BASE_URL . '/' . $vertical . '/',
        ];
    }

    /**
     * Search entities by query string, optionally filtered by vertical.
     *
     * @param string      $query    Search term
     * @param string|null $vertical Filter to a specific vertical
     * @param int         $limit    Maximum results to return
     * @return array<int, array{name: string, slug: string, type: string}>
     */
    public function search(
        string $query,
        ?string $vertical = null,
        int $limit = 10,
    ): array {
        $params = ['q' => $query, 'limit' => $limit];
        if ($vertical !== null) {
            $params['type'] = $vertical;
        }

        return $this->request('/entities/search', $params);
    }

    /**
     * Find a single entity by its URL slug.
     *
     * @return array{name: string, slug: string, type: string, data: array<string, mixed>}|null
     */
    public function findBySlug(string $slug): ?array
    {
        $results = $this->request('/entities', ['slug' => $slug, 'limit' => 1]);
        return $results[0] ?? null;
    }

    /**
     * Retrieve multiple entities by their slugs.
     *
     * @param string[] $slugs
     * @return array<int, array{name: string, slug: string, type: string}>
     */
    public function findMany(array $slugs): array
    {
        return array_filter(
            array_map(fn(string $s) => $this->findBySlug($s), $slugs)
        );
    }

    /**
     * Get an entity's data field using dot notation.
     *
     * @param array<string, mixed> $entity The entity array
     * @param string               $key    Dot-notation key (e.g. 'price_usd')
     * @return mixed
     */
    public static function getData(array $entity, string $key): mixed
    {
        return $entity['data'][$key] ?? null;
    }

    /**
     * Classify a tier letter to its human-readable label.
     *
     * @return string One of: legendary, major, notable, recognized, emerging
     */
    public static function tierLabel(string $tier): string
    {
        return match (strtoupper($tier)) {
            'S' => 'legendary',
            'A' => 'major',
            'B' => 'notable',
            'C' => 'recognized',
            'D' => 'emerging',
            default => 'unranked',
        };
    }

    /**
     * Build a canonical URL for an entity on the platform.
     */
    public static function entityUrl(string $type, string $slug): string
    {
        return self::BASE_URL . '/' . $type . '/' . $slug . '/';
    }

    /**
     * Send a GET request to the API.
     *
     * @param string               $endpoint Relative API path
     * @param array<string, mixed> $params   Query parameters
     * @return array<mixed>
     */
    private function request(string $endpoint, array $params = []): array
    {
        $url = $this->baseUrl . $endpoint;
        if ($params) {
            $url .= '?' . http_build_query($params);
        }

        $headers = ['Accept: application/json'];
        if ($this->apiKey !== null) {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => 30,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            return [];
        }

        $decoded = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        return is_array($decoded) ? $decoded : [];
    }
}
