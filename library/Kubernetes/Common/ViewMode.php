<?php

// SPDX-FileCopyrightText: 2025 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Common;

enum ViewMode: string
{
    case Minimal = 'minimal';
    case Common = 'common';
    case Detailed = 'detailed';
}
