<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget\Conditions;

use Icinga\Module\Kubernetes\Model\Job;

class JobConditions extends Conditions
{
    protected Job $job;

    public function __construct(Job $job)
    {
        $this->job = $job;
    }

    protected function getConditions(): iterable
    {
        return $this->job->condition;
    }

    protected function getVisual($status, $type): array
    {
        return match ($type) {
            'Suspended'                      => ['pending', 'circle'],
            'Complete', 'SuccessCriteriaMet' => ['success', 'check-circle'],
            'Failed', 'FailureTarget'        => ['error', 'times-circle'],
            default                          => ['inactive', 'question-circle'],
        };
    }
}
