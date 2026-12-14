<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Model;

use Icinga\Module\Kubernetes\Model\Behavior\Compressed;
use Icinga\Module\Kubernetes\Model\Behavior\Uuid;
use ipl\I18n\Translation;
use ipl\Orm\Behavior\MillisecondTimestamp;
use ipl\Orm\Behaviors;
use ipl\Orm\Model;
use ipl\Orm\Relations;

class ContainerLog extends Model
{
    use Translation;

    public function createBehaviors(Behaviors $behaviors): void
    {
        $behaviors->add(new Uuid([
            'container_uuid',
            'pod_uuid'
        ]));

        $behaviors->add(new MillisecondTimestamp([
            'chunk_start'
        ]));

        $behaviors->add(new Compressed(['logs'], 'sealed'));
    }

    public function createRelations(Relations $relations): void
    {
        $relations->belongsTo('sidecar_container', SidecarContainer::class)
            ->setCandidateKey('container_uuid');

        $relations->belongsTo('init_container', InitContainer::class)
            ->setCandidateKey('container_uuid');

        $relations->belongsTo('container', Container::class);

        $relations->belongsTo('pod', Pod::class);
    }

    public function getColumnDefinitions(): array
    {
        return [
            'last_update' => $this->translate('Last Update'),
            'chunk_start' => $this->translate('Chunk Start'),
            'logs'        => $this->translate('Logs'),
        ];
    }

    public function getColumns(): array
    {
        return [
            'last_update',
            'chunk_start',
            'logs',
            'sealed',
        ];
    }

    public function getKeyName(): array
    {
        return ['container_uuid', 'chunk_start'];
    }

    public function getTableName(): string
    {
        return 'container_log';
    }
}
