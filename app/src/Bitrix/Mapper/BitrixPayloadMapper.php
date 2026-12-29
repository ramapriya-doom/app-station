<?php

declare(strict_types=1);

namespace App\Bitrix\Mapper;

use App\Bitrix\Dto\Request\AuthCredentialsDto;
use App\Bitrix\Dto\Request\BitrixEvent;
use App\Bitrix\Dto\Request\EventPayloadDto;
use App\Bitrix\Dto\Request\IframeRequestDto;
use App\Bitrix\Dto\Request\InstallPayloadDto;
use App\Bitrix\Exception\BitrixAuthException;

/**
 * Маппер для преобразования сырых входящих параметров от Битрикс24 в чистые DTO ядра.
 *
 * Изолирует логику разбора и нормализации различных форматов запросов (установка через UI,
 * фоновая установка, параметры iframe) от самих объектов передачи данных.
 */
final readonly class BitrixPayloadMapper
{
    /**
     * Преобразует сырые параметры запроса установки в строгий InstallPayloadDto.
     *
     * @param array<string, mixed> $query Параметры строки запроса ($_GET)
     * @param array<string, mixed> $post  Параметры тела запроса ($_POST или декодированный JSON)
     *
     * @return InstallPayloadDto Нормализованный DTO с параметрами установки
     *
     * @throws \InvalidArgumentException Если отсутствуют обязательные `member_id` или `DOMAIN`
     */
    public function mapToInstallDto(array $query, array $post): InstallPayloadDto
    {
        $memberId = (string) ($post['member_id'] ?? $post['auth']['member_id'] ?? '');
        $domain = (string) ($query['DOMAIN'] ?? $post['DOMAIN'] ?? $post['auth']['domain'] ?? '');

        if ($memberId === '' || $domain === '') {
            throw new \InvalidArgumentException(
                'Missing required "member_id" or "DOMAIN" parameter in Bitrix24 install request.'
            );
        }

        return new InstallPayloadDto(
            memberId: $memberId,
            domain: $domain,
            accessToken: (string) ($post['AUTH_ID'] ?? $post['auth']['access_token'] ?? ''),
            refreshToken: (string) ($post['REFRESH_ID'] ?? $post['auth']['refresh_token'] ?? ''),
            applicationToken: (string) ($post['APP_SID'] ?? $post['auth']['application_token'] ?? ''),
            expiresIn: (int) ($post['AUTH_EXPIRES'] ?? $post['auth']['expires_in'] ?? 3600),
        );
    }

    /**
     * Преобразует сырые параметры запроса iframe (Placement или главной страницы) в IframeRequestDto.
     *
     * @param array<string, mixed> $query Параметры строки запроса ($_GET)
     * @param array<string, mixed> $post  Параметры тела запроса ($_POST)
     *
     * @return IframeRequestDto Типизированный DTO запроса iframe
     *
     * @throws BitrixAuthException Если в запросе отсутствует сессионный токен `AUTH_ID`
     */
    public function mapToIframeDto(array $query, array $post): IframeRequestDto
    {
        $userAccessToken = (string) ($post['AUTH_ID'] ?? '');
        if ($userAccessToken === '') {
            throw new BitrixAuthException('auth.invalid_token');
        }

        $optionsRaw = (string) ($post['PLACEMENT_OPTIONS'] ?? '{}');
        $decodedOptions = json_decode($optionsRaw, true);

        return new IframeRequestDto(
            userAccessToken: $userAccessToken,
            placement: (string) ($post['PLACEMENT'] ?? 'DEFAULT'),
            placementOptions: is_array($decodedOptions) ? $decodedOptions : [],
            queryParams: $query,
        );
    }

    /**
     * Извлекает авторизационные реквизиты портала (member_id и application_token) из запроса.
     *
     * @param array<string, mixed> $query Параметры строки запроса ($_GET)
     * @param array<string, mixed> $post  Параметры тела запроса ($_POST или декодированный JSON)
     *
     * @return AuthCredentialsDto DTO с реквизитами для проверки подлинности запроса
     */
    public function mapToAuthCredentialsDto(array $query, array $post): AuthCredentialsDto
    {
        $memberId = (string) ($post['auth']['member_id'] ?? $post['member_id'] ?? $query['member_id'] ?? '');
        $token = (string) ($post['auth']['application_token'] ?? $post['APP_SID'] ?? $query['APP_SID'] ?? '');

        return new AuthCredentialsDto(
            memberId: $memberId,
            applicationToken: $token,
        );
    }

    /**
     * Преобразует тело входящего события (вебхука) в EventPayloadDto.
     *
     * @param array<string, mixed> $post Параметры тела запроса от Битрикс24
     *
     * @return EventPayloadDto Типизированный DTO события
     */
    public function mapToEventDto(array $post): EventPayloadDto
    {
        $rawEvent = $post['event'] ?? null;

        return new EventPayloadDto(
            event: BitrixEvent::tryFromEvent(is_string($rawEvent) ? $rawEvent : null),
            data: is_array($post['data'] ?? null) ? $post['data'] : [],
        );
    }


}
