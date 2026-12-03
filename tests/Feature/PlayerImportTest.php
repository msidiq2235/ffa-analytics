<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PlayerImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_database_page_explains_the_excel_columns(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('players.index'))
            ->assertOk()
            ->assertSee('Impor Pemain')
            ->assertSee('name')
            ->assertSee('position')
            ->assertSee('club')
            ->assertSee('YYYY-MM-DD');
    }

    public function test_players_can_be_imported_from_an_xlsx_file(): void
    {
        $admin = $this->createAdmin();
        Club::create(['name' => 'Akademi FC']);
        $file = $this->createExcelFile([
            ['name', 'position', 'club', 'jersey_number', 'birth_date'],
            ['Pemain Impor', 'st', 'Akademi FC', 9, '2010-05-12'],
        ]);

        $this->actingAs($admin)
            ->post(route('players.import'), ['file' => $file])
            ->assertRedirect(route('players.index'))
            ->assertSessionHas('success', '1 pemain berhasil diimpor dan akun pengguna dengan role Pemain sudah dibuat. Password default: password123.');

        $this->assertDatabaseHas('players', [
            'name' => 'Pemain Impor',
            'position' => 'ST',
            'jersey_number' => 9,
            'birth_date' => '2010-05-12',
            'status' => 'Aktif',
        ]);
        $this->assertDatabaseHas('users', [
            'name' => 'Pemain Impor',
            'email' => 'pemainimpor@mail.com',
            'role' => 'Pemain',
        ]);
    }

    public function test_invalid_row_prevents_the_entire_excel_import(): void
    {
        $admin = $this->createAdmin();
        Club::create(['name' => 'Akademi FC']);
        $file = $this->createExcelFile([
            ['name', 'position', 'club'],
            ['Pemain Valid', 'ST', 'Akademi FC'],
            ['Pemain Tidak Valid', 'XYZ', 'Akademi FC'],
        ]);

        $this->actingAs($admin)
            ->from(route('players.index'))
            ->post(route('players.import'), ['file' => $file])
            ->assertRedirect(route('players.index'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Player::count());
    }

    public function test_second_club_in_import_must_be_an_existing_club(): void
    {
        $admin = $this->createAdmin();
        Club::create(['name' => 'Akademi FC']);
        $file = $this->createExcelFile([
            ['name', 'position', 'club', 'second_club'],
            ['Pemain Impor', 'ST', 'Akademi FC', 'Klub Tidak Terdaftar'],
        ]);

        $this->actingAs($admin)
            ->from(route('players.index'))
            ->post(route('players.import'), ['file' => $file])
            ->assertRedirect(route('players.index'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Player::count());
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
    }

    private function createExcelFile(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'players-import-');

        try {
            (new Xlsx($spreadsheet))->save($path);
            return UploadedFile::fake()->createWithContent('players.xlsx', file_get_contents($path));
        } finally {
            unlink($path);
            $spreadsheet->disconnectWorksheets();
        }
    }
}
