<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes\Model;

use Icinga\Module\Kubernetes\Model\Behavior\Uuid;
use ipl\Orm\Behavior\Binary;
use ipl\Orm\Behavior\BoolCast;
use ipl\Orm\Behaviors;
use ipl\Orm\Model;

/**
 * @property string $key Arbitrary unique config key
 * @property string $value The actual config value
 * @property bool $locked Whether config is locked, i.e. managed via daemon YAML
 */
class Config extends Model
{
    public const DEFAULT_NOTIFICATIONS_NAME = 'Icinga for Kubernetes';

    public const DEFAULT_NOTIFICATIONS_TYPE = 'kubernetes';

    public const NOTIFICATIONS_URL = 'notifications.url';

    public const NOTIFICATIONS_USERNAME = 'notifications.username';

    public const NOTIFICATIONS_PASSWORD = 'notifications.password';

    public const NOTIFICATIONS_ICINGAWEB2_URL = 'notifications.icingaweb2_url';

    public const PROMETHEUS_URL = 'prometheus.url';

    public const PROMETHEUS_INSECURE = 'prometheus.insecure';

    public const PROMETHEUS_TLS = 'prometheus.tls';

    public const PROMETHEUS_CA = 'prometheus.ca';

    public const PROMETHEUS_CERT = 'prometheus.cert';

    public const PROMETHEUS_KEY = 'prometheus.key';

    public const PROMETHEUS_USERNAME = 'prometheus.username';

    public const PROMETHEUS_PASSWORD = 'prometheus.password';

    public const PROMETHEUS_TOKEN = 'prometheus.token';

    public const PROMETHEUS_TOKEN_FILE = 'prometheus.token_file';

    public static function transformKeyForForm(string $key): string
    {
        return strtr($key, ['notifications.' => 'notifications_', 'prometheus.' => 'prometheus_']);
    }

    public static function transformKeyForDb(string $key): string
    {
        return strtr($key, ['notifications_' => 'notifications.', 'prometheus_' => 'prometheus.']);
    }

    public function getTableName(): string
    {
        return 'config';
    }

    public function getKeyName(): array
    {
        return ['cluster_uuid', 'key'];
    }

    public function getColumns(): array
    {
        return [
            'cluster_uuid',
            'key',
            'value',
            'locked'
        ];
    }

    public function createBehaviors(Behaviors $behaviors): void
    {
        $behaviors->add(new Uuid([
            'cluster_uuid'
        ]));

        $behaviors->add(new BoolCast([
            'locked'
        ]));
    }
}
