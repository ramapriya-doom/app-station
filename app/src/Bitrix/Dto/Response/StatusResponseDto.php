<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Response;

/**
 * Неизменяемый DTO для стандартных JSON-ответов со статусом операции или текстом ошибки.
 */
final readonly class StatusResponseDto
{
    /**
     * @param ResponseStatus $status  Статус выполнения ('ok' или 'error')
     * @param string|null    $message Опциональное описание ошибки или информационное сообщение
     */
    public function __construct(
        public ResponseStatus $status,
        public ?string $message = null,
    ) {
    }
}
