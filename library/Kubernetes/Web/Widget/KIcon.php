<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget;

use ipl\Html\BaseHtmlElement;

class KIcon extends BaseHtmlElement
{
    protected $tag = 'i';

    protected $defaultAttributes = ['class' => 'icon'];

    public function __construct(string $icon)
    {
        $this->addAttributes(['class' => 'kicon-' . strtolower($icon)]);
    }
}
