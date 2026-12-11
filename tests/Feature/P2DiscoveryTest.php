<?php

namespace Tests\Feature;

use App\Models\Film;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P2DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function makeFilm(string $title, int $year): Film
    {
        return Film::create([
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'year' => $year,
            'director' => 'Yönetmen',
            'description' => 'Açıklama',
            'status' => 'approved',
        ]);
    }

    public function test_decade_1950_returns_only_1950s(): void // T47
    {
        $this->makeFilm('1955 Filmi', 1955);
        $this->makeFilm('1935 Filmi', 1935);
        $this->makeFilm('1965 Filmi', 1965);

        $this->getJson('/api/films?decade=1950')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', '1955 Filmi');
    }

    public function test_decade_1960_returns_only_1960s(): void // T48
    {
        $this->makeFilm('1962 Filmi', 1962);
        $this->makeFilm('1955 Filmi', 1955);
        $this->makeFilm('1971 Filmi', 1971);

        $this->getJson('/api/films?decade=1960')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', '1962 Filmi');
    }

    public function test_decade_1980_returns_only_1980s(): void // T49
    {
        $this->makeFilm('1987 Filmi', 1987);
        $this->makeFilm('1993 Filmi', 1993);

        $this->getJson('/api/films?decade=1980')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', '1987 Filmi');
    }

    public function test_invalid_decade_is_ignored(): void // T50
    {
        $this->makeFilm('1965 Filmi', 1965);
        $this->makeFilm('1990 Filmi', 1990);

        $this->getJson('/api/films?decade=1965')
            ->assertOk()
            ->assertJsonCount(2, 'data.data');
    }

    public function test_home_page_has_1960_and_1980_buttons(): void // T51
    {
        $this->get('/')
            ->assertOk()
            ->assertSee("1960'lar")
            ->assertSee("1980'ler")
            ->assertSee("1950'ler")
            ->assertDontSee('1950–60');
    }
}
