<?php

namespace Tests\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait TestDatabaseSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Set up test database tables with prefix
        $this->setupTestDatabase();
    }

    protected function tearDown(): void
    {
        // Clean up test tables
        $this->cleanupTestDatabase();
        
        parent::tearDown();
    }

    protected function setupTestDatabase(): void
    {
        // Get all tables from the database
        $tables = Schema::getAllTables();
        
        foreach ($tables as $table) {
            $tableName = $table->Tables_in_admin_games;
            
            // Skip if table already has test prefix
            if (str_starts_with($tableName, 'test_')) {
                continue;
            }
            
            // Create test table with prefix
            $testTableName = 'test_' . $tableName;
            
            // Drop test table if it exists
            Schema::dropIfExists($testTableName);
            
            // Create test table with same structure
            DB::statement("CREATE TABLE {$testTableName} LIKE {$tableName}");
        }
    }

    protected function cleanupTestDatabase(): void
    {
        // Get all test tables
        $tables = Schema::getAllTables();
        
        foreach ($tables as $table) {
            $tableName = $table->Tables_in_admin_games;
            
            // Drop only test tables
            if (str_starts_with($tableName, 'test_')) {
                Schema::dropIfExists($tableName);
            }
        }
    }
} 