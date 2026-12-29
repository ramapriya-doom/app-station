<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Application;

use App\Bitrix\Model\BitrixAppConnection;

/**
 * Опциональный контракт для приложений Битрикс24, имеющих собственную главную страницу (настройки, панель управления).
 *
 * Реализуется приложениями, которые открываются из левого меню Битрикс24 («Путь вашего обработчика»).
 */
interface MainPageHandlerInterface extends BitrixApplicationInterface
{
    /**
     * Обрабатывает открытие главной страницы приложения (index) в интерфейсе Битрикс24.
     *
     * Подготавливает данные для страницы настроек (например, параметры подключения к 1С и матрицу прав доступа)
     * и возвращает имя Twig-шаблона вместе с массивом переменных контекста.
     *
     * @param BitrixAppConnection  $connection  Активное подключение портала Битрикс24
     * @param array<string, mixed> $queryParams Параметры GET-запроса
     * @param array<string, mixed> $postParams  Параметры POST-запроса от iframe Б24 (AUTH_ID, DOMAIN и др.)
     *
     * @return array{template: string, context: array<string, mixed>} Имя шаблона и данные для рендеринга страницы
     *
     * @throws \Throwable При ошибке проверки прав администратора или загрузки настроек
     */
    public function handleMainPage(BitrixAppConnection $connection, array $queryParams, array $postParams): array;
}
