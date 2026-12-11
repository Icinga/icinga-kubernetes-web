# Configuration

If Icinga Web has been installed but not yet set up, please visit Icinga Web and
follow the web-based setup wizard. For Icinga Web setups already running, log in
to Icinga Web with a privileged user and follow the steps below to configure
Icinga for Kubernetes Web:

## Database Configuration

Connection configuration for the database to which Icinga for Kubernetes
synchronizes monitoring data.

1. Create a new resource for the Icinga for Kubernetes database via the
   `Configuration → Application → Resources` menu. Use the same database as the
   daemon. Select `MySQL` as the database type for MySQL and MariaDB, or
   `PostgreSQL` for PostgreSQL 18 or newer with ICU support. For PostgreSQL, the
   daemon tables must be in the search path of the resource user, for example in
   the `public` schema.

2. Configure the resource you just created as the database connection for the
   Icinga for Kubernetes Web module using the
   `Configuration → Modules → kubernetes → Database` menu.

## Prometheus Configuration

Icinga for Kubernetes synchronizes metrics from Prometheus, which
Icinga for Kubernetes Web shows in charts. The Prometheus server is configured
per cluster via the `Configuration → Modules → kubernetes → Prometheus` menu:

1. Select the cluster.

2. Enter the URL of the Prometheus server that collects metrics from the
   cluster, e.g. `http://localhost:9090`.

3. Check `Insecure` to skip the verification of the server's TLS certificate,
   e.g. for a self-signed certificate.

4. Select the authentication: `None` (default), `Username and Password` or
   `Bearer Token`.

If no URL is set, Icinga for Kubernetes looks for Prometheus in the `monitoring`
namespace. Settings made in the
[Icinga for Kubernetes configuration](https://icinga.com/docs/icinga-kubernetes/latest/doc/03-Configuration/#prometheus-configuration)
take precedence and cannot be changed here. A bearer token file can only be set
there, e.g. to use the token of a Kubernetes service account.

## Notifications Configuration

Icinga for Kubernetes sends the state changes of nodes, pods, deployments,
replica sets, stateful sets and daemon sets as events to
[Icinga Notifications](https://icinga.com/docs/icinga-notifications), which
opens an incident when a resource becomes unhealthy and closes it once the
resource recovers, or within an hour after it is deleted. If the
Icinga Notifications Web module (≥1.0.0) is installed, the source is configured
per cluster via the `Configuration → Modules → kubernetes → Notifications` menu:

1. Select the cluster.

2. Enter the Icinga Notifications URL, e.g. `http://localhost:5680`. Leave it
   blank to turn off notifications.

3. Enter the Icinga Web URL, which is pre-filled with the URL of this
   Icinga Web. It is used to link each event to the resource in
   Icinga for Kubernetes Web.

Saving the configuration creates a source for the cluster in
Icinga Notifications, with the cluster UUID as username and a generated
password. Icinga for Kubernetes reads this configuration from the database.
Settings made in the
[Icinga for Kubernetes configuration](https://icinga.com/docs/icinga-kubernetes/latest/doc/03-Configuration/#icinga-notifications-configuration)
take precedence and cannot be changed here.

### Event Rules

Event rules in Icinga Notifications decide which events notify whom.
The filter of an event rule for an Icinga for Kubernetes source can use the
following columns:

| Column                 | Description                                                                                                        |
|------------------------|--------------------------------------------------------------------------------------------------------------------|
| `object.kind`          | Kind of the resource: `node`, `pod`, `deployment`, `replica_set`, `stateful_set` or `daemon_set`.                  |
| `object.name`          | Name of the resource.                                                                                              |
| `object.namespace`     | Namespace of the resource. Nodes do not belong to a namespace.                                                     |
| `object.labels.<name>` | Value of the label `<name>` of the resource.                                                                       |
| `owner.kind`           | Kind of an owner of the resource, e.g. `deployment`, `replica_set`, `stateful_set`, `daemon_set`, `job` or `node`. |
| `owner.name`           | Name of an owner of the resource.                                                                                  |
| `node.name`            | Name of the node a pod runs on, or of the node itself.                                                             |
| `cluster.name`         | Name of the cluster.                                                                                               |
| `cluster.uuid`         | UUID of the cluster.                                                                                               |

The suggested values and the resources linked in incidents respect the user's
[permissions and restrictions](04-Security.md).
