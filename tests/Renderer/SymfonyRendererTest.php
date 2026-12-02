<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Symfony\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\CliContext;
use Componenta\Error\Renderer\SymfonyRenderer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\ErrorHandler\ErrorRenderer\HtmlErrorRenderer;

#[TestDox('SymfonyRenderer')]
final class SymfonyRendererTest extends TestCase
{
    public function testRenderReturnsHtmlOutput(): void
    {
        $renderer = new SymfonyRenderer(debug: true);
        $exception = new RuntimeException('Symfony renderer test');

        $output = $renderer->render(new ErrorOccurrence($exception, 'ERR-test'), CliContext::fromArgv());
        self::assertSame('text/html; charset=utf-8', $output->contentType);
        self::assertSame($output->content, (string) $output);

        self::assertStringContainsString('<!DOCTYPE html>', $output->content);
        self::assertStringContainsString('Symfony renderer test', $output->content);
    }

    public function testEmptyCharsetUsesNativeDefaultInContentType(): void
    {
        $previousCharset = (string) ini_get('default_charset');
        ini_set('default_charset', 'ISO-8859-1');
        try {
            $renderer = new SymfonyRenderer(charset: '');
            $error = new ErrorOccurrence(new RuntimeException('Charset fixture'), 'ERR-charset');
            $result = $renderer->render($error, CliContext::fromArgv());

            self::assertSame('text/html; charset=iso-8859-1', $result->contentType);
            self::assertStringContainsString('<!DOCTYPE html>', $result->content);
        } finally {
            ini_set('default_charset', $previousCharset);
        }
    }

    public function testDebugKeepsCompleteNativePageWithConfiguredFileLinks(): void
    {
        $fileLinks = 'phpstorm://open?file=%f&line=%l';
        $exception = new RuntimeException('Diagnostic fixture');
        $rendered = (new SymfonyRenderer(debug: true, fileLinkFormat: $fileLinks))->render(
            new ErrorOccurrence($exception, 'ERR-symfony'),
            CliContext::fromArgv(),
        );
        $nativeHtml = (new HtmlErrorRenderer(true, 'UTF-8', $fileLinks))->render($exception)->getAsString();

        self::assertSame(hash('sha256', $nativeHtml), hash('sha256', $rendered->content));
    }
}
