<?php

// SPDX-FileCopyrightText: 2023 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\Auth;
use Icinga\Module\Kubernetes\Common\Database;
use Icinga\Module\Kubernetes\Model\Event;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\EventDetail;
use Icinga\Module\Kubernetes\Web\Widget\Yaml;
use ipl\Stdlib\Filter;
use Ramsey\Uuid\Uuid;

class EventController extends Controller
{
    protected Event $event;

    public function init(): void
    {
        $this->assertPermission(Auth::SHOW_EVENTS);

        $this->createResourceTabs($this->translate('Event'));

        $uuid = $this->params->getRequired('id');
        $uuidBytes = Uuid::fromString($uuid)->getBytes();

        $event = Auth::getInstance()
            ->withRestrictions(Auth::SHOW_EVENTS, Event::on(Database::connection()))
            ->filter(Filter::equal('uuid', $uuidBytes))
            ->first();

        if ($event === null || ! Auth::getInstance()->canList($event->reference_kind)) {
            $this->httpNotFound($this->translate('Event not found'));
        }

        $this->event = $event;
    }

    public function indexAction(): void
    {
        $this->addContent(new EventDetail($this->event));
    }

    public function yamlAction(): void
    {
        $this->assertPermission(Auth::SHOW_YAML);

        $this->addContent(new Yaml($this->event->yaml));
    }
}
