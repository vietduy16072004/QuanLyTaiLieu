<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DocumentSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_marks_only_previous_sessions_for_the_same_user()
    {
        $password = bin2hex(random_bytes(16));
        DB::table('nguoi_dung')->insert([
            'ma_nguoi_dung' => 'SV01',
            'ho_ten' => 'Demo',
            'email' => 'demo@example.test',
            'mat_khau' => Hash::make($password),
        ]);
        foreach (['SV01', 'SV02'] as $id) {
            DB::table('sessions')->insert([
                'id' => 'old-' . $id, 'user_id' => $id,
                'payload' => '', 'last_activity' => time(),
            ]);
        }

        $this->post('/login', ['email' => 'demo@example.test', 'password' => $password])
            ->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('sessions', ['id' => 'old-SV01', 'is_kicked' => 1]);
        $this->assertDatabaseHas('sessions', ['id' => 'old-SV02', 'is_kicked' => 0]);
    }
}
