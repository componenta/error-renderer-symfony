# Componenta Error Renderer Symfony

Интеграция рендерера Symfony для `componenta/error-handler`. Пакет адаптирует `symfony/error-handler` к `ErrorRendererInterface`.

## Установка

```bash
composer require componenta/error-renderer-symfony
```

## Основной API

```php
use Componenta\Error\Renderer\SymfonyRenderer;

$renderer = new SymfonyRenderer();
$error = (new \Componenta\Error\ErrorOccurrenceFactory())->create($exception);
$result = $renderer->render($error, $context);
$html = (string) $result;
$contentType = $result->contentType;
```

`SymfonyRenderer` поддерживает любую переданную пару исключения и контекста. Выбирайте его явно или добавляйте в составной рендерер, если приложению нужны HTML-страницы Symfony.

Production HTTP-страница использует статус, определённый Error Handler. Полная debug-страница сохраняет диагностический HTML Symfony и статус, который Symfony выводит из исходного исключения. Пустая настройка `charset` использует текущий `default_charset` PHP с запасным UTF-8.

## Граница пакета

Пакет только рендерит вывод ошибки. Он не решает, нужно ли логировать исключение, и не отправляет HTTP-ответы.

## Связанные пакеты

- [`componenta/error-handler`](../error-handler/README.ru.md) определяет `ErrorRendererInterface`.
- [`componenta/error-handler-app`](../error-handler-app/README.ru.md) настраивает рендереры приложения и слушатели ошибок.

Метод `render()` возвращает объект `RenderedError` из ядра с полями `content`, `contentType` и преобразованием в строку. Для изоляции вывода адаптер использует `RenderBuffer` из `componenta/error-handler ^2.1`.
