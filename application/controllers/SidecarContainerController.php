<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\ContainerLogsAction;
use Icinga\Module\Kubernetes\Model\SidecarContainer;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\ContainerDetail;

class SidecarContainerController extends Controller
{
    use ContainerLogsAction;

    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Sidecar Container'));

        /** @var SidecarContainer $sidecarContainer */
        $sidecarContainer = $this->fetchContainer();

        $this->addContent(new ContainerDetail($sidecarContainer));
    }

    protected function getContainerModel(): string
    {
        return SidecarContainer::class;
    }
}
