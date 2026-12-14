<?php

namespace App\Services\Moodle;

interface MoodleClientInterface
{
    /**
     * Autentikasi akun mahasiswa ke Moodle (/login/token.php via POST) dan mengembalikan wstoken.
     */
    public function requestToken(string $username, string $password): string;

    /**
     * Mengambil profil akun Moodle pemilik token (core_webservice_get_site_info).
     *
     * @return array{userid: int, username: string, fullname: string, firstname?: string, lastname?: string, sitename?: string}
     */
    public function getSiteInfo(string $token): array;

    /**
     * Mencoba mengambil data lengkap user Moodle termasuk email (core_user_get_users_by_field).
     * Mengembalikan null jika service Moodle tidak mengaktifkan fungsi tersebut.
     *
     * @return array<string, mixed>|null
     */
    public function getUserById(string $token, int $moodleUserId): ?array;

    /**
     * Mengambil daftar mata kuliah dan tugas (mod_assign_get_assignments).
     *
     * @param  array<int, int>  $courseIds
     * @return array{courses: array<int, array<string, mixed>>, warnings: array<int, mixed>}
     */
    public function getAssignments(string $token, array $courseIds = []): array;
}
