# user-api-test

Test task

---

## Installation

### Requirements
- PHP 8.3+
- Composer
- Docker

### Clone the project
```bash
git clone https://github.com/RuslanBahlai/user-api-test.git

cd user-api-test
```

### Docker first run
```bash
docker compose up -d --build
```

### Composer install
```bash
docker exec -it symfony_php composer install
```

### Symfony commands
```bash
docker exec -it symfony_php php bin/console lexik:jwt:generate-keypair  
docker exec -it symfony_php php bin/console doctrine:schema:update --force
docker exec -it symfony_php php bin/console doctrine:fixtures:load --no-interaction
```

### Enable prod environment
Change the following line in the `.env` file to prod:
```bash
APP_ENV=prod
```

### Run tests
```bash
docker exec -it symfony_php php bin/phpunit
```
