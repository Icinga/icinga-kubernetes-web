<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\ContainerLogsAction;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\SidecarContainer;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\ContainerDetail;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

class SidecarContainerController extends Controller
{
    use ContainerLogsAction;

    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Sidecar Container'));

        $uuid = $this->params->getRequired('id');
        $uuidBytes = Uuid::fromString($uuid)->getBytes();

        /** @var SidecarContainer $sidecarContainer */
        $sidecarContainer = SidecarContainer::on(Database::connection())
            ->filter(Filter::equal('uuid', $uuidBytes))
            ->first();

        if ($sidecarContainer === null) {
            $this->httpNotFound($this->translate('Sidecar container not found'));
        }

        $this->addContent(new ContainerDetail($sidecarContainer));
    }

    protected function getContainerModel(): string
    {
        return SidecarContainer::class;
    }
}
