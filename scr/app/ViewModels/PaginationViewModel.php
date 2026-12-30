<?php
namespace App\ViewModels;

final class PaginationViewModel
{
    public static function create(int $page, int $pages, string $baseUrl): array
    {
        $pages = max(1, $pages);
        $page = min(max(1, $page), $pages);
        $separator = str_contains($baseUrl, '?') ? '&page=' : '?page=';
        $numbers = $pages <= 7 ? range(1, $pages) : array_values(array_unique(array_filter(
            [1, $page - 1, $page, $page + 1, $pages],
            static fn ($number) => $number >= 1 && $number <= $pages
        )));
        sort($numbers);
        $items = [];
        $previous = 0;
        foreach ($numbers as $number) {
            if ($previous && $number - $previous > 1) $items[] = ['gap' => true];
            $items[] = ['gap' => false, 'number' => $number, 'current' => $number === $page,
                'neighbor' => $pages > 7 && $number !== 1 && $number !== $pages && $number !== $page,
                'href' => $baseUrl . $separator . $number];
            $previous = $number;
        }
        return ['page' => $page, 'pages' => $pages, 'items' => $items,
            'previous' => $page > 1 ? $baseUrl . $separator . ($page - 1) : null,
            'next' => $page < $pages ? $baseUrl . $separator . ($page + 1) : null];
    }
}
