<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Response;

/**
 * Неизменяемый DTO с результатом фоновой установки приложения Битрикс24.
 *
 * Сериализуется в JSON-ответ контроллера InstallController при установке без UI.
 */
final readonly class InstallResponseDto
{
    /**
     * @param ResponseStatus $status   Статус выполнения операции (например, 'installed')
     * @param string         $code     Уникальный символьный код установленного приложения
     * @param string|null    $memberId Уникальный идентификатор портала Битрикс24 (`member_id`)
     */
    public function __construct(
        public ResponseStatus $status,
        public string $code,
        public ?string $memberId,
    ) {
    }
}
