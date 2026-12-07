<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use GuzzleHttp\Psr7\ServerRequest;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Dashboard\ClusterManagementDashboard;
use Icinga\Module\Kubernetes\Dashboard\ConfigurationDashboard;
use Icinga\Module\Kubernetes\Dashboard\NetworkingDashboard;
use Icinga\Module\Kubernetes\Dashboard\ObservabilityDashboard;
use Icinga\Module\Kubernetes\Dashboard\StorageDashboard;
use Icinga\Module\Kubernetes\Dashboard\WorkloadsDashboard;
use Icinga\Module\Kubernetes\Model\Cluster;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Widget\ClusterForm;
use Icinga\Web\Session;
use ipl\Html\Attributes;

class DashboardController extends Controller
{
    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Kubernetes'));
        $this->controls->addAttributes(['class' => 'no-shadow']);

        $cluster = (new ClusterForm())
            ->addAttributes(new Attributes(['class' => 'cluster-form']))
            ->populate(
                [
                    'cluster_uuid' => Session::getSession()
                        ->getNamespace('kubernetes')
                        ->get('cluster_uuid', ClusterForm::ALL_CLUSTERS)
                ]
            )
            ->on(ClusterForm::ON_SUCCESS, function (ClusterForm $form) {
                $session = Session::getSession()
                    ->getNamespace('kubernetes');
                $clusterUuid = $form->getElement('cluster_uuid')->getValue();
                if ($clusterUuid === ClusterForm::ALL_CLUSTERS) {
                    $session->set('cluster_uuid', null);
                } else {
                    $session->set('cluster_uuid', $clusterUuid);
                }
            })
            ->handleRequest(ServerRequest::fromGlobals());

        $this->addContent($cluster);

        $this->content->addHtml(
            new ClusterManagementDashboard(),
            new WorkloadsDashboard(),
            new StorageDashboard(),
            new NetworkingDashboard(),
            new ConfigurationDashboard(),
            new ObservabilityDashboard(),
        );
    }
}
