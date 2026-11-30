<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Support\VietnameseHelper;
use Illuminate\Database\Seeder;

class VietnameseFoodSeeder extends Seeder
{
    public function run(): void
    {
        $foods = [
            // ================= TINH BỘT (14 món) =================
            ['name' => 'Cơm trắng (nấu chín)', 'category' => 'Tinh bột', 'kcal' => 130, 'p' => 2.7, 'c' => 28.2, 'f' => 0.3],
            ['name' => 'Cơm gạo lứt (nấu chín)', 'category' => 'Tinh bột', 'kcal' => 111, 'p' => 2.6, 'c' => 23.0, 'f' => 0.9],
            ['name' => 'Bún tươi', 'category' => 'Tinh bột', 'kcal' => 110, 'p' => 1.7, 'c' => 25.0, 'f' => 0.1],
            ['name' => 'Bánh phở tươi', 'category' => 'Tinh bột', 'kcal' => 140, 'p' => 3.2, 'c' => 31.0, 'f' => 0.2],
            ['name' => 'Bánh mì trắng Việt Nam', 'category' => 'Tinh bột', 'kcal' => 265, 'p' => 8.5, 'c' => 52.0, 'f' => 2.2],
            ['name' => 'Bánh mì nguyên cám', 'category' => 'Tinh bột', 'kcal' => 247, 'p' => 13.0, 'c' => 41.0, 'f' => 3.4],
            ['name' => 'Khoai lang luộc', 'category' => 'Tinh bột', 'kcal' => 86, 'p' => 1.6, 'c' => 20.1, 'f' => 0.1],
            ['name' => 'Khoai tây luộc', 'category' => 'Tinh bột', 'kcal' => 87, 'p' => 1.9, 'c' => 20.1, 'f' => 0.1],
            ['name' => 'Yến mạch cán dẹt (khô)', 'category' => 'Tinh bột', 'kcal' => 389, 'p' => 16.9, 'c' => 66.3, 'f' => 6.9],
            ['name' => 'Miến dong (đã nấu)', 'category' => 'Tinh bột', 'kcal' => 108, 'p' => 0.2, 'c' => 26.8, 'f' => 0.0],
            ['name' => 'Xôi trắng (nếp nấu)', 'category' => 'Tinh bột', 'kcal' => 169, 'p' => 3.5, 'c' => 37.0, 'f' => 0.5],
            ['name' => 'Ngô (bắp) nếp luộc', 'category' => 'Tinh bột', 'kcal' => 96, 'p' => 3.4, 'c' => 21.0, 'f' => 1.5],
            ['name' => 'Hủ tiếu tươi', 'category' => 'Tinh bột', 'kcal' => 135, 'p' => 2.8, 'c' => 30.2, 'f' => 0.3],
            ['name' => 'Bánh cuốn (vỏ bánh)', 'category' => 'Tinh bột', 'kcal' => 125, 'p' => 2.5, 'c' => 27.0, 'f' => 0.8],

            // ================= ĐẠM (18 món) =================
            ['name' => 'Ức gà bỏ da (luộc/áp chảo)', 'category' => 'Đạm', 'kcal' => 165, 'p' => 31.0, 'c' => 0.0, 'f' => 3.6],
            ['name' => 'Đùi gà bỏ da (chín)', 'category' => 'Đạm', 'kcal' => 177, 'p' => 24.8, 'c' => 0.0, 'f' => 8.2],
            ['name' => 'Thịt thăn heo nạc (chín)', 'category' => 'Đạm', 'kcal' => 143, 'p' => 26.2, 'c' => 0.0, 'f' => 3.5],
            ['name' => 'Thịt ba chỉ heo', 'category' => 'Đạm', 'kcal' => 395, 'p' => 14.5, 'c' => 0.0, 'f' => 37.0],
            ['name' => 'Thịt bò nạc (thăn/bắp)', 'category' => 'Đạm', 'kcal' => 171, 'p' => 26.1, 'c' => 0.0, 'f' => 6.8],
            ['name' => 'Trứng gà luộc (nguyên quả)', 'category' => 'Đạm', 'kcal' => 155, 'p' => 12.6, 'c' => 1.1, 'f' => 10.6],
            ['name' => 'Lòng trắng trứng gà', 'category' => 'Đạm', 'kcal' => 52, 'p' => 10.9, 'c' => 0.7, 'f' => 0.2],
            ['name' => 'Trứng vịt lộn', 'category' => 'Đạm', 'kcal' => 182, 'p' => 13.6, 'c' => 4.0, 'f' => 12.4],
            ['name' => 'Cá hồi phi lê', 'category' => 'Đạm', 'kcal' => 208, 'p' => 20.4, 'c' => 0.0, 'f' => 13.4],
            ['name' => 'Cá thu tươi', 'category' => 'Đạm', 'kcal' => 189, 'p' => 19.3, 'c' => 0.0, 'f' => 11.9],
            ['name' => 'Cá basa phi lê', 'category' => 'Đạm', 'kcal' => 124, 'p' => 16.5, 'c' => 0.0, 'f' => 6.2],
            ['name' => 'Cá ngừ đại dương (nạc)', 'category' => 'Đạm', 'kcal' => 132, 'p' => 28.2, 'c' => 0.0, 'f' => 1.3],
            ['name' => 'Cá rô phi phi lê', 'category' => 'Đạm', 'kcal' => 128, 'p' => 26.2, 'c' => 0.0, 'f' => 2.7],
            ['name' => 'Tôm sú luộc (bóc vỏ)', 'category' => 'Đạm', 'kcal' => 99, 'p' => 24.0, 'c' => 0.2, 'f' => 0.3],
            ['name' => 'Mực tươi hấp', 'category' => 'Đạm', 'kcal' => 92, 'p' => 15.6, 'c' => 3.1, 'f' => 1.4],
            ['name' => 'Đậu phụ trắng (đậu hũ)', 'category' => 'Đạm', 'kcal' => 76, 'p' => 8.1, 'c' => 1.9, 'f' => 4.8],
            ['name' => 'Đậu hũ non', 'category' => 'Đạm', 'kcal' => 55, 'p' => 5.3, 'c' => 1.8, 'f' => 3.0],
            ['name' => 'Chả lụa (giò lụa)', 'category' => 'Đạm', 'kcal' => 136, 'p' => 21.5, 'c' => 2.0, 'f' => 4.5],

            // ================= RAU CỦ (14 món) =================
            ['name' => 'Rau muống luộc', 'category' => 'Rau củ', 'kcal' => 25, 'p' => 2.6, 'c' => 3.1, 'f' => 0.2],
            ['name' => 'Cải thìa (cải chíp)', 'category' => 'Rau củ', 'kcal' => 13, 'p' => 1.5, 'c' => 2.2, 'f' => 0.2],
            ['name' => 'Bông cải xanh (súp lơ xanh)', 'category' => 'Rau củ', 'kcal' => 34, 'p' => 2.8, 'c' => 6.6, 'f' => 0.4],
            ['name' => 'Dưa chuột (dưa leo)', 'category' => 'Rau củ', 'kcal' => 15, 'p' => 0.7, 'c' => 3.6, 'f' => 0.1],
            ['name' => 'Cà chua tươi', 'category' => 'Rau củ', 'kcal' => 18, 'p' => 0.9, 'c' => 3.9, 'f' => 0.2],
            ['name' => 'Xà lách tươi', 'category' => 'Rau củ', 'kcal' => 15, 'p' => 1.4, 'c' => 2.9, 'f' => 0.2],
            ['name' => 'Cà rốt', 'category' => 'Rau củ', 'kcal' => 41, 'p' => 0.9, 'c' => 9.6, 'f' => 0.2],
            ['name' => 'Bí đỏ (bí ngô)', 'category' => 'Rau củ', 'kcal' => 26, 'p' => 1.0, 'c' => 6.5, 'f' => 0.1],
            ['name' => 'Bí đao (bí xanh)', 'category' => 'Rau củ', 'kcal' => 13, 'p' => 0.4, 'c' => 3.0, 'f' => 0.2],
            ['name' => 'Đậu que (đậu cô ve)', 'category' => 'Rau củ', 'kcal' => 31, 'p' => 1.8, 'c' => 7.0, 'f' => 0.2],
            ['name' => 'Giá đỗ xanh', 'category' => 'Rau củ', 'kcal' => 30, 'p' => 3.0, 'c' => 5.9, 'f' => 0.2],
            ['name' => 'Mướp đắng (khổ qua)', 'category' => 'Rau củ', 'kcal' => 17, 'p' => 1.0, 'c' => 3.7, 'f' => 0.2],
            ['name' => 'Bắp cải trắng', 'category' => 'Rau củ', 'kcal' => 25, 'p' => 1.3, 'c' => 5.8, 'f' => 0.1],
            ['name' => 'Nấm kim châm / Nấm đùi gà', 'category' => 'Rau củ', 'kcal' => 37, 'p' => 2.7, 'c' => 7.8, 'f' => 0.3],

            // ================= TRÁI CÂY (10 món) =================
            ['name' => 'Chuối chín', 'category' => 'Trái cây', 'kcal' => 89, 'p' => 1.1, 'c' => 22.8, 'f' => 0.3],
            ['name' => 'Táo tươi', 'category' => 'Trái cây', 'kcal' => 52, 'p' => 0.3, 'c' => 13.8, 'f' => 0.2],
            ['name' => 'Ổi tươi', 'category' => 'Trái cây', 'kcal' => 68, 'p' => 2.6, 'c' => 14.3, 'f' => 1.0],
            ['name' => 'Bơ sáp (thịt quả)', 'category' => 'Trái cây', 'kcal' => 160, 'p' => 2.0, 'c' => 8.5, 'f' => 14.7],
            ['name' => 'Dưa hấu', 'category' => 'Trái cây', 'kcal' => 30, 'p' => 0.6, 'c' => 7.6, 'f' => 0.2],
            ['name' => 'Thanh long', 'category' => 'Trái cây', 'kcal' => 50, 'p' => 1.1, 'c' => 11.0, 'f' => 0.4],
            ['name' => 'Xoài chín', 'category' => 'Trái cây', 'kcal' => 60, 'p' => 0.8, 'c' => 15.0, 'f' => 0.4],
            ['name' => 'Cam tươi', 'category' => 'Trái cây', 'kcal' => 47, 'p' => 0.9, 'c' => 11.8, 'f' => 0.1],
            ['name' => 'Bưởi (múi bưởi)', 'category' => 'Trái cây', 'kcal' => 38, 'p' => 0.8, 'c' => 9.6, 'f' => 0.1],
            ['name' => 'Đu đủ chín', 'category' => 'Trái cây', 'kcal' => 43, 'p' => 0.5, 'c' => 10.8, 'f' => 0.3],

            // ================= ĐỒ UỐNG & GIA VỊ (12 món) =================
            ['name' => 'Sữa tươi không đường', 'category' => 'Đồ uống & Gia vị', 'kcal' => 61, 'p' => 3.2, 'c' => 4.8, 'f' => 3.3],
            ['name' => 'Sữa tươi có đường', 'category' => 'Đồ uống & Gia vị', 'kcal' => 76, 'p' => 3.0, 'c' => 8.6, 'f' => 3.2],
            ['name' => 'Sữa chua không đường', 'category' => 'Đồ uống & Gia vị', 'kcal' => 63, 'p' => 3.5, 'c' => 4.7, 'f' => 3.3],
            ['name' => 'Sữa chua Hy Lạp (không đường)', 'category' => 'Đồ uống & Gia vị', 'kcal' => 59, 'p' => 10.0, 'c' => 3.6, 'f' => 0.4],
            ['name' => 'Sữa đậu nành không đường', 'category' => 'Đồ uống & Gia vị', 'kcal' => 33, 'p' => 2.9, 'c' => 1.8, 'f' => 1.6],
            ['name' => 'Cà phê đen không đường', 'category' => 'Đồ uống & Gia vị', 'kcal' => 2, 'p' => 0.1, 'c' => 0.0, 'f' => 0.0],
            ['name' => 'Cà phê sữa đá (pha sữa đặc)', 'category' => 'Đồ uống & Gia vị', 'kcal' => 105, 'p' => 2.1, 'c' => 16.5, 'f' => 3.4],
            ['name' => 'Dầu ăn thực vật / Dầu ô liu', 'category' => 'Đồ uống & Gia vị', 'kcal' => 884, 'p' => 0.0, 'c' => 0.0, 'f' => 100.0],
            ['name' => 'Nước mắm nguyên chất', 'category' => 'Đồ uống & Gia vị', 'kcal' => 35, 'p' => 5.1, 'c' => 3.6, 'f' => 0.0],
            ['name' => 'Mật ong nguyên chất', 'category' => 'Đồ uống & Gia vị', 'kcal' => 304, 'p' => 0.3, 'c' => 82.4, 'f' => 0.0],
            ['name' => 'Bơ đậu phộng (không đường)', 'category' => 'Đồ uống & Gia vị', 'kcal' => 588, 'p' => 25.0, 'c' => 20.0, 'f' => 50.0],
            ['name' => 'Whey Protein (bột nguyên chất)', 'category' => 'Đồ uống & Gia vị', 'kcal' => 400, 'p' => 80.0, 'c' => 8.0, 'f' => 5.0],
        ];

        foreach ($foods as $item) {
            Food::updateOrCreate(
                [
                    'user_id' => null,
                    'name' => $item['name'],
                ],
                [
                    'search_name' => VietnameseHelper::toSearchable($item['name']),
                    'category' => $item['category'],
                    'kcal_per_100g' => $item['kcal'],
                    'protein_per_100g' => $item['p'],
                    'carb_per_100g' => $item['c'],
                    'fat_per_100g' => $item['f'],
                    'is_custom' => false,
                ]
            );
        }
    }
}
