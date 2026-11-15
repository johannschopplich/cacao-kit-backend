<?php

use Kirby\Cms\Block;
use Kirby\Cms\File;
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
        }
    ],
    'defaultResolvers' => [
        'files' => $resolveImage
    ]
];
