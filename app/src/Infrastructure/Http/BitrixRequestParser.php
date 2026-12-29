<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * Вспомогательный сервис инфраструктурного слоя для разбора входящих HTTP-запросов от Битрикс24.
 *
 * Инкапсулирует различия форматов передачи данных порталом (form-urlencoded, JSON, GET/POST-параметры)
 * и избавляет контроллеры и подписчики событий от дублирования логики парсинга Request.
 */
final readonly class BitrixRequestParser
{
    /**
     * Извлекает полезную нагрузку (тело запроса) в виде ассоциативного массива.
     *
     * Сначала проверяет стандартные POST-параметры (`$request->request`), а если тело передано
     * в формате JSON (`application/json`), декодирует его в ассоциативный массив.
     *
     * @param Request $request Текущий HTTP-запрос от портала Битрикс24
     *
     * @return array<string, mixed> Распарсенные параметры тела запроса
     */
    public function extractPayload(Request $request): array
    {
        $payload = $request->request->all();

        if ($payload === [] && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        return $payload;
    }

    /**
     * Определяет, была ли установка приложения инициирована пользователем через UI портала (в iframe).
     *
     * Используется при завершении установки: для интерактивного запуска в iframe необходимо
     * отдать HTML-шаблон с вызовом JS SDK `BX24.installFinish()`, тогда как для фоновой установки
     * достаточно вернуть JSON-ответ.
     *
     * @param Request              $request Текущий HTTP-запрос
     * @param array<string, mixed> $payload Предварительно извлечённые параметры тела запроса
     *
     * @return bool True, если установка запущена в интерфейсе браузера и требует вызова BX24.installFinish()
     */
    public function isIframeInstall(Request $request, array $payload): bool
    {
        return $request->query->has('PLACEMENT')
            || isset($payload['PLACEMENT'])
            || isset($payload['AUTH_ID']);
    }
}
