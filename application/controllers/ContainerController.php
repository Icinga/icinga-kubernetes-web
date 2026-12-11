<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\ContainerLogsAction;
use Icinga\Module\Kubernetes\Model\Container;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\ContainerDetail;

class ContainerController extends Controller
{
    use ContainerLogsAction;

    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Container'));

        /** @var Container $container */
        $container = $this->fetchContainer();

        $this->addContent(new ContainerDetail($container));
    }

    protected function getContainerModel(): string
    {
        return Container::class;
    }
}
