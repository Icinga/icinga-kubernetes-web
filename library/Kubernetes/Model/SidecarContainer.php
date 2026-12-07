<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Model;

class SidecarContainer extends Container
{
    public function getDefaultSort(): array
    {
        return ['sidecar_container.name'];
    }

    public function getTableName(): string
    {
        return 'sidecar_container';
    }
}
