<?php

namespace QUITests\Bricks\Fixtures;

use QUI\Control;

final class DefaultsControl extends Control
{
    /** @param array<string, mixed> $attributes */
    public function __construct(array $attributes = [])
    {
        $this->setAttributes([
            'layout' => 'compact',
            'visible' => true,
            'caption' => 'PHP caption',
            'spacing' => 'normal'
        ]);

        parent::__construct($attributes);
    }
}
