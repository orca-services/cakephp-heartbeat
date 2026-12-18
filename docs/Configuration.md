Configuration
=============

General
-------

The configuration can be set in `App.Heartbeat`.

It takes the following subkeys:

- `name` The name of your application (will be used for the title of the heartbeat status page)
- `environment` The environment of your application (optional).
- `layout` To [override the layout](#layout-overriding)
- `allowedIps` An array of [IPv4/IPv6 addresses that may access the status page](#restricting-access-by-ip)
  (optional)
- `prettyPrintJson` Whether the [JSON output is pretty printed](#json-output) (optional, defaults to the debug mode)
- `Sensors` An array of [sensors](#sensors)

An example configuration for a local development environment would look like this:

```php
$config['App']['Heartbeat'] = [
    'name' => 'My App',
    'environment' => 'Development',
    'layout' => 'heartbeat',
    'allowedIps' => ['192.168.1.1', '2001:0db8:85a3:0000:0000:8a2e:0370:7334'],
    'prettyPrintJson' => true,
    'Sensors' => [
        'Debug-Mode' => [
            'enabled' => true,
            'severity' => Severity::INFORMATIONAL,
            'class' => DebugMode::class,
        ],
        'DB Connection' => [
            'enabled' => true,
            'severity' => Severity::CRITICAL,
            'class' => DBConnection::class,
            'cached' => true,
            'settings' => [
                'connection' => 'default',
            ],
        ],
        'DB up to date' => [
            'enabled' => false,
            'severity' => Severity::CRITICAL,
            'class' => DBUpToDate::class,
            'cached' => '+10 minutes',
            'settings' => [
                'connection' => 'default',
                'source' => 'Migrations',
                'plugin' => 'MyPlugin',
            ],
        ],
    ],
];
```

Restricting Access by IP
------------------------

By default, the heartbeat status page is publicly accessible.
Set `allowedIps` to restrict it to specific IP addresses. All other clients get a `403 Forbidden` response:

```php
$config['App']['Heartbeat'] = [
    'allowedIps' => ['192.168.1.1', '2001:0db8:85a3:0000:0000:8a2e:0370:7334', '192.0.2.10'],
];
```

- If `allowedIps` has at least one entry access will be restricted to that.
- Only exact IP addresses are supported, no ranges (e.g. CIDR notation `10.0.0.0/8`) or wildcards.

If your application runs behind a reverse proxy or load balancer, the client IP is the one of the proxy by default.
In that case, call
[`$request->setTrustedProxies()`](https://book.cakephp.org/5.x/controllers/request-response.html#trusting-proxy-headers)
with the IP addresses of your proxies in a middleware of your application.

JSON Output
-----------

The heartbeat status is also available as JSON at `/heartbeat.json`.
By default, the JSON is pretty printed when debug mode is enabled and minified otherwise to save space.
Set `prettyPrintJson` to `true` or `false` to override this:

```php
$config['App']['Heartbeat'] = [
    'prettyPrintJson' => false,
];
```

Sensors
-------

You can add your own sensor to your heartbeat status. See [How to write a Sensor](Sensors.md) for details.
To add your sensor to your status page, you have to add it to your configuration array.
The sensor array takes the names of your registered sensors as subkeys, which in turn contain configuration arrays.

Those take the following subkeys:

- `enabled` can be `true` or `false`; to enable or disable a sensor
- `severity` can be:
    - `Severity::INFORMATIONAL`
    - `Severity::NONCRITICAL`
    - `Severity::CRITICAL`
- `class` The fully qualified class name (FQCN)
- `cached` `true`, `false` or a string
    - If set to `false`, the value will not be cached.
    - If set to `true`, the value will be cached for 30 seconds (by default).
    - Can be set to a relative time string e.g. `+10 minutes` to cache the value for 10 minutes.
- `settings` Additional settings for the sensor. e.g. the name of the database connection to test.

Conditional Severity
--------------------
Sometimes you may want the severity of a sensor to differ depending on the time of day, day of the week, or any other
date-related condition. For example, an API may be critical during business hours when customers are active, but only
non-critical on weekends.

There are two ways to make it dynamic:

**1. Compute the severity beforehand using a conditional**

Set the severity value via a simple `if` clause or ternary before defining the configuration array:

```php
use OrcaServices\Heartbeat\Heartbeat\Sensor\Severity;

$conditionalSeverity = Severity::NONCRITICAL;
if ($specialDateOrTimeOfDay) {
    $conditionalSeverity = Severity::CRITICAL;
}

$config['App']['Heartbeat'] = [
    'name' => 'My App',
    'layout' => 'heartbeat',
    'Sensors' => [
        'Sensor with conditional Severity' => [
            'enabled' => true,
            'severity' => $conditionalSeverity,
            'class' => Some\Sensor\Class,
        ],
    ],
];
```

**2. Pass a callable (e.g. a closure)**

You can also assign a closure to `severity`, which will be invoked to determine the severity at runtime:

```php
use OrcaServices\Heartbeat\Heartbeat\Sensor\Severity;

$conditionalSeverity = function() use ($specialDateOrTimeOfDay) {
    if ($specialDateOrTimeOfDay) {
        return Severity::CRITICAL;
    }
    return Severity::NONCRITICAL;
};

$config['App']['Heartbeat'] = [
    'name' => 'My App',
    'layout' => 'heartbeat',
    'Sensors' => [
        'Sensor with conditional Severity' => [
            'enabled' => true,
            'severity' => $conditionalSeverity,
            'class' => Some\Sensor\Class,
        ],
    ],
];
```

Layout overriding
-----------------

You can override the default layout with your own to match the styling of your application.
For the example above, you should create a file named `heartbeat.php` in your View/Layouts folder.
In there, you can define a custom layout and load custom assets, such as JavaScript & CSS.

---

Back to the [Documentation](Home.md).
