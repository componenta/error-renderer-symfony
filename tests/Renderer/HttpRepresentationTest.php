<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Symfony\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\ErrorContextAttribute;
use Componenta\Error\Context\HttpContext;
use Componenta\Error\Renderer\SymfonyRenderer;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HttpRepresentationTest extends TestCase
{
    public function testHttpRepresentationDeclaresActualHtml(): void
    {
        $renderer = new SymfonyRenderer();
        $context = new HttpContext(new ServerRequest('GET', '/', ['Accept' => 'application/json']));
        $result = $renderer->render(new ErrorOccurrence(new RuntimeException('rendering test'), 'ERR-test'), $context);
        self::assertSame('text/html; charset=utf-8', $result->contentType);
        self::assertNotEmpty($result->content);
        self::assertSame($result->content, (string) $result);
    }

    public function testProductionHtmlUsesResolvedHttpStatus(): void
    {
        $renderer = new SymfonyRenderer();
        $context = new HttpContext(new ServerRequest('GET', '/'));
        $resolvedContext = $context->withAttribute(ErrorContextAttribute::HTTP_STATUS_CODE, 404);
        $error = new ErrorOccurrence(new RuntimeException('Internal diagnostic fixture'), 'ERR-symfony-status');

        $level = ob_get_level();
        ob_start();
        try {
            echo 'caller output';
            $result = $renderer->render($error, $resolvedContext);
            self::assertSame($level + 1, ob_get_level());
            self::assertTrue(ob_get_contents() === 'caller output');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }

        self::assertTrue($renderer->supports($error, $resolvedContext));
        self::assertStringContainsString('<!DOCTYPE html>', $result->content);
        self::assertTrue(str_contains($result->content, '<h2>The server returned a "404 '));
        self::assertFalse(str_contains($result->content, 'Internal diagnostic fixture'));
        self::assertSame('text/html; charset=utf-8', $result->contentType);
    }
}
