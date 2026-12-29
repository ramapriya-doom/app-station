<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Request;

/**
 * Неизменяемый DTO с нормализованными параметрами установки приложения Битрикс24.
 */
final readonly class InstallPayloadDto
{
    /**
     * @param string $memberId         Уникальный идентификатор портала Битрикс24 (member_id)
     * @param string $domain           Домен портала Битрикс24 (например, 'example.bitrix24.ru')
     * @param string $accessToken      Первичный OAuth access_token (AUTH_ID)
     * @param string $refreshToken     Первичный OAuth refresh_token (REFRESH_ID)
     * @param string $applicationToken Секретный токен верификации портала (APP_SID / application_token)
     * @param int    $expiresIn        Время жизни access_token в секундах
     */
    public function __construct(
        public string $memberId,
        public string $domain,
        public string $accessToken,
        public string $refreshToken,
        public string $applicationToken,
        public int $expiresIn = 3600,
    ) {
    }
}
