<?php

declare(strict_types=1);

/*
 * Copyright (c) 2022 Heimrich & Hannot GmbH
 *
 * @license LGPL-3.0-or-later
 */

namespace HeimrichHannot\TinySliderBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

class AfterGalleryGetImagesBodyEvent extends Event
{
    public const string NAME = 'huh.tiny_slider.after_gallery_get_images_body_event';

    public function __construct(
        protected array $body,
        protected array $images,
    ) {
    }

    public function getBody(): array
    {
        return $this->body;
    }

    public function setBody(array $body): void
    {
        $this->body = $body;
    }

    public function getImages(): array
    {
        return $this->images;
    }
}
