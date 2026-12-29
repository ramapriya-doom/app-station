<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Request;

/**
 * Неизменяемый DTO с данными входящего события или исходящего вебхука от Битрикс24.
 */
final readonly class EventPayloadDto
{
    /**
     * @param BitrixEvent               $event Символьный код события в верхнем регистре (например, 'ONCRMDEALADD')
     * @param array<string, mixed> $data  Полезная нагрузка события из ключа `data`
     */
    public function __construct(
        public BitrixEvent $event,
        public array $data = [],
    ) {
    }
}
