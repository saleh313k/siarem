<?php
declare(strict_types=1);

namespace Core;

/**
 * Plain-PHP view renderer with layouts, partials and named sections.
 * Views never talk to the database: controllers pass everything in.
 */
final class View
{
    private static array $shared = [];
    private static array $sections = [];
    private static array $sectionStack = [];

    /** Variables available in every view (set by the base Controller). */
    public static function share(array $data): void
    {
        self::$shared = array_merge(self::$shared, $data);
    }

    public static function render(string $view, array $data = [], ?string $layout = 'main'): string
    {
        $data    = array_merge(self::$shared, $data);
        $content = self::capture($view, $data);
        if ($layout === null) {
            return $content;
        }
        $data['content'] = $content;
        return self::capture('layouts/' . $layout, $data);
    }

    public static function partial(string $view, array $data = []): string
    {
        return self::capture($view, array_merge(self::$shared, $data));
    }

    private static function capture(string $view, array $data): string
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string)ob_get_clean();
    }

    // --- sections (used for page-specific scripts / styles) ---------------
    public static function start(string $name): void
    {
        self::$sectionStack[] = $name;
        ob_start();
    }

    public static function stop(): void
    {
        $name = array_pop(self::$sectionStack);
        self::$sections[$name] = (self::$sections[$name] ?? '') . ob_get_clean();
    }

    public static function section(string $name): string
    {
        return self::$sections[$name] ?? '';
    }
}
