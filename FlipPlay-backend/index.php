<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Media.php';
require_once __DIR__ . '/src/VideoMedia.php';
require_once __DIR__ . '/src/ReadingMedia.php';
require_once __DIR__ . '/src/MediaLibrary.php';
require_once __DIR__ . '/src/User.php';

use FlipPlay\Media;
use FlipPlay\MediaLibrary;
use FlipPlay\ReadingMedia;
use FlipPlay\User;
use FlipPlay\VideoMedia;

/** @param Media[] $items */
function printList(array $items): void
{
    if (count($items) === 0) {
        echo "No media found.\n";
        return;
    }

    foreach ($items as $index => $media) {
        echo ($index + 1) . ". " . $media->getSummary() . "\n";
    }
}

$library = new MediaLibrary("FlipPlay Library");
$user = new User("Budi");

echo "=== 1. Add media to the library ===\n";
$newMedia = [
    new VideoMedia("Frieren", "Fantasy", 2023, "Anime", 28),
    new VideoMedia("Goblin", "Drama", 2016, "Drama", 16),
    new ReadingMedia("One Piece", "Adventure", 1997, "Manga", 1100),
    new ReadingMedia("Overlord", "Fantasy", 2012, "Light Novel", 120),
];

foreach ($newMedia as $media) {
    $library->addMedia($media);
    echo "Added: {$media->getTitle()}\n";
}

echo "\n=== 2. Display a list of available media ===\n";
printList($library->getAllMedia());

$keyword = "frie";
echo "\n=== 3. Search for media by title ===\n";
echo "Keyword: {$keyword}\n";
$results = $library->searchByTitle($keyword);
printList($results);

echo "\n=== 4. Display detailed information about the media item ===\n";
if (count($results) > 0) {
    echo $results[0]->getDetails();
} else {
    echo "Media not found.\n";
}

echo "\n=== 5. Display the user's media collection ===\n";
echo "User: {$user->getName()}\n";
foreach ($results as $media) {
    $user->addToCollection($media);
}
foreach ($library->searchByTitle("piece") as $media) {
    $user->addToCollection($media);
}
printList($user->getCollection());