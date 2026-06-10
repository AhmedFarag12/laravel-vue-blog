# Social Blog — a Laravel 12 + Vue 3 blog

A full blogging platform with user authentication, posts, categories, tags,
comments and likes — backed by **MySQL** for persistence and **Redis** for
caching, sessions, queues and a **live "Trending" feed built on Redis sorted
sets**.

## Stack

| Layer        | Choice                                                        |
|--------------|--------------------------------------------------------------|
| Backend      | Laravel 12, PHP 8.2                                           |
| Auth         | Laravel Sanctum (bearer tokens)                              |
| Database     | MySQL 8                                                       |
| Cache / queue / sessions | Redis (via `predis`)                            |
| Frontend     | Vue 3 (SPA) · Vue Router · Pinia · Tailwind CSS v4 · Vite     |

## Architecture — service layer

Business logic lives in `app/Services`, keeping controllers thin:

- `AuthService` — registration, login, token issuing/revocation
- `PostService` — feed (Redis-cached), single post, create/update/delete, tag sync
- `CommentService` / `LikeService` — discussion + reactions
- **`TrendingService`** — the special part. Every post view does a Redis
  `ZINCRBY` on a `trending:posts` sorted set; the homepage rail reads the top
  posts back with `ZREVRANGE`. A scheduled `trending:decay` command multiplies
  every score down on a timer so the feed reflects what's hot *now*, not
  all-time totals.

Requests flow: **Controller → FormRequest (validation) → Service → Model**,
and responses are shaped by **API Resources** (`app/Http/Resources`).

## Data model

`users` · `categories` · `posts` · `comments` · `likes` · `tags` + `post_tag`
(see `database/migrations`). A seeder fills the app with 8 authors, 35 posts,
comments and likes.

## Running it

### Option A — Docker (everything in containers) ✅ recommended

The whole stack (Laravel app, MySQL and Redis) runs with one command. Only
Docker is required — no local PHP/Node/MySQL needed.

```bash
docker compose up -d --build
```

Then open **http://localhost:8000**. On first boot the `app` container waits
for MySQL, runs migrations and seeds the demo data automatically.

| Service | Container | Host port |
|---------|-----------|-----------|
| Laravel app | `socialblog-app` | **8000** |
| MySQL 8 | `socialblog-mysql` | 3307 → 3306 |
| Redis 7 | `socialblog-redis` | 6380 → 6379 |

Useful commands:

```bash
docker compose ps                 # status
docker compose logs -f app        # follow app logs
docker compose down               # stop (keeps data volumes)
docker compose down -v            # stop and wipe the database/redis volumes
```

The frontend is compiled into the image at build time. Edited a `.vue` file?
Re-run `docker compose up -d --build` to rebuild.

### Option B — run on your host machine

Prerequisites: PHP 8.2, Node, MySQL, and a Redis server on `localhost:6379`.

```bash
composer install
npm install
php artisan migrate:fresh --seed
npm run build
php artisan serve          # open http://localhost:8000

# …or run server + queue + logs + hot-reload Vite together:
composer dev
```

### Demo account

```
email:    demo@blog.test
password: password123
```

## Production deployment (AWS)

The dev setup above uses `php artisan serve` and bakes throwaway secrets — not
for production. A hardened stack is provided separately:

| File | Purpose |
|------|---------|
| `Dockerfile.prod` | **Nginx + PHP-FPM** (via supervisor), OPcache, `--no-dev` composer, compiled assets |
| `docker-compose.prod.yml` | `web` + `queue` + `scheduler` services (shared image) + optional MySQL/Redis |
| `.env.production.example` | template for real secrets (copy to `.env.production`) |
| `docker/prod/*` | nginx, php.ini, supervisor and entrypoint config |

What it does differently from dev:

- **Web server**: Nginx serving static assets + PHP-FPM (no dev server)
- **No dev deps, no auto-seed**; `APP_DEBUG=false`; secrets injected at runtime, never baked into the image
- **OPcache + `config/route/view/event` caching** for performance
- **Separate `queue` and `scheduler` workers** — the scheduler runs `trending:decay` every 30 min
- **Health check** on Laravel's `/up` endpoint

The same `docker-compose.prod.yml` serves both cases via a Compose **profile**:

- **`--profile local`** also starts throwaway `mysql` + `redis` containers (for
  testing the production image on your machine).
- **no profile** (AWS) starts only `web` + `queue` + `scheduler`; the database
  and cache come from managed services via `DB_HOST` / `REDIS_HOST`.

The entrypoint waits for the database itself, so there is no `depends_on` to a
local container — the file works unchanged against RDS.

### Test the production image locally

```bash
cp .env.production.example .env.production    # fill in secrets; DB_HOST=mysql, REDIS_HOST=redis
# generate a key:  docker run --rm social-blog:prod php artisan key:generate --show

docker compose --env-file .env.production -f docker-compose.prod.yml --profile local build
docker compose --env-file .env.production -f docker-compose.prod.yml --profile local up -d
docker compose --env-file .env.production -f docker-compose.prod.yml --profile local \
    run --rm web php artisan migrate --force
```

Add `-f docker-compose.prod.test.yml` to expose it on `localhost:8080`.

### On AWS (RDS + ElastiCache + ALB + Auto Scaling)

Point `DB_HOST` / `REDIS_HOST` in `.env.production` at the managed endpoints and
build/push the image to **ECR**:

```bash
export ECR_IMAGE=<acct>.dkr.ecr.<region>.amazonaws.com/social-blog:latest

# ASG instances run ONLY the web service (no profile → no local db/redis):
docker compose --env-file .env.production -f docker-compose.prod.yml pull
docker compose --env-file .env.production -f docker-compose.prod.yml up -d web

# A single, separate worker instance runs the workers:
docker compose --env-file .env.production -f docker-compose.prod.yml up -d queue scheduler

# Migrations run ONCE (from any one instance / a bastion):
docker compose --env-file .env.production -f docker-compose.prod.yml run --rm web php artisan migrate --force
```

- **Image** → **Amazon ECR**; instances `docker pull` (don't build on each node).
- **Database** → **Amazon RDS** (MySQL 8, Multi-AZ).
- **Cache / sessions / queue** → **Amazon ElastiCache** (Redis). These are already
  shared (not local), which is what makes horizontal scaling safe.
- **HTTPS** → **Application Load Balancer** terminates TLS, forwards to `web:80`,
  health-checks `/up`; set `SESSION_SECURE_COOKIE=true`.
- **Scheduler** → run on exactly **one** instance (running it on every autoscaled
  node would fire `trending:decay` multiple times).
- **Secrets** → store `APP_KEY`, DB/Redis passwords in **AWS Secrets Manager** /
  SSM and inject as environment variables.

## Key endpoints

```
POST   /api/register            POST /api/login            POST /api/logout
GET    /api/me
GET    /api/posts               GET  /api/posts/trending   GET /api/posts/{slug}
POST   /api/posts               PUT  /api/posts/{post}     DELETE /api/posts/{post}
POST   /api/posts/{post}/like
POST   /api/posts/{post}/comments
DELETE /api/comments/{comment}
GET    /api/categories
```
