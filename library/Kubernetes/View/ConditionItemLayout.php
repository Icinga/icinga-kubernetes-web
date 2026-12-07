<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\View;

use ipl\Html\HtmlDocument;
use ipl\Web\Layout\ItemLayout;

class ConditionItemLayout extends ItemLayout
{
    protected function assembleMain(HtmlDocument $container): void
    {
        $this->registerHeader($container);
    }
}
