<?php

/* Icinga for Kubernetes Web | (c) 2023 Icinga GmbH | AGPLv3 */

namespace Icinga\Module\Kubernetes\Controllers;

use Icinga\Module\Kubernetes\Common\ContainerLogsAction;
use Icinga\Module\Kubernetes\Model\Container;
use Icinga\Module\Kubernetes\Web\Controller\Controller;
use Icinga\Module\Kubernetes\Web\Detail\ContainerDetail;

class ContainerController extends Controller
{
    use ContainerLogsAction;

    public function indexAction(): void
    {
        $this->addTitleTab($this->translate('Container'));

        /** @var Container $container */
        $container = $this->fetchContainer();

        $this->addContent(new ContainerDetail($container));
    }

    protected function getContainerModel(): string
    {
        return Container::class;
    }
}
