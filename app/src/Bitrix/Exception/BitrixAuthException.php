<?php

declare(strict_types=1);

namespace App\Bitrix\Exception;

/**
 * Исключение, выбрасываемое при ошибке проверки подлинности или прав доступа запроса от Битрикс24.
 *
 * Возникает при отсутствии или несовпадении `application_token` (`APP_SID`), пустом `member_id`
 * или попытке открыть встройку в чужом профиле пользователя.
 */
final class BitrixAuthException extends \RuntimeException
{
}
