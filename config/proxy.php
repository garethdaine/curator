<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Proxy Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default proxy driver that will be used when
    | making proxied HTTP requests. Supported drivers: "packetstream",
    | "smartproxy", "null"
    |
    */

    'driver' => env('PROXY_DRIVER', 'null'),

    /*
    |--------------------------------------------------------------------------
    | PacketStream Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the PacketStream residential proxy service.
    | PacketStream provides rotating residential IPs with country targeting.
    |
    | @see https://packetstream.io
    |
    */

    'packetstream' => [
        'host' => env('PROXY_HOST', 'proxy.packetstream.io'),
        'port' => env('PROXY_PORT', 31112),
        'username' => env('PROXY_USERNAME'),
        'password' => env('PROXY_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SmartProxy Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the SmartProxy residential proxy service.
    | SmartProxy provides datacenter and residential proxies with geo-targeting.
    |
    | @see https://smartproxy.com
    |
    */

    'smartproxy' => [
        'username' => env('SMARTPROXY_USERNAME'),
        'password' => env('SMARTPROXY_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource Paths
    |--------------------------------------------------------------------------
    |
    | Paths to JSON resource files. Leave empty to use defaults.
    | The package will look in resources/json/ by default.
    |
    */

    'user_agents_path' => env('PROXY_USER_AGENTS_PATH', ''),
    'countries_path' => env('PROXY_COUNTRIES_PATH', ''),

];
