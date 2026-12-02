<?php
declare(strict_types=1);

/** Görünüm katmanı. */
final class View
{
    private static string $viewsDir;

    public static function init(string $dir): void { self::$viewsDir = $dir; }

    /** @param array<string,mixed> $data */
    public static function render(string $view, array $data = [], string $layout = 'layout'): string
    {
        $content = self::partial($view, $data);
        if ($layout === null || $layout === false) return $content;
        return self::partial($layout, array_merge($data, ['content' => $content, 'view' => $view]));
    }

    /** @param array<string,mixed> $data */
    public static function partial(string $view, array $data = []): string
    {
        $view = str_replace('.', '/', $view);
        $file = self::$viewsDir . '/' . $view . '.php';
        if (!is_file($file)) throw new RuntimeException('Görünüm bulunamadı: ' . $view);
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    /** Kısa yol: render + echo. */
    public static function page(string $view, array $data = [], string $layout = 'layout'): void
    {
        echo self::render($view, $data, $layout);
    }
}
