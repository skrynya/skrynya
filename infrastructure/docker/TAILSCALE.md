# Testing the development site on a phone via Tailscale

Connect the computer running Docker and the phone to the same tailnet. From the repository root:

```sh
./dev-docker.sh tailscale
```

The command detects the computer's Tailscale IPv4 address, recreates only the PHP/Vite service, and prints the URL to open on the phone. The default HTTP and Vite ports remain 8087 and 5174 respectively. Both ports bind only to the existing loopback address and the selected tailnet address; PostgreSQL, Redis, Meilisearch and Swagger remain unexposed. The dev server advertises the tailnet address to phones and allows only the corresponding application origins for CORS.

For subsequent Compose operations that recreate the PHP service, keep the same `SKRYNYA_TAILSCALE_IP` environment variable or run the command again. To return to localhost-only mode:

```sh
./dev-docker.sh tailscale off
```

Do not use this mode for public production deployment. Access is governed by your Tailscale ACLs.
