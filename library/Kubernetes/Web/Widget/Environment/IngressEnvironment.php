<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget\Environment;

use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\Ingress;
use Icinga\Module\Kubernetes\Model\Service;
use ipl\Html\Attributes;
use ipl\Html\HtmlDocument;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\Html\ValidHtml;
use ipl\I18n\Translation;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

class IngressEnvironment implements ValidHtml
{
    use Translation;

    public function __construct(protected Ingress $ingress)
    {
    }

    public function render(): ValidHtml
    {
        $filters = [];
        foreach ($this->ingress->backend_service as $backendService) {
            $filters[] = Filter::all(
                Filter::equal('service.name', $backendService->service_name),
                Filter::equal('service.port.port', $backendService->service_port_number)
            );
        }

        // Ingress backends reference services by name only, which is unique only per namespace and cluster.
        $childrenFilter = Filter::all(
            Filter::equal('cluster_uuid', (string) Uuid::fromBytes($this->ingress->cluster_uuid)),
            Filter::equal('namespace', $this->ingress->namespace),
            Filter::any(...$filters)
        );

        $services = Service::on(Database::connection())
            ->filter($childrenFilter)
            ->limit(3);

        return (new HtmlDocument())
            ->addHtml(
                new HtmlElement(
                    'h2',
                    new Attributes(['class' => 'environment-widget-title']),
                    new Text($this->translate('Environment'))
                ),
                new Environment($this->ingress, null, $services, null, $childrenFilter)
            );
    }
}
