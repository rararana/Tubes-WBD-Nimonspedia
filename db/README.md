DOCKER BUILD:
```
docker compose up -d --build
```

JIKA INGIN MEMATIKAN LAPTOP SERVER:
```
docker compose stop
```

JIKA ADA UPDATE DI DATABASE:
DOCKER RESET:
```
docker compose down -v
docker compose up -d --build
```