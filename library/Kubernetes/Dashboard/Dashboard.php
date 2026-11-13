<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Dashboard;

use Icinga\Module\Kubernetes\Common\BeforeAssemble;
use ipl\Html\Attributes;
use ipl\Html\BaseHtmlElement;
use ipl\Html\HtmlElement;
use ipl\Html\Text;
use ipl\I18n\Translation;

abstract class Dashboard extends BaseHtmlElement
{
    use BeforeAssemble;
    use Translation;

    protected $tag = 'ul';

    /**
     * @param ?string $clusterUuid UUID of the cluster to show, or null for all clusters
     */
    public function __construct(protected ?string $clusterUuid = null)
    {
    }

    abstract protected function getTitle(): string;

    protected function beforeAssemble(): void
    {
        $this->setWrapper(new HtmlElement(
            'section',
            new Attributes(['class' => 'kubernetes-dashboard']),
            new HtmlElement('h2', null, new Text($this->getTitle()))
        ));
    }
}
