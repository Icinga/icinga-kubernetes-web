<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Web\Widget;

use ipl\Html\Attributes;
use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlDocument;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\Web\Widget\StateBall;

/**
 * A html element that shows the state as a state ball and the state text.
 */
class DetailState extends BaseHtmlElement
{
    protected $tag = 'span';

    public function __construct(
        /** @var string $state The icinga state to show */
        protected string $state
    ) {
    }

    protected function assemble(): void
    {
        $this->addHtml(
            (new HtmlDocument())->addHtml(
                new StateBall($this->state, StateBall::SIZE_MEDIUM),
                new HtmlElement(
                    'span',
                    new Attributes(['class' => 'icinga-state-text margin-to-ball']),
                    new Text($this->state)
                )
            )
        );
    }
}
