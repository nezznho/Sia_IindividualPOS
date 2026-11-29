# Deploying GreenCart POS to AWS EC2

Runs in Docker: `app` (PHP 8.3 + Apache, port 80), `queue` (integration jobs), `scheduler`
(retries every 10 minutes) and `db` (MySQL 8.0). Current server: Ubuntu 26.04, t3.micro,
20 GB disk, 1 GB swap, public IP `54.252.38.189`.

## Connect

```powershell
ssh -i "$env:USERPROFILE\Downloads\POS_Triangle.pem" ubuntu@54.252.38.189
```
If your network blocks SSH ("Connection reset by peer"), use the browser terminal:
EC2 › Instances › select the instance › **Connect** › **EC2 Instance Connect** › **Connect**.
The security group must allow inbound TCP 22 (SSH) and 80 (HTTP).

## First-time setup (fresh Ubuntu instance)

```bash
git clone https://github.com/nezznho/Sia_IindividualPOS.git
bash Sia_IindividualPOS/deploy/setup-ubuntu.sh
```
The script grows the disk partition, adds swap, installs Docker, writes `.env` with random
secrets, builds and starts the containers, and prints a first API key.
Login: `super.admin@test.com` / `12345678` — change it after the first login.

## Update after a `git push`

```bash
cd ~/Sia_IindividualPOS && git pull
sudo docker compose -f docker-compose.prod.yml up -d --build   # migrations run automatically
sudo docker builder prune -af                                   # free disk space
```
After changing only `.env`:
```bash
sudo docker compose -f docker-compose.prod.yml up -d --force-recreate app queue scheduler
```

## Demo data (presentation)

```bash
sudo docker compose -f docker-compose.prod.yml exec app php artisan db:seed --class="Database\Seeders\PresentationDemoSeeder" --force
```
Safe to repeat; re-run on the day of the defense so "today" has sales. See [DEMO_DATA.md](DEMO_DATA.md).

## Useful commands

```bash
C="sudo docker compose -f docker-compose.prod.yml"
$C ps                                   # status
$C logs -f app                          # web logs (also: queue, scheduler)
$C exec app php artisan api-key list    # inbound API keys (generate "name" | revoke <id>)
$C exec app php artisan integration:retry-payments
$C down                                 # stop (keeps data)
```
Never run `down -v` — it deletes the database volume.
