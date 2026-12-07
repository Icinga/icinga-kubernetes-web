<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget\IcingaStateReason;

use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\Pod;
use Icinga\Module\Kubernetes\Model\Service;
use ipl\Html\Attributes;
use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlElement;
use ipl\Stdlib\Filter;

use function Icinga\Module\Kubernetes\yield_iterable;

class ServiceIcingaStateReason extends BaseHtmlElement
{
    protected $tag = 'div';

    protected $defaultAttributes = ['class' => 'icinga-state-reason'];

    protected string $state = "ok";

    public function __construct(protected Service $service)
    {
    }

    public function getState(): string
    {
        $this->ensureAssembled();

        return $this->state;
    }

    protected function assemble(): void
    {
        $namespaceSlashName = $this->service->namespace . "/" . $this->service->name;
        $pods = yield_iterable(
            Pod::on(Database::connection())->filter(Filter::equal('service.uuid', $this->service->uuid))
        );

        if (! $pods->valid()) {
            $this->state = "unknown";
            $this->addHtml(new IcingaStateReasonRow(
                "unknown",
                "service",
                $namespaceSlashName,
                "Service is unknown as there are no pods associated.",
                $this->buildTooltip("service", $namespaceSlashName),
                null
            ));

            return;
        }

        $total = 0;
        $pendingCount = 0;
        $problemCount = 0;
        $podRows = new HtmlElement('div', new Attributes(['class' => 'pod-rows']));
        foreach ($pods as $pod) {
            $podRows->addHtml(new PodIcingaStateReason(
                $pod->uuid,
                $pod->icinga_state_reason,
                $pod->icinga_state,
                null
            ));

            $total++;
            // Pending Pods are still starting. The daemon reports them with OK severity, so they are no problem here.
            if ($pod->icinga_state === 'pending') {
                $pendingCount++;
            } elseif ($pod->icinga_state !== 'ok') {
                $problemCount++;
            }
        }
        $this->addHtml($podRows);
        if ($pendingCount === $total) {
            $this->state = 'pending';
        } elseif ($problemCount / $total > 0.8) {
            $this->state = 'critical';
        } elseif ($problemCount / $total > 0.2) {
            $this->state = 'warning';
        } else {
            $this->state = 'ok';
        }
        $this->prependHtml(new IcingaStateReasonRow(
            $this->state,
            "service",
            explode('/', $namespaceSlashName)[1],
            "Service is {$this->state}.",
            $this->buildTooltip("service", $namespaceSlashName),
            null
        ));
    }

    protected function buildTooltip(string $kind, string $name): string
    {
        return sprintf('%s %s', $kind, $name);
    }
}
