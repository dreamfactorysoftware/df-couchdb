# df-couchdb
DreamFactory CouchDB Service

This is a service library for the DreamFactory platform containing a CouchDB database service and resources.
This is an add on to the DreamFactory Core library and requires the [df-core repository] (http://github.com/dreamfactorysoftware/df-core).


## Turning off all scripting

With `DF_SCRIPTING_DISABLE=all` (or `true`, `1`, `yes`, `on`), the connection string must start with `http://` or
`https://`, and the cURL options in `options.curl` that use files, sockets or engines of the instance, set the URL or
protocols, or take a callback (for example `CURLOPT_COOKIEJAR`, `CURLOPT_SSLENGINE`, `CURLOPT_PROTOCOLS`,
`CURLOPT_WRITEFUNCTION`) are refused. Both are checked when the configuration is saved and when the service connects,
and answer 503. With the setting unset, or naming only some engines, CouchDB services work as before.

## Overview

DreamFactory is a secure, self-hosted enterprise data access platform that provides governed API access to any data source, connecting enterprise applications and on-prem LLMs with role-based access and identity passthrough.
