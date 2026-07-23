<?php

namespace Database\Seeders;

use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use Illuminate\Database\Seeder;

class ManufacturerOriginSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'name'   => ['ar' => 'أوروبي', 'en' => 'European'],
                'brands' => [
                    ['name' => ['ar' => 'رينو', 'en' => 'Renault'], 'models' => [
                        ['ar' => 'ميجان', 'en' => 'Megane'],
                        ['ar' => 'كوليوس', 'en' => 'Koleos'],
                        ['ar' => 'داستر', 'en' => 'Duster'],
                    ]],
                    ['name' => ['ar' => 'بيجو', 'en' => 'Peugeot'], 'models' => [
                        ['ar' => '3008', 'en' => '3008'],
                        ['ar' => '5008', 'en' => '5008'],
                        ['ar' => '508', 'en' => '508'],
                    ]],
                    ['name' => ['ar' => 'فولفو', 'en' => 'Volvo'], 'models' => [
                        ['ar' => 'XC60', 'en' => 'XC60'],
                        ['ar' => 'XC90', 'en' => 'XC90'],
                        ['ar' => 'S90', 'en' => 'S90'],
                    ]],
                ],
            ],
            [
                'name'   => ['ar' => 'أمريكي', 'en' => 'American'],
                'brands' => [
                    ['name' => ['ar' => 'فورد', 'en' => 'Ford'], 'models' => [
                        ['ar' => 'إكسبلورر', 'en' => 'Explorer'],
                        ['ar' => 'إكسبيديشن', 'en' => 'Expedition'],
                        ['ar' => 'F-150', 'en' => 'F-150'],
                        ['ar' => 'موستانج', 'en' => 'Mustang'],
                        ['ar' => 'برونكو', 'en' => 'Bronco'],
                    ]],
                    ['name' => ['ar' => 'شيفروليه', 'en' => 'Chevrolet'], 'models' => [
                        ['ar' => 'تاهو', 'en' => 'Tahoe'],
                        ['ar' => 'سوبربان', 'en' => 'Suburban'],
                        ['ar' => 'سيلفرادو', 'en' => 'Silverado'],
                        ['ar' => 'كامارو', 'en' => 'Camaro'],
                        ['ar' => 'إكوينوكس', 'en' => 'Equinox'],
                    ]],
                    ['name' => ['ar' => 'جي إم سي', 'en' => 'GMC'], 'models' => [
                        ['ar' => 'يوكون', 'en' => 'Yukon'],
                        ['ar' => 'سييرا', 'en' => 'Sierra'],
                        ['ar' => 'أكاديا', 'en' => 'Acadia'],
                        ['ar' => 'تيرين', 'en' => 'Terrain'],
                    ]],
                    ['name' => ['ar' => 'دودج', 'en' => 'Dodge'], 'models' => [
                        ['ar' => 'رام', 'en' => 'RAM'],
                        ['ar' => 'تشارجر', 'en' => 'Charger'],
                        ['ar' => 'تشالنجر', 'en' => 'Challenger'],
                        ['ar' => 'دورانجو', 'en' => 'Durango'],
                    ]],
                    ['name' => ['ar' => 'جيب', 'en' => 'Jeep'], 'models' => [
                        ['ar' => 'رانجلر', 'en' => 'Wrangler'],
                        ['ar' => 'جراند شيروكي', 'en' => 'Grand Cherokee'],
                        ['ar' => 'كومباس', 'en' => 'Compass'],
                        ['ar' => 'رينيجيد', 'en' => 'Renegade'],
                    ]],
                ],
            ],
            [
                'name'   => ['ar' => 'ألماني', 'en' => 'German'],
                'brands' => [
                    ['name' => ['ar' => 'مرسيدس', 'en' => 'Mercedes-Benz'], 'models' => [
                        ['ar' => 'E-Class', 'en' => 'E-Class'],
                        ['ar' => 'S-Class', 'en' => 'S-Class'],
                        ['ar' => 'GLE', 'en' => 'GLE'],
                        ['ar' => 'GLS', 'en' => 'GLS'],
                        ['ar' => 'C-Class', 'en' => 'C-Class'],
                    ]],
                    ['name' => ['ar' => 'بي إم دبليو', 'en' => 'BMW'], 'models' => [
                        ['ar' => '3 Series', 'en' => '3 Series'],
                        ['ar' => '5 Series', 'en' => '5 Series'],
                        ['ar' => '7 Series', 'en' => '7 Series'],
                        ['ar' => 'X5', 'en' => 'X5'],
                        ['ar' => 'X7', 'en' => 'X7'],
                    ]],
                    ['name' => ['ar' => 'أودي', 'en' => 'Audi'], 'models' => [
                        ['ar' => 'A4', 'en' => 'A4'],
                        ['ar' => 'A6', 'en' => 'A6'],
                        ['ar' => 'A8', 'en' => 'A8'],
                        ['ar' => 'Q5', 'en' => 'Q5'],
                        ['ar' => 'Q7', 'en' => 'Q7'],
                    ]],
                    ['name' => ['ar' => 'فولكس واجن', 'en' => 'Volkswagen'], 'models' => [
                        ['ar' => 'باسات', 'en' => 'Passat'],
                        ['ar' => 'تيجوان', 'en' => 'Tiguan'],
                        ['ar' => 'توارق', 'en' => 'Touareg'],
                        ['ar' => 'جولف', 'en' => 'Golf'],
                    ]],
                    ['name' => ['ar' => 'بورش', 'en' => 'Porsche'], 'models' => [
                        ['ar' => 'كايين', 'en' => 'Cayenne'],
                        ['ar' => 'بانامييرا', 'en' => 'Panamera'],
                        ['ar' => 'ماكان', 'en' => 'Macan'],
                    ]],
                ],
            ],
            [
                'name'   => ['ar' => 'ياباني / كوري', 'en' => 'Japanese / Korean'],
                'brands' => [
                    ['name' => ['ar' => 'تويوتا', 'en' => 'Toyota'], 'models' => [
                        ['ar' => 'كامري', 'en' => 'Camry'],
                        ['ar' => 'كورولا', 'en' => 'Corolla'],
                        ['ar' => 'لاند كروزر', 'en' => 'Land Cruiser'],
                        ['ar' => 'راف فور', 'en' => 'RAV4'],
                    ]],
                    ['name' => ['ar' => 'نيسان', 'en' => 'Nissan'], 'models' => [
                        ['ar' => 'باترول', 'en' => 'Patrol'],
                        ['ar' => 'ألتيما', 'en' => 'Altima'],
                        ['ar' => 'إكس تريل', 'en' => 'X-Trail'],
                    ]],
                    ['name' => ['ar' => 'هيونداي', 'en' => 'Hyundai'], 'models' => [
                        ['ar' => 'سوناتا', 'en' => 'Sonata'],
                        ['ar' => 'توسان', 'en' => 'Tucson'],
                        ['ar' => 'سانتافي', 'en' => 'Santa Fe'],
                        ['ar' => 'إلنترا', 'en' => 'Elantra'],
                        ['ar' => 'باليسيد', 'en' => 'Palisade'],
                    ]],
                    ['name' => ['ar' => 'كيا', 'en' => 'Kia'], 'models' => [
                        ['ar' => 'K5', 'en' => 'K5'],
                        ['ar' => 'سبورتاج', 'en' => 'Sportage'],
                        ['ar' => 'سورينتو', 'en' => 'Sorento'],
                        ['ar' => 'تيلورايد', 'en' => 'Telluride'],
                        ['ar' => 'كارنيفال', 'en' => 'Carnival'],
                    ]],
                    ['name' => ['ar' => 'جينيسيس', 'en' => 'Genesis'], 'models' => [
                        ['ar' => 'G80', 'en' => 'G80'],
                        ['ar' => 'G90', 'en' => 'G90'],
                        ['ar' => 'GV80', 'en' => 'GV80'],
                    ]],
                ],
            ],
            [
                'name'   => ['ar' => 'صيني', 'en' => 'Chinese'],
                'brands' => [
                    ['name' => ['ar' => 'إم جي', 'en' => 'MG'], 'models' => [
                        ['ar' => 'ZS', 'en' => 'ZS'],
                        ['ar' => 'HS', 'en' => 'HS'],
                        ['ar' => 'RX8', 'en' => 'RX8'],
                        ['ar' => 'MG5', 'en' => 'MG5'],
                    ]],
                    ['name' => ['ar' => 'هافال', 'en' => 'Haval'], 'models' => [
                        ['ar' => 'H6', 'en' => 'H6'],
                        ['ar' => 'H9', 'en' => 'H9'],
                        ['ar' => 'جولير', 'en' => 'Jolion'],
                    ]],
                    ['name' => ['ar' => 'شيري', 'en' => 'Chery'], 'models' => [
                        ['ar' => 'تيغو 7 برو', 'en' => 'Tiggo 7 Pro'],
                        ['ar' => 'تيغو 8 برو', 'en' => 'Tiggo 8 Pro'],
                        ['ar' => 'أريزو 6', 'en' => 'Arrizo 6'],
                    ]],
                    ['name' => ['ar' => 'جيلي', 'en' => 'Geely'], 'models' => [
                        ['ar' => 'إمجراند', 'en' => 'Emgrand'],
                        ['ar' => 'أوكافي', 'en' => 'Okavango'],
                        ['ar' => 'كولراي', 'en' => 'Coolray'],
                    ]],
                ],
            ],
        ];

        foreach ($data as $originData) {
            $origin = ManufacturerOrigin::updateOrCreate(
                ['name->en' => $originData['name']['en']],
                ['name' => $originData['name']]
            );

            foreach ($originData['brands'] as $brandData) {
                $brand = CarBrand::updateOrCreate([
                    'manufacturer_origin_id' => $origin->id,
                    'name->en'               => $brandData['name']['en'],
                ], [
                    'name' => $brandData['name'],
                ]);

                foreach ($brandData['models'] as $modelName) {
                    CarModel::updateOrCreate([
                        'car_brand_id' => $brand->id,
                        'name->en'     => $modelName['en'],
                    ], [
                        'name' => ['ar' => $modelName['ar'], 'en' => $modelName['en']],
                    ]);
                }
            }
        }
    }
}
