<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget\Conditions;

use Icinga\Module\Kubernetes\Model\ReplicaSet;

class ReplicaSetConditions extends Conditions
{
    protected ReplicaSet $replicaSet;

    public function __construct(ReplicaSet $replicaSet)
    {
        $this->replicaSet = $replicaSet;
    }

    protected function getConditions(): iterable
    {
        return $this->replicaSet->condition;
    }

    protected function getVisual($status, $type): array
    {
        if ($type === 'ReplicaFailure' && $status === 'true') {
            return ['error', 'times-circle'];
        } else {
            return ['unknown', 'question-circle'];
        }
    }
}
