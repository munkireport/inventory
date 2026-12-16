<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class InventoryitemIncreaseVersionColumn extends Migration
{
    private $tableName = 'inventoryitem';

    public function up()
    {
        $capsule = new Capsule();
        
        // Get list of existing indexes to check which name was used
        $sm = $capsule::schema()->getConnection()->getDoctrineSchemaManager();
        $indexesFound = $sm->listTableDetails($this->tableName);
        
        // Drop the composite index if it exists (could be named either way)
        $indexNames = ['inventoryitem_name_version', 'inventoryitem_name_version_index'];
        foreach ($indexNames as $indexName) {
            if ($indexesFound->hasIndex($indexName)) {
                $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($indexName) {
                    $table->dropIndex($indexName);
                });
                break;
            }
        }
        
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            // Increase version column from 78 to 255 characters
            // Modern MySQL (5.7+) supports larger index key lengths, so this is safe
            $table->string('version', 255)->change();
        });
        
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            // Recreate the composite index with explicit name
            $table->index(['name', 'version'], 'inventoryitem_name_version');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        
        // Drop the composite index
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropIndex('inventoryitem_name_version');
        });
        
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            // Revert version column back to 78 characters
            $table->string('version', 78)->change();
        });
        
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            // Recreate the composite index
            $table->index(['name', 'version'], 'inventoryitem_name_version');
        });
    }
}

