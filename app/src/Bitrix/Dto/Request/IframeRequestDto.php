<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Request;

/**
 * Неизменяемый DTO с параметрами открытия встройки или главной страницы в iframe Битрикс24.
 */
final readonly class IframeRequestDto
{
    /**
     * @param string               $userAccessToken  Сессионный OAuth-токен текущего пользователя (`AUTH_ID`)
     * @param string               $placement        Код места встройки (например, 'USER_PROFILE_MENU')
     * @param array<string, mixed> $placementOptions Декодированные параметры контекста встройки (`PLACEMENT_OPTIONS`)
     * @param array<string, mixed> $queryParams      Дополнительные GET-параметры из URL обработчика
     */
    public function __construct(
        public string $userAccessToken,
        public string $placement = 'DEFAULT',
        public array $placementOptions = [],
        public array $queryParams = [],
    ) {
    }
}
