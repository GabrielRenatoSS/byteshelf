<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_is_read_only_and_cannot_be_changed_by_its_owner(): void
    {
        foreach ([0, 1] as $role) {
            $user = User::factory()->create(['name' => 'Nome do cadastro', 'tipo' => $role]);

            $this->actingAs($user)->get(route('users.edit', $user))
                ->assertOk()
                ->assertSee('Nome do cadastro')
                ->assertDontSee('name="name"', false);

            $this->put(route('users.update', $user), [
                'name' => 'Nome adulterado',
                'telefone' => '(55) 99999-9999',
            ])->assertSessionHasNoErrors()->assertRedirect();

            $this->assertSame('Nome do cadastro', $user->fresh()->name);
            $this->assertSame('(55) 99999-9999', $user->fresh()->telefone);

            $this->put(route('users.update', $user), [
                'telefone' => '(55) 98888-8888',
            ])->assertSessionHasNoErrors()->assertRedirect();

            $this->assertSame('Nome do cadastro', $user->fresh()->name);
            $this->assertSame('(55) 98888-8888', $user->fresh()->telefone);
        }
    }

    public function test_administrator_cannot_change_a_registered_name_either(): void
    {
        $admin = User::factory()->create(['tipo' => 1]);
        $user = User::factory()->create(['name' => 'Nome do cadastro']);

        $this->actingAs($admin)->get(route('users.edit', $user))
            ->assertOk()->assertDontSee('name="name"', false);

        $this->put(route('users.update', $user), [
            'name' => 'Nome alterado pelo administrador',
            'telefone' => '(55) 97777-7777',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Nome do cadastro', $user->fresh()->name);
        $this->assertSame('(55) 97777-7777', $user->fresh()->telefone);
    }

    public function test_profile_photo_can_be_uploaded_without_sending_a_name(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Nome do cadastro']);

        $this->actingAs($user)->put(route('users.update', $user), [
            'foto' => UploadedFile::fake()->createWithContent(
                'perfil.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')
            ),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Nome do cadastro', $user->fresh()->name);
        Storage::disk('public')->assertExists($user->fresh()->foto);
    }
}
