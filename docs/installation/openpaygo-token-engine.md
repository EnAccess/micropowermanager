---
order: 6
---

# OpenPAYGO Token Engine (openpaygo-webserver)

The **OpenPAYGO Vending** plugin generates OpenPAYGO tokens through [openpaygo-webserver](https://hub.docker.com/r/enaccess/openpaygo-webserver), a token engine you run next to MicroPowerManager.
This page explains how to deploy it.
Once it is running, operators import device keys as described in the [OpenPAYGO Vending guide](../integrations-guide/manufacturer/openpaygo-vending-integration.md).

## What openpaygo-webserver is

openpaygo-webserver is a small, stateless HTTP API around the [OpenPAYGO Python library](https://github.com/EnAccess/OpenPAYGO-python) that generates and decodes OpenPAYGO Tokens.
It stores nothing.
Every request carries the device's secret key and count, and the caller saves the updated count from the response.
It is published as the container image `enaccess/openpaygo-webserver`, serves HTTP on port `8000`, and exposes a health check at `/health`.

> [!WARNING]
> Every request to openpaygo-webserver carries a device's secret key, and the engine has no authentication or TLS.
> Anyone who can reach it can generate tokens for any device whose key they know, and every system a request passes through is a place the key could leak.
>
> Never expose openpaygo-webserver to the public internet.
> Only the MicroPowerManager backend and queue worker should reach it, over a private network such as the Docker network or a VPN.

## Deploy with Docker Compose

Each of the repository's Compose files (`docker-compose.yml`, `docker-compose-prod.yml` and `docker-compose-dockerhub.yml`) includes an `openpaygo-webserver` service.
It has no host port, so it is reachable only from other services on the Compose network, at `http://openpaygo-webserver:8000`.

```bash
docker compose up -d openpaygo-webserver
```

## Deploy to Kubernetes

openpaygo-webserver is packaged as the optional kustomize component `k8s/components/openpaygo_webserver`.
Operators who vend OpenPAYGO devices add it to their overlay:

```yaml
components:
  - ../../components/openpaygo_webserver
```

The component adds an `openpaygo-webserver` Deployment and a ClusterIP Service on port `8000`, so the engine is reachable inside the cluster at `http://openpaygo-webserver:8000`.

It also adds a NetworkPolicy, `openpaygo-webserver-ingress`, that only allows traffic to the engine from the backend and queue worker pods.

- **GKE Autopilot** enforces NetworkPolicies out of the box.
- **EKS** enforces them only when the VPC CNI add-on runs with network policies enabled (`enableNetworkPolicy: "true"`, VPC CNI 1.14 or later).
  Without it the policy is silently ignored and the engine is open to every pod in the cluster.

If another workload ever needs to call the engine, add its pod label to the NetworkPolicy, otherwise its requests time out.

## Check the engine

The engine's API documentation is served at `/docs`.
To check that the backend can reach it, call the health check from the backend container (`backend-dev` in `docker-compose.yml`, `backend-prod` or `backend` in the other Compose files):

```bash
docker compose exec backend-dev curl -s http://openpaygo-webserver:8000/health
```

Operators can also open **OpenPAYGO Vending** → **Overview**, where the **OpenPAYGO token service** card shows the engine's version when the backend can reach it.

## Upgrading openpaygo-webserver

The engine version is pinned by the image tag in the three Compose files and in `k8s/components/openpaygo_webserver/openpaygo-webserver.yaml`.
To upgrade, change the tag in all four places and redeploy.
