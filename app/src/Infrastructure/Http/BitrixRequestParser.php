<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Bitrix\Dto\Request\AuthCredentialsDto;
use App\Bitrix\Dto\Request\EventPayloadDto;
use App\Bitrix\Dto\Request\IframeRequestDto;
use App\Bitrix\Dto\Request\InstallPayloadDto;
use App\Bitrix\Mapper\BitrixPayloadMapper;
use Symfony\Component\HttpFoundation\Request;

/**
 * Сервис инфраструктурного слоя для разбора входящих HTTP-запросов Битрикс24 в строгие DTO.
 */
final readonly class BitrixRequestParser
{
    /**
     * @param BitrixPayloadMapper $mapper Маппер сырых параметров Б24 в DTO ядра
     */
    public function __construct(
        private BitrixPayloadMapper $mapper,
    ) {
    }

    /**
     * Возвращает реквизиты авторизации портала для проверки в middleware.
     *
     * @param Request $request Текущий HTTP-запрос
     *
     * @return AuthCredentialsDto DTO с member_id и application_token
     */
    public function parseAuthCredentials(Request $request): AuthCredentialsDto
    {
        return $this->mapper->mapToAuthCredentialsDto(
            $request->query->all(),
            $this->extractPayload($request)
        );
    }

    /**
     * Возвращает нормализованные параметры установки приложения.
     *
     * @param Request $request Входящий HTTP-запрос установки
     *
     * @return InstallPayloadDto DTO с параметрами установки
     */
    public function parseInstallDto(Request $request): InstallPayloadDto
    {
        return $this->mapper->mapToInstallDto(
            $request->query->all(),
            $this->extractPayload($request)
        );
    }

    /**
     * Возвращает параметры открытия встройки или главной страницы в iframe.
     *
     * @param Request $request Входящий HTTP-запрос от iframe Б24
     *
     * @return IframeRequestDto DTO с параметрами фрейма
     */
    public function parseIframeDto(Request $request): IframeRequestDto
    {
        return $this->mapper->mapToIframeDto(
            $request->query->all(),
            $this->extractPayload($request)
        );
    }

    /**
     * Возвращает нормализованные данные входящего события (вебхука).
     *
     * @param Request $request Входящий POST-запрос события
     *
     * @return EventPayloadDto DTO с кодом и данными события
     */
    public function parseEventDto(Request $request): EventPayloadDto
    {
        return $this->mapper->mapToEventDto($this->extractPayload($request));
    }

    /**
     * Определяет, запущена ли установка через UI портала (в iframe).
     *
     * @param Request $request Текущий HTTP-запрос
     *
     * @return bool True, если требуется вернуть HTML со скриптом BX24.installFinish()
     */
    public function isIframeInstall(Request $request): bool
    {
        $payload = $this->extractPayload($request);

        return $request->query->has('PLACEMENT')
            || isset($payload['PLACEMENT'])
            || isset($payload['AUTH_ID']);
    }

    /**
     * Декодирует тело запроса (form-urlencoded или JSON) в ассоциативный массив.
     *
     * @param Request $request Текущий HTTP-запрос
     *
     * @return array<string, mixed> Сырые параметры тела запроса
     */
    private function extractPayload(Request $request): array
    {
        $payload = $request->request->all();

        if ($payload === [] && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        return $payload;
    }
}
