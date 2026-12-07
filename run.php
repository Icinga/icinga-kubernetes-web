<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

/** @var Module $this */

use Icinga\Application\Modules\Module;

if (! function_exists('yield_iterable')) {
    require_once __DIR__ . '/library/Kubernetes/functions.php';
}

$this->provideHook('Health');

if (Module::exists('notifications')) {
    $this->provideHook('Notifications/V2/KubernetesSource');
    $this->provideHook('Notifications/V2/V1FilterMigration');
}
