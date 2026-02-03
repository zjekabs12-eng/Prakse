<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');

            DB::statement(<<<'SQL'
                CREATE TABLE companies_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    regcode VARCHAR(255) NULL,
                    name VARCHAR(255) NOT NULL,
                    type VARCHAR(255) NULL,
                    registered DATE NULL,
                    terminated DATE NULL,
                    closed TINYINT(1) NOT NULL DEFAULT 0,
                    address VARCHAR(255) NULL,
                    region VARCHAR(255) NULL,
                    city VARCHAR(255) NULL,
                    "index" VARCHAR(255) NULL,
                    category_id INTEGER NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
                );
            SQL
            );

            DB::statement('INSERT INTO companies_new (id, regcode, name, type, registered, terminated, closed, address, region, city, "index", category_id, created_at, updated_at) SELECT id, regcode, name, type, registered, terminated, closed, address, region, city, "index", category_id, created_at, updated_at FROM companies;');

            DB::statement('DROP TABLE companies;');
            DB::statement('ALTER TABLE companies_new RENAME TO companies;');
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            // For other DBs, use change() if doctrine/dbal is available
            Schema::table('companies', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');

            DB::statement(<<<'SQL'
                CREATE TABLE companies_old (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    regcode VARCHAR(255) NULL,
                    name VARCHAR(255) NOT NULL,
                    type VARCHAR(255) NULL,
                    registered DATE NULL,
                    terminated DATE NULL,
                    closed TINYINT(1) NOT NULL DEFAULT 0,
                    address VARCHAR(255) NULL,
                    region VARCHAR(255) NULL,
                    city VARCHAR(255) NULL,
                    "index" VARCHAR(255) NULL,
                    category_id INTEGER NOT NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
                );
            SQL
            );

            // Copy existing rows: set category_id to 0 if NULL (may violate FK) — keep as is to avoid data loss
            DB::statement('INSERT INTO companies_old (id, regcode, name, type, registered, terminated, closed, address, region, city, "index", category_id, created_at, updated_at) SELECT id, regcode, name, type, registered, terminated, closed, address, region, city, "index", COALESCE(category_id, 0), created_at, updated_at FROM companies;');

            DB::statement('DROP TABLE companies;');
            DB::statement('ALTER TABLE companies_old RENAME TO companies;');
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            Schema::table('companies', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->nullable(false)->change();
            });
        }
    }
};
