<?php

declare(strict_types=1);

namespace App\Bitrix\Contract\Application;

use App\Bitrix\Dto\Request\IframeRequestDto;
use App\Bitrix\Dto\Response\TemplateViewDto;
use App\Bitrix\Model\BitrixAppConnection;

/**
 * Опциональный контракт для приложений Битрикс24, имеющих собственную главную страницу (настройки, панель управления).
 */
interface MainPageHandlerInterface extends BitrixApplicationInterface
{
    /**
     * Обрабатывает открытие главной страницы приложения (index) в интерфейсе Битрикс24.
     *
     * @param BitrixAppConnection $connection Активное подключение портала Битрикс24
     * @param IframeRequestDto    $iframe     Нормализованные параметры входящего iframe-запроса
     *
     * @return TemplateViewDto DTO с именем шаблона и данными контекста для рендеринга
     *
     * @throws \Throwable При ошибке проверки прав доступа или загрузки настроек
     */
    public function handleMainPage(BitrixAppConnection $connection, IframeRequestDto $iframe): TemplateViewDto;
}
