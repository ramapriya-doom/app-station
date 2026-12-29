<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Request;

/**
 * Перечисление поддерживаемых системных событий и вебхуков Битрикс24.
 */
enum BitrixEvent: string
{
    case OnAppInstall = 'ONAPPINSTALL';
    case OnAppUninstall = 'ONAPPUNINSTALL';
    case Unknown = 'UNKNOWN';

    /**
     * Безопасно преобразует входящее название события от Битрикс24 в кейс перечисления.
     *
     * Нормализует регистр и пробелы; при получении пустого или неподдерживаемого события возвращает BitrixEvent::Unknown.
     *
     * @param string|null $event Сырое название события из запроса портала
     *
     * @return self Соответствующий кейс перечисления или BitrixEvent::Unknown
     */
    public static function tryFromEvent(?string $event = null): self
    {
        if ($event === null || trim($event) === '') {
            return self::Unknown;
        }

        return self::tryFrom(strtoupper(trim($event))) ?? self::Unknown;
    }
}
