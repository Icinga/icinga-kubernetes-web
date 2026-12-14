<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Common;

use Icinga\Module\Kubernetes\Model\Pod;
use ipl\Orm\Model;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

/**
 * Fetches the container of a controller, respecting the pod permission and restrictions
 *
 * The container model must have a `pod_uuid` column referencing its {@see Pod}.
 */
trait FetchesContainer
{
    /**
     * Get the class of the container model to fetch
     *
     * @return class-string<Model>
     */
    abstract protected function getContainerModel(): string;

    /**
     * Fetch the container given by the `id` param, respecting the pod permission and restrictions
     *
     * Responds with 404 if the container doesn't exist or its pod isn't visible to the user.
     */
    protected function fetchContainer(): Model
    {
        $this->assertPermission(Auth::SHOW_PODS);

        $uuidBytes = Uuid::fromString($this->params->getRequired('id'))->getBytes();

        $container = $this->getContainerModel()::on(Database::connection())
            ->filter(Filter::equal('uuid', $uuidBytes))
            ->first();

        // Containers have no namespace or labels, so restrictions are checked on their pod
        $pod = $container === null ? null : Auth::getInstance()
            ->withRestrictions(Auth::SHOW_PODS, Pod::on(Database::connection()))
            ->filter(Filter::equal('uuid', $container->pod_uuid))
            ->first();

        if ($pod === null) {
            $this->httpNotFound($this->translate('Container not found'));
        }

        return $container;
    }
}
