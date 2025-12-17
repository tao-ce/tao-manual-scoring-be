<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

## LTI configuration

In order to configure LTI 1.3 we need to define at least two tenants for a `platform` and a `tool` and we need to define parameters of applications. 

In our case `MS` hosts an iframe with `Deliver` so `MS` acts as a platform and `Deliver` as a tool accordingly.

### Application configuration

To configure a platform follow documentation https://oat-sa.github.io/doc-lti1p3/bundle/doc/message/platform/#provide-platform-oidc-authentication

To configure a tool follow https://oat-sa.github.io/doc-lti1p3/bundle/doc/message/tool/#provide-tool-oidc-initiation

### Tenant Manager configuration

On top of this we need to describe tenants in `Tenant Manager`

Example for `MS`
```json
            {
                "id": "8",
                "customerId": "1",
                "serviceType": "ManualScoring",
                "serviceUrl": "https://sds-manual-scoring-be.docker.localhost/api/v1/",
                "audience": "https://sds-manual-scoring-be.docker.localhost/platform",
                "label": "Manual Scoring",
                "serviceUrls": {
                    "oidc_authentication_url": "http://sds-manual-scoring-be.docker.localhost/lti1p3/oidc/authentication",
                    "oidc_initiation_url": "http://sds-manual-scoring-be.docker.localhost/lti1p3/oidc/initiation",
                    "oauth2_access_token_url": "http://sds-manual-scoring-be.docker.localhost/lti1p3/auth/kid1/token"
                },
                "lti1p3Credentials": [
                    {
                        "clientId": "ms_client_id",
                        "jwksUrl": "http://lti.docker.localhost/lti1p3/.well-known/jwks/kid1.json",
                        "publicKey": "..."
                    }
                ]
            }
```
Example for `Deliver`
```json
            {
                "id": "9",
                "customerId": "1",
                "serviceType": "DeliverSolar",
                "serviceUrl": "https://deliver.docker.localhost/api/v1/",
                "audience": "https://deliver.docker.localhost",
                "serviceUrls": {
                    "publication": "http://nextgen_tao_deliver_be_nginx/api/v1/",
                    "oidc_authentication_url": "http://deliver.docker.localhost/lti1p3/oidc/authentication",
                    "oidc_initiation_url": "http://deliver.docker.localhost/lti1p3/oidc/initiation",
                    "oauth2_access_token_url": "http://deliver.docker.localhost/lti1p3/auth/kid1/token"
                },
                "label": "Deliver - LTI 1.3 nextgen",
                "lti1p3Credentials": [
                    {
                        "clientId": "ms_client_id",
                        "jwksUrl": "http://lti.docker.localhost/lti1p3/.well-known/jwks/kid1.json",
                        "publicKey": "..."
                    }
                ],
                "oAuth2Credentials": [
                ],
                "testRunnerConfiguration": {
                 }
            }
```

In order create a registration `MS` makes a request to `Tenant Manager` and tries to fetch a tenant by `audience` and `clientId`.

So we need to set

```
LTI1P3_CLIENT_ID=ms_client_id
SOLAR_DELIVER_HOST=https://deliver.docker.localhost
```
