<?php

/* Icinga for Kubernetes Web | (c) 2026 Icinga GmbH | AGPLv3 */

namespace Icinga\Module\Kubernetes\Common;

/**
 * Staged credentials and source name for HTTP activation
 */
final readonly class PendingHttpSource
{
    /**
     * Create a new PendingHttpSource
     *
     * @param string $storedUsername Username during staging, empty when the username is unlocked
     * @param bool $usernameLocked Whether the username is managed in the daemon configuration
     * @param string $password The newly generated password
     * @param string $storedUrl URL stored during staging, or an empty string when the URL is absent
     * @param string $sourceName Name to assign to the source
     * @param string $httpUrl Validated HTTP URL to activate
     * @param ?string $webUrl Authorized Icinga Web URL update. An empty string clears the setting.
     *   Null leaves it unchanged.
     * @param ?string $storedWebUrl Icinga Web URL during staging, or null when absent
     */
    public function __construct(
        public string $storedUsername,
        public bool $usernameLocked,
        public string $password,
        public string $storedUrl,
        public string $sourceName,
        public string $httpUrl,
        public ?string $webUrl,
        public ?string $storedWebUrl,
    ) {
    }
}
