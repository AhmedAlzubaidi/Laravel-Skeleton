# Laravel Skeleton – Project Overview

This project is a reusable **Laravel Skeleton**, crafted as a personal starting point for building Laravel APIs.

While originally built for personal use, this project is **open source and community-friendly** — contributions, ideas, and improvements are welcome to help evolve it into a more flexible and powerful foundation for Laravel API development.

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.5.12 or later
- Composer
- Node.js 20.19+ or 22.12+ and npm

### Testing Requirements
For running tests, you'll need these PHP extensions:
- **ext-pdo_sqlite**: For in-memory database testing
- **ext-xdebug** or **ext-pcov**: For code coverage reports (only needed when running coverage commands)

### Project Installation
```bash
# Install PHP dependencies
composer install

# Install frontend dependencies and build the welcome page and Vue panel
npm ci
npm run build

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Generate Passport encryption keys
php artisan passport:keys

# Run database migrations
php artisan migrate

# Seed roles (the sample admin account is only created locally and in tests)
php artisan db:seed
```

Open `/` to see the welcome page. Regular users return there after signing in. Admins go to `/admin` or the admin page they requested.

### Development Commands
```bash
# Ide helper commands
php artisan ide-helper:generate
php artisan ide-helper:models --write-mixin

# Run tests
composer test

# Generate test coverage report
composer test:coverage

# Format code
composer lint

# Refactor code
composer refactor

# Audit dependencies against the vet.json trust file
composer vet

# Start development servers in separate terminals
php artisan serve
npm run dev
```

---

<details>
<summary><strong>🧱 Architecture & Design Principles</strong></summary>

### **Controller + Commands/Queries Pattern**
- **Controllers**: Thin coordination layer for HTTP requests
- **Commands**: DTOs for write operations (create, update) using Spatie Laravel Data
- **Queries**: DTOs for read operations (list, show) using Spatie Laravel Data
- **DTOs**: Data Transfer Objects for responses using Spatie Laravel Data
- **BaseData**: Common foundation class providing consistent behavior across all DTOs

### **Authorization & Permissions**
- **UserPolicy**: Enforces access control based on user roles
- **Spatie Permission**: Role-based access control
- **Admin Bypass**: Admins bypass all authorization checks via `Gate::before` callback

### **Routes**
- API routes are defined in `routes/api.php` with v1 versioning
- Routes are RESTful, structured around resources (e.g., `/api/v1/users`)
- Each route delegates to controller methods, which use Commands/Queries for validation

## 🧩 Example: Users Resource
```php
use App\Http\Controllers\UserController;

Route::middleware('auth:api')->prefix('v1')->group(function () {
    Route::get('/user', function (Request $request) {
        return UserDto::from($request->user());
    });
    Route::apiResource('users', UserController::class);
});
```

## 🧩 Example: UserController with Commands/Queries
```php
final readonly class UserController
{
    use SavesUsers;

    public function index(GetUsersQuery $query): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        
        $users = User::query()
            ->when($query->username, fn($q, $username) => $q->where('username', 'like', "%{$username}%"))
            ->when($query->email, fn($q, $email) => $q->where('email', 'like', "%{$email}%"))
            ->paginate($query->perPage, ['*'], 'page', $query->page);

        return response()->json([
            ...UserDto::collect($users)->toArray(),
            'message' => __('Users fetched successfully'),
        ]);
    }

    public function store(CreateUserCommand $command): JsonResponse
    {
        Gate::authorize('create', User::class);
        $user = new User;
        $this->saveUser($user, $command);

        return response()->json([
            'data' => UserDto::from($user),
            'message' => __('User created successfully'),
        ], 201);
    }
}
```

### **BaseData Foundation**
All Commands, Queries, and DTOs extend from `BaseData`, which provides:
- **FormRequest-like validated() method**: Filters out optional fields that are not provided in the request
- **Differences**: One difference is that validated returns default values if they are not null
- **Type safety**: Ensures consistent data handling across the application

## 🧩 Example: BaseData Implementation
```php
abstract class BaseData extends Data
{
    public static function rules(): array
    {
        return [];
    }

    /**
     * Get the instance as an array.
     * Behave similar to laravel FormRequest validated() method.
     * It filters out attributes that are not required and have no value.
     */
    public function validated(): array
    {
        $rules = static::rules();
        $data = parent::toArray();

        foreach ($data as $key => $value) {
            if ($this->attributeShouldBeRemoved($rules, $key, $value)) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
```

