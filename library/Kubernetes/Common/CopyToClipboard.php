<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Common;

use ipl\Html\BaseHtmlElement;

abstract class CopyToClipboard
{
    public static function attachTo(BaseHtmlElement $source): BaseHtmlElement
    {
        \ipl\Web\Widget\CopyToClipboard::attachTo($source);

        return $source;
    }
}
