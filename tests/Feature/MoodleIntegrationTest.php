<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MoodleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.moodle.url' => 'http://moodle.test',
            'services.moodle.service' => 'moodle_mobile_app',
            'services.moodle.token' => null,
            'services.moodle.timeout' => 10,
        ]);
    }

    private function fakeMoodleSuccess(string $assignmentTitle = 'Laporan Praktikum Normalisasi'): void
    {
        $dueTimestamp = now('Asia/Jakarta')->addDays(3)->setTime(23, 59)->getTimestamp();

        Http::fake([
            'http://moodle.test/login/token.php' => function (HttpClientRequest $request) {
                $this->assertSame('POST', $request->method());
                $this->assertSame('mhs_andi', $request['username']);
                $this->assertSame('moodlepass123', $request['password']);
                $this->assertSame('moodle_mobile_app', $request['service']);

                return Http::response([
                    'token' => 'tok_moodle_valid_1234567890abcdef',
                    'privatetoken' => null,
                ], 200);
            },
            'http://moodle.test/webservice/rest/server.php' => function (HttpClientRequest $request) use ($assignmentTitle, $dueTimestamp) {
                return match ($request['wsfunction']) {
                    'core_webservice_get_site_info' => Http::response([
                        'userid' => 42,
                        'username' => 'mhs_andi',
                        'fullname' => 'Andi Pratama',
                        'firstname' => 'Andi',
                        'lastname' => 'Pratama',
                        'sitename' => 'Moodle RPL',
                    ], 200),
                    'core_user_get_users_by_field' => Http::response([
                        [
                            'id' => 42,
                            'username' => 'mhs_andi',
                            'email' => 'andi.pratama@campus.ac.id',
                        ],
                    ], 200),
                    'mod_assign_get_assignments' => Http::response([
                        'courses' => [
                            [
                                'id' => 7,
                                'fullname' => 'Basis Data',
                                'shortname' => 'BD-101',
                                'assignments' => [
                                    [
                                        'id' => 101,
                                        'cmid' => 501,
                                        'name' => $assignmentTitle,
                                        'intro' => '<p>Kerjakan normalisasi <b>1NF sampai 3NF</b>.</p>',
                                        'duedate' => $dueTimestamp,
                                    ],
                                    [
                                        'id' => 102,
                                        'cmid' => 502,
                                        'name' => 'Kuis SQL Join',
                                        'intro' => '',
                                        'duedate' => 0,
                                    ],
                                ],
                            ],
                        ],
                        'warnings' => [],
                    ], 200),
                    default => Http::response(['exception' => 'dml_missing_record_exception', 'errorcode' => 'unknown'], 200),
                };
            },
        ]);
    }

    public function test_mahasiswa_login_moodle_otomatis_sinkron_akun_dan_tarik_tugas_via_web(): void
    {
        $this->fakeMoodleSuccess();

        $response = $this->post(route('moodle.login'), [
            'username' => 'mhs_andi',
            'password' => 'moodlepass123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('moodle_user_id', 42)->first();
        $this->assertNotNull($user);
        $this->assertSame('Andi Pratama', $user->name);
        $this->assertSame('andi.pratama@campus.ac.id', $user->email);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertSame('mhs_andi', $user->moodle_username);
        $this->assertTrue($user->hasMoodleConnected());

        // Tugas dari Moodle otomatis masuk ke tabel tasks milik user
        $this->assertSame(2, $user->tasks()->count());

        $task = $user->tasks()->where('moodle_assignment_id', 101)->first();
        $this->assertNotNull($task);
        $this->assertSame('Laporan Praktikum Normalisasi', $task->title);
        $this->assertSame('Basis Data', $task->course_name);
        $this->assertSame('Kerjakan normalisasi 1NF sampai 3NF.', $task->description);
        $this->assertSame(Task::SOURCE_MOODLE, $task->source);
        $this->assertContains('moodle', $task->tags->pluck('name')->all());
    }

    public function test_resync_moodle_tidak_duplikasi_dan_menjaga_status_lokal_mahasiswa(): void
    {
        $assignmentTitle = 'Laporan Normalisasi V1';
        $dueTimestamp = now('Asia/Jakarta')->addDays(3)->setTime(23, 59)->getTimestamp();

        Http::fake([
            'http://moodle.test/login/token.php' => Http::response([
                'token' => 'tok_moodle_valid_1234567890abcdef',
                'privatetoken' => null,
            ], 200),
            'http://moodle.test/webservice/rest/server.php' => function (HttpClientRequest $request) use (&$assignmentTitle, $dueTimestamp) {
                return match ($request['wsfunction']) {
                    'core_webservice_get_site_info' => Http::response([
                        'userid' => 42,
                        'username' => 'mhs_andi',
                        'fullname' => 'Andi Pratama',
                        'sitename' => 'Moodle RPL',
                    ], 200),
                    'core_user_get_users_by_field' => Http::response([
                        ['id' => 42, 'username' => 'mhs_andi', 'email' => 'andi.pratama@campus.ac.id'],
                    ], 200),
                    'mod_assign_get_assignments' => Http::response([
                        'courses' => [
                            [
                                'id' => 7,
                                'fullname' => 'Basis Data',
                                'assignments' => [
                                    [
                                        'id' => 101,
                                        'name' => $assignmentTitle,
                                        'intro' => '<p>Kerjakan normalisasi.</p>',
                                        'duedate' => $dueTimestamp,
                                    ],
                                    [
                                        'id' => 102,
                                        'name' => 'Kuis SQL Join',
                                        'intro' => '',
                                        'duedate' => 0,
                                    ],
                                ],
                            ],
                        ],
                        'warnings' => [],
                    ], 200),
                    default => Http::response([], 200),
                };
            },
        ]);

        $this->post(route('moodle.login'), [
            'username' => 'mhs_andi',
            'password' => 'moodlepass123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('moodle_user_id', 42)->firstOrFail();
        $task = $user->tasks()->where('moodle_assignment_id', 101)->firstOrFail();

        // Mahasiswa mengubah status & prioritas secara lokal di TaskMate
        $task->update([
            'status' => 'Selesai',
            'priority' => 'High',
            'completed_at' => now('Asia/Jakarta'),
        ]);

        // Dosen mengubah judul tugas di Moodle, lalu mahasiswa sinkron ulang
        $assignmentTitle = 'Laporan Normalisasi V2 (Revisi)';

        $this->actingAs($user)
            ->post(route('moodle.sync'))
            ->assertRedirect();

        // Jumlah tugas tetap 2 (0 duplikat), judul ter-update, status & prioritas lokal terjaga
        $this->assertSame(2, $user->tasks()->count());
        $fresh = $task->fresh();
        $this->assertSame('Laporan Normalisasi V2 (Revisi)', $fresh->title);
        $this->assertSame('Selesai', $fresh->status);
        $this->assertSame('High', $fresh->priority);
        $this->assertNotNull($fresh->completed_at);
    }

    public function test_api_moodle_auth_sync_dan_tasks_untuk_postman(): void
    {
        $this->fakeMoodleSuccess();

        $authResponse = $this->postJson('/api/moodle/auth', [
            'username' => 'mhs_andi',
            'password' => 'moodlepass123',
        ]);

        $authResponse->assertOk()
            ->assertJsonPath('user.email', 'andi.pratama@campus.ac.id')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.moodle_user_id', 42)
            ->assertJsonPath('synced.created', 2)
            ->assertJsonMissingPath('user.moodle_token');

        $user = User::where('moodle_user_id', 42)->firstOrFail();
        Sanctum::actingAs($user);

        $this->getJson('/api/moodle/tasks?source=moodle')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonFragment(['title' => 'Laporan Praktikum Normalisasi', 'source' => 'moodle']);

        $this->postJson('/api/moodle/sync')
            ->assertOk()
            ->assertJsonPath('synced.created', 0)
            ->assertJsonPath('synced.updated', 2);
    }

    public function test_moodle_invalid_login_ditolak_dan_admin_tidak_boleh_sync(): void
    {
        Http::fake([
            'http://moodle.test/login/token.php' => Http::response([
                'error' => 'Invalid login, please try again',
                'errorcode' => 'invalidlogin',
            ], 200),
        ]);

        $this->postJson('/api/moodle/auth', [
            'username' => 'salah',
            'password' => 'salahpass',
        ])->assertStatus(401)
            ->assertJsonPath('error_code', 'invalidlogin');

        $this->assertDatabaseCount('users', 0);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/moodle/sync')->assertForbidden();
        $this->getJson('/api/moodle/tasks')->assertForbidden();
    }

    public function test_api_moodle_status_dengan_token_valid(): void
    {
        $this->fakeMoodleSuccess();

        $this->getJson('/api/moodle/status?wstoken=tok_moodle_valid_1234567890abcdef')
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('connected', true)
            ->assertJsonPath('site_info.username', 'mhs_andi');
    }
}
