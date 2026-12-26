<?php

declare(strict_types=1);

namespace Campanella\View;

use Campanella\Chart\Chart;
use Campanella\Chart\LinePlot;
use Campanella\Layout\BlockContent;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Page templates: the *.html.twig files directly in the templates folder.
 */
final readonly class Templates
{
    private Environment $twig;

    public function __construct(private string $directory)
    {
        $sanitizer = new HtmlSanitizer(
            new HtmlSanitizerConfig()
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['https'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                // Counted in bytes; longer input would be cut off silently.
                ->withMaxInputLength(BlockContent::MAXIMUM_LENGTH * 4),
        );

        $this->twig = new Environment(new FilesystemLoader($directory), ['strict_variables' => true]);
        $this->twig->addFilter(new TwigFilter(
            'safe_html',
            static fn(string $html): string => $sanitizer->sanitize($html),
            ['is_safe' => ['html']],
        ));
        $this->twig->addFilter(new TwigFilter('in_language', VisitorTexts::get(...)));
        $this->twig->addFilter(new TwigFilter('amount', LocalText::amount(...)));
        $this->twig->addFilter(new TwigFilter('chart_date', LocalText::date(...)));
        // Browsers keep files for a while; a changed file gets a new address.
        $this->twig->addFunction(new TwigFunction(
            'asset',
            static fn(string $path): string => $path . '?' . filemtime(\dirname($directory) . '/public' . $path),
        ));
        $this->twig->addFunction(new TwigFunction(
            'line_plot',
            static fn(Chart $chart, int $width, int $height, string $language): LinePlot => new LinePlot($chart, $width, $height, $language),
        ));
        $this->twig->addFilter(new TwigFilter(
            'paragraphs',
            static fn(string $text): array => preg_split('/\R\s*\R/u', trim($text)) ?: [],
        ));
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_map(
            static fn(string $file): string => basename($file, '.html.twig'),
            glob($this->directory . '/*.html.twig') ?: [],
        );
    }

    /**
     * @param array<string, mixed> $variables
     */
    public function render(string $template, array $variables): string
    {
        return $this->twig->render($template . '.html.twig', $variables);
    }
}
