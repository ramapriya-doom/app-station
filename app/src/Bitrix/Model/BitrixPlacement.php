<?php

declare(strict_types=1);

namespace App\Bitrix\Model;

/**
 * Перечисление кодов мест встраивания (Placement) в интерфейсе Битрикс24.
 */
enum BitrixPlacement: string
{
    case UserProfileMenu = 'USER_PROFILE_MENU';
    case UserProfileToolbar = 'USER_PROFILE_TOOLBAR';
}
