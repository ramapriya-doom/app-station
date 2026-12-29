<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Attribute;

/**
 * Атрибут для контроллеров, требующих предварительной проверки подлинности запроса от Битрикс24.
 *
 * Указывает middleware (BitrixAuthSubscriber), что перед вызовом контроллера необходимо
 * извлечь `member_id` и `application_token` (`APP_SID`) и авторизовать подключение портала.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class RequiresBitrixAuth
{
}
