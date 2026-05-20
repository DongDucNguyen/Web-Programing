<?php

namespace Tests\Unit;

use App\Support\DBTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class DBTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('transaction_test_records', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
    }

    public function test_it_rolls_back_when_the_callback_throws(): void
    {
        try {
            DBTransaction::run(function () {
                DB::table('transaction_test_records')->insert([
                    'name' => 'should_rollback',
                ]);

                throw new RuntimeException('Boom');
            });

            $this->fail('Expected runtime exception was not thrown.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('transaction_test_records', 0);
        }
    }

    public function test_it_returns_the_callback_result(): void
    {
        $result = DBTransaction::run(function () {
            DB::table('transaction_test_records')->insert([
                'name' => 'persisted',
            ]);

            return 'done';
        });

        $this->assertSame('done', $result);
        $this->assertDatabaseCount('transaction_test_records', 1);
    }
}
