<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\Auth;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\DaemonSet;
use Icinga\Module\Kubernetes\Web\Controller\ListController;
use ipl\Orm\Query;

class DaemonsetsController extends ListController
{
    protected function getQuery(): Query
    {
        return DaemonSet::on(Database::connection());
    }

    protected function getSortColumns(): array
    {
        return [
            'daemon_set.created desc' => $this->translate('Created'),
            'daemon_set.name'         => $this->translate('Name'),
            'daemon_set.namespace'    => $this->translate('Namespace')
        ];
    }

    protected function getTitle(): string
    {
        return $this->translate('Daemon Sets');
    }

    protected function getPermission(): string
    {
        return Auth::SHOW_DAEMON_SETS;
    }

    protected function getFavorable(): true
    {
        return true;
    }
}
