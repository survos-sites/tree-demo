<?php

declare(strict_types=1);

namespace App\Tests;

use App\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

final class RecursiveTreeTemplateTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    public static function templates(): iterable
    {
        yield ['file/show.html.twig'];
        yield ['topic/topic_tree.html.twig'];
    }

    #[DataProvider('templates')]
    public function testNestedListsPreserveSiblingsAndLeaves(string $name): void
    {
        $template = self::getContainer()->get(Environment::class)->load($name);
        $nodes = [
            ['name' => 'Root', 'code' => 'root', 'children' => [
                ['name' => 'Branch', 'code' => 'branch', 'children' => [
                    ['name' => 'Deep leaf', 'code' => 'leaf'],
                ]],
                ['name' => 'Sibling', 'code' => 'sibling', 'children' => []],
            ]],
        ];

        $html = new Crawler($template->renderBlock('body', ['entities' => $nodes]));
        self::assertCount(4, $html->filter('li[data-jstree]'));
        self::assertSame('Deep leaf', $html->filter('li > ul > li > ul > li')->text());
        self::assertSame('Sibling', $html->filter('li > ul > li + li')->text());
        self::assertCount(0, $html->filter('ul:empty'));
        $empty = new Crawler($template->renderBlock('body', ['entities' => []]));
        self::assertCount(0, $empty->filter('li[data-jstree], ul'));
    }
}
