<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Model;

use Icinga\Module\Kubernetes\Model\Behavior\Uuid;
use ipl\I18n\Translation;
use ipl\Orm\Behavior\BoolCast;
use ipl\Orm\Behaviors;
use ipl\Orm\Model;
use ipl\Orm\Relations;

class Endpoint extends Model
{
    use Translation;

    public function createBehaviors(Behaviors $behaviors): void
    {
        $behaviors->add(new Uuid([
            'uuid',
            'endpoint_slice_uuid'
        ]));

        $behaviors->add(new BoolCast([
            'ready',
            'serving',
            'terminating'
        ]));
    }

    public function createRelations(Relations $relations): void
    {
        $relations->belongsTo('endpoint_slice', EndpointSlice::class);
    }

    public function getColumnDefinitions(): array
    {
        return [
            'node_name'    => $this->translate('Node Name'),
            'host_name'    => $this->translate('Host Name'),
            'port_name'    => $this->translate('Port Name'),
            'ready'        => $this->translate('Ready'),
            'serving'      => $this->translate('Serving'),
            'terminating'  => $this->translate('Terminating'),
            'address'      => $this->translate('Address'),
            'port'         => $this->translate('Port'),
            'protocol'     => $this->translate('Protocol'),
            'app_protocol' => $this->translate('App Protocol')
        ];
    }

    public function getColumns(): array
    {
        return [
            'endpoint_slice_uuid',
            'host_name',
            'node_name',
            'ready',
            'serving',
            'terminating',
            'address',
            'protocol',
            'port',
            'port_name',
            'app_protocol'
        ];
    }

    public function getKeyName(): string
    {
        return 'uuid';
    }

    public function getTableName(): string
    {
        return 'endpoint';
    }
}
