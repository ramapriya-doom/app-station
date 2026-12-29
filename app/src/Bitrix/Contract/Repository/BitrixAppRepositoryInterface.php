<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Repository;

use App\Bitrix\Model\BitrixAppConnection;

/**
 * Контракт хранилища подключений приложений Битрикс24 (Port).
 *
 * Изолирует фреймворконезависимое ядро App\Bitrix от конкретной реализации БД или ORM.
 */
interface BitrixAppRepositoryInterface
{
    /**
     * Сохраняет новое или обновляет существующее подключение портала в хранилище.
     *
     * @param BitrixAppConnection $connection Модель подключения приложения к порталу
     *
     * @return void
     */
    public function save(BitrixAppConnection $connection): void;

    /**
     * Находит установленное подключение по уникальной связке кода приложения и ID портала.
     *
     * @param string $code     Символьный код приложения
     * @param string $memberId Уникальный идентификатор портала Битрикс24 (member_id)
     *
     * @return BitrixAppConnection|null Модель подключения или null, если приложение не установлено на портале
     */
    public function findByCodeAndMemberId(string $code, string $memberId): ?BitrixAppConnection;

    /**
     * Находит незанятую заготовку конфигурации (client_id и client_secret) для первичной установки.
     *
     * Сначала ищет запись с точным совпадением кода и домена портала, затем — общую пустую заготовку по коду.
     *
     * @param string $code   Символьный код приложения
     * @param string $domain Домен устанавливаемого портала (включая нестандартный порт, если есть)
     *
     * @return BitrixAppConnection|null Подготовленная модель с ключами приложения или null, если заготовка не найдена
     */
    public function findInstallationTemplate(string $code, string $domain): ?BitrixAppConnection;

    /**
     * Возвращает список всех установленных подключений для указанного приложения.
     *
     * @param string $code Символьный код приложения
     *
     * @return BitrixAppConnection[] Массив активных подключений порталов
     */
    public function findAllInstalledByCode(string $code): array;
}
