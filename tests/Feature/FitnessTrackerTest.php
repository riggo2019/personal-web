<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\User;
use App\Services\FoodImportService;
use Database\Seeders\VietnameseFoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FitnessTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (Food::whereNull('user_id')->count() < 60) {
            (new VietnameseFoodSeeder())->run();
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/fitness')->assertRedirect('/login');
    }

    public function test_dashboard_and_vietnamese_accent_insensitive_food_search(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/fitness')
            ->assertOk()
            ->assertSee('Theo Dõi Calo, TDEE Động & Cân Nặng', false);

        // Verify >= 60 seeded system foods
        $this->assertGreaterThanOrEqual(60, Food::whereNull('user_id')->count());

        // Search "uc ga" without diacritics
        $res1 = $this->actingAs($user)
            ->getJson('/fitness/api/foods?q=uc ga')
            ->assertOk();
        $this->assertTrue(collect($res1->json('foods'))->contains(fn ($f) => str_contains($f['name'], 'Ức gà')));

        // Search "dau phu" (tests đ -> d mapping)
        $res2 = $this->actingAs($user)
            ->getJson('/fitness/api/foods?q=dau phu')
            ->assertOk();
        $this->assertTrue(collect($res2->json('foods'))->contains(fn ($f) => str_contains($f['name'], 'Đậu phụ')));
    }

    public function test_three_meal_modes_and_dynamic_tdee_calculation(): void
    {
        $user = User::factory()->create();
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        // Update profile to known values: Male, 25y, 170cm, 70kg -> 65kg at 0.5 kg/week
        // BMR = 10*70 + 6.25*170 - 5*25 + 5 = 1642.5
        $this->actingAs($user)
            ->putJson('/fitness/api/profile', [
                'gender' => 'male',
                'age' => 25,
                'height_cm' => 170,
                'start_weight_kg' => 70,
                'target_weight_kg' => 65,
                'start_date' => $today,
                'weekly_goal_kg' => 0.50,
            ])
            ->assertOk()
            ->assertJsonPath('goal_plan.daily_deficit_goal', 550)
            ->assertJsonPath('goal_plan.estimated_days', 70);

        // 1. Update steps = 7000 => extra 5000 steps => 5000 * 0.00055 * 70 = 192.5 kcal
        $stepsRes = $this->actingAs($user)
            ->postJson('/fitness/api/activity/steps', [
                'log_date' => $today,
                'steps' => 7000,
            ])
            ->assertOk();

        $this->assertEquals(1642.5, $stepsRes->json('day.bmr'));
        $this->assertEquals(192.5, $stepsRes->json('day.walking_kcal'));

        // 2. Add MET workout: Gym MET=5.5, 60 min => 5.5 * 70 * 1 = 385 kcal
        $workoutRes = $this->actingAs($user)
            ->postJson('/fitness/api/activity/workouts', [
                'log_date' => $today,
                'name' => 'Gym / Tập kháng lực',
                'met_value' => 5.5,
                'duration_min' => 60,
            ])
            ->assertCreated();

        // Expected TDEE = (1642.5 * 1.2) + 192.5 + 385 = 1971 + 192.5 + 385 = 2548.5
        $this->assertEquals(2548.5, $workoutRes->json('day.tdee'));

        // 3. Mode 1: Library meal (Ức gà 200g => 165 * 2 = 330 kcal)
        $chicken = Food::whereNull('user_id')->where('name', 'like', 'Ức gà%')->firstOrFail();
        $this->actingAs($user)
            ->postJson('/fitness/api/meals', [
                'log_date' => $today,
                'meal_type' => 'lunch',
                'mode' => 'library',
                'food_id' => $chicken->id,
                'grams' => 200,
            ])
            ->assertCreated()
            ->assertJsonPath('entry.kcal', 330);

        // 4. Mode 2: Create reusable food + meal (200 kcal/100g, 150g => 300 kcal)
        $foodCountBefore = Food::count();
        $this->actingAs($user)
            ->postJson('/fitness/api/meals', [
                'log_date' => $today,
                'meal_type' => 'breakfast',
                'mode' => 'create_reusable',
                'name' => 'Bánh yến mạch tự làm',
                'category' => 'Tinh bột',
                'kcal_per_100g' => 200,
                'protein_per_100g' => 10,
                'carb_per_100g' => 30,
                'fat_per_100g' => 4,
                'grams' => 150,
            ])
            ->assertCreated()
            ->assertJsonPath('entry.kcal', 300)
            ->assertJsonPath('food.is_custom', true);

        $this->assertEquals($foodCountBefore + 1, Food::count());

        // 5. Mode 3: One-time entry (MUST NOT insert into foods table)
        $foodCountBeforeOneTime = Food::count();
        $oneTimeRes = $this->actingAs($user)
            ->postJson('/fitness/api/meals', [
                'log_date' => $today,
                'meal_type' => 'dinner',
                'mode' => 'one_time',
                'food_name' => 'Bún bò ngoài quán',
                'kcal' => 620,
                'protein' => 28,
                'carb' => 70,
                'fat' => 22,
            ])
            ->assertCreated()
            ->assertJsonPath('entry.is_one_time', true)
            ->assertJsonPath('entry.food_id', null);

        $this->assertEquals($foodCountBeforeOneTime, Food::count());
        // Total intake = 330 + 300 + 620 = 1250 kcal
        $this->assertEquals(1250, $oneTimeRes->json('day.total_intake'));
    }

    public function test_weight_projection_demo_seed_and_ownership_protection(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        // Seed 14-day demo data for user A
        $this->actingAs($userA)
            ->postJson('/fitness/api/demo/seed')
            ->assertOk();

        // Fetch weight projection & history
        $weightsRes = $this->actingAs($userA)
            ->getJson('/fitness/api/weights?range=14')
            ->assertOk();

        $this->assertCount(14, $weightsRes->json('projection.series'));
        $this->assertGreaterThan(0, $weightsRes->json('history.total'));

        // Fetch calendar month
        $month = now('Asia/Ho_Chi_Minh')->format('Y-m');
        $this->actingAs($userA)
            ->getJson('/fitness/api/calendar?month=' . $month)
            ->assertOk()
            ->assertJsonPath('success', true);

        // User B cannot delete system food
        $systemFood = Food::whereNull('user_id')->firstOrFail();
        $this->actingAs($userB)
            ->deleteJson('/fitness/api/foods/' . $systemFood->id)
            ->assertForbidden();

        // User A creates custom food, User B cannot edit or delete it
        $customFoodRes = $this->actingAs($userA)
            ->postJson('/fitness/api/foods', [
                'name' => 'Ức gà sốt mật ong riêng',
                'category' => 'Đạm',
                'kcal_per_100g' => 190,
                'protein_per_100g' => 28,
                'carb_per_100g' => 8,
                'fat_per_100g' => 4,
            ])
            ->assertCreated();

        $customId = $customFoodRes->json('food.id');
        $this->actingAs($userB)
            ->deleteJson('/fitness/api/foods/' . $customId)
            ->assertForbidden();

        // Clear user A data
        $this->actingAs($userA)
            ->deleteJson('/fitness/api/demo/clear')
            ->assertOk();
    }

    public function test_unrealistic_weekly_loss_and_dangerous_bmi_are_rejected(): void
    {
        $user = User::factory()->create();
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        // 1. Tốc độ giảm cân phi thực tế so với thể trạng (nữ 55kg đòi giảm 1.1 kg/tuần) -> 422
        $this->actingAs($user)
            ->putJson('/fitness/api/profile', [
                'gender' => 'female',
                'age' => 24,
                'height_cm' => 160,
                'start_weight_kg' => 55,
                'target_weight_kg' => 48,
                'start_date' => $today,
                'weekly_goal_kg' => 1.10,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['weekly_goal_kg']);

        // 2. Cân nặng mục tiêu nguy hiểm (cao 170cm đặt mục tiêu 40kg -> BMI 13.8 < 16) -> 422
        $this->actingAs($user)
            ->putJson('/fitness/api/profile', [
                'gender' => 'male',
                'age' => 25,
                'height_cm' => 170,
                'start_weight_kg' => 70,
                'target_weight_kg' => 40,
                'start_date' => $today,
                'weekly_goal_kg' => 0.50,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['target_weight_kg']);

        // 3. Mức thực tế cho nữ 55kg (0.4 kg/tuần, mục tiêu 50kg -> 5 / 0.4 * 7 = 88 ngày) -> 200 OK
        $this->actingAs($user)
            ->putJson('/fitness/api/profile', [
                'gender' => 'female',
                'age' => 24,
                'height_cm' => 160,
                'start_weight_kg' => 55,
                'target_weight_kg' => 50,
                'start_date' => $today,
                'weekly_goal_kg' => 0.40,
            ])
            ->assertOk()
            ->assertJsonPath('goal_plan.estimated_days', 88)
            ->assertJsonPath('goal_plan.daily_deficit_goal', 440);
    }

    public function test_food_template_downloads_and_excel_csv_sql_import(): void
    {
        $user = User::factory()->create();

        // 1. Tải 3 định dạng mẫu (.xlsx, .csv, .sql)
        $this->actingAs($user)
            ->get('/fitness/api/foods/template/xlsx')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($user)
            ->get('/fitness/api/foods/template/csv')
            ->assertOk();

        $this->actingAs($user)
            ->get('/fitness/api/foods/template/sql')
            ->assertOk()
            ->assertSee('INSERT INTO foods', false);

        // 2. Import file Excel .xlsx thật (dùng chính file mẫu sinh ra)
        $service = app(FoodImportService::class);
        $xlsxBinary = $service->generateXlsxTemplate();
        $xlsxFile = UploadedFile::fake()->createWithContent('mau.xlsx', $xlsxBinary);

        $this->actingAs($user)
            ->post('/fitness/api/foods/import', [
                'type' => 'excel',
                'file' => $xlsxFile,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('summary.imported', 5)
            ->assertJsonPath('summary.skipped', 0);

        $this->assertEquals(5, Food::where('user_id', $user->id)->where('is_custom', true)->count());

        // 3. Import SQL INSERT hợp lệ (thêm 1 mới + cập nhật 1 món trùng tên)
        $sqlPayload = "INSERT INTO foods (name, category, kcal_per_100g, protein_per_100g, carb_per_100g, fat_per_100g) VALUES\n"
            . "('Ức gà áp chảo mật ong', 'Đạm', 190, 30, 5, 4.5),\n"
            . "('Bánh chuối yến mạch', 'Tinh bột', 210, 7.5, 34.2, 5.1);";

        $this->actingAs($user)
            ->postJson('/fitness/api/foods/import', [
                'type' => 'sql',
                'sql_text' => $sqlPayload,
            ])
            ->assertOk()
            ->assertJsonPath('summary.imported', 1)
            ->assertJsonPath('summary.updated', 1);

        // 4. Chặn SQL nguy hiểm (DROP TABLE)
        $this->actingAs($user)
            ->postJson('/fitness/api/foods/import', [
                'type' => 'sql',
                'sql_text' => 'DROP TABLE users;',
            ])
            ->assertStatus(422);
    }
}
