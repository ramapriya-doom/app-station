<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Response;

/**
 * Перечисление стандартных статусов JSON-ответов API интеграции с Битрикс24.
 */
enum ResponseStatus: string
{
    case Ok = 'ok';
    case Installed = 'installed';
    case Error = 'error';
}
