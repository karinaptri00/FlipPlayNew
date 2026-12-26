<?php

declare(strict_types=1);

namespace FlipPlay;

abstract class Media
{
    private string $title;
    protected string $genre;
    protected int $year;

    public function __construct(string $title, string $genre, int $year)
    {
        $this->title = $title;
        $this->genre = $genre;
        $this->year = $year;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSummary(): string
    {
        return "{$this->title} [{$this->getType()}]";
    }

    public function getDetails(): string
    {
        return "Title   : {$this->title}\n"
            . "Type    : {$this->getType()}\n"
            . "Genre   : {$this->genre}\n"
            . "Year    : {$this->year}\n";
    }

    abstract public function getType(): string;
}