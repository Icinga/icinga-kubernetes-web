<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\Auth;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\CronJob;
use Icinga\Module\Kubernetes\Web\Controller\ListController;
use ipl\Orm\Query;

class CronjobsController extends ListController
{
    protected function getQuery(): Query
    {
        return CronJob::on(Database::connection());
    }

    protected function getSortColumns(): array
    {
        return [
            'cron_job.created desc' => $this->translate('Created'),
            'cron_job.name'         => $this->translate('Name'),
            'cron_job.namespace'    => $this->translate('Namespace')
        ];
    }

    protected function getTitle(): string
    {
        return $this->translate('Cron Jobs');
    }

    protected function getPermission(): string
    {
        return Auth::SHOW_CRON_JOBS;
    }

    protected function getFavorable(): true
    {
        return true;
    }
}
