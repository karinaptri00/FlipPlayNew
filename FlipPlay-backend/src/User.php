<?php

declare(strict_types=1);

namespace FlipPlay;

class User
{
    private string $name;

    /** @var Media[] */
    private array $collection = [];

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function addToCollection(Media $media): bool
    {
        if (in_array($media, $this->collection, true)) {
            return false;
        }

        $this->collection[] = $media;
        return true;
    }

    /** @return Media[] */
    public function getCollection(): array
    {
        return $this->collection;
    }
}