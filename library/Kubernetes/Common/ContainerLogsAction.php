<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Common;

use Icinga\Module\Kubernetes\Model\ContainerLog;
use ipl\Stdlib\Filter;

/**
 * Serves older log chunks of a container, which are loaded on scroll up
 */
trait ContainerLogsAction
{
    use FetchesContainer;

    /**
     * Respond with the newest log chunk that starts before the `before` param as plain text
     *
     * The chunk's own start is sent in the X-Logs-Before header, which is missing if there are no older chunks.
     */
    public function logsAction(): void
    {
        $this->_helper->viewRenderer->setNoRender();
        $this->_helper->layout()->disableLayout();

        $this->assertPermission(Auth::SHOW_CONTAINER_LOGS);

        $before = $this->params->getRequired('before');
        if (! is_numeric($before)) {
            $this->httpBadRequest('Parameter "before" must be a numeric timestamp');
        }

        $container = $this->fetchContainer();

        $log = ContainerLog::on(Database::connection())
            ->filter(Filter::equal('container_uuid', $container->uuid))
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
