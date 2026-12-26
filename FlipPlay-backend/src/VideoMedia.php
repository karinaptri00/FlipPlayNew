<?php

declare(strict_types=1);

namespace FlipPlay;

class VideoMedia extends Media
{
    private string $type;
    private int $episodes;

    public function __construct(string $title, string $genre, int $year, string $type, int $episodes)
    {
        parent::__construct($title, $genre, $year);
        $this->type = $type;
        $this->episodes = $episodes;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getDetails(): string
    {
        return parent::getDetails() . "Episodes: {$this->episodes}\n";
    }
}