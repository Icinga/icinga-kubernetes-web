<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Dashboard\ClusterManagementDashboard;
use Icinga\Module\Kubernetes\Dashboard\ConfigurationDashboard;
use Icinga\Module\Kubernetes\Dashboard\NetworkingDashboard;
use Icinga\Module\Kubernetes\Dashboard\ObservabilityDashboard;
use Icinga\Module\Kubernetes\Dashboard\StorageDashboard;
use Icinga\Module\Kubernetes\Dashboard\WorkloadsDashboard;
use Icinga\Module\Kubernetes\Web\Controller\Controller;

class DashboardController extends Controller
{
    public function indexAction(): void
    {
        $this->controls->addAttributes(['class' => ['no-shadow', 'kubernetes-dashboard-controls']]);

        $clusterSwitcher = $this->createClusterSwitcher();
        $this->addTitleTab($this->getClusterTitle($this->translate('Kubernetes'), $clusterSwitcher));
        if ($clusterSwitcher->hasMultipleClusters()) {
            $this->addControl($clusterSwitcher);
        }

        $clusterUuid = $clusterSwitcher->getClusterUuid();
        $this->content->addHtml(
            new ClusterManagementDashboard($clusterUuid),
            new WorkloadsDashboard($clusterUuid),
            new StorageDashboard($clusterUuid),
            new NetworkingDashboard($clusterUuid),
            new ConfigurationDashboard($clusterUuid),
            new ObservabilityDashboard($clusterUuid),
        );
    }
}
