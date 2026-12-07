<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\Auth;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\Service;
use Icinga\Module\Kubernetes\Web\Controller\ListController;
use ipl\Orm\Query;

class ServicesController extends ListController
{
    protected function getQuery(): Query
    {
        return Service::on(Database::connection());
    }

    protected function getSortColumns(): array
    {
        return [
            'service.created desc' => $this->translate('Created'),
            'service.name'         => $this->translate('Name'),
            'service.namespace'    => $this->translate('Namespace')
        ];
    }

    protected function getTitle(): string
    {
        return $this->translate('Services');
    }

    protected function getPermission(): string
    {
        return Auth::SHOW_SERVICES;
    }

    protected function getFavorable(): true
    {
        return true;
    }
}
