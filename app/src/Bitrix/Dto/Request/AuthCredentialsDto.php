<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Request;

/**
 * Неизменяемый DTO с авторизационными данными входящего запроса от портала Битрикс24.
 */
final readonly class AuthCredentialsDto
{
    /**
     * @param string $memberId         Уникальный идентификатор портала (`member_id`)
     * @param string $applicationToken Секретный токен приложения (`application_token` или `APP_SID`)
     */
    public function __construct(
        public string $memberId,
        public string $applicationToken,
    ) {
    }
}
