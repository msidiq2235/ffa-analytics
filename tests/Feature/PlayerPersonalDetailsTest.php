<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlayerPersonalDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_parent_and_separated_birth_details_can_be_saved_and_updated(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);
        $secondClub = Club::create(['name' => 'Akademi Cadangan']);

        $this->actingAs($admin)
            ->get(route('players.create'))
            ->assertOk()
            ->assertSee('Nama Orang Tua')
            ->assertSee('Tempat Lahir')
            ->assertSee('Tanggal Lahir')
            ->assertSee('name="second_club"', false)
            ->assertSee('<option value="Akademi Cadangan"', false)
            ->assertSee('type="date"', false)
            ->assertSee('id="email" name="email"', false)
            ->assertSee('readonly aria-readonly="true"', false);

        $this->post(route('players.store'), [
            'name' => 'Pemain Contoh',
            'position' => 'ST',
            'club_id' => $club->id,
            'second_club' => $secondClub->name,
            'parent_name' => 'Budi Santoso',
            'birth_place' => 'Yogyakarta',
            'birth_date' => '2010-05-12',
        ])->assertRedirect(route('players.index'));

        $player = Player::where('name', 'Pemain Contoh')->firstOrFail();
        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'second_club' => $secondClub->name,
            'parent_name' => 'Budi Santoso',
            'birth_place' => 'Yogyakarta',
            'birth_date' => '2010-05-12',
        ]);

        $this->get(route('players.edit', $player))
            ->assertOk()
            ->assertSee('value="2010-05-12"', false);

        $this->put(route('players.update', $player), [
            'name' => 'Pemain Contoh',
            'position' => 'ST',
            'club_id' => $club->id,
            'parent_name' => 'Siti Santoso',
            'birth_place' => 'Sleman',
            'birth_date' => '2010-06-15',
            'second_club' => $club->name,
            'status' => 'Aktif',
        ])->assertRedirect(route('players.index'));

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'second_club' => $club->name,
            'parent_name' => 'Siti Santoso',
            'birth_place' => 'Sleman',
            'birth_date' => '2010-06-15',
        ]);
    }

    public function test_second_club_must_be_an_existing_club_when_creating_or_updating_a_player(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);
        $player = Player::create([
            'name' => 'Pemain Existing',
            'position' => 'ST',
            'club_id' => $club->id,
            'second_club' => 'Akademi FC',
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->from(route('players.create'))
            ->post(route('players.store'), [
                'name' => 'Pemain Baru',
                'position' => 'ST',
                'club_id' => $club->id,
                'second_club' => 'Klub Tidak Terdaftar',
            ])
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors('second_club');

        $this->from(route('players.edit', $player))
            ->put(route('players.update', $player), [
                'name' => $player->name,
                'position' => 'ST',
                'club_id' => $club->id,
                'second_club' => 'Klub Tidak Terdaftar',
                'status' => 'Aktif',
            ])
            ->assertRedirect(route('players.edit', $player))
            ->assertSessionHasErrors('second_club');

        $this->assertDatabaseMissing('players', ['name' => 'Pemain Baru']);
        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'second_club' => 'Akademi FC',
        ]);
    }

    public function test_birth_date_requires_a_valid_date_input(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)
            ->from(route('players.create'))
            ->post(route('players.store'), [
                'name' => 'Pemain Contoh',
                'position' => 'ST',
                'club_id' => $club->id,
                'birth_date' => '12-05-2010',
            ])
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors('birth_date');

        $this->assertDatabaseMissing('players', ['name' => 'Pemain Contoh']);
    }

    public function test_jersey_number_cannot_be_negative_when_creating_or_updating_a_player(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);
        $this->actingAs($admin);

        $this->from(route('players.create'))
            ->post(route('players.store'), [
                'name' => 'Pemain Contoh',
                'position' => 'ST',
                'club_id' => $club->id,
                'jersey_number' => -1,
            ])
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors('jersey_number');

        $player = Player::create([
            'name' => 'Pemain Existing',
            'position' => 'ST',
            'club_id' => $club->id,
            'jersey_number' => 7,
            'status' => 'Aktif',
        ]);

        $this->from(route('players.edit', $player))
            ->put(route('players.update', $player), [
                'name' => 'Pemain Existing',
                'position' => 'ST',
                'club_id' => $club->id,
                'jersey_number' => -1,
                'status' => 'Aktif',
            ])
            ->assertRedirect(route('players.edit', $player))
            ->assertSessionHasErrors('jersey_number');
    }

    public function test_jersey_number_must_be_unique_within_the_player_primary_club(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);
        $otherClub = Club::create(['name' => 'Akademi United']);
        $existingPlayer = Player::create([
            'name' => 'Pemain Existing',
            'position' => 'ST',
            'club_id' => $club->id,
            'jersey_number' => 10,
            'status' => 'Aktif',
        ]);
        $playerToUpdate = Player::create([
            'name' => 'Pemain Update',
            'position' => 'CM',
            'club_id' => $club->id,
            'jersey_number' => 11,
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->from(route('players.create'))
            ->post(route('players.store'), [
                'name' => 'Pemain Duplikat',
                'position' => 'ST',
                'club_id' => $club->id,
                'jersey_number' => 10,
            ])
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors([
                'jersey_number' => 'Nomor punggung ini sudah digunakan pemain lain di tim yang sama.',
            ]);

        $this->assertDatabaseMissing('players', ['name' => 'Pemain Duplikat']);

        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Akun Pemain Duplikat',
                'email' => 'duplicate-player@example.com',
                'password' => 'password123',
                'role' => 'Pemain',
                'club_id' => $club->id,
                'position' => 'GK',
                'jersey_number' => 10,
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors('jersey_number');

        $this->assertDatabaseMissing('users', ['email' => 'duplicate-player@example.com']);

        $this->post(route('players.store'), [
            'name' => 'Pemain Tim Lain',
            'position' => 'ST',
            'club_id' => $otherClub->id,
            'jersey_number' => 10,
        ])->assertRedirect(route('players.index'));

        $this->from(route('players.edit', $playerToUpdate))
            ->put(route('players.update', $playerToUpdate), [
                'name' => $playerToUpdate->name,
                'position' => 'CM',
                'club_id' => $club->id,
                'jersey_number' => 10,
                'status' => 'Aktif',
            ])
            ->assertRedirect(route('players.edit', $playerToUpdate))
            ->assertSessionHasErrors('jersey_number');

        $this->assertDatabaseHas('players', [
            'id' => $existingPlayer->id,
            'jersey_number' => 10,
        ]);
        $this->assertDatabaseHas('players', [
            'id' => $playerToUpdate->id,
            'jersey_number' => 11,
        ]);
    }

    public function test_player_measurements_and_age_cannot_be_negative_and_parent_name_is_limited(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);
        $this->actingAs($admin);

        $baseData = [
            'name' => 'Pemain Contoh',
            'position' => 'ST',
            'club_id' => $club->id,
        ];

        foreach (['age_group', 'height_cm', 'weight_kg'] as $field) {
            $this->from(route('players.create'))
                ->post(route('players.store'), array_merge($baseData, [$field => -1]))
                ->assertRedirect(route('players.create'))
                ->assertSessionHasErrors($field);
        }

        $this->from(route('players.create'))
            ->post(route('players.store'), array_merge($baseData, [
                'parent_name' => str_repeat('a', 256),
            ]))
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors('parent_name');

        foreach ([
            ['parent_name' => 'Budi123', 'error' => 'parent_name'],
            ['nik' => '123456789012345A', 'error' => 'nik'],
        ] as $invalidField) {
            $error = $invalidField['error'];
            unset($invalidField['error']);

            $this->from(route('players.create'))
                ->post(route('players.store'), array_merge($baseData, $invalidField))
                ->assertRedirect(route('players.create'))
                ->assertSessionHasErrors($error);
        }
    }

    public function test_adding_player_creates_a_linked_login_account_and_suffixes_duplicate_emails(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)->post(route('players.store'), [
            'name' => 'Jason Skylar',
            'position' => 'ST',
            'club_id' => $club->id,
            'email' => 'contact@example.com',
        ])->assertRedirect(route('players.index'))
            ->assertSessionHas('success', 'Pemain berhasil ditambahkan dan akun pengguna dengan role Pemain sudah dibuat. Email login: jasonskylar@mail.com. Password default: password123.');

        $player = Player::where('name', 'Jason Skylar')->firstOrFail();
        $user = User::where('email', 'jasonskylar@mail.com')->firstOrFail();

        $this->assertSame($user->id, $player->user_id);
        $this->assertSame($user->email, $player->email);
        $this->assertSame('Pemain', $user->role);
        $this->assertSame('Aktif', $user->status);
        $this->assertTrue(Hash::check('password123', $user->password));

        $player->update(['email' => null]);
        $this->get(route('players.edit', $player))
            ->assertOk()
            ->assertSee('value="jasonskylar@mail.com"', false)
            ->assertSee('readonly aria-readonly="true" autocomplete="off"', false);

        $this->put(route('players.update', $player), [
            'name' => 'Jason Skylar',
            'position' => 'ST',
            'club_id' => $club->id,
            'email' => 'contact@example.com',
            'status' => 'Aktif',
        ])->assertRedirect(route('players.index'));

        $this->assertDatabaseHas('players', [
            'id' => $player->id,
            'email' => $user->email,
        ]);

        $this->post('/', [
            'email' => 'jasonskylar@mail.com',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->actingAs($admin)->post(route('players.store'), [
            'name' => 'Jason Skylar',
            'position' => 'CM',
            'club_id' => $club->id,
        ])->assertRedirect(route('players.index'));

        $secondPlayer = Player::where('name', 'Jason Skylar')
            ->where('id', '<>', $player->id)
            ->firstOrFail();
        $secondUser = User::where('email', 'jasonskylar2@mail.com')->firstOrFail();
        $this->assertSame($secondUser->id, $secondPlayer->user_id);
        $this->assertSame($secondUser->email, $secondPlayer->email);
    }

    public function test_player_name_only_accepts_letters_and_spaces(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)
            ->from(route('players.create'))
            ->post(route('players.store'), [
                'name' => 'Jason Skylar2',
                'position' => 'ST',
                'club_id' => $club->id,
            ])
            ->assertRedirect(route('players.create'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('players', ['name' => 'Jason Skylar2']);
    }

    public function test_adding_player_from_club_squad_also_creates_a_login_account(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)->post(route('players.store'), [
            '_quick' => '1',
            'name' => 'Alya Putri',
            'position' => 'ST',
            'club_id' => $club->id,
        ])->assertRedirect()
            ->assertSessionHas('success', 'Pemain berhasil ditambahkan dan akun pengguna dengan role Pemain sudah dibuat. Email login: alyaputri@mail.com. Password default: password123.');

        $player = Player::where('name', 'Alya Putri')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'id' => $player->user_id,
            'email' => 'alyaputri@mail.com',
            'role' => 'Pemain',
        ]);
    }

    public function test_deleting_a_player_also_deletes_the_linked_login_account(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'Super Admin',
            'status' => 'Aktif',
        ]);
        $club = Club::create(['name' => 'Akademi FC']);

        $this->actingAs($admin)->post(route('players.store'), [
            'name' => 'Pemain Hapus',
            'position' => 'ST',
            'club_id' => $club->id,
        ])->assertRedirect(route('players.index'));

        $player = Player::where('name', 'Pemain Hapus')->firstOrFail();
        $userId = $player->user_id;

        $this->delete(route('players.destroy', $player))
            ->assertRedirect(route('players.index'));

        $this->assertDatabaseMissing('players', ['id' => $player->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }
}
