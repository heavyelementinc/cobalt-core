<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin;

use Cobalt\Integrations\Final\GhostAdmin\Models\GhostTier;
use Generator;

class GhostAPITiers extends GhostAdmin
{
    /**
     * Fetches individual tier data from the Ghost API.
     *
     * @param list<string> $include
     */
    public function fetchTierData(
        string $id,
        array $include = ['monthly_price', 'yearly_price', 'benefits'],
    ): ?GhostTier {
        if ($id === '') {
            return null;
        }

        $query = $include === []
            ? ''
            : '?' . http_build_query(['include' => implode(',', $include)]);
        $url = $this->get_host() . '/ghost/api/admin/tiers/' . rawurlencode($id) . '/' . $query;
        $response = $this->fetch(
            method: 'GET',
            action: $url,
        );

        if (($response['error'] ?? null) !== null) {
            return null;
        }

        $responseData = $response['response'] ?? null;
        if (!is_array($responseData)) {
            return null;
        }

        $tiers = $responseData['tiers'] ?? null;
        if (!is_array($tiers) || $tiers === []) {
            return null;
        }

        $tierData = $tiers[0] ?? null;
        if (!is_array($tierData)) {
            return null;
        }

        return GhostTier::fromArray($tierData);
    }

    /**
     * Yields tiers from the Ghost API, stopping after the final page.
     *
     * @param list<string> $include
     * @return Generator<int, GhostTier, mixed, void>
     */
    public function yieldTierData(array $include = []): Generator
    {
        $cursor = null;

        while (true) {
            $parameters = ['limit' => 100];
            if ($include !== []) {
                $parameters['include'] = implode(',', $include);
            }
            if ($cursor !== null) {
                $parameters['page'] = $cursor;
            }

            $url = $this->get_host()
                . '/ghost/api/admin/tiers/?'
                . http_build_query($parameters);
            $response = $this->fetch(
                method: 'GET',
                action: $url,
            );

            if (($response['error'] ?? null) !== null) {
                break;
            }

            $responseData = $response['response'] ?? null;
            if (!is_array($responseData)) {
                break;
            }

            $tiers = $responseData['tiers'] ?? null;
            if (!is_array($tiers)) {
                break;
            }

            foreach ($tiers as $tierData) {
                if (!is_array($tierData)) {
                    continue;
                }

                yield GhostTier::fromArray($tierData);
            }

            $pagination = $responseData['meta']['pagination'] ?? null;
            if (!is_array($pagination)) {
                break;
            }

            $nextCursor = $pagination['next'] ?? null;
            if (!is_int($nextCursor) && !is_string($nextCursor)) {
                break;
            }

            $cursor = (string) $nextCursor;
        }
    }

    /**
     * Creates a Ghost tier using the Ghost Admin API.
     */
    public function createTier(GhostTier $tier): ?GhostTier
    {
        $url = $this->get_host() . '/ghost/api/admin/tiers/';
        $response = $this->fetch(
            method: 'POST',
            action: $url,
            data: ['tiers' => [$this->tierToArray($tier)]],
        );

        if (($response['error'] ?? null) !== null) {
            return null;
        }

        return $this->parseTierResponse($response['response'] ?? null);
    }

    /**
     * Updates a Ghost tier using the Ghost Admin API.
     */
    public function updateTierData(string $id, GhostTier $ghostTier): ?GhostTier
    {
        if ($id === '') {
            return null;
        }

        $tierData = $this->tierToArray($ghostTier);
        $tierData['id'] = $id;

        $url = $this->get_host()
            . '/ghost/api/admin/tiers/'
            . rawurlencode($id)
            . '/';
        $response = $this->fetch(
            method: 'PUT',
            action: $url,
            data: ['tiers' => [$tierData]],
        );

        if (($response['error'] ?? null) !== null) {
            return null;
        }

        return $this->parseTierResponse($response['response'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    private function tierToArray(GhostTier $tier): array
    {
        return [
            'name' => $tier->name,
            'description' => $tier->description,
            'slug' => $tier->slug,
            'active' => $tier->active,
            'type' => $tier->type->value,
            'welcome_page_url' => $tier->welcome_page_url,
            'monthly_price' => $tier->monthly_price,
            'yearly_price' => $tier->yearly_price,
            'currency' => $tier->currency,
            'benefits' => $tier->benefits ?? [],
            'visibility' => $tier->visibility->value,
        ];
    }

    /**
     * @param mixed $responseData
     */
    private function parseTierResponse(mixed $responseData): ?GhostTier
    {
        if (!is_array($responseData)) {
            return null;
        }

        $tiers = $responseData['tiers'] ?? null;
        if (!is_array($tiers) || $tiers === []) {
            return null;
        }

        $tierData = $tiers[0] ?? null;
        if (!is_array($tierData)) {
            return null;
        }

        return GhostTier::fromArray($tierData);
    }
}
