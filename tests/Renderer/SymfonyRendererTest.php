<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Symfony\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\CliContext;
use Componenta\Error\Renderer\SymfonyRenderer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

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
}
