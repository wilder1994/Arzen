<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('weapon_provider_lines')) {
            Schema::create('weapon_provider_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('weapon_id')->constrained()->cascadeOnDelete();
                $table->foreignId('brand_id')->constrained('weapon_brands')->cascadeOnDelete();
                $table->string('weapon_type', 100);
                $table->foreignId('origin_post_id')->constrained('posts')->cascadeOnDelete();
                $table->unsignedInteger('quantity');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['weapon_id', 'is_active']);
            });
        }

        if (Schema::hasColumn('provider_stocks', 'brand_id')
            && Schema::hasColumn('provider_stocks', 'weapon_type')
            && ! $this->hasTypedUnique()) {
            // Continúa una migración interrumpida: recrea la tabla tipada.
            $this->rebuildTypedProviderStocks();

            return;
        }

        if (Schema::hasColumn('provider_stocks', 'brand_id')) {
            return;
        }

        Schema::table('provider_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('brand_id')->nullable()->after('post_id');
            $table->string('weapon_type', 100)->nullable()->after('brand_id');
        });

        $this->rebuildTypedProviderStocks();
    }

    public function down(): void
    {
        Schema::dropIfExists('weapon_provider_lines');

        if (! Schema::hasColumn('provider_stocks', 'brand_id')) {
            return;
        }

        Schema::create('provider_stocks_plain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
            $table->unique('post_id');
        });

        $grouped = DB::table('provider_stocks')
            ->select('post_id', DB::raw('SUM(quantity) as quantity'))
            ->groupBy('post_id')
            ->get();

        foreach ($grouped as $row) {
            DB::table('provider_stocks_plain')->insert([
                'post_id' => $row->post_id,
                'quantity' => $row->quantity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::drop('provider_stocks');
        Schema::rename('provider_stocks_plain', 'provider_stocks');
    }

    private function rebuildTypedProviderStocks(): void
    {
        $brandId = DB::table('weapon_brands')->where('kind', 'weapon')->orderBy('id')->value('id');
        if (! $brandId) {
            $brandId = DB::table('weapon_brands')->insertGetId([
                'name' => 'Histórico',
                'kind' => 'weapon',
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('provider_stocks')->whereNull('brand_id')->update([
            'brand_id' => $brandId,
            'weapon_type' => 'Pistola',
        ]);
        DB::table('provider_stocks')->whereNull('weapon_type')->orWhere('weapon_type', '')->update([
            'weapon_type' => 'Pistola',
        ]);

        Schema::dropIfExists('provider_stocks_typed');
        Schema::create('provider_stocks_typed', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('weapon_brands')->cascadeOnDelete();
            $table->string('weapon_type', 100);
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
            $table->unique(['post_id', 'brand_id', 'weapon_type']);
        });

        foreach (DB::table('provider_stocks')->get() as $row) {
            DB::table('provider_stocks_typed')->insert([
                'post_id' => $row->post_id,
                'brand_id' => $row->brand_id ?: $brandId,
                'weapon_type' => filled($row->weapon_type ?? null) ? $row->weapon_type : 'Pistola',
                'quantity' => $row->quantity,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }

        Schema::drop('provider_stocks');
        Schema::rename('provider_stocks_typed', 'provider_stocks');
    }

    private function hasTypedUnique(): bool
    {
        $database = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT COUNT(*) AS aggregate FROM information_schema.statistics
             WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, 'provider_stocks', 'provider_stocks_post_id_brand_id_weapon_type_unique']
        );

        return (int) ($row->aggregate ?? 0) > 0;
    }
};
