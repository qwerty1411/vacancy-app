# Vacancy App

Simple PHP service with REST + SOAP endpoints. The app runs via docker-compose and uses MySQL + Manticore.

## Run

```bash
cp .env.example .env
docker compose up --build
```

Optional helper targets:

```bash
make up
make test
```

## REST endpoints

### 1) Get price from tile.expert

`GET /api/price?factory=marca-corona&collection=arteseta&article=k263-arteseta-camoscio-s000628660`

Response:
```json
{"price":59.99,"factory":"marca-corona","collection":"arteseta","article":"k263-arteseta-camoscio-s000628660"}
```

### 2) Orders stats (grouping + pagination)

`GET /api/orders/stats?group=month&page=1&per_page=10`

Allowed `group`: `day`, `month`, `year`

Response:
```json
{
  "group": "month",
  "page": 1,
  "per_page": 10,
  "total_pages": 1,
  "total_items": 3,
  "items": [
    {"group": "2026-02", "count": 1},
    {"group": "2026-01", "count": 2},
    {"group": "2025-12", "count": 1}
  ]
}
```

### 3) Get one order

`GET /api/orders/1`

### 4) Search orders via Manticore

`GET /api/orders/search?q=ord-100&page=1&per_page=10`

Response:
```json
{
  "query": "ord-100",
  "page": 1,
  "per_page": 10,
  "total_pages": 1,
  "total_items": 3,
  "items": [
    {"id":1,"name":"Order 1001","email":"luca@example.com","number":"ORD-1001","create_date":"2025-11-12 10:15:00"}
  ]
}
```

## SOAP endpoint

Endpoint: `POST /soap`

Method: `createOrder`

Example request (raw SOAP):
```xml
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:urn="urn:VacancyApp">
  <soapenv:Body>
    <urn:createOrder>
      <payload>
        <name>Order from SOAP</name>
        <email>soap@example.com</email>
        <number>SOAP-2001</number>
      </payload>
    </urn:createOrder>
  </soapenv:Body>
</soapenv:Envelope>
```

Response example:
```xml
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">
  <SOAP-ENV:Body>
    <ns1:createOrderResponse xmlns:ns1="urn:VacancyApp">
      <return>
        <item>
          <key>id</key>
          <value>6</value>
        </item>
      </return>
    </ns1:createOrderResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

## Docs

- `openapi.yaml` describes the REST API.
- `docs/db_review.md` contains DB review and improvements.
- `db/dump_improved.sql` contains the improved schema + seed data.
