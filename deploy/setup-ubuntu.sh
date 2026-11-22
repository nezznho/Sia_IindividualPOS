#!/bin/bash
# One-shot deploy of GreenCart POS on a fresh Ubuntu EC2 instance.
# Usage (from inside the cloned repo folder):   bash deploy/setup-ubuntu.sh
# Safe to run again: it skips steps that are already done.
set -e
cd "$(dirname "$0")/.."
APP_DIR="$(pwd)"
COMPOSE="sudo docker compose -f docker-compose.prod.yml"

step() { echo; echo "==> $*"; }

step "1/6 Growing the root partition to use the full disk (if it was resized)"
ROOT_SRC=$(findmnt -n -o SOURCE /)
ROOT_DISK="/dev/$(lsblk -no PKNAME "$ROOT_SRC")"
ROOT_PART_NUM=$(cat "/sys/class/block/$(basename "$ROOT_SRC")/partition")
sudo growpart "$ROOT_DISK" "$ROOT_PART_NUM" >/dev/null 2>&1 || true
sudo resize2fs "$ROOT_SRC" >/dev/null 2>&1 || true
df -h / | tail -1
FREE_GB=$(df --output=avail -BG / | tail -1 | tr -dc '0-9')
if [ "$FREE_GB" -lt 5 ]; then
    echo "!! Only ${FREE_GB} GB free. Increase the EBS volume to 20 GB in the AWS console"
    echo "!! (Storage tab > volume > Actions > Modify volume), then run this script again."
    exit 1
fi

step "2/6 Swap file (1 GB)"
if ! sudo swapon --show | grep -q /swapfile; then
    [ -f /swapfile ] || { sudo fallocate -l 1G /swapfile; sudo chmod 600 /swapfile; sudo mkswap /swapfile >/dev/null; }
    sudo swapon /swapfile
    grep -q /swapfile /etc/fstab || echo "/swapfile swap swap defaults 0 0" | sudo tee -a /etc/fstab >/dev/null
fi
free -h | grep Swap

step "3/6 Docker"
if ! command -v docker >/dev/null; then
    sudo apt-get update -qq
    sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq docker.io docker-compose-v2 docker-buildx
fi
sudo systemctl enable --now docker >/dev/null 2>&1
sudo usermod -aG docker "$USER" || true
sudo docker --version

step "4/6 Production .env"
if [ ! -f .env ]; then
    TOKEN=$(curl -s -X PUT http://169.254.169.254/latest/api/token -H "X-aws-ec2-metadata-token-ttl-seconds: 60")
    PUBLIC_IP=$(curl -s -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-ipv4)
    cp .env.production.example .env
    sed -i "s#^APP_KEY=.*#APP_KEY=base64:$(openssl rand -base64 32)#" .env
    sed -i "s#^APP_URL=.*#APP_URL=http://${PUBLIC_IP}#" .env
    sed -i "s#^DB_PASSWORD=.*#DB_PASSWORD=$(openssl rand -hex 16)#" .env
    sed -i "s#^DB_ROOT_PASSWORD=.*#DB_ROOT_PASSWORD=$(openssl rand -hex 16)#" .env
    chmod 600 .env
    echo "Created .env (APP_URL=http://${PUBLIC_IP})"
else
    echo ".env already exists, keeping it"
fi

step "5/6 Building and starting containers (takes 5-10 minutes)"
$COMPOSE up -d --build
sudo docker builder prune -af >/dev/null 2>&1 || true

step "6/6 Waiting for the app to come up"
for i in $(seq 1 30); do
    CODE=$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1/ || true)
    [ "$CODE" = "200" ] && break
    sleep 5
done
$COMPOSE ps --format "table {{.Name}}\t{{.Status}}"

if [ "$CODE" != "200" ]; then
    echo "!! App is not responding yet (HTTP $CODE). Logs:"
    $COMPOSE logs --tail 40 app
    exit 1
fi

if [ ! -f .api_key_created ]; then
    echo
    $COMPOSE exec -T app php artisan api-key generate "professor-demo"
    touch .api_key_created
fi

URL=$(grep '^APP_URL=' .env | cut -d= -f2)
echo
echo "======================================================"
echo " GreenCart POS is running"
echo "   System : $URL"
echo "   Login  : super.admin@test.com / 12345678"
echo "   API    : $URL/api/v1/health"
echo "======================================================"
