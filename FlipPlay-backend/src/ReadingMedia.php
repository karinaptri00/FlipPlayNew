<?php

declare(strict_types=1);

namespace FlipPlay;

class ReadingMedia extends Media
{
    private string $type;
    private int $chapters;

    public function __construct(string $title, string $genre, int $year, string $type, int $chapters)
    {
        parent::__construct($title, $genre, $year);
        $this->type = $type;
        $this->chapters = $chapters;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getDetails(): string
    {
        return parent::getDetails() . "Chapters: {$this->chapters}\n";
    }
}