<?php
declare(strict_types=1);

namespace App\Apps\Engine\Views;

use RuntimeException;
use Throwable;

final class View
{
    public function __construct(private string $directory)
    {
    }

    public function render(string $template, array $data = [], string $layout = 'app'): string
    {
        $content = $this->capture($this->resolve($template), $data);
        $layoutData = array_merge($data, [
            'content' => $content,
            'title' => $data['title'] ?? 'IVocab',
            'page' => $data['page'] ?? '',
            'bodyClass' => $data['bodyClass'] ?? 'app-page',
            'activeNav' => $data['activeNav'] ?? '',
            'packageId' => $data['packageId'] ?? '',
            'pageMode' => $data['pageMode'] ?? ''
        ]);

        return $this->capture($this->resolve('layouts/' . $layout), $layoutData);
    }

    private function resolve(string $template): string
    {
        if (!preg_match('/^[A-Za-z0-9_\/-]+$/D', $template) || in_array('..', explode('/', $template), true)) {
            throw new RuntimeException('Invalid view name.');
        }

        $root = realpath($this->directory);
        $path = $root === false ? false : realpath($root . '/' . $template . '.php');

        if ($root === false || $path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new RuntimeException('View not found.');
        }

        return $path;
    }

    private function capture(string $path, array $data): string
    {
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        extract($data, EXTR_SKIP);
        ob_start();

        try {
            require $path;
            return (string) ob_get_clean();
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }
}
