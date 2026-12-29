<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Application;

use App\Bitrix\Model\BitrixAppConnection;

/**
 * Базовый контракт любого приложения Битрикс24, регистрируемого в ядре App\Bitrix.
 *
 * Определяет обязательный минимум для идентификации приложения по уникальному коду
 * и выполнения серверной логики при его установке или переустановке на портале.
 */
interface BitrixApplicationInterface
{
    /**
     * Возвращает уникальный символьный код приложения.
     *
     * Используется в качестве ключа в реестре приложений (BitrixApplicationRegistry),
     * в маршрутах API (/api/v1/b24/{code}/...) и в колонке `code` таблицы `bitrix_app`.
     *
     * @return string Уникальный символьный код приложения (например, 'statements')
     */
    public static function getCode(): string;

    /**
     * Выполняет серверную инициализацию приложения при установке или переустановке на портале.
     *
     * Вызывается сразу после сохранения OAuth-токенов портала в хранилище.
     * Используется для регистрации встроек (placement.bind), подписок на события (event.bind)
     * или создания пользовательских полей на портале. Реализация должна быть идемпотентной.
     *
     * @param BitrixAppConnection $connection Активное подключение установленного портала Битрикс24
     *
     * @return void
     *
     * @throws \Throwable При ошибке обращения к REST API Битрикс24 во время настройки портала
     */
    public function onInstall(BitrixAppConnection $connection): void;
}
