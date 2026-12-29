<?php

declare(strict_types=1);

namespace App\Bitrix\Dto\Response;

/**
 * Неизменяемый DTO с результатом работы UI-обработчика приложения Битрикс24.
 *
 * Возвращается методами handlePlacement() и handleMainPage() и передаёт в контроллер
 * путь к Twig-шаблону вместе с набором переменных контекста.
 */
final readonly class TemplateViewDto
{
    /**
     * @param string               $template Относительный путь к шаблону (например, 'bitrix/statements/index.html.twig')
     * @param array<string, mixed> $context  Ассоциативный массив переменных, передаваемых в шаблон
     */
    public function __construct(
        public string $template,
        public array $context = [],
    ) {
    }
}
