<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\Container;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\ContainerDetail;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

class ContainerController extends Controller
{
    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Container'));

        $uuid = $this->params->getRequired('id');
        $uuidBytes = Uuid::fromString($uuid)->getBytes();

        /** @var Container $container */
        $container = Container::on(Database::connection())
            ->filter(Filter::equal('uuid', $uuidBytes))
            ->first();

        if ($container === null) {
            $this->httpNotFound($this->translate('Container not found'));
        }

        $this->addContent(new ContainerDetail($container));
    }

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

        /** @var Container $container */
        $container = Container::on(Database::connection())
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
