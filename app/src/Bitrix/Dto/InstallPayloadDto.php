<?php

declare(strict_types=1);

namespace App\Bitrix\Dto;

/**
 * Неизменяемый объект передачи данных (DTO) для параметров установки приложения Битрикс24.
 *
 * Нормализует различные форматы входящих GET/POST данных от портала Битрикс24
 * (установка через UI в iframe и фоновая установка по событию ONAPPINSTALL)
 * в единую строго типизированную структуру.
 */
final readonly class InstallPayloadDto
{
    /**
     * @param string $memberId         Уникальный идентификатор портала Битрикс24 (member_id)
     * @param string $domain           Домен портала Битрикс24 (например, 'local-test.gorn.ru:8589')
     * @param string $accessToken      Первичный OAuth access_token (AUTH_ID)
     * @param string $refreshToken     Первичный OAuth refresh_token (REFRESH_ID)
     * @param string $applicationToken Секретный токен верификации портала (APP_SID / application_token)
     * @param int    $expiresIn        Время жизни access_token в секундах (по умолчанию 3600)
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

    /**
     * Создаёт экземпляр DTO из сырых массивов параметров GET и POST входящего HTTP-запроса.
     *
     * @param array<string, mixed> $query Параметры строки запроса ($_GET)
     * @param array<string, mixed> $post  Параметры тела запроса ($_POST или декодированный JSON)
     *
     * @return self Типизированный объект с данными установки
     *
     * @throws \InvalidArgumentException Если в запросе отсутствуют обязательные параметры `member_id` или `DOMAIN`
     */
    public static function fromArrays(array $query, array $post): self
    {
        $memberId = (string) ($post['member_id'] ?? $post['auth']['member_id'] ?? '');
        $domain = (string) ($query['DOMAIN'] ?? $post['DOMAIN'] ?? $post['auth']['domain'] ?? '');

        if ($memberId === '' || $domain === '') {
            throw new \InvalidArgumentException(
                'Missing required "member_id" or "DOMAIN" parameter in Bitrix24 install request.'
            );
        }

        return new self(
            memberId: $memberId,
            domain: $domain,
            accessToken: (string) ($post['AUTH_ID'] ?? $post['auth']['access_token'] ?? ''),
            refreshToken: (string) ($post['REFRESH_ID'] ?? $post['auth']['refresh_token'] ?? ''),
            applicationToken: (string) ($post['APP_SID'] ?? $post['auth']['application_token'] ?? ''),
            expiresIn: (int) ($post['AUTH_EXPIRES'] ?? $post['auth']['expires_in'] ?? 3600),
        );
    }
}
