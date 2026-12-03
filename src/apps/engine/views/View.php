<?php
declare(strict_types=1);

namespace App\Apps\Engine\Views;

use RuntimeException;
use Throwable;

final class View
{
    /**
     * Create a view renderer for templates under a directory.
     *
     * @param string $directory Absolute path to the views root.
     * @return void
     */
    public function __construct(private string $directory)
    {
    }

    /**
     * Render a template inside a layout and return the final HTML.
     * The layout receives the rendered content plus default page data.
     *
     * @param string $template Template name relative to the views root.
     * @param array $data Variables extracted into the template scope.
     * @param string $layout Layout name under layouts/ (default "app").
     * @return string The fully rendered HTML.
     */
    public function render(string $template, array $data = [], string $layout = 'app'): string
    {
        // Render the page template to content.
        $content = $this->capture($this->resolve($template), $data);

        // Merge page data with layout defaults.
        $layoutData = array_merge($data, [
            'content' => $content,
            'title' => $data['title'] ?? 'IVocab',
            'page' => $data['page'] ?? '',
            'bodyClass' => $data['bodyClass'] ?? 'app-page',
            'activeNav' => $data['activeNav'] ?? '',
            'packageId' => $data['packageId'] ?? '',
            'pageMode' => $data['pageMode'] ?? ''
        ]);

        // Render the layout around the content.
        return $this->capture($this->resolve('layouts/' . $layout), $layoutData);
    }

    /**
     * Resolve a template name to a real file path inside the views root.
     * Rejects invalid names and any path escaping the directory.
     *
     * @param string $template Template name relative to the views root.
     * @return string Absolute path to the template file.
     * @throws RuntimeException When the view name is invalid or missing.
     */
    private function resolve(string $template): string
    {
        // Validate template name and reject traversal.
        if (!preg_match('/^[A-Za-z0-9_\/-]+$/D', $template) || in_array('..', explode('/', $template), true)) {
            throw new RuntimeException('Invalid view name.');
        }

        // Map the name to a real path within the views root.
        $root = realpath($this->directory);
        $path = $root === false ? false : realpath($root . '/' . $template . '.php');

        if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new RuntimeException('View not found.');
        }

        return $path;
    }

    /**
     * Include a PHP template file with the given data and capture output.
     *
     * @param string $path Absolute path of the template file.
     * @param array $data Variables extracted into the template scope.
     * @return string The captured template output.
     * @throws Throwable Re-thrown after cleaning the output buffer.
     */
    private function capture(string $path, array $data): string
    {
        // Provide an HTML-escaping helper to templates.
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        extract($data, EXTR_SKIP);
        ob_start();

        // Include the template and capture its output.
        try {
            require $path;
            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            // Discard partial output before rethrowing.
            ob_end_clean();
            throw $exception;
        }
    }
}
