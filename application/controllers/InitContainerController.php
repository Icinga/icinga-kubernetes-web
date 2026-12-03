<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\ContainerLogsAction;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\InitContainer;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\InitContainerDetail;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

class InitContainerController extends Controller
{
    use ContainerLogsAction;

    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Init Container'));

        $uuid = $this->params->getRequired('id');
        $uuidBytes = Uuid::fromString($uuid)->getBytes();

        /** @var InitContainer $initcontainer */
        $initContainer = InitContainer::on(Database::connection())
            ->filter(Filter::equal('uuid', $uuidBytes))
            ->first();

        if ($initContainer === null) {
            $this->httpNotFound($this->translate('Init container not found'));
        }

        $this->addContent(new InitContainerDetail($initContainer));
    }

    protected function getContainerModel(): string
    {
        return InitContainer::class;
    }
}
