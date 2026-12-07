<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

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
