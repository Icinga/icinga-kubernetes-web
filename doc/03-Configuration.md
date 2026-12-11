# Configuration

If Icinga Web has been installed but not yet set up, please visit Icinga Web and follow the web-based setup wizard.
For Icinga Web setups already running, log in to Icinga Web with a privileged user and follow the steps below to
configure Icinga for Kubernetes Web:

## Database Configuration

Connection configuration for the database to which Icinga for Kubernetes synchronizes monitoring data.

1. Create a new resource for the Icinga for Kubernetes database via the `Configuration → Application → Resources` menu.
   Use the same database as the daemon. Select `MySQL` as the database type for
   MySQL and MariaDB, or `PostgreSQL` for PostgreSQL 18 or newer with ICU
   support. For PostgreSQL, the daemon tables must be in the search path of the
   resource user, for example in the `public` schema.

2. Configure the resource you just created as the database connection for the Icinga for Kubernetes Web module using the
   `Configuration → Modules → kubernetes → Database` menu.

## Prometheus Configuration

Icinga for Kubernetes synchronizes metrics from Prometheus, which Icinga for Kubernetes Web shows in charts.
The Prometheus server is configured per cluster via the `Configuration → Modules → kubernetes → Prometheus` menu:

1. Select the cluster.

2. Enter the URL of the Prometheus server that collects metrics from the cluster, e.g. `http://localhost:9090`.

3. Check `Insecure` to skip the verification of the server's TLS certificate, e.g. for a self-signed certificate.

4. Select the authentication: `None` (default), `Username and Password` or `Bearer Token`.

If no URL is set, Icinga for Kubernetes looks for Prometheus in the `monitoring` namespace.
Settings made in the
[Icinga for Kubernetes configuration](https://icinga.com/docs/icinga-kubernetes/latest/doc/03-Configuration/#prometheus-configuration)
take precedence and cannot be changed here.
A bearer token file can only be set there, e.g. to use the token of a Kubernetes service account.
