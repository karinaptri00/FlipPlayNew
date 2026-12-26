<?php

declare(strict_types=1);

namespace FlipPlay;

class MediaLibrary
{
    /** @var Media[] */
    private array $items = [];

    private string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function addMedia(Media $media): void
    {
        $this->items[] = $media;
    }

    /** @return Media[] */
    public function getAllMedia(): array
    {
        return $this->items;
    }

    /** @return Media[] */
    public function searchByTitle(string $keyword): array
    {
        return array_values(array_filter(
            $this->items,
            fn (Media $media): bool => stripos($media->getTitle(), $keyword) !== false
        ));
    }
}