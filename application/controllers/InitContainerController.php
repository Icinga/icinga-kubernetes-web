<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\ContainerLogsAction;
use Icinga\Module\Kubernetes\Model\InitContainer;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\InitContainerDetail;

class InitContainerController extends Controller
{
    use ContainerLogsAction;

    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Init Container'));

        /** @var InitContainer $initContainer */
        $initContainer = $this->fetchContainer();

        $this->addContent(new InitContainerDetail($initContainer));
    }

    protected function getContainerModel(): string
    {
        return InitContainer::class;
    }
}
