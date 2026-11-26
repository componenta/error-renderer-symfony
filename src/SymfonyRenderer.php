<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer;

use Componenta\Error\ErrorContextInterface;
use Componenta\Error\ErrorOccurrence;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;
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
        $exception = $error->exception;
        $renderer = new HtmlErrorRenderer(
            $this->debug,
            $this->charset,
            $this->fileLinkFormat,
        );

        return new RenderedError(
            $renderer->render($exception)->getAsString(),
            'text/html; charset=' . strtolower($this->charset),
        );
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
}
