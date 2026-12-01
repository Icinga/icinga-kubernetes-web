<?php

/* Icinga for Kubernetes Web | (c) 2026 Icinga GmbH | AGPLv3 */

namespace Icinga\Module\Kubernetes\Common;

/**
 * Method Icinga for Kubernetes uses to authenticate with Prometheus
 */
enum PrometheusAuthMethod: string
{
    case None = 'none';
    case Basic = 'basic';
    case Bearer = 'bearer';
}
