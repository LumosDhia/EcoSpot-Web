#!/bin/sh
# Messenger worker for a host that is not using docker-compose's `worker` service.
# Restart it from systemd or a process manager. It exits after an hour or 256MB
# so a supervisor can recycle it.
cd "$(dirname "$0")/.." || exit 1
exec php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M --no-interaction
