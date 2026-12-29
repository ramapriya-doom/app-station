<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Application;

use App\Bitrix\Model\BitrixAppConnection;

/**
 * Опциональный контракт для приложений Битрикс24, имеющих встраиваемый интерфейс (Placement).
 *
 * Реализуется приложениями, которые открываются в слайдерах, меню профиля, карточках CRM
 * или других местах встройки портала.
 */
interface PlacementHandlerInterface extends BitrixApplicationInterface
{
    /**
     * Обрабатывает HTTP-запрос при открытии встраиваемого интерфейса (Placement) в Битрикс24.
     *
     * Валидирует права текущего пользователя, подготавливает данные для отображения
     * и возвращает имя шаблона вместе с массивом переменных контекста.
     *
     * @param BitrixAppConnection  $connection  Активное подключение портала Битрикс24
     * @param array<string, mixed> $queryParams Параметры GET-запроса, переданные в URL встройки
     * @param array<string, mixed> $postParams  Параметры POST-запроса от iframe Б24 (AUTH_ID, PLACEMENT_OPTIONS и др.)
     *
     * @return array{template: string, context: array<string, mixed>} Имя шаблона и данные для рендеринга страницы
     *
     * @throws \Throwable При ошибке авторизации пользователя или получения данных из внешних систем
     */
    public function handlePlacement(BitrixAppConnection $connection, array $queryParams, array $postParams): array;
}
