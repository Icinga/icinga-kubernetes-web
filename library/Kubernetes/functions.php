<?php

// SPDX-FileCopyrightText: 2024 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace Icinga\Module\Kubernetes;

use Generator;

/**
 * Turn any iterable into a generator
 *
 * @param iterable $iterable
 *
 * @return Generator
 */
function yield_iterable(iterable $iterable): Generator
{
    foreach ($iterable as $k => $v) {
        yield $k => $v;
    }
}
