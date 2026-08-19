# Dynamic Classified Ads API

A RESTful Laravel API for a classified ads platform with dynamic, category-specific fields, built for the OLX Lebanon Backend Developer Engineer technical assessment.

## Requirements

- PHP 8.2+
- Composer
- MySQL
- Laravel 11/12

## Setup

1. Clone the repository and install dependencies:

```bash
composer install
```

2. Copy the environment file and generate an app key:

```bash
cp .env.example .env
php artisan key:generate
```

3. Create the database in MySQL if it doesn't already exist:

```sql
CREATE DATABASE classified_ads;
```

Set your database credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_DATABASE=classified_ads
DB_USERNAME=root
DB_PASSWORD=
```


4. Run migrations and seed the database:

```bash
php artisan migrate:fresh --seed
```

This fetches all categories and category-specific fields from the external OLX API (`https://api-prod.olx-dubizzle.com/api/v1/categories` and `https://api-prod.olx-dubizzle.com/api/v1/categoryFields`) and stores them locally.

The seeder is idempotent — running `php artisan db:seed` again will not create duplicate rows, since categories, fields, and options are matched by their external IDs.

> **Note:** This seed process crawls the full category tree and can take a couple of minutes.

5. Start the server:

```bash
php artisan serve
```

## Authentication

Authentication uses Laravel Sanctum. Register or log in to receive a bearer token, then
include it on protected routes via the `Authorization: Bearer {token}` header.

- `POST /api/register` — `{ name, email, password }` → returns `user` + `token`
- `POST /api/login` — `{ email, password }` → returns `user` + `token`

## Endpoints

| Endpoint | Method | Auth required | Description |
|---|---|---|---|
| `/api/register` | POST | No | Create a new user account |
| `/api/login` | POST | No | Log in and receive a token |
| `/api/v1/ads` | POST | Yes | Create a new ad |
| `/api/v1/my-ads` | GET | Yes | List the authenticated user's ads (paginated) |
| `/api/v1/ads/{id}` | GET | No | View a single ad's full details |

## Submitting dynamic category fields

Category-specific dynamic fields are submitted under a nested `fields` object, keyed by
each field's `attribute` (as stored in the `category_fields` table). Multi-choice fields
(`filter_type: multiple_choice`) accept an array of values; single-choice and other fields
accept a single value.

Example — creating a Cars for Sale ad (`category_id: 2`, external ID 23):

```json
{
  "category_id": 2,
  "title": "Toyota Corolla 2020",
  "description": "Well maintained, single owner",
  "price": 15000,
  "fields": {
    "make": "65",
    "price_type": "price",
    "year": 2020,
    "mileage": 45000,
    "transmission": ["2"],
    "color": ["12"],
    "body_type": ["3"],
    "new_used": ["2"],
    "petrol": ["3"]
  }
}
```

Validation rules for the `fields` object are built dynamically at request time from the
`category_fields` and `category_field_options` tables — required fields, data types
(integer/float/string/enum), and valid choice values are all enforced based on what's
stored for the selected `category_id`.

## Error responses

- `401 Unauthorized` — missing or invalid authentication token
- `422 Unprocessable Entity` — validation failure, returned as:
```json
  {
    "message": "Validation failed",
    "errors": { "field.name": ["error message"] }
  }
```
- `403 Forbidden` — reserved for authorization failures (not currently triggered by any
  route in this version, since ownership isn't contested anywhere in the required endpoints)

## Caching

External API responses (categories and category fields) are cached for 24 hours using
Laravel's cache facade. Cache can be cleared manually:

```php
Cache::forget('external.categories');
```
or via `CategoryApiService::flushCache()`.

## Testing

Run the automated test suite: php artisan test


Covers `POST /api/v1/ads`: a successful submission with valid dynamic fields, a validation
failure when a required dynamic field is missing, and rejection of unauthenticated requests.

## Postman Collection

A Postman collection covering all endpoints (register, login, create ad, list my ads,
view a single ad) is included at `postman_collection.json`.

To use it:

1. Open Postman → Import → select `postman_collection.json`.
2. In the collection's Variables tab, set `base_url` to your local server URL
   (e.g. `http://127.0.0.1:8080/api` — check your terminal for the exact port
   `php artisan serve` printed).
3. Run the Register request to create a user and get a token from the response.
4. Paste that token into the collection's `token` variable (Current Value).
5. All authenticated requests (Create Ad, My Ads) will then use that token automatically.
