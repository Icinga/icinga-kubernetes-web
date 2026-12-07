<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\View;

use Icinga\Module\Kubernetes\Common\Links;
use ipl\Web\Url;

class SidecarContainerRenderer extends ContainerRenderer
{
    protected function getDetailUrl($item): Url
    {
        return Links::sidecarcontainer($item);
    }
}
