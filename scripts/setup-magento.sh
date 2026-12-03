#!/usr/bin/env bash
set +x
set -euo pipefail

project_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
magento_dir="$project_dir/magento"
docker_magento_revision=10361ec8df8cc451f2ca419a6bb523af2dc77180
magento_version=2.4.8-p5
store_domain=mindzer.test

if [[ -e "$magento_dir" || -L "$magento_dir" ]]; then
    printf 'Magento directory already exists at %s. Use bin/start for a completed install.\n' "$magento_dir" >&2
    exit 1
fi

docker info >/dev/null
docker compose version

template_dir="$(mktemp -d)"
trap 'rm -rf -- "$template_dir"' EXIT
git -C "$template_dir" init -q
git -C "$template_dir" fetch --quiet --depth=1 \
    https://github.com/markshust/docker-magento.git "$docker_magento_revision"
mkdir -- "$magento_dir"
git -C "$template_dir" archive FETCH_HEAD:compose | tar -xf - -C "$magento_dir"
mkdir -p -- ~/.composer ~/.ssh

cd -- "$magento_dir"
# Leave the existing host service on 5672 and keep RabbitMQ's container port.
sed -i 's/"5672:5672"/"127.0.0.1:5673:5672"/' compose.yaml
# The pinned upstream helper echoes terminal input unless read uses -s.
sed -i 's/read -r -p/read -rs -p/g' bin/setup-composer-auth
# The local Admin credentials are available in env/magento.env.
sed -i '/^echo "Use the following default credentials to log in:"/,$d' bin/setup

bin/download community "$magento_version"
# Some upstream download failure paths return success. Confirm Magento exists
# before handing control to the installer.
bin/composer show magento/product-community-edition "$magento_version" >/dev/null
bin/setup "$store_domain"
bin/magento --version
bin/docker-compose ps
