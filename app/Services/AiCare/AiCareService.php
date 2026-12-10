<?php

namespace App\Services\AiCare;

use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class AiCareService
{
    public function __construct(private AiCareProvider $provider) {}

    /**
     * Provider-neutral entry point for a future reviewed integration. User text is not logged here.
     *
     * @return array{available:bool, reply?:string, escalation_required?:bool, provider?:string}
     */
    public function respond(int $userId, array $messages, array $context = []): array
    {
        if (!config('ai_care.enabled') || config('ai_care.provider') === 'disabled') {
            return (new DisabledAiCareProvider())->respond([], []);
        }

        $limit = max(1, (int) config('ai_care.rate_limit_per_minute', 10));
        $key = 'ai-care:' . hash_hmac('sha256', (string) $userId, (string) config('app.key'));
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return ['available' => false, 'provider' => 'unavailable', 'escalation_required' => true,
                'reply' => 'Layanan sedang dibatasi. Hubungi guru BK atau petugas sekolah untuk bantuan.'];
        }
        RateLimiter::hit($key, 60);

        try {
            $result = $this->provider->respond($messages, $context);
            return !empty($result['available']) ? $result : (new DisabledAiCareProvider())->respond([], []);
        } catch (Throwable $exception) {
            report($exception);
            return (new DisabledAiCareProvider())->respond([], []);
        }
    }
}
