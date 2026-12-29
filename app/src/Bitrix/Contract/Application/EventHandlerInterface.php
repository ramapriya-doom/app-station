<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Application;

use App\Bitrix\Model\BitrixAppConnection;

/**
 * Опциональный контракт для приложений Битрикс24, обрабатывающих входящие события и вебхуки.
 *
 * Реализуется приложениями, подписанными на события портала (например, ONCRMDEALADD, ONTASKUPDATE).
 */
interface EventHandlerInterface extends BitrixApplicationInterface
{
    /**
     * Обрабатывает входящее событие или исходящий вебхук от портала Битрикс24.
     *
     * Вызывается после успешной проверки подлинности запроса по `member_id` и `application_token`.
     *
     * @param BitrixAppConnection  $connection Активное подключение портала Битрикс24
     * @param string               $event      Символьный код события в верхнем регистре (например, 'ONCRMDEALADD')
     * @param array<string, mixed> $data       Полезная нагрузка события из ключа `data` входящего запроса
     *
     * @return void
     *
     * @throws \Throwable При ошибке обработки события
     */
    public function handleEvent(BitrixAppConnection $connection, string $event, array $data): void;
}
