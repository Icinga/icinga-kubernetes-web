# Installing Icinga for Kubernetes Web from Source

Please see the Icinga Web documentation on
[how to install modules](https://icinga.com/docs/icinga-web-2/latest/doc/08-Modules/#installation)
from source. Make sure you use `kubernetes` as the module name. The following
requirements must also be met.

## Requirements

* [Icinga for Kubernetes](https://github.com/Icinga/icinga-kubernetes) (≥0.5.0)
* [Icinga Web 2](https://github.com/Icinga/icingaweb2) (≥2.14.0)
* [Icinga PHP Library (ipl)](https://github.com/Icinga/icinga-php-library) (≥1.2.0)
* [Icinga PHP Thirdparty](https://github.com/Icinga/icinga-php-thirdparty) (≥1.1.0)
* PHP extension `pdo_mysql` for MySQL and MariaDB, or `pdo_pgsql` for
  PostgreSQL
* [Icinga Notifications Web](https://github.com/Icinga/icinga-notifications-web) (≥1.0.0),
  only to [configure notifications](../03-Configuration.md#notifications-configuration)

<!-- {% include "02-Installation.md" %} -->
