<?php

namespace App\Services\AiCare;

class DisabledAiCareProvider implements AiCareProvider
{
    public function respond(array $messages, array $context = []): array
    {
        return [
            'available' => false,
            'provider' => 'disabled',
            'escalation_required' => true,
            'reply' => 'Sahabat AI Care belum tersedia. Untuk bantuan sekarang, hubungi guru BK, orang tua, atau petugas sekolah. Jika ada bahaya langsung, cari orang dewasa tepercaya di dekatmu sekarang.',
        ];
    }
}
