<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Symfony\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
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
}
