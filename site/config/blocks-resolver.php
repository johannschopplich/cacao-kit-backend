<?php

use Kirby\Cms\Block;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Content\Field;
use Kirby\Uuid\Uuid;

$resolveImage = fn (File $image) => [
    'url' => $image->url(),
    'width' => $image->width(),
    'height' => $image->height(),
    'srcset' => $image->srcset(),
    'alt' => $image->alt()->value()
];

return [
    // Custom resolves for `block:field`
    'resolvers' => [
        // Resolves permalinks (containing UUIDs) to URLs inside the
        // field `text` of the `text` block.
        'text:text' => function (Field $field, Block $block) {
            return $field->resolvePermalinks()->value();
        },
        'cards:cards' => function (Field $field, Block $block) use ($resolveImage) {
            $kirby = $block->kirby();
            $urlParser = $kirby->option('permalinksResolver.urlParser');

            return $field->toStructure()->map(function ($card) use ($kirby, $urlParser, $resolveImage) {
                $image = $card->image()->toFile();
                $link = $card->link()->toUrl();

                if ($link !== null && Uuid::is($card->link()->value(), 'page')) {
                    $link = $urlParser($link, $kirby);
                }

                return [
                    'title' => $card->title()->value(),
                    'text' => $card->text()->value(),
                    'image' => $image ? $resolveImage($image) : null,
                    'link' => $link
                ];
            })->values();
        },
        // Fills the content-less `notes-grid` block with the notes, so the frontend
        // needs no query of its own.
        'notes-grid:notes' => function (Field $field, Block $block) {
            $kirby = $block->kirby();
            $urlParser = $kirby->option('permalinksResolver.urlParser');
            $notes = $kirby->page('notes')?->children()->listed();

            if ($notes === null) {
                return [];
            }

            return $notes->map(function (Page $note) use ($kirby, $urlParser) {
                $cover = $note->cover()->toFile();
                $thumb = $cover?->crop(640, 360);
                $header = $note->blocks()->toBlocks()->findBy('type', 'note-header');

                return [
                    'title' => $note->title()->value(),
                    'url' => $urlParser($note->url(), $kirby),
                    'date' => $header?->date()->value(),
                    'cover' => $thumb ? [
                        'url' => $thumb->url(),
                        'width' => $thumb->width(),
                        'height' => $thumb->height(),
                        'alt' => $cover->alt()->value()
                    ] : null
                ];
            })->values();
        }
    ],
    'defaultResolvers' => [
        'files' => $resolveImage
    ]
];
