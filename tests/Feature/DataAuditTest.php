<?php

namespace Tests\Feature;

use App\Models\Film;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_command_runs_and_reports_film_count(): void // T01
    {
        Film::create([
            'title' => 'Denetim Filmi',
            'slug' => 'denetim-filmi',
            'year' => 2020,
            'status' => 'approved',
        ]);

        $this->artisan('cinema:audit-data')
            ->expectsOutputToContain('total')
            ->assertExitCode(0);
    }

    public function test_audit_json_output_is_valid(): void // T02
    {
        Film::create([
            'title' => 'JSON Filmi',
            'slug' => 'json-filmi',
            'year' => 2021,
            'status' => 'approved',
            'writer' => 'Bir Yazar',
        ]);

        $code = Artisan::call('cinema:audit-data', ['--json' => true]);
        $this->assertSame(0, $code);

        $data = json_decode(Artisan::output(), true);
        $this->assertIsArray($data);
        $this->assertSame(1, $data['films']['total']);
        $this->assertSame(1, $data['films']['writer']);
        $this->assertArrayHasKey('pivots', $data);
        $this->assertArrayHasKey('people', $data);
        $this->assertArrayHasKey('awards', $data);
        $this->assertArrayHasKey('social', $data);
    }

    public function test_audit_command_does_not_modify_database(): void // T03
    {
        Person::create(['name' => 'Denetim Kişisi', 'slug' => 'denetim-kisisi']);

        $peopleBefore = DB::table('people')->count();
        $filmsBefore = DB::table('films')->count();

        $this->assertSame(0, Artisan::call('cinema:audit-data', ['--json' => true]));

        $this->assertSame($peopleBefore, DB::table('people')->count());
        $this->assertSame($filmsBefore, DB::table('films')->count());
    }
}
