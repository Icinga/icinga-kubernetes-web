<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Common;

use ipl\Orm\Model;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

/**
 * Serves older log chunks of a container, which are loaded on scroll up
 *
 * The container model must have a `log` relation to {@see \Icinga\Module\Kubernetes\Model\ContainerLog}.
 */
trait ContainerLogsAction
{
    /**
     * Get the class of the container model whose logs are served
     *
     * @return class-string<Model>
     */
    abstract protected function getContainerModel(): string;

    /**
     * Respond with the newest log chunk that starts before the `before` param as plain text
     *
     * The chunk's own start is sent in the X-Logs-Before header, which is missing if there are no older chunks.
     */
    public function logsAction(): void
    {
        $this->_helper->viewRenderer->setNoRender();
        $this->_helper->layout()->disableLayout();

        $uuidBytes = Uuid::fromString($this->params->getRequired('id'))->getBytes();
        $before = $this->params->getRequired('before');
        if (! is_numeric($before)) {
            $this->httpBadRequest('Parameter "before" must be a numeric timestamp');
        }

        $container = $this->getContainerModel()::on(Database::connection())
            ->filter(Filter::equal('uuid', $uuidBytes))
            ->first();

        if ($container === null) {
            $this->httpNotFound($this->translate('Container not found'));
        }

        $log = $container->log
            ->filter(Filter::lessThan('chunk_start', $before))
            ->orderBy('chunk_start', 'DESC')
            ->first();

        $response = $this->getResponse()->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        if ($log !== null) {
            $response
                ->setHeader('X-Logs-Before', $log->chunk_start->format('U.v'))
                ->setBody($log->logs);
        }
    }
}
