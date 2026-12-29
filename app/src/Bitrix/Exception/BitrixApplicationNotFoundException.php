<?php

declare(strict_types=1);

namespace App\Bitrix\Exception;

/**
 * Исключение, выбрасываемое при обращении к незарегистрированному приложению или отсутствующей конфигурации портала.
 *
 * Возникает, если символьный код приложения не найден в BitrixApplicationRegistry
 * или в хранилище отсутствует заготовка с client_id и client_secret для установки.
 */
final class BitrixApplicationNotFoundException extends \RuntimeException
{
}
