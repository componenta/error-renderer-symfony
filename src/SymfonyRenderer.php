<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer;

use Componenta\Error\Context\ErrorContextAttribute;
use Componenta\Error\Context\HttpErrorContextInterface;
use Componenta\Error\ErrorContextInterface;
use Componenta\Error\ErrorOccurrence;
use RuntimeException;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Throwable;

/**
 * Symfony-based HTML error renderer
 *
 * Renders exceptions using Symfony's HtmlErrorRenderer with
 * beautiful debug pages including stack traces and code snippets.
 */
readonly class SymfonyRenderer implements ErrorRendererInterface
{
    /**
     * Create Symfony renderer
     *
     * @param bool $debug Show detailed debug information
     * @param string $charset Character encoding
     * @param string|null $fileLinkFormat IDE file link format (e.g., 'phpstorm://open?file=%f&line=%l')
     */
    public function __construct(
        private bool $debug = false,
        private string $charset = 'UTF-8',
        private ?string $fileLinkFormat = null,
    ) {
    }

    /**
     * Render exception as HTML
     *
     * @param ErrorOccurrence $error Error occurrence
     * @param ErrorContextInterface $context Context information
     * @return RenderedError Rendered HTML content and media type
     */
    public function render(ErrorOccurrence $error, ErrorContextInterface $context): RenderedError
    {
        $charset = $this->charset ?: (ini_get('default_charset') ?: 'UTF-8');
        $renderer = new HtmlErrorRenderer(
            $this->debug,
            $charset,
            $this->fileLinkFormat,
        );
        $status = !$this->debug && $context instanceof HttpErrorContextInterface
            ? $context->getAttribute(ErrorContextAttribute::HTTP_STATUS_CODE, null)
            : null;

        $bufferLevel = ob_get_level();
        try {
            $html = is_int($status) && $status >= 400 && $status <= 599
                ? self::renderResolvedStatus($renderer, $error->exception, $status)
                : $renderer->render($error->exception)->getAsString();
            if (ob_get_level() !== $bufferLevel) {
                throw new RuntimeException('Unexpected Symfony output buffer state.');
            }
        } catch (Throwable $failure) {
            while (ob_get_level() > $bufferLevel) {
                $currentLevel = ob_get_level();
                try {
                    @ob_end_clean();
                } catch (Throwable) { // @phpstan-ignore catch.neverThrown (PHP invokes the user output handler here.)
                    // Preserve the rendering failure if an output handler also fails.
                }
                if (ob_get_level() >= $currentLevel) {
                    break;
                }
            }
            throw $failure;
        }

        return new RenderedError($html, 'text/html; charset=' . strtolower($charset));
    }

    /**
     * Check if renderer supports the exception
     *
     * @param ErrorOccurrence $error Error occurrence
     * @param ErrorContextInterface $context Context information
     * @return bool Always returns true
     */
    public function supports(ErrorOccurrence $error, ErrorContextInterface $context): bool
    {
        return true;
    }

    private static function renderResolvedStatus(HtmlErrorRenderer $renderer, Throwable $exception, int $status): string
    {
        $flattened = FlattenException::createFromThrowable($exception, $status);
        if ($flattened->getStatusCode() !== $status) {
            // A Symfony HTTP exception can supply its own status during flattening.
            $resolved = FlattenException::createFromThrowable(new RuntimeException(), $status);
            $flattened->setStatusCode($status);
            $flattened->setStatusText($resolved->getStatusText());
        }

        return $renderer->getBody($flattened);
    }
}
