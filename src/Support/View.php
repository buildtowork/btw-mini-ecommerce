<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

use RuntimeException;
use Throwable;

/**
 * Plain PHP template renderer with layouts. Templates live in `views/`.
 */
final class View
{
    /** @var array<string, mixed> */
    private array $shared = [];

    /**
     * @param array<string, mixed> $data
     */
    public function share(array $data): void
    {
        $this->shared = array_merge($this->shared, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], string $layout = 'layouts/main'): string
    {
        $merged = array_merge($this->shared, $data);
        $content = $this->capture($template, $merged);
        if ($layout === '') {
            return $content;
        }

        return $this->capture($layout, $merged + ['content' => $content]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function capture(string $template, array $data): string
    {
        $file = BASE_PATH . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        $output = ob_get_clean();

        return $output === false ? '' : $output;
    }
}