### **DTOs & Validation**
- **Commands**: Handle request validation for write operations using Spatie Laravel Data
- **Queries**: Handle request validation for read operations using Spatie Laravel Data  
- **DTOs**: Handle response serialization using Spatie Laravel Data
- All use Spatie Laravel Data for type safety and validation

## 🧩 Example: DTOs and Commands
```php
// CreateUserCommand - Request validation
class CreateUserCommand extends UserCommand
{
    public function __construct(
        public string $username,
        public string $email,
        #[WithTransformer(PasswordTransformer::class)]
        public string $password,
        public ?array $roles = null,
    ) {}

    public static function rules(): array
    {
        return [
            ...parent::rules(),
            'username' => ['required', ...Username::strict(), 'unique:users,username'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::strong()],
        ];
    }
}

// GetUsersQuery - Request validation with pagination
final class GetUsersQuery extends BaseData
{
    public function __construct(
        public ?string $username,
        public ?string $email,
        #[MapInputName('per_page')] // Maps 'per_page' input to 'perPage' property
        public int $perPage = 10,
        public int $page = 1,
    ) {}

    public static function rules(): array
    {
        return [
            'username' => ['sometimes', 'required', 'string', 'max:40'],
            'email'    => ['sometimes', 'required', 'email', 'exists:users,email'],
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'page'     => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }
}

// UserDto - Response serialization
final class UserDto extends BaseData
{
    public function __construct(
        public int $id,
        public string $username,
        public string $email,
        public ?string $password,
    ) {}
}
```

</details>

<details>
<summary><strong>📦 Core Packages</strong></summary>

