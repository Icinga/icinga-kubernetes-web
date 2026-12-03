<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget;

use ipl\Html\Attributes;
use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\I18n\Translation;
use ipl\Orm\Query;
use ipl\Stdlib\Filter;
use ipl\Web\Url;
use ipl\Web\Widget\EmptyState;

/**
 * Shows the latest log lines of a container, older ones are loaded on scroll up
 *
 * Joins the newest chunks until at least {@see $minLogLines} lines are shown.
 * The start of the oldest chunk shown is passed as `data-logs-before`,
 * from which the browser fetches older chunks via `data-logs-url`.
 */
class ContainerLogs extends BaseHtmlElement
{
    use Translation;

    protected $tag = 'section';

    protected $defaultAttributes = ['class' => 'logs'];

    protected int $minLogLines = 100;

    public function __construct(
        /** @var Query $logs The container's {@see \Icinga\Module\Kubernetes\Model\ContainerLog} query */
        protected Query $logs,
        /** @var Url $url The URL of the container's log action. */
        protected Url $url,
    ) {
    }

    protected function assemble(): void
    {
        $this->addHtml(new HtmlElement('h2', null, new Text($this->translate('Logs'))));

        $logs = '';
        $before = null;
        do {
            $query = (clone $this->logs)->orderBy('chunk_start', 'DESC');
            if ($before !== null) {
                $query->filter(Filter::lessThan('chunk_start', $before));
            }

            $log = $query->first();
            if ($log === null) {
                // No older chunks, so there is nothing to load on scroll up
                $before = null;

                break;
            }

            $logs = $log->logs . $logs;
            $before = $log->chunk_start;
        } while (substr_count($logs, "\n") < $this->minLogLines);

        if ($logs === '') {
            $this->addHtml(new EmptyState($this->translate('No logs found.')));

            return;
        }

        $this->addHtml(new HtmlElement(
            'p',
            new Attributes([
                'tabindex'         => 0,
                'data-logs-url'    => $this->url,
                'data-logs-before' => $before?->format('U.v'),
            ]),
            new Text($logs),
        ));
    }
}
