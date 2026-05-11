#!/usr/bin/env bash
set -euo pipefail


IMAGE_NAME="${IMAGE_NAME:-wonder-web}"
CONTAINER_NAME="${CONTAINER_NAME:-wonder-web}"
HOST_PORT="${HOST_PORT:-5000}"
CONTAINER_PORT="${CONTAINER_PORT:-5000}"

echo "Rebuilding image: ${IMAGE_NAME}"
docker build -t "${IMAGE_NAME}" .

if docker ps -a --format '{{.Names}}' | grep -Fxq "${CONTAINER_NAME}"; then
  echo "Removing existing container: ${CONTAINER_NAME}"
  docker rm -f "${CONTAINER_NAME}" >/dev/null
fi

echo "Starting container: ${CONTAINER_NAME}"
docker run -d \
  --name "${CONTAINER_NAME}" \
  -p "${HOST_PORT}:${CONTAINER_PORT}" \
  "${IMAGE_NAME}" >/dev/null

echo "Container is running."
echo "Name: ${CONTAINER_NAME}"
echo "Image: ${IMAGE_NAME}"
echo "URL: http://127.0.0.1:${HOST_PORT}/"
echo "username: admin"
echo "password: admin_password_change_me"
