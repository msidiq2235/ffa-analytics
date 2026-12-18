<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Club;
use App\Models\MatchSession;
use App\Models\MatchType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PlayerController extends Controller
{
    public function index(Request $request)
    {
        $query = Player::with('club');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('position')) {
            $query->where('position', $request->position);
        }

        if ($request->filled('jersey')) {
            $query->where('jersey_number', $request->jersey);
        }

        if ($request->filled('club')) {
            $query->whereHas('club', function($q) use ($request) {
                $q->where('name', $request->club);
            });
        }

        $players = $query
            ->orderBy('players.id')
            ->paginate(20)
            ->withQueryString();
        $clubs = Club::orderBy('name', 'asc')->get();

        $selectedClub = $request->filled('club')
            ? $clubs->firstWhere('name', $request->club)
            : null;

        $lineups = $this->buildLineups($players->getCollection()->pluck('id')->all());

        return view('players.index', compact('players', 'clubs', 'selectedClub', 'lineups'));
    }

    private function buildLineups(array $playerIds): array
    {
        if (empty($playerIds)) {
            return [];
        }

        $lineups = [];

        MatchSession::whereHas('players', function ($q) use ($playerIds) {
                $q->whereIn('players.id', $playerIds);
            })
            ->with(['players' => function ($q) use ($playerIds) {
                $q->withPivot('position')->whereIn('players.id', $playerIds);
            }])
            ->orderBy('match_date', 'desc')
            ->get()
            ->each(function ($match) use (&$lineups) {
                foreach ($match->players as $p) {
                    $pos = $p->pivot->position ?? null;
                    $isStarter = $pos && $pos !== 'Cadangan';
                    $lineups[$p->id][] = [
                        'match'      => ($match->title ?? '-') . ' vs ' . ($match->opponent ?? '-'),
                        'date'       => $match->match_date ? \Carbon\Carbon::parse($match->match_date)->format('d M Y, H:i') : '-',
                        'venue'      => $match->venue ?? null,
                        'status'     => $match->status ?? null,
                        'position'   => $pos,
                        'is_starter' => $isStarter,
                        'role'       => $isStarter ? 'Starter' : 'Cadangan',
                    ];
                }
            });

        return $lineups;
    }

    public function create(Request $request)
    {
        $clubs = Club::orderBy('name', 'asc')->get();
        $selectedClubId = $request->query('club_id');
        return view('players.create', compact('clubs', 'selectedClubId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\p{L} ]+$/u'],
            'popular_name' => 'nullable|string|max:255',
            'position' => 'required|in:ST,GK,CM,CB,LW,RW,RB,LB,DM,AM',
            'jersey_number' => $this->jerseyNumberRules($request),
            'club_id' => 'required|exists:clubs,id',
            'second_club' => 'nullable|string|exists:clubs,name',
            'parent_name' => 'nullable|string|max:255|regex:/^(?=.*\p{L})[\p{L} ]+$/u',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date_format:Y-m-d',
            'nik' => 'nullable|string|max:50|regex:/^[0-9]+$/',
            'age_group' => 'nullable|integer|min:0',
            'gender' => 'nullable|string|max:15',
            'country' => 'nullable|string|max:255',
            'dominant_foot' => 'nullable|string|max:50',
            'height_cm' => 'nullable|numeric|min:0',
            'weight_kg' => 'nullable|numeric|min:0',
            'address' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
        ], [
            'jersey_number.unique' => 'Nomor punggung ini sudah digunakan pemain lain di tim yang sama.',
        ]);

        $accountEmail = DB::transaction(function () use ($request): string {
            $player = Player::create([
                'name' => $request->name,
                'popular_name' => $request->popular_name,
                'position' => $request->position,
                'jersey_number' => $request->jersey_number,
                'club_id' => $request->club_id,
                'second_club' => $request->second_club,
                'parent_name' => $request->parent_name,
                'birth_place' => $request->birth_place,
                'birth_date' => $request->birth_date,
                'nik' => $request->nik,
                'age_group' => $request->age_group,
                'gender' => $request->gender,
                'country' => $request->country ?? 'Indonesia',
                'dominant_foot' => $request->dominant_foot,
                'height_cm' => $request->height_cm,
                'weight_kg' => $request->weight_kg,
                'address' => $request->address,
                'province' => $request->province,
                'phone' => $request->phone,
                'status' => 'Aktif',
            ]);

            $accountEmail = $this->createPlayerAccount($player);
            $player->update(['email' => $accountEmail]);

            return $accountEmail;
        });

        $successMessage = "Pemain berhasil ditambahkan dan akun pengguna dengan role Pemain sudah dibuat. Email login: {$accountEmail}. Password default: password123.";

        if ($request->boolean('_quick')) {
            return redirect()->back()->with('success', $successMessage);
        }

        return redirect()->route('players.index')->with('success', $successMessage);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx|max:5120',
        ], [
            'file.extensions' => 'File harus berformat .xlsx.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception|\PhpOffice\PhpSpreadsheet\Exception $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan file .xlsx tidak rusak.',
            ]);
        }

        $sheet = $spreadsheet->getSheet(0);
        $lastRow = $sheet->getHighestDataRow();
        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($lastRow > 1001 || $lastColumn > 25) {
            throw ValidationException::withMessages([
                'file' => 'File maksimal berisi 1.000 baris data dan 25 kolom.',
            ]);
        }

        $supportedColumns = [
            'name', 'position', 'club', 'jersey_number', 'popular_name', 'second_club',
            'parent_name', 'birth_place', 'birth_date', 'nik', 'age_group', 'gender',
            'country', 'dominant_foot', 'height_cm', 'weight_kg', 'address', 'province',
            'phone', 'email', 'status',
        ];
        $headers = [];
        $headerErrors = [];

        for ($column = 1; $column <= $lastColumn; $column++) {
            $header = mb_strtolower(trim((string) $sheet->getCell([$column, 1])->getValue()));
            if ($header === '') {
                continue;
            }

            if (!in_array($header, $supportedColumns, true)) {
                $headerErrors[] = "Kolom \"{$header}\" tidak dikenal.";
                continue;
            }

            if (in_array($header, $headers, true)) {
                $headerErrors[] = "Kolom \"{$header}\" muncul lebih dari sekali.";
                continue;
            }

            $headers[$column] = $header;
        }

        foreach (['name', 'position', 'club'] as $requiredHeader) {
            if (!in_array($requiredHeader, $headers, true)) {
                $headerErrors[] = "Kolom wajib \"{$requiredHeader}\" tidak ditemukan.";
            }
        }

        if ($headerErrors !== []) {
            throw ValidationException::withMessages(['file' => $headerErrors]);
        }

        $clubsByName = Club::all()->groupBy(fn (Club $club) => mb_strtolower(trim($club->name)));
        $rows = [];
        $rowErrors = [];
        $usedJerseyNumbers = Player::query()
            ->whereNotNull('jersey_number')
            ->get(['club_id', 'jersey_number'])
            ->mapWithKeys(fn (Player $player) => [
                $player->club_id . ':' . $player->jersey_number => true,
            ])
            ->all();

        for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
            $row = [];

            foreach ($headers as $column => $header) {
                $cell = $sheet->getCell([$column, $rowNumber]);
                $value = $cell->getValue();

                if ($header === 'birth_date' && $value !== null && $value !== '') {
                    if (ExcelDate::isDateTime($cell)) {
                        $value = ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
                    } else {
                        $value = trim((string) $value);
                    }
                } elseif (is_string($value)) {
                    $value = trim($value);
                }

                $row[$header] = $value === '' ? null : $value;
            }

            if (collect($row)->filter(fn ($value) => $value !== null)->isEmpty()) {
                continue;
            }

            $clubName = trim((string) ($row['club'] ?? ''));
            $matchingClubs = $clubsByName->get(mb_strtolower($clubName), collect());
            if ($matchingClubs->count() !== 1) {
                $rowErrors[] = "Baris {$rowNumber}: tim \"{$clubName}\" tidak ditemukan atau namanya tidak unik.";
                continue;
            }

            $data = [
                'name' => $row['name'] ?? null,
                'position' => strtoupper(trim((string) ($row['position'] ?? ''))),
                'jersey_number' => $row['jersey_number'] ?? null,
                'club_id' => $matchingClubs->first()->id,
                'popular_name' => $row['popular_name'] ?? null,
                'second_club' => $row['second_club'] ?? null,
                'parent_name' => $row['parent_name'] ?? null,
                'birth_place' => $row['birth_place'] ?? null,
                'birth_date' => $row['birth_date'] ?? null,
                'nik' => $row['nik'] ?? null,
                'age_group' => $row['age_group'] ?? null,
                'gender' => $row['gender'] ?? null,
                'country' => ($row['country'] ?? null) ?: 'Indonesia',
                'dominant_foot' => $row['dominant_foot'] ?? null,
                'height_cm' => $row['height_cm'] ?? null,
                'weight_kg' => $row['weight_kg'] ?? null,
                'address' => $row['address'] ?? null,
                'province' => $row['province'] ?? null,
                'phone' => $row['phone'] ?? null,
                'email' => $row['email'] ?? null,
                'status' => ($row['status'] ?? null) ?: 'Aktif',
            ];
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255', 'regex:/^[\p{L} ]+$/u'],
                'position' => 'required|in:ST,GK,CM,CB,LW,RW,RB,LB,DM,AM',
                'jersey_number' => 'nullable|integer|min:0',
                'club_id' => 'required|exists:clubs,id',
                'popular_name' => 'nullable|string|max:255',
                'second_club' => 'nullable|string|exists:clubs,name',
                'parent_name' => 'nullable|string|max:255|regex:/^(?=.*\p{L})[\p{L} ]+$/u',
                'birth_place' => 'nullable|string|max:255',
                'birth_date' => 'nullable|date_format:Y-m-d',
                'nik' => 'nullable|string|max:50|regex:/^[0-9]+$/',
                'age_group' => 'nullable|integer|min:0',
                'gender' => 'nullable|string|max:15',
                'country' => 'nullable|string|max:255',
                'dominant_foot' => 'nullable|string|max:50',
                'height_cm' => 'nullable|numeric|min:0',
                'weight_kg' => 'nullable|numeric|min:0',
                'address' => 'nullable|string|max:255',
                'province' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'status' => 'required|in:Aktif,Tidak Aktif,Cedera,Nonaktif',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $rowErrors[] = "Baris {$rowNumber}: {$message}";
                }
                continue;
            }

            $validatedRow = $validator->validated();
            if ($validatedRow['jersey_number'] !== null) {
                $jerseyKey = $validatedRow['club_id'] . ':' . (int) $validatedRow['jersey_number'];
                if (isset($usedJerseyNumbers[$jerseyKey])) {
                    $rowErrors[] = "Baris {$rowNumber}: Nomor punggung {$validatedRow['jersey_number']} sudah digunakan pemain lain di tim \"{$clubName}\".";
                    continue;
                }

                $usedJerseyNumbers[$jerseyKey] = true;
            }

            $rows[] = $validatedRow;
        }

        if ($rowErrors !== []) {
            throw ValidationException::withMessages(['file' => $rowErrors]);
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ada baris pemain yang dapat diimpor.',
            ]);
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                $player = Player::create($row);
                $this->createPlayerAccount($player);
            }
        });

        return redirect()->route('players.index')
            ->with('success', count($rows) . ' pemain berhasil diimpor dan akun pengguna dengan role Pemain sudah dibuat. Password default: password123.');
    }

    public function show(Player $player)
    {
        $player->load(['club', 'user']);

        return view('players.show', compact('player'));
    }

    public function edit(Player $player)
    {
        $player->loadMissing('user');
        $clubs = Club::orderBy('name', 'asc')->get();
        return view('players.edit', compact('player', 'clubs'));
    }

    public function update(Request $request, Player $player)
    {
        $player->loadMissing('user');
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\p{L} ]+$/u'],
            'popular_name' => 'nullable|string|max:255',
            'position' => 'required|in:ST,GK,CM,CB,LW,RW,RB,LB,DM,AM',
            'jersey_number' => $this->jerseyNumberRules($request, $player),
            'club_id' => 'required|exists:clubs,id',
            'second_club' => 'nullable|string|exists:clubs,name',
            'parent_name' => 'nullable|string|max:255|regex:/^(?=.*\p{L})[\p{L} ]+$/u',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date_format:Y-m-d',
            'nik' => 'nullable|string|max:50|regex:/^[0-9]+$/',
            'age_group' => 'nullable|integer|min:0',
            'gender' => 'nullable|string|max:15',
            'country' => 'nullable|string|max:255',
            'dominant_foot' => 'nullable|string|max:50',
            'height_cm' => 'nullable|numeric|min:0',
            'weight_kg' => 'nullable|numeric|min:0',
            'address' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'required|string|in:Aktif,Tidak Aktif,Cedera,Nonaktif',
        ], [
            'jersey_number.unique' => 'Nomor punggung ini sudah digunakan pemain lain di tim yang sama.',
        ]);

        $player->update([
            'name' => $request->name,
            'popular_name' => $request->popular_name,
            'position' => $request->position,
            'jersey_number' => $request->jersey_number,
            'club_id' => $request->club_id,
            'second_club' => $request->second_club,
            'parent_name' => $request->parent_name,
            'birth_place' => $request->birth_place,
            'birth_date' => $request->birth_date,
            'nik' => $request->nik,
            'age_group' => $request->age_group,
            'gender' => $request->gender,
            'country' => $request->country,
            'dominant_foot' => $request->dominant_foot,
            'height_cm' => $request->height_cm,
            'weight_kg' => $request->weight_kg,
            'address' => $request->address,
            'province' => $request->province,
            'phone' => $request->phone,
            'email' => $player->user?->email ?? $request->email,
            'status' => $request->status,
        ]);

        return redirect()->route('players.index')->with('success', 'Data pemain berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $player = Player::with('user')->findOrFail($id);

        DB::transaction(function () use ($player): void {
            $player->delete();
            $player->user?->delete();
        });

        return redirect()->route('players.index')->with('success', 'Data pemain berhasil dihapus!');
    }

    private function createPlayerAccount(Player $player): string
    {
        $username = Str::slug($player->name, '');
        if ($username === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama pemain tidak dapat digunakan untuk membuat email login.',
            ]);
        }

        $suffix = 1;
        do {
            $suffixText = $suffix === 1 ? '' : (string) $suffix;
            $localPart = Str::substr($username, 0, 246 - strlen($suffixText)) . $suffixText;
            $email = $localPart . '@mail.com';
            $suffix++;
        } while (User::where('email', $email)->exists());

        $user = User::create([
            'name' => $player->name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'Pemain',
            'status' => 'Aktif',
        ]);

        $player->user()->associate($user);
        $player->save();

        return $email;
    }

    public function performance(Request $request)
    {
        $user = auth()->user();
        if ($user->role === 'Pemain') {
            $playerIds = $user->player
                ? collect([$user->player->id])
                : Player::where('name', $user->name)->limit(2)->pluck('id');

            if ($playerIds->count() === 1) {
                return redirect()->route('reports.player.show', $playerIds->first());
            }

            return redirect()->route('dashboard');
        }

        $tab = $request->query('tab') === 'team' ? 'team' : 'player';
        if ($tab === 'team') {
            $request->validate([
                'tournament_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('match_types', 'id')->where('type', 'tournament'),
                ],
            ]);
        }

        $matches = $tab === 'team'
            ? MatchSession::with('matchType')
                ->when($request->filled('team'), fn ($query) => $query->whereIn(
                    'title',
                    Club::query()->where('name', $request->input('team'))->select('name')
                ))
                ->when($request->filled('tournament_id'), fn ($query) => $query->where('match_type_id', $request->input('tournament_id')))
                ->when($request->filled('search'), fn ($query) => $query->where(function ($matchesQuery) use ($request) {
                    $matchesQuery->where('title', 'like', '%' . $request->search . '%')
                        ->orWhere('opponent', 'like', '%' . $request->search . '%');
                }))
                ->orderByDesc('match_date')
                ->paginate(10, ['*'], 'matches_page')
                ->withQueryString()
            : null;
        $hasTeamTournamentMatches = $tab === 'team'
            && $request->filled('team')
            && $request->filled('tournament_id')
            && MatchSession::where('title', $request->input('team'))
                ->where('match_type_id', $request->input('tournament_id'))
                ->exists();

        $query = Player::with('club');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('position')) {
            $query->where('position', $request->position);
        }

        if ($request->filled('number')) {
            $query->where(function($q) use ($request) {
                $q->where('number', $request->number)
                  ->orWhere('back_number', $request->number);
            });
        }

        if ($request->filled('club_id')) {
            $query->where('club_id', $request->club_id);
        }

        $players = $query
            ->orderBy('players.id')
            ->paginate(20)
            ->withQueryString();
        $clubs = Club::orderBy('name', 'asc',)->get();
        $tournaments = MatchType::where('type', 'tournament')
            ->orderBy('tournament_name')
            ->get();

        return view('Performa.index', compact(
            'tab',
            'matches',
            'players',
            'clubs',
            'tournaments',
            'hasTeamTournamentMatches'
        ));
    }

    public function performanceShow($id)
    {
        $player = Player::with(['club'])->findOrFail($id);
        return view('Performa.show', compact('player'));
    }

    public function exportPdf($id)
    {
        $player = Player::with(['club'])->findOrFail($id);
        
        // Menggunakan view khusus cetak PDF, atau bisa langsung stream/download
        return view('players.pdf', compact('player'));
    }

    private function jerseyNumberRules(Request $request, ?Player $player = null): array
    {
        $uniqueRule = Rule::unique('players', 'jersey_number')
            ->where(fn ($query) => $query->where('club_id', $request->input('club_id')));

        if ($player) {
            $uniqueRule->ignore($player->id);
        }

        return ['nullable', 'integer', 'min:0', $uniqueRule];
    }
}