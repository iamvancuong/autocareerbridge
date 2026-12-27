<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Major;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRecruitmentData;
use Tests\TestCase;

/** Quản trị viên thêm lĩnh vực, ngành đào tạo (FR-03). */
class CatalogCreationTest extends TestCase
{
    use BuildsRecruitmentData, RefreshDatabase;

    public function test_admin_adds_a_field_then_a_major_in_it(): void
    {
        $this->actingAs($this->makeUser('admin'));

        $this->post(route('admin.catalog.fields.store'), ['name' => 'Dầu khí'])->assertSessionHas('success');
        $field = Field::where('name', 'Dầu khí')->firstOrFail();

        $this->post(route('admin.catalog.majors.store'), ['name' => 'Kỹ thuật dầu khí', 'field_id' => $field->id])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('majors', ['name' => 'Kỹ thuật dầu khí', 'field_id' => $field->id]);
        $this->get(route('admin.catalog.index'))->assertOk()->assertSee('Kỹ thuật dầu khí');
    }

    public function test_invalid_catalog_entries_are_rejected(): void
    {
        $this->actingAs($this->makeUser('admin'));

        $this->post(route('admin.catalog.fields.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('admin.catalog.majors.store'), ['name' => 'Ngành lạc', 'field_id' => 9999])
            ->assertSessionHasErrors('field_id');

        $this->assertSame(0, Field::count());
        $this->assertSame(0, Major::count());
    }
}
