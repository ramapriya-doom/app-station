<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Application;

use App\Bitrix\Dto\Request\IframeRequestDto;
use App\Bitrix\Dto\Response\TemplateViewDto;
use App\Bitrix\Model\BitrixAppConnection;

/**
 * Опциональный контракт для приложений Битрикс24, имеющих встраиваемый интерфейс (Placement).
 */
interface PlacementHandlerInterface extends BitrixApplicationInterface
{
    /**
     * Обрабатывает открытие встраиваемого интерфейса (Placement) в Битрикс24.
     *
     * @param BitrixAppConnection $connection Активное подключение портала Битрикс24
     * @param IframeRequestDto    $iframe     Нормализованные параметры входящего iframe-запроса
     *
     * @return TemplateViewDto DTO с именем шаблона и данными контекста для рендеринга
     *
     * @throws \Throwable При ошибке авторизации пользователя или получения данных
     */
    public function handlePlacement(BitrixAppConnection $connection, IframeRequestDto $iframe): TemplateViewDto;
}
