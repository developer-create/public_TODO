<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('formulation_units')) {
            Schema::create('formulation_units', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('name');
            $table->string('symbol', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['business_id', 'name']);
        });
        }

        if (! Schema::hasTable('formulation_nutrient_groups')) {
            Schema::create('formulation_nutrient_groups', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index('business_id');
        });
        }

        if (! Schema::hasTable('formulation_nutrients')) {
            Schema::create('formulation_nutrients', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('nutrient_group_id')->nullable();
            $table->string('name');
            $table->unsignedInteger('unit_id')->nullable();
            $table->decimal('default_min', 12, 4)->nullable();
            $table->decimal('default_max', 12, 4)->nullable();
            $table->timestamps();
            $table->index('business_id');
            $table->foreign('nutrient_group_id')->references('id')->on('formulation_nutrient_groups')->nullOnDelete();
            $table->foreign('unit_id')->references('id')->on('formulation_units')->nullOnDelete();
        });
        }

        if (! Schema::hasTable('formulation_animal_groups')) {
            Schema::create('formulation_animal_groups', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index('business_id');
        });
        }

        if (! Schema::hasTable('formulation_raw_materials')) {
            Schema::create('formulation_raw_materials', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('code', 64)->nullable();
            $table->string('name');
            $table->string('category', 128)->nullable();
            $table->decimal('price_per_unit', 15, 4)->default(0);
            $table->string('price_unit', 32)->default('per_kg');
            $table->json('nutrient_profile')->nullable();
            $table->decimal('min_inclusion', 8, 4)->default(0);
            $table->decimal('max_inclusion', 8, 4)->default(100);
            $table->boolean('is_available')->default(true);
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'code']);
            $table->index(['business_id', 'name']);
        });
        }

        if (! Schema::hasTable('formulation_formulas')) {
            Schema::create('formulation_formulas', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('name');
            $table->string('feed_type', 128)->nullable();
            $table->unsignedInteger('animal_group_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('parent_formula_id')->nullable();
            $table->decimal('production_weight_kg', 15, 4)->nullable();
            $table->string('classification', 128)->nullable();
            $table->string('status', 32)->default('draft');
            $table->decimal('calculated_cost_per_unit', 15, 4)->nullable();
            $table->json('nutrient_totals')->nullable();
            $table->json('formulation_result')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'name']);
            $table->foreign('animal_group_id')->references('id')->on('formulation_animal_groups')->nullOnDelete();
        });
        }

        if (! Schema::hasTable('formulation_formula_ingredients')) {
            Schema::create('formulation_formula_ingredients', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('formula_id');
            $table->unsignedInteger('raw_material_id');
            $table->decimal('min_inclusion', 8, 4)->default(0);
            $table->decimal('max_inclusion', 8, 4)->default(100);
            $table->decimal('inclusion_percent', 8, 4)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->foreign('formula_id')->references('id')->on('formulation_formulas')->cascadeOnDelete();
            $table->foreign('raw_material_id')->references('id')->on('formulation_raw_materials')->cascadeOnDelete();
        });
        }

        if (! Schema::hasTable('formulation_formula_constraints')) {
            Schema::create('formulation_formula_constraints', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('formula_id');
            $table->unsignedInteger('nutrient_id');
            $table->decimal('min_value', 12, 4)->nullable();
            $table->decimal('max_value', 12, 4)->nullable();
            $table->timestamps();
            $table->foreign('formula_id')->references('id')->on('formulation_formulas')->cascadeOnDelete();
            $table->foreign('nutrient_id')->references('id')->on('formulation_nutrients')->cascadeOnDelete();
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('formulation_formula_constraints');
        Schema::dropIfExists('formulation_formula_ingredients');
        Schema::dropIfExists('formulation_formulas');
        Schema::dropIfExists('formulation_raw_materials');
        Schema::dropIfExists('formulation_animal_groups');
        Schema::dropIfExists('formulation_nutrients');
        Schema::dropIfExists('formulation_nutrient_groups');
        Schema::dropIfExists('formulation_units');
    }
};
