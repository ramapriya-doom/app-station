<?php

declare(strict_types=1);

namespace App\Bitrix\Model;

/**
 * Перечисление разрешений (scopes) REST API Битрикс24.
 */
enum BitrixScope: string
{
    case User = 'user';
    case Disk = 'disk';
    case Im = 'im';
    case Placement = 'placement';
    case Lists = 'lists';
}
