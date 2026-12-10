<?php

namespace App\Services\AiCare;

interface AiCareProvider
{
    /** @return array{available:bool, reply?:string, escalation_required?:bool, provider?:string} */
    public function respond(array $messages, array $context = []): array;
}
