# Multi-Vendor Product System API

This is a RESTful API built with Laravel 11. It simulates a multi-vendor platform where vendors can manage their products and guests can view active products and place orders.

## Technical Highlights
- **Service/Repository Pattern**: Business logic for Products and Orders is decoupled from Controllers and placed into `App\Services\ProductService` and `App\Services\OrderService`.
- **Database Transactions & Concurrency**: The `OrderService` uses `DB::transaction()` and row-level pessimistic locking (`lockForUpdate()`) to ensure absolute data consistency under concurrent traffic. Stock cannot go below zero.
- **Dockerized Structure**: Containerized PHP-FPM, Nginx, and MySQL layout ensures immediate replication of the environment.
- **Caching**: The public product listing endpoint implements caching (`Cache::remember()`) for high performance.
- **Authentication**: Fully compliant Laravel Sanctum token-based authentication.
- **RESTful Validation**: FormRequests and API Resources are strictly separating transport logic and validation layers.

## Requirements
- Docker and Docker Compose installed.

## Setup Instructions

1. **Clone the repository.**
2. **Build and spin up the Docker containers** from the root repository folder:
    ```bash
    docker-compose up -d --build
    ```
3. **Install Composer dependencies** on the running container:
    ```bash
    docker exec -it losode_api_app composer install
    ```
4. **Environment Setup**:
    ```bash
    docker exec -it losode_api_app cp .env.example .env
    docker exec -it losode_api_app php artisan key:generate
    ```
5. **Run Migrations and Seed Dummy Data**:
    ```bash
    docker exec -it losode_api_app php artisan migrate:fresh --seed
    ```
   *This automatically provisions 2 vendors and creates 5-10 products for each vendor via the `DatabaseSeeder`.*

6. **Run the Automated Tests**:
    ```bash
    docker exec -it losode_api_app php artisan test
    ```
    *   **AuthTest**: Verifies Secure Registration, Login, and Sanctum Token generation.
    *   **ProductTest**: Verifies Vendor CRUD and Public Search/Listing.
    *   **OrderTest**: Verifies Stock Atomic decrease, Transaction integrity, and Negative stock prevention.

## API Endpoints

The API is accessible via `http://localhost:8000/api`.

### Authentication (Vendors)
| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/auth/register` | Registers a new vendor user. Body: `name`, `email`, `password`, `password_confirmation`. Returns an access token. |
| `POST` | `/api/auth/login` | Log in a vendor. Body: `email`, `password`. Returns an access token. |

### Public Endpoints (Guests)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/products` | Retrieve generic products. Supports pagination and caching. Optional query param `?search=term`. |
| `GET` | `/api/products/{id}` | Show a single active product by ID. |
| `POST`| `/api/orders` | Place an order. Body: `product_id`, `quantity`, `guest_email`. Performs transaction and subtracts inventory. |

### Vendor Product Management (Requires Bearer Token)
> Pass headers: `Authorization: Bearer <TOKEN>`, `Accept: application/json`

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/vendor/products` | Display a list of products belonging to the logged-in vendor. |
| `POST`| `/api/vendor/products` | Create a new product. Body: `name`, `description`, `price`, `stock_quantity`, `status`. |
| `GET` | `/api/vendor/products/{id}` | Read a specific vendor product. |
| `PUT/PATCH` | `/api/vendor/products/{id}` | Update product details. |
| `DELETE` | `/api/vendor/products/{id}` | Remove a product limit. |

## API Response Standards

All successful responses return JSON. Lists are paginated (15 per page).

- **Collections**: Data is nested within `products.data` (for public and vendor lists).
- **Single Resources**: Data is nested within a `product` or `order` key.
- **Errors**: Consistent `message` and `error` or `errors` (validation) keys with appropriate HTTP codes (400, 422, 401).

## Design Decisions and Assumptions

1. **Sanctum vs JWT**: Used Laravel Sanctum instead of JWT. Sanctum handles API tokens elegantly without extra dependencies, making it the Laravel standard for stateless APIs.
2. **Service Layer**: Business logic is abstracted into `ProductService` and `OrderService`. This keeps controllers light and allows for easy unit testing of core logic without worrying about HTTP headers.
3. **Caching Strategy**: Public product listings are cached to reduce DB load. The cache is precisely invalidated (`Cache::flush()`) whenever any write operation (Create/Update/Delete) occurs on the product table.
4. **Pessimistic Locking**: The `OrderService` uses Laravel's `lockForUpdate()` during orders. This prevents "race conditions" where two users might order the last item at the exact same millisecond.
5. **Guests**: As specified, guests can place orders using just an email address. This ensures a frictionless checkout while maintaining order tracking.

