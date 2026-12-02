<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget;

use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\I18n\Translation;
use ipl\Orm\Query;
use ipl\Stdlib\Filter;
use ipl\Web\Widget\EmptyState;

/**
 * Shows the latest log lines of a container
 *
 * Joins the newest chunks until at least {@see $minLogLines} lines are shown.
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
                break;
            }

            $logs = $log->logs . $logs;
            $before = $log->chunk_start;
        } while (substr_count($logs, "\n") < $this->minLogLines);

        if ($logs === '') {
            $this->addHtml(new EmptyState($this->translate('No logs found.')));

            return;
        }

        $this->addHtml(new HtmlElement('p', null, new Text($logs)));
    }
}