### **Core Framework & Authentication**
- [`laravel/framework`](https://laravel.com/) – The Laravel framework (v13)
- [`laravel/passport`](https://github.com/laravel/passport) – OAuth2 server for API authentication
- [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission) – Role and permission management

### **Admin Panel**
- [`vue`](https://vuejs.org/) – Admin pages and forms served by Laravel at `/admin`
- `@vitejs/plugin-vue` – Vue single-file component support for Vite

### **Data & Validation**
- [`spatie/laravel-data`](https://github.com/spatie/laravel-data) – Typed DTOs & transformers
- [`spatie/laravel-typescript-transformer`](https://github.com/spatie/laravel-typescript-transformer) – Generate TypeScript types from DTOs

### **Development & IDE Support**
- [`barryvdh/laravel-ide-helper`](https://github.com/barryvdh/laravel-ide-helper) – IDE autocompletion for models, facades etc.
- [`laravel/pint`](https://github.com/laravel/pint) – Opinionated code style formatting
- [`rector/rector`](https://github.com/rectorphp/rector) – Automated code refactoring
- [`laravel/boost`](https://github.com/laravel/boost) – Laravel-focused MCP server for augmenting your AI powered local development experience.

### **Dependency Security**
- [`laravel/vet`](https://github.com/laravel/vet) – Reviews and records the code every `composer update` writes into `vendor/`

### **Testing & Quality**
- [`pestphp/pest`](https://pestphp.com/) – Modern testing framework
- [`larastan/larastan`](https://github.com/larastan/larastan) – Static analysis for Laravel
- [`pestphp/pest-plugin-type-coverage`](https://github.com/pestphp/pest-plugin-type-coverage) – Type coverage analysis

### **Monitoring & Health**
- [`spatie/laravel-health`](https://github.com/spatie/laravel-health) – Health and system checks

### **Frontend Tools**
- [`vite`](https://vitejs.dev/) – Frontend build tool
- [`tailwindcss`](https://tailwindcss.com/) – Utility-first CSS framework
- [`prettier`](https://prettier.io/) – Code formatter

</details>

<details>
<summary><strong>✅ Testing & Quality</strong></summary>

### **Testing Framework**
- **Pest** – Modern testing framework with expressive syntax
- **In-Memory Database** – SQLite `:memory:` for fast, isolated tests
- **Seeders** – Database seeding for consistent test data
- **Factories** – Model factories for test data generation

### **Architecture Tests**
- **PHP Architecture Tests** – Ensures code follows architectural principles
- **Strict Types** – Enforces strict typing throughout the application
- **Documentation** – Requires proper PHPDoc annotations
- **Code Quality** – Prevents use of debugging functions in production code

### **Test Structure**
```php
describe('User Controller - Admin Users', function () {
    beforeEach(function () {
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('name', 'admin')->first();
        $this->user = User::factory()->create(['name' => 'Normal User']);
        $this->user->assignRole('user');
        $this->actingAs($this->admin, 'api');
    });
    
    // Admin tests...
});

describe('User Controller - Normal Users', function () {
    beforeEach(function () {
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('name', 'admin')->first();
        $this->user = User::factory()->create(['name' => 'Normal User']);
        $this->user->assignRole('user');
        $this->actingAs($this->user, 'api');
    });
    
    // Normal user tests...
});
```

### **Test Coverage**
- **Feature tests** for account management and role assignment in the API and admin panel
- **100% type coverage** across all classes
- **Authorization testing** for both admin and normal users
- **Validation testing** for all input fields including password strength and HaveIBeenPwned data leak checks
- **Error handling** (404, 403, 422 status codes)
- **Architecture compliance** testing
- **Unit tests** for UserPolicy and the BaseData foundation
- **Coverage reports** available via `composer test:coverage` command

</details>

<details>
<summary><strong>📂 Project Structure</strong></summary>

```bash
app/
├── Commands/...................... # Request DTOs for write operations
│   ├── CreateUserCommand.php
│   ├── DeleteUsersCommand.php
│   ├── UpdateUserCommand.php
│   ├── UserCommand.php............ # Shared validation and role authorization
│   └── UserLoginCommand.php....... # Username or email, password and remember me
│
├── Queries/....................... # Request DTOs for read operations
│   ├── GetAdminUsersQuery.php
│   └── GetUsersQuery.php
│
├── DTOs/.......................... # Response DTOs
│   └── UserDto.php
│
├── Foundation/.................... # Base classes and common functionality
│   └── BaseData.php
│
├── Http/
│   ├── Controllers/
│   │   ├── Admin/................. # Dashboard and user management
│   │   ├── SessionController.php.. # Shared web login and logout
│   │   └── UserController.php..... # Passport API
│   ├── Middleware/
│   │   └── ForceJsonAccept.php
│   └── SavesUsers.php............. # Save user details and roles together
│
├── Policies/
│   └── UserPolicy.php
│
├── Models/......................... # Eloquent models
│   └── User.php
│
├── Providers/..................... # Service providers
│   └── AppServiceProvider.php
│
resources/
├── css/admin.css
├── js/admin.js.................... # Vue entry point
├── js/admin/...................... # Pages and shared components
└── views/
    ├── admin.blade.php............ # Vue page data and asset loading
    ├── authorize.blade.php........ # Passport consent
    └── welcome.blade.php.......... # Public home page
│
database/
├── factories/..................... # Model factories
│   └── UserFactory.php
├── migrations/.................... # Database migrations
│   ├── *_create_users_table.php
│   ├── *_create_permission_tables.php
│   └── *_create_oauth_*.php
├── seeders/....................... # Database seeders
│   ├── DatabaseSeeder.php
│   ├── RoleSeeder.php
│   └── UserSeeder.php
│
tests/
├── Feature/....................... # Feature tests
│   ├── AdminSessionTest.php
│   ├── PassportAuthorizationTest.php
│   ├── UserControllerTest.php
│   ├── UserResourceTest.php
│   └── UserTest.php
└── Unit/.......................... # Unit tests
    ├── ArchitectureTest.php
    ├── BaseDataTest.php
    └── UserPolicyTest.php
```

</details>

<details>
<summary><strong>🔐 Authentication & Authorization</strong></summary>

### **Web and mobile sign-in**

Admins and regular users share `/login`. Laravel keeps the browser session in the `web` guard. Mobile apps use [Passport’s authorization code flow with PKCE](https://laravel.com/docs/13.x/passport#code-grant-pkce) and send bearer tokens to `/api/v1`. The same roles and policies apply to both.

Register a public client once per app and environment. Replace the example URL with the exact callback URI your app handles.

```bash
php artisan passport:client --public --name="Skeleton Mobile" --redirect_uri="https://mobile.example.com/callback" --no-interaction
```

1. Configure the app with the printed client ID and registered callback URI. A public client has no client secret.
2. Open `/oauth/authorize` in the system browser with `response_type=code`, `client_id`, `redirect_uri`, a fresh `state`, the PKCE `code_challenge` and `code_challenge_method=S256`. After sign-in, Passport resumes the authorization request.
3. Verify the returned `state` and handle denial. On approval, send a form-encoded `POST /oauth/token` with `grant_type=authorization_code`, `client_id`, `redirect_uri`, `code` and the original `code_verifier`.
4. Call `GET /api/v1/user` with `Authorization: Bearer <access_token>` to load the signed-in user.

### **Role-Based Access Control**
- **Admin Role**: Full access to all resources
- **User Role**: Restricted access based on UserPolicy
- **Policy Enforcement**: Automatic authorization checks

### **UserPolicy Rules**
```php
class UserPolicy
{
    public function viewAny(): bool { return false; }
    public function view(User $user, User $model): bool { return $user->id === $model->id; }
    public function create(): bool { return false; }
    public function update(User $user, User $model): bool { return $user->id === $model->id; }
    public function assignRoles(): bool { return false; }
    public function delete(): bool { return false; }
}
```

</details>

<details>
<summary><strong>🛡️ Dependency Auditing</strong></summary>

[`laravel/vet`](https://github.com/laravel/vet) runs as a Composer plugin on every install and update. It shows you the code a package is about to write into `vendor/` **before** Composer lands it, and records what you trusted in `vet.json`.

> **Note:** Vet is in beta. Its behaviour may change before the first stable release.

### **The Trust File**
`vet.json` is committed, and holds one entry per package — the version that was read, and a hash of its files. It is generated, so never hand-edit it. When a package ships the same version with different bytes, vet asks you to read the difference.

### **Minimum Release Age**
This project sets `"minimum-release-age": 7`, so any release younger than seven days is held back — even one you already trust. That gives a compromised release time to be spotted and pulled before it ever reaches `vendor/`. Vet exempts itself; add entries under `minimum-release-age-exclude` for a package that needs to skip the wait.

### **Everyday Use**
```bash
# Where do we stand? A non-zero exit means a package nobody has read.
composer vet

# Read every change of one package
composer vet vendor/name

# Read every change of every package
composer vet -- -v

# Clear every entry, keep the settings, re-record what vendor/ holds today
composer vet -- --fresh
```

Run in a terminal, vet asks which packages you trust, and can hand the diff to your coding agent (Claude Code, Codex, Gemini or opencode) to read first — it reports `PASS` or `FAIL` per package, and you decide. The Composer plugin itself never prompts.

After changing dependencies, commit the updated `vet.json` alongside `composer.lock`.

</details>

<details>
<summary><strong>🎯 Current Features</strong></summary>

### **User Management**
- ✅ Complete CRUD operations for users
- ✅ Role-based access control
- ✅ Email and password validation
- ✅ Filtering by username and email
- ✅ Pagination support (configurable per_page and page parameters)

### **Admin panel**

Open `/admin` and sign in with an admin username or email. The panel uses Laravel web sessions. The Passport API remains under `/api/v1`.

- The dashboard shows recent users and account counts by access level.
- Search `/admin/users` by username or email, filter by role and change the page size.
- Create users with or without roles and edit accounts. Leave the password fields blank to keep the existing password.
- Delete an account from its edit page or select multiple users in the directory. The panel protects your own account from deletion and keeps your admin role assigned.

### **API Endpoints**
- `GET /api/v1/users` - List users with filtering and pagination (admin only)
- `GET /api/v1/users/{id}` - Show user (own profile or admin)
- `POST /api/v1/users` - Create user (admin only)
- `PUT /api/v1/users/{id}` - Update user (own profile or admin)
- `DELETE /api/v1/users/{id}` - Delete user (admin only)
- `GET /api/v1/user` - Get current authenticated user

Admins can include `roles` as a list of web role IDs when creating or updating a user. Omit it to leave roles unchanged on update, or send `[]` to clear them. An admin must keep their own admin role. If a regular user submits `roles`, the API returns `403` and saves none of the changes.

### **Query Parameters**
- `username` - Filter users by username (partial match)
- `email` - Filter users by email (exact match)
- `per_page` - Number of items per page (1-100, default: 10)
- `page` - Page number (default: 1)

### **Testing**
- ✅ Feature and unit tests for the API and admin panel
- ✅ 100% type coverage across all classes
- ✅ Admin and normal user scenarios
- ✅ Authorization testing
- ✅ Validation testing
- ✅ Error handling testing
- ✅ Architecture compliance testing
- ✅ Unit tests for UserPolicy and the BaseData foundation

### **Code Quality**
- ✅ Strict typing throughout the application
- ✅ Automated code formatting with Laravel Pint
- ✅ Static analysis with Larastan
- ✅ Automated refactoring with Rector
- ✅ Prettier formatting for frontend assets
- ✅ BaseData foundation for consistent DTO behavior

</details>
