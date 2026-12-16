<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\RoomRequest;
use App\Support\Val;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MatchReasonWriter
{
    private bool $aiDisabled = false;

    private int $aiCalls = 0;

    /** Call at the start of each matching run: resets the per-run AI cap and circuit breaker. */
    public function reset(): void
    {
        $this->aiDisabled = false;
        $this->aiCalls = 0;
    }

    public function write(RoomRequest $request, Listing $listing, array $scored, bool $withAi): string
    {
        if ($withAi && $this->canUseAi()) {
            $text = $this->askAi($request, $listing, $scored);

            if ($text !== null) {
                return $text;
            }
        }

        return $this->template($scored['factors']);
    }

    public function template(array $factors): string
    {
        $parts = [
            match ($factors['relation']) {
                'adjacent' => 'Adjacent area',
                'nearby' => 'Nearby area',
                default => 'Same area',
            },
            'budget covers the rent',
        ];

        if ($factors['term'] === 'match') {
            $parts[] = 'same term';
        }

        if ($factors['offer_type'] === 'match') {
            $parts[] = 'same room type';
        }

        return ucfirst(implode(', ', $parts)) . '.';
    }

    private function canUseAi(): bool
    {
        return config('matching.ai.enabled')
            && filled(config('matching.ai.key'))
            && ! $this->aiDisabled
            && $this->aiCalls < (int) config('matching.ai.max_per_run');
    }

    private function askAi(RoomRequest $request, Listing $listing, array $scored): ?string
    {
        $this->aiCalls++;

        // Structured facts only. No names, no phone numbers.
        $payload = [
            'relation' => $scored['factors']['relation'],
            'matched' => [
                'budget' => true,
                'term' => $scored['factors']['term'],
                'room_type' => $scored['factors']['offer_type'],
            ],
            'request' => [
                'max_budget_sar' => $request->max_budget,
                'term' => $request->term,
                'room_type' => $request->offer_type,
                'people' => $request->people_count,
            ],
            'listing' => [
                'area' => $listing->area?->name,
                'price_sar' => $listing->price,
                'term' => Val::of($listing->term),
                'room_type' => Val::of($listing->offer_type),
                'suitable_for' => Val::of($listing->gender_policy),
            ],
        ];

        try {
            $response = Http::withHeaders([
                'x-api-key' => config('matching.ai.key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout((int) config('matching.ai.timeout'))->post('https://api.anthropic.com/v1/messages', [
                'model' => config('matching.ai.model'),
                'max_tokens' => 60,
                'system' => 'You explain why a room matches a person\'s request. Reply with ONE plain English sentence, maximum 20 words. Use only the facts in the JSON. Do not invent anything. Output the sentence only.',
                'messages' => [['role' => 'user', 'content' => json_encode($payload)]],
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Anthropic API status ' . $response->status());
            }

            $text = trim((string) data_get($response->json(), 'content.0.text'));

            if ($text === '' || str_contains($text, "\n") || str_word_count($text) > 25) {
                return null;
            }

            return $text;
        } catch (Throwable $e) {
            // Circuit breaker: stop calling the API for the rest of this run.
            $this->aiDisabled = true;
            Log::warning('Match reason AI failed: ' . $e->getMessage());

            return null;
        }
    }
}