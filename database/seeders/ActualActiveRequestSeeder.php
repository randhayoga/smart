<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActualActiveRequestSeeder extends Seeder
{
    /**
     * Run the migrated active Assignment (LT) and Borrowing (ST) request seeds from AMS.
     * Total requests: 615 (744 active assets)
     */
    public function run(): void
    {
        $records = [
            [
                'request_number' => '2018-07-0002',
                'user_npk' => '083943',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3517, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0003',
                'user_npk' => '094081',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3393, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0004',
                'user_npk' => '104136',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 102, 'reasoning' => null, 'assets' => [['asset_id' => 3588, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0007',
                'user_npk' => '124274',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3436, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0010',
                'user_npk' => '124295',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3492, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0011',
                'user_npk' => '124303',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3397, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0014',
                'user_npk' => '130090',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3427, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0016',
                'user_npk' => '134390',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 100, 'reasoning' => null, 'assets' => [['asset_id' => 3624, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0027',
                'user_npk' => '154565',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-06 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3804, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0029',
                'user_npk' => '043585',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 3993, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2018-07-0030',
                'user_npk' => '063688',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-07-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 3999, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0001',
                'user_npk' => '023215',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3657, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0002',
                'user_npk' => '033031',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 99, 'reasoning' => null, 'assets' => [['asset_id' => 3609, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0005',
                'user_npk' => '083943',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3405, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0008',
                'user_npk' => '114219',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3446, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0009',
                'user_npk' => '124330',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 92, 'reasoning' => null, 'assets' => [['asset_id' => 3546, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0011',
                'user_npk' => '134413',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3654, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2019-02-0013',
                'user_npk' => '134460',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5180, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2019-02-0014',
                'user_npk' => '144495',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3505, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0016',
                'user_npk' => '154574',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3656, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0022',
                'user_npk' => '184708',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3426, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0024',
                'user_npk' => '300317',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3388, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0028',
                'user_npk' => '307018',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 99, 'reasoning' => null, 'assets' => [['asset_id' => 3611, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0031',
                'user_npk' => '308618',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 110, 'reasoning' => null, 'assets' => [['asset_id' => 3724, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0032',
                'user_npk' => '309018',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5197, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2019-02-0043',
                'user_npk' => '022001',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'PC digunakan Shofia',
                'start_date' => '2019-02-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => 'PC digunakan Shofia', 'assets' => [['asset_id' => 3365, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2019-02-0044',
                'user_npk' => '033019',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5193, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0001',
                'user_npk' => '020036',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3481, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0002',
                'user_npk' => '022020',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 3902, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0004',
                'user_npk' => '023091',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3922, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0005',
                'user_npk' => '032029',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4127, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0006',
                'user_npk' => '033151',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 4048, 'condition' => 'rusak', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0009',
                'user_npk' => '053507',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3644, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0010',
                'user_npk' => '063675',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 4001, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0011',
                'user_npk' => '063680',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 174, 'reasoning' => null, 'assets' => [['asset_id' => 3904, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0012',
                'user_npk' => '063706',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4125, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2020-05-0014',
                'user_npk' => '073833',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4073, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0015',
                'user_npk' => '073860',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4100, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 4102, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0017',
                'user_npk' => '094062',
                'admin_npk' => '053573',
                'req_type' => 'st',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 3903, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0019',
                'user_npk' => '104133',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3494, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0024',
                'user_npk' => '110007',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3485, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0025',
                'user_npk' => '110014',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4120, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0027',
                'user_npk' => '114175',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 174, 'reasoning' => null, 'assets' => [['asset_id' => 3907, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0028',
                'user_npk' => '114190',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4091, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0029',
                'user_npk' => '114195',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 3996, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0031',
                'user_npk' => '114229',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 3998, 'condition' => 'rusak', 'location_id' => 77]]],
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4122, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0037',
                'user_npk' => '124272',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4082, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0038',
                'user_npk' => '124278',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3382, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0039',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3444, 'condition' => 'rusak', 'location_id' => 77]]],
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4118, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0040',
                'user_npk' => '124316',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3442, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-05-0042',
                'user_npk' => '130096',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4077, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-05-0049',
                'user_npk' => '184679',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 6335, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2020-05-0051',
                'user_npk' => '303617',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4076, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-06-0001',
                'user_npk' => '022020',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-06-16 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 6573, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2020-09-0001',
                'user_npk' => '205009',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Workstation dibawa ke rumah',
                'start_date' => '2020-09-02 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => 'Workstation dibawa ke rumah', 'assets' => [['asset_id' => 3802, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-09-0002',
                'user_npk' => '020036',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-21 00:00:00',
                'items' => [
                    ['type_id' => 55, 'model_id' => 352, 'reasoning' => null, 'assets' => [['asset_id' => 6412, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2020-09-0003',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-21 00:00:00',
                'items' => [
                    ['type_id' => 86, 'model_id' => 233, 'reasoning' => null, 'assets' => [['asset_id' => 6563, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 94, 'model_id' => 177, 'reasoning' => null, 'assets' => [['asset_id' => 6564, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 94, 'model_id' => 178, 'reasoning' => null, 'assets' => [['asset_id' => 6565, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2020-09-0004',
                'user_npk' => '104153',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'asset RECON; Asset RECON',
                'start_date' => '2020-09-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 144, 'reasoning' => 'asset RECON', 'assets' => [['asset_id' => 6570, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 51, 'model_id' => 144, 'reasoning' => 'Asset RECON', 'assets' => [['asset_id' => 6571, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 51, 'model_id' => 144, 'reasoning' => null, 'assets' => [['asset_id' => 6572, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2020-09-0006',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-24 00:00:00',
                'items' => [
                    ['type_id' => 55, 'model_id' => 352, 'reasoning' => null, 'assets' => [['asset_id' => 6501, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6502, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6503, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6504, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6505, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6506, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6507, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6508, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6509, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6510, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6543, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6544, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6545, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6546, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6547, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6548, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6549, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6550, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 64, 'model_id' => 475, 'reasoning' => null, 'assets' => [['asset_id' => 6519, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 67, 'model_id' => 500, 'reasoning' => null, 'assets' => [['asset_id' => 6520, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 52, 'model_id' => 169, 'reasoning' => null, 'assets' => [['asset_id' => 6522, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6528, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 57, 'model_id' => 449, 'reasoning' => null, 'assets' => [['asset_id' => 6552, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 57, 'model_id' => 456, 'reasoning' => null, 'assets' => [['asset_id' => 6553, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6554, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6555, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6556, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 6557, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2020-09-0008',
                'user_npk' => '114190',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6515, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2020-09-0011',
                'user_npk' => '194795',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 6513, 'condition' => 'rusak', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2020-09-0016',
                'user_npk' => '020036',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-25 00:00:00',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 2368, 'condition' => 'bagus', 'location_id' => 197]]],
                ],
            ],
            [
                'request_number' => '2020-10-0001',
                'user_npk' => '033031',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 247, 'reasoning' => null, 'assets' => [['asset_id' => 6583, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2020-10-0002',
                'user_npk' => '073749',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 247, 'reasoning' => null, 'assets' => [['asset_id' => 6584, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2020-10-0003',
                'user_npk' => '073752',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 6581, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2020-10-0004',
                'user_npk' => '083914',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 6586, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2020-10-0005',
                'user_npk' => '083933',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 242, 'reasoning' => null, 'assets' => [['asset_id' => 1677, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2020-10-0006',
                'user_npk' => '094062',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 242, 'reasoning' => null, 'assets' => [['asset_id' => 1676, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2020-10-0007',
                'user_npk' => '124293',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 247, 'reasoning' => null, 'assets' => [['asset_id' => 6585, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2020-10-0013',
                'user_npk' => '023215',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 855, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0014',
                'user_npk' => '023224',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1542, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0017',
                'user_npk' => '073833',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 842, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0018',
                'user_npk' => '073865',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 845, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0019',
                'user_npk' => '083913',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 843, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0020',
                'user_npk' => '083914',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 292, 'reasoning' => null, 'assets' => [['asset_id' => 857, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0021',
                'user_npk' => '083943',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 841, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0022',
                'user_npk' => '094062',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1539, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0023',
                'user_npk' => '094081',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 851, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0024',
                'user_npk' => '104136',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 805, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2020-10-0030',
                'user_npk' => '124274',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 848, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0031',
                'user_npk' => '124281',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1595, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2020-10-0032',
                'user_npk' => '124310',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 847, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0039',
                'user_npk' => '194723',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 812, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2020-10-0043',
                'user_npk' => '194867',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 818, 'condition' => 'bagus', 'location_id' => 236]]],
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1336, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2020-10-0044',
                'user_npk' => '225148',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 131, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2020-10-0045',
                'user_npk' => '245423',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 22, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2020-10-0048',
                'user_npk' => '302616',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 1169, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2020-10-0052',
                'user_npk' => '308618',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 292, 'reasoning' => null, 'assets' => [['asset_id' => 856, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2020-10-0057',
                'user_npk' => '134362',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3864, 'condition' => 'bagus', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-10-0058',
                'user_npk' => '134391',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 100, 'reasoning' => null, 'assets' => [['asset_id' => 3636, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-10-0061',
                'user_npk' => '194711',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3386, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-11-0001',
                'user_npk' => '104103',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'RTO 1 Lantai 2',
                'start_date' => '2020-11-09 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => 'RTO 1 Lantai 2', 'assets' => [['asset_id' => 3641, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2020-11-0004',
                'user_npk' => '194820',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'RTO 1 Lantai 2',
                'start_date' => '2020-11-09 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'RTO 1 Lantai 2', 'assets' => [['asset_id' => 6291, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2020-11-0009',
                'user_npk' => '104136',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5186, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2020-11-0011',
                'user_npk' => '073860',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4098, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2021-02-0002',
                'user_npk' => '043585',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2021-02-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 7588, 'condition' => 'bagus', 'location_id' => 228]]],
                ],
            ],
            [
                'request_number' => '2021-02-0003',
                'user_npk' => '134370',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'untuk user di site',
                'start_date' => '2021-02-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'untuk user di site', 'assets' => [['asset_id' => 7579, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7580, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7581, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2021-02-0004',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'user di site',
                'start_date' => '2021-02-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'user di site', 'assets' => [['asset_id' => 7592, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7593, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7595, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7596, 'condition' => 'bagus', 'location_id' => 175]]],
                    ['type_id' => 51, 'model_id' => 147, 'reasoning' => null, 'assets' => [['asset_id' => 7597, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2021-02-0007',
                'user_npk' => '023058',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2021-02-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 3831, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2021-03-0001',
                'user_npk' => '022001',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2021-03-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7604, 'condition' => 'bagus', 'location_id' => 228]]],
                ],
            ],
            [
                'request_number' => '2021-03-0002',
                'user_npk' => '022020',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2021-03-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 7605, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2022-07-0001',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Dipakai Melki Freeport',
                'start_date' => '2022-07-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => 'Dipakai Melki Freeport', 'assets' => [['asset_id' => 7893, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-07-0002',
                'user_npk' => '215078',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-07-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7892, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2022-08-0001',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 7888, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0002',
                'user_npk' => '305517',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7885, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2022-08-0003',
                'user_npk' => '022005',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-24 00:00:00',
                'items' => [
                    ['type_id' => 70, 'model_id' => 512, 'reasoning' => null, 'assets' => [['asset_id' => 7902, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2022-08-0004',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-24 00:00:00',
                'items' => [
                    ['type_id' => 63, 'model_id' => 470, 'reasoning' => null, 'assets' => [['asset_id' => 7904, 'condition' => 'bagus', 'location_id' => 151]]],
                ],
            ],
            [
                'request_number' => '2022-08-0005',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-25 00:00:00',
                'items' => [
                    ['type_id' => 62, 'model_id' => 424, 'reasoning' => null, 'assets' => [['asset_id' => 7906, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 7907, 'condition' => 'bagus', 'location_id' => 114], ['asset_id' => 7908, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2022-08-0006',
                'user_npk' => '020036',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7865, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2022-08-0007',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 57, 'model_id' => 450, 'reasoning' => null, 'assets' => [['asset_id' => 7860, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0008',
                'user_npk' => '073746',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 153, 'reasoning' => null, 'assets' => [['asset_id' => 7881, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0009',
                'user_npk' => '114200',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 153, 'reasoning' => null, 'assets' => [['asset_id' => 7863, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0010',
                'user_npk' => '124281',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 7882, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2022-08-0011',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Dipakai Diki Freeport',
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 129, 'reasoning' => 'Dipakai Diki Freeport', 'assets' => [['asset_id' => 7864, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0012',
                'user_npk' => '144472',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7867, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0013',
                'user_npk' => '194723',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7871, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2022-08-0014',
                'user_npk' => '194848',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 7879, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2022-08-0015',
                'user_npk' => '204996',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 7880, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2022-08-0016',
                'user_npk' => '063614',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7825, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2022-08-0018',
                'user_npk' => '104153',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7848, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0019',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Untuk Aldi Freeport Project; untuk Hery Firmanysah Freeport Project',
                'start_date' => '2022-08-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 129, 'reasoning' => 'Untuk Aldi Freeport Project', 'assets' => [['asset_id' => 7830, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 149, 'reasoning' => 'untuk Hery Firmanysah Freeport Project', 'assets' => [['asset_id' => 7834, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-08-0022',
                'user_npk' => '184708',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7823, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2022-08-0023',
                'user_npk' => '194829',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 153, 'reasoning' => null, 'assets' => [['asset_id' => 7852, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2022-08-0024',
                'user_npk' => '205002',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7840, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2022-09-0001',
                'user_npk' => '063675',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-09-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6395, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2022-10-0001',
                'user_npk' => '134391',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-10-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6216, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2022-10-0002',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Dipakai Ase',
                'start_date' => '2022-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 149, 'reasoning' => 'Dipakai Ase', 'assets' => [['asset_id' => 7910, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2022-10-0003',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-10-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7917, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2022-10-0004',
                'user_npk' => '184705',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-10-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7918, 'condition' => 'bagus', 'location_id' => 229]]],
                ],
            ],
            [
                'request_number' => '2022-11-0022',
                'user_npk' => '063679',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6232, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2022-12-0001',
                'user_npk' => '023061',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-12-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 7922, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2022-12-0002',
                'user_npk' => '225163',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-12-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7920, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2022-12-0003',
                'user_npk' => '302417',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-12-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7925, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2022-12-0004',
                'user_npk' => '022020',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-12-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 7933, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2023-01-0001',
                'user_npk' => '114229',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 7900, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2023-01-0002',
                'user_npk' => '194787',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7875, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2023-01-0006',
                'user_npk' => '073775',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6534, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2023-01-0007',
                'user_npk' => '083913',
                'admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => 'RTO 1 Lantai 2',
                'start_date' => '2023-01-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'RTO 1 Lantai 2', 'assets' => [['asset_id' => 6409, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-01-0016',
                'user_npk' => '033345',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 7932, 'condition' => 'bagus', 'location_id' => 136]]],
                ],
            ],
            [
                'request_number' => '2023-01-0018',
                'user_npk' => '083914',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6497, 'condition' => 'rusak', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2023-01-0020',
                'user_npk' => '124281',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 63, 'model_id' => 467, 'reasoning' => null, 'assets' => [['asset_id' => 3759, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2023-01-0021',
                'user_npk' => '124295',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 7921, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2023-01-0022',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 62, 'model_id' => 429, 'reasoning' => null, 'assets' => [['asset_id' => 7914, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7923, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2023-01-0024',
                'user_npk' => '130072',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5160, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2023-01-0025',
                'user_npk' => '164600',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7872, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-01-0029',
                'user_npk' => '194891',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6489, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2023-01-0038',
                'user_npk' => '225152',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6559, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2023-01-0039',
                'user_npk' => '300217',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6485, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2023-01-0041',
                'user_npk' => '308818',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7845, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-01-0043',
                'user_npk' => '313518',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 5158, 'condition' => 'rusak', 'location_id' => 138], ['asset_id' => 6250, 'condition' => 'bagus', 'location_id' => 114]]],
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7915, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-01-0046',
                'user_npk' => '124295',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'untuk user MPS PHR Zona 4 di site',
                'start_date' => '2023-01-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => 'untuk user MPS PHR Zona 4 di site', 'assets' => [['asset_id' => 7934, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7935, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 7936, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-01-0047',
                'user_npk' => '225148',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7898, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2023-01-0049',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Iqbal Freeport; Bayu Iman Freeport',
                'start_date' => '2023-01-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => 'Iqbal Freeport', 'assets' => [['asset_id' => 7937, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => 'Bayu Iman Freeport', 'assets' => [['asset_id' => 7938, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-02-0001',
                'user_npk' => '104094',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-02-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4075, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-02-0002',
                'user_npk' => '225159',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-02-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7870, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2023-03-0001',
                'user_npk' => '124310',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-03-03 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 4067, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-03-0002',
                'user_npk' => '033232',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-03-21 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4138, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-06-0002',
                'user_npk' => '225164',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-13 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6339, 'condition' => 'bagus', 'location_id' => 151]]],
                ],
            ],
            [
                'request_number' => '2023-06-0003',
                'user_npk' => '022020',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-21 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 486, 'reasoning' => null, 'assets' => [['asset_id' => 8048, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-06-0004',
                'user_npk' => '114229',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-21 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 485, 'reasoning' => null, 'assets' => [['asset_id' => 8047, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-06-0005',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'dipakai di site MPS PHR Zona; MPS PHR',
                'start_date' => '2023-06-21 00:00:00',
                'items' => [
                    ['type_id' => 60, 'model_id' => 408, 'reasoning' => 'dipakai di site MPS PHR Zona', 'assets' => [['asset_id' => 8038, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => 'MPS PHR', 'assets' => [['asset_id' => 8039, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8042, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8043, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8046, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-06-0006',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'MPS PHR',
                'start_date' => '2023-06-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => 'MPS PHR', 'assets' => [['asset_id' => 8054, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => 'MPS PHR', 'assets' => [['asset_id' => 8055, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8056, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8057, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8058, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8066, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-06-0007',
                'user_npk' => '194795',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 8063, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2023-07-0001',
                'user_npk' => '063688',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-07-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 8072, 'condition' => 'bagus', 'location_id' => 226]]],
                ],
            ],
            [
                'request_number' => '2023-07-0002',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'MPS PHR',
                'start_date' => '2023-07-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => 'MPS PHR', 'assets' => [['asset_id' => 8070, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-07-0003',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'User Freeport',
                'start_date' => '2023-07-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => 'User Freeport', 'assets' => [['asset_id' => 8067, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8071, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-07-0004',
                'user_npk' => '302616',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-07-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 8068, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2023-09-0001',
                'user_npk' => '120052',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-09-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 8074, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2023-09-0002',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-09-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8075, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-10-0001',
                'user_npk' => '305017',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-03 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6257, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2023-10-0002',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8077, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2023-10-0003',
                'user_npk' => '104103',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 8080, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2023-10-0004',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 149, 'reasoning' => null, 'assets' => [['asset_id' => 8078, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-10-0005',
                'user_npk' => '154565',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 8082, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2023-10-0007',
                'user_npk' => '235327',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6527, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2023-10-0008',
                'user_npk' => '235342',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 153, 'reasoning' => null, 'assets' => [['asset_id' => 7853, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2023-10-0009',
                'user_npk' => '225130',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-06 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5231, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2023-10-0011',
                'user_npk' => '073833',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6405, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2023-10-0012',
                'user_npk' => '104094',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6198, 'condition' => 'bagus', 'location_id' => 232]]],
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8089, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2023-10-0013',
                'user_npk' => '235253',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6456, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2023-10-0015',
                'user_npk' => '235273',
                'admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8088, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2023-10-0017',
                'user_npk' => '235322',
                'admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5195, 'condition' => 'bagus', 'location_id' => 166]]],
                ],
            ],
            [
                'request_number' => '2023-10-0018',
                'user_npk' => '124330',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5201, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2023-10-0019',
                'user_npk' => '134382',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6481, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2023-10-0020',
                'user_npk' => '235273',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5241, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2023-10-0021',
                'user_npk' => '314018',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Untuk Freeport',
                'start_date' => '2023-10-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => 'Untuk Freeport', 'assets' => [['asset_id' => 6511, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-10-0022',
                'user_npk' => '124295',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Untuk Zona 4',
                'start_date' => '2023-10-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'Untuk Zona 4', 'assets' => [['asset_id' => 8106, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-10-0023',
                'user_npk' => '134390',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 155, 'reasoning' => null, 'assets' => [['asset_id' => 8104, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2023-10-0024',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-31 00:00:00',
                'items' => [
                    ['type_id' => 65, 'model_id' => 482, 'reasoning' => null, 'assets' => [['asset_id' => 8100, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-10-0025',
                'user_npk' => '300317',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8102, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2023-10-0026',
                'user_npk' => '308618',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4115, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2023-10-0027',
                'user_npk' => '314018',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Untuk Freeport',
                'start_date' => '2023-10-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => 'Untuk Freeport', 'assets' => [['asset_id' => 6255, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-11-0001',
                'user_npk' => '110007',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-11-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 7577, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2023-11-0002',
                'user_npk' => '235333',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-11-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8113, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2023-11-0003',
                'user_npk' => '124295',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Untuk Zona 4',
                'start_date' => '2023-11-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'Untuk Zona 4', 'assets' => [['asset_id' => 8107, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8109, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8110, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2023-11-0004',
                'user_npk' => '140134',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Security Graha 1 RE',
                'start_date' => '2023-11-06 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'Security Graha 1 RE', 'assets' => [['asset_id' => 5243, 'condition' => 'bagus', 'location_id' => 95]]],
                ],
            ],
            [
                'request_number' => '2023-11-0005',
                'user_npk' => '606718',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-11-06 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6193, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-01-0001',
                'user_npk' => '144472',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-02 00:00:00',
                'items' => [
                    ['type_id' => 105, 'model_id' => 381, 'reasoning' => null, 'assets' => [['asset_id' => 7997, 'condition' => 'bagus', 'location_id' => 174]]],
                ],
            ],
            [
                'request_number' => '2024-01-0002',
                'user_npk' => '022005',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-21 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 485, 'reasoning' => null, 'assets' => [['asset_id' => 8119, 'condition' => 'bagus', 'location_id' => 154]]],
                ],
            ],
            [
                'request_number' => '2024-01-0003',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-21 00:00:00',
                'items' => [
                    ['type_id' => 55, 'model_id' => 374, 'reasoning' => null, 'assets' => [['asset_id' => 8117, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 86, 'model_id' => 238, 'reasoning' => null, 'assets' => [['asset_id' => 8118, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-01-0004',
                'user_npk' => '124310',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 8123, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-01-0005',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8120, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8122, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-01-0006',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5219, 'condition' => 'bagus', 'location_id' => 104]]],
                ],
            ],
            [
                'request_number' => '2024-01-0007',
                'user_npk' => '073770',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4134, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-01-0008',
                'user_npk' => '023224',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5237, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-01-0009',
                'user_npk' => '032029',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 7582, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2024-01-0010',
                'user_npk' => '033340',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 8037, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-01-0011',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'dm',
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 6426, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'dm', 'assets' => [['asset_id' => 7831, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2024-01-0012',
                'user_npk' => '094077',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 147, 'reasoning' => null, 'assets' => [['asset_id' => 7590, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-01-0013',
                'user_npk' => '104140',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6411, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-01-0014',
                'user_npk' => '114190',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'pc process',
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'pc process', 'assets' => [['asset_id' => 5227, 'condition' => 'bagus', 'location_id' => 176]]],
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6303, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-01-0015',
                'user_npk' => '124293',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5209, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2024-01-0017',
                'user_npk' => '154576',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6525, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2024-01-0023',
                'user_npk' => '194869',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7873, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-01-0025',
                'user_npk' => '215075',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6341, 'condition' => 'bagus', 'location_id' => 176]]],
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7861, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-01-0026',
                'user_npk' => '225160',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6312, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-01-0027',
                'user_npk' => '225168',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 7927, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-01-0028',
                'user_npk' => '303617',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6498, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-01-0029',
                'user_npk' => '033340',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-24 00:00:00',
                'items' => [
                    ['type_id' => 86, 'model_id' => 233, 'reasoning' => null, 'assets' => [['asset_id' => 7941, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-01-0030',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-24 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 484, 'reasoning' => null, 'assets' => [['asset_id' => 7929, 'condition' => 'rusak', 'location_id' => 114], ['asset_id' => 7930, 'condition' => 'rusak', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-01-0031',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-24 00:00:00',
                'items' => [
                    ['type_id' => 55, 'model_id' => 372, 'reasoning' => null, 'assets' => [['asset_id' => 8090, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8091, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8092, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8093, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8094, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8095, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8096, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8097, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8098, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 8099, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-01-0032',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-24 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 487, 'reasoning' => null, 'assets' => [['asset_id' => 8073, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 60, 'model_id' => 409, 'reasoning' => null, 'assets' => [['asset_id' => 8083, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 50, 'model_id' => 103, 'reasoning' => null, 'assets' => [['asset_id' => 8086, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 65, 'model_id' => 482, 'reasoning' => null, 'assets' => [['asset_id' => 8087, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-02-0001',
                'user_npk' => '033031',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 5152, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-02-0002',
                'user_npk' => '104103',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-15 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 488, 'reasoning' => null, 'assets' => [['asset_id' => 8146, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-02-0003',
                'user_npk' => '114236',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-15 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 488, 'reasoning' => null, 'assets' => [['asset_id' => 8145, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-02-0004',
                'user_npk' => '130096',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-15 00:00:00',
                'items' => [
                    ['type_id' => 62, 'model_id' => 425, 'reasoning' => null, 'assets' => [['asset_id' => 8147, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-02-0005',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-28 00:00:00',
                'items' => [
                    ['type_id' => 52, 'model_id' => 172, 'reasoning' => null, 'assets' => [['asset_id' => 8150, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-02-0006',
                'user_npk' => '124272',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-28 00:00:00',
                'items' => [
                    ['type_id' => 62, 'model_id' => 426, 'reasoning' => null, 'assets' => [['asset_id' => 8149, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-02-0007',
                'user_npk' => '235354',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8152, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-02-0008',
                'user_npk' => '235363',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-02-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8151, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-03-0002',
                'user_npk' => '022005',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 8189, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2024-03-0004',
                'user_npk' => '032227',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 8190, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2024-03-0005',
                'user_npk' => '033340',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 57, 'model_id' => 454, 'reasoning' => null, 'assets' => [['asset_id' => 8195, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 57, 'model_id' => 461, 'reasoning' => null, 'assets' => [['asset_id' => 8196, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-03-0006',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4143, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-03-0007',
                'user_npk' => '063679',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5211, 'condition' => 'bagus', 'location_id' => 120]]],
                ],
            ],
            [
                'request_number' => '2024-03-0008',
                'user_npk' => '094062',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6487, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-03-0009',
                'user_npk' => '094077',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6343, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-03-0010',
                'user_npk' => '114191',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 6333, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-03-0011',
                'user_npk' => '114195',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PC Software Compress',
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => 'PC Software Compress', 'assets' => [['asset_id' => 4107, 'condition' => 'bagus', 'location_id' => 140]]],
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5199, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-03-0012',
                'user_npk' => '124303',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6324, 'condition' => 'bagus', 'location_id' => 176]]],
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8153, 'condition' => 'bagus', 'location_id' => 231]]],
                ],
            ],
            [
                'request_number' => '2024-03-0013',
                'user_npk' => '124339',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3655, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-03-0014',
                'user_npk' => '140134',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6218, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-03-0016',
                'user_npk' => '194855',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 155, 'reasoning' => null, 'assets' => [['asset_id' => 8194, 'condition' => 'bagus', 'location_id' => 230]]],
                ],
            ],
            [
                'request_number' => '2024-03-0017',
                'user_npk' => '204983',
                'admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6248, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2024-03-0018',
                'user_npk' => '215050',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5282, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-03-0019',
                'user_npk' => '225145',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6234, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-03-0021',
                'user_npk' => '235287',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6204, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-03-0022',
                'user_npk' => '235309',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3940, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-03-0024',
                'user_npk' => '235350',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5255, 'condition' => 'bagus', 'location_id' => 231], ['asset_id' => 6210, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-03-0025',
                'user_npk' => '235358',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4093, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2024-03-0026',
                'user_npk' => '315118',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6161, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-03-0027',
                'user_npk' => '245368',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6569, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-03-0028',
                'user_npk' => '110014',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8197, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-03-0029',
                'user_npk' => '114219',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8198, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-03-0031',
                'user_npk' => '235335',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7603, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0001',
                'user_npk' => '124278',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 8271, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2024-04-0002',
                'user_npk' => '245365',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7869, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0003',
                'user_npk' => '245376',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-01 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5264, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-04-0004',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PC TRAINING',
                'start_date' => '2024-04-03 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'PC TRAINING', 'assets' => [['asset_id' => 6281, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0006',
                'user_npk' => '245370',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7601, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0008',
                'user_npk' => '194867',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7586, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2024-04-0009',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6566, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0010',
                'user_npk' => '104133',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6236, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0011',
                'user_npk' => '130072',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5239, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0012',
                'user_npk' => '134358',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3653, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0013',
                'user_npk' => '134413',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 174, 'reasoning' => null, 'assets' => [['asset_id' => 3906, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0014',
                'user_npk' => '194767',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6444, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0015',
                'user_npk' => '194768',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6191, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0016',
                'user_npk' => '194891',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6536, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0018',
                'user_npk' => '235281',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7841, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2024-04-0019',
                'user_npk' => '235324',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3800, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0020',
                'user_npk' => '235331',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8101, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0021',
                'user_npk' => '245369',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6389, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0022',
                'user_npk' => '315818',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-16 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 174, 'reasoning' => null, 'assets' => [['asset_id' => 3905, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0023',
                'user_npk' => '144495',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 6379, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2024-04-0024',
                'user_npk' => '184705',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6524, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-04-0025',
                'user_npk' => '205016',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7583, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-04-0026',
                'user_npk' => '215070',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 7878, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2024-04-0027',
                'user_npk' => '235296',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 7854, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-04-0028',
                'user_npk' => '300217',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3649, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0029',
                'user_npk' => '130090',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8064, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-04-0030',
                'user_npk' => '245374',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4092, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-04-0031',
                'user_npk' => '033043',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6479, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0032',
                'user_npk' => '033232',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'WFA Rumah Indra',
                'start_date' => '2024-04-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'WFA Rumah Indra', 'assets' => [['asset_id' => 5247, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-04-0033',
                'user_npk' => '124274',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5270, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-04-0035',
                'user_npk' => '194821',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6442, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-04-0036',
                'user_npk' => '225164',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6206, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-04-0037',
                'user_npk' => '306117',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6458, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-04-0038',
                'user_npk' => '184668',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7822, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2024-04-0039',
                'user_npk' => '194829',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-25 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3652, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-04-0041',
                'user_npk' => '073770',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7858, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-05-0001',
                'user_npk' => '114191',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 5286, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-05-0002',
                'user_npk' => '114195',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6396, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-05-0004',
                'user_npk' => '235280',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 7574, 'condition' => 'bagus', 'location_id' => 224]]],
                ],
            ],
            [
                'request_number' => '2024-05-0005',
                'user_npk' => '235315',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 153, 'reasoning' => null, 'assets' => [['asset_id' => 7851, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-05-0007',
                'user_npk' => '245367',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8199, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-05-0008',
                'user_npk' => '205009',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-21 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3660, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2024-05-0009',
                'user_npk' => '235318',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-21 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6330, 'condition' => 'bagus', 'location_id' => 120]]],
                ],
            ],
            [
                'request_number' => '2024-06-0001',
                'user_npk' => '215050',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-03 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6530, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-06-0002',
                'user_npk' => '235266',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7883, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2024-06-0003',
                'user_npk' => '083914',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 142, 'reasoning' => null, 'assets' => [['asset_id' => 6429, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2024-06-0005',
                'user_npk' => '033043',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7585, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-06-0006',
                'user_npk' => '245390',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-26 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7838, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2024-07-0002',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-07-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8643, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-08-0001',
                'user_npk' => '308818',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-08-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8115, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-08-0002',
                'user_npk' => '245412',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-08-05 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7598, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2024-08-0003',
                'user_npk' => '154576',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-08-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 155, 'reasoning' => null, 'assets' => [['asset_id' => 9475, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2024-08-0004',
                'user_npk' => '235246',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-08-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7828, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-09-0001',
                'user_npk' => '194925',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7600, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-09-0002',
                'user_npk' => '245421',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7606, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-09-0003',
                'user_npk' => '245417',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6560, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-09-0004',
                'user_npk' => '114191',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 489, 'reasoning' => null, 'assets' => [['asset_id' => 10522, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 10523, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-09-0005',
                'user_npk' => '114236',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 489, 'reasoning' => null, 'assets' => [['asset_id' => 10520, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-09-0006',
                'user_npk' => '134376',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10538, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-09-0007',
                'user_npk' => '134460',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10542, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-09-0008',
                'user_npk' => '235246',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10539, 'condition' => 'bagus', 'location_id' => 229]]],
                ],
            ],
            [
                'request_number' => '2024-09-0009',
                'user_npk' => '245406',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10537, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-09-0010',
                'user_npk' => '302616',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-09-24 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 489, 'reasoning' => null, 'assets' => [['asset_id' => 10521, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-10-0002',
                'user_npk' => '194742',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-10-14 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6397, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-10-0003',
                'user_npk' => '245382',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-10-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7862, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-10-0004',
                'user_npk' => '314018',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-10-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 8108, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-11-0001',
                'user_npk' => '124272',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-11-08 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 490, 'reasoning' => null, 'assets' => [['asset_id' => 10565, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-11-0002',
                'user_npk' => '194825',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-11-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10567, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-11-0003',
                'user_npk' => '235352',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-11-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6372, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-12-0001',
                'user_npk' => '083933',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10573, 'condition' => 'bagus', 'location_id' => 165]]],
                ],
            ],
            [
                'request_number' => '2024-12-0002',
                'user_npk' => '094077',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'items' => [
                    ['type_id' => 69, 'model_id' => 491, 'reasoning' => null, 'assets' => [['asset_id' => 10572, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-12-0003',
                'user_npk' => '110018',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 10575, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-12-0004',
                'user_npk' => '194847',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10571, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2024-12-0005',
                'user_npk' => '235350',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10569, 'condition' => 'bagus', 'location_id' => 231]]],
                ],
            ],
            [
                'request_number' => '2024-12-0006',
                'user_npk' => '235352',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10570, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-12-0007',
                'user_npk' => '215050',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-06 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6407, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2024-12-0008',
                'user_npk' => '235329',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6475, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-12-0009',
                'user_npk' => '215090',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4124, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2024-12-0010',
                'user_npk' => '245409',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8079, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-12-0012',
                'user_npk' => '073860',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-11 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6415, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-12-0013',
                'user_npk' => '205005',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 155, 'reasoning' => null, 'assets' => [['asset_id' => 7903, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2024-12-0014',
                'user_npk' => '245409',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 131, 'reasoning' => null, 'assets' => [['asset_id' => 4085, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-12-0015',
                'user_npk' => '245385',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 5284, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2024-12-0017',
                'user_npk' => '245417',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-17 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6399, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2024-12-0018',
                'user_npk' => '023013',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 4103, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2024-12-0019',
                'user_npk' => '073775',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5221, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2024-12-0020',
                'user_npk' => '073865',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5213, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-12-0021',
                'user_npk' => '104153',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 10605, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2024-12-0022',
                'user_npk' => '114236',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 10580, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2024-12-0023',
                'user_npk' => '134367',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5235, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2024-12-0024',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Ginanjar; al Mukafa',
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'Ginanjar', 'assets' => [['asset_id' => 10603, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'al Mukafa', 'assets' => [['asset_id' => 10604, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2024-12-0025',
                'user_npk' => '215071',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6499, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2024-12-0027',
                'user_npk' => '300917',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6189, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2024-12-0028',
                'user_npk' => '235364',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10608, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0001',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7894, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-01-0002',
                'user_npk' => '235356',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10606, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0003',
                'user_npk' => '235361',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10607, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0004',
                'user_npk' => '245375',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10609, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0005',
                'user_npk' => '245383',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10611, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0006',
                'user_npk' => '245441',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10614, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0007',
                'user_npk' => '255476',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6558, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-01-0008',
                'user_npk' => '184678',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-15 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5245, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-01-0009',
                'user_npk' => '235324',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-15 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 10574, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2025-01-0010',
                'user_npk' => '245384',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10612, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2025-01-0012',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 10615, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2025-01-0013',
                'user_npk' => '255488',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6230, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2025-01-0014',
                'user_npk' => '104099',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 4002, 'condition' => 'rusak', 'location_id' => 77]]],
                ],
            ],
            [
                'request_number' => '2025-01-0015',
                'user_npk' => '033019',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-24 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6532, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-01-0016',
                'user_npk' => '104099',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 10635, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-01-0017',
                'user_npk' => '245438',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7926, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-01-0018',
                'user_npk' => '255486',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-30 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6165, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2025-01-0019',
                'user_npk' => '255489',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-30 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6285, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2025-02-0001',
                'user_npk' => '094077',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PC HYSYS',
                'start_date' => '2025-02-07 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'PC HYSYS', 'assets' => [['asset_id' => 5188, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-02-0002',
                'user_npk' => '245464',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7836, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2025-02-0003',
                'user_npk' => '032227',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-11 00:00:00',
                'items' => [
                    ['type_id' => 62, 'model_id' => 427, 'reasoning' => null, 'assets' => [['asset_id' => 10649, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2025-02-0004',
                'user_npk' => '255494',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10650, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-02-0005',
                'user_npk' => '134370',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7594, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-02-0006',
                'user_npk' => '255492',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7827, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2025-02-0007',
                'user_npk' => '255490',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-14 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6220, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2025-02-0008',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Jogja RE 2; Di Jogja RE 2',
                'start_date' => '2025-02-15 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'Jogja RE 2', 'assets' => [['asset_id' => 5205, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 6451, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'Di Jogja RE 2', 'assets' => [['asset_id' => 6175, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 6353, 'condition' => 'bagus', 'location_id' => 215], ['asset_id' => 6401, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-02-0009',
                'user_npk' => '154576',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Digunakan Personil PKL',
                'start_date' => '2025-02-15 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'Digunakan Personil PKL', 'assets' => [['asset_id' => 6293, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2025-02-0010',
                'user_npk' => '114191',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7835, 'condition' => 'bagus', 'location_id' => 120]]],
                ],
            ],
            [
                'request_number' => '2025-02-0011',
                'user_npk' => '134413',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Di Rumah',
                'start_date' => '2025-02-16 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'Di Rumah', 'assets' => [['asset_id' => 6326, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-02-0013',
                'user_npk' => '255491',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 6512, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2025-02-0014',
                'user_npk' => '134362',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10532, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2025-02-0015',
                'user_npk' => '190171',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 6514, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-02-0016',
                'user_npk' => '073833',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-26 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4117, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-02-0017',
                'user_npk' => '194767',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-26 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6265, 'condition' => 'bagus', 'location_id' => 121]]],
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7843, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-02-0018',
                'user_npk' => '063680',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4140, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-02-0019',
                'user_npk' => '114200',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7857, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2025-03-0001',
                'user_npk' => '194889',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-03 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10533, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-03-0002',
                'user_npk' => '255508',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-10 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5266, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2025-03-0003',
                'user_npk' => '194889',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4126, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-03-0004',
                'user_npk' => '124281',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 162, 'reasoning' => null, 'assets' => [['asset_id' => 10707, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-03-0005',
                'user_npk' => '255507',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-18 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8112, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-03-0006',
                'user_npk' => '309018',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-18 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10717, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2025-03-0007',
                'user_npk' => '194786',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10716, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-03-0008',
                'user_npk' => '053507',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-26 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6308, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-04-0001',
                'user_npk' => '255529',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-04-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7849, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2025-04-0002',
                'user_npk' => '305017',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-04-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10744, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-05-0001',
                'user_npk' => '245373',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 4047, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-05-0002',
                'user_npk' => '307018',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10535, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2025-05-0003',
                'user_npk' => '023091',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 624, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0004',
                'user_npk' => '104133',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 635, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0005',
                'user_npk' => '184678',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 619, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0006',
                'user_npk' => '194820',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 626, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0007',
                'user_npk' => '194891',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 625, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0008',
                'user_npk' => '204983',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 564, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0010',
                'user_npk' => '245471SE',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 615, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0011',
                'user_npk' => '300217',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 558, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-05-0012',
                'user_npk' => '073775',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-20 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 236, 'condition' => 'bagus', 'location_id' => 243]]],
                ],
            ],
            [
                'request_number' => '2025-05-0013',
                'user_npk' => '083898',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-20 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 620, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0014',
                'user_npk' => '114175',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-20 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 631, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0015',
                'user_npk' => '154574',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-20 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 637, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0016',
                'user_npk' => '194767',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-20 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 634, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0017',
                'user_npk' => '245417',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-21 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 301, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-05-0018',
                'user_npk' => '255476',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-21 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 276, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-05-0019',
                'user_npk' => '255531',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6263, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2025-05-0020',
                'user_npk' => '053573',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 240, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-05-0021',
                'user_npk' => '073749',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 247, 'reasoning' => null, 'assets' => [['asset_id' => 8817, 'condition' => 'bagus', 'location_id' => 224]]],
                ],
            ],
            [
                'request_number' => '2025-05-0022',
                'user_npk' => '114191',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 569, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0023',
                'user_npk' => '154576',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 130, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2025-05-0024',
                'user_npk' => '205009',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 253, 'reasoning' => null, 'assets' => [['asset_id' => 10754, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-05-0025',
                'user_npk' => '215050',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 247, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2025-05-0026',
                'user_npk' => '225152',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 115, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2025-05-0027',
                'user_npk' => '235280',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 247, 'reasoning' => null, 'assets' => [['asset_id' => 8816, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2025-05-0028',
                'user_npk' => '235325',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 566, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-05-0029',
                'user_npk' => '255529',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 253, 'reasoning' => null, 'assets' => [['asset_id' => 10753, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-05-0030',
                'user_npk' => '255530',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-05-23 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 253, 'reasoning' => null, 'assets' => [['asset_id' => 10752, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-06-0001',
                'user_npk' => '114236',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 359, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0002',
                'user_npk' => '130096',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 361, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0003',
                'user_npk' => '134370',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 307, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0004',
                'user_npk' => '184708',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 352, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0005',
                'user_npk' => '194757',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 242, 'reasoning' => null, 'assets' => [['asset_id' => 364, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0006',
                'user_npk' => '194825',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 356, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0007',
                'user_npk' => '235348',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 354, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0008',
                'user_npk' => '235354',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 351, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0009',
                'user_npk' => '235355',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 355, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0010',
                'user_npk' => '235363',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 272, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0014',
                'user_npk' => '245438',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 362, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0015',
                'user_npk' => '308818',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 350, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0016',
                'user_npk' => '314018',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-04 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 360, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-06-0017',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Di PHR JP',
                'start_date' => '2025-06-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => 'Di PHR JP', 'assets' => [['asset_id' => 11760, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-06-0018',
                'user_npk' => '194778',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 8839, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2025-06-0019',
                'user_npk' => '205002',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-16 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 8909, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2025-06-0022',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PHR JP',
                'start_date' => '2025-06-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => 'PHR JP', 'assets' => [['asset_id' => 11761, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-06-0023',
                'user_npk' => '184697',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-06-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10651, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-07-0001',
                'user_npk' => '114229',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-07-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 6428, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2025-07-0002',
                'user_npk' => '255543',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-07-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7587, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2025-07-0003',
                'user_npk' => '255545',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-07-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8069, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2025-07-0004',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PHR JP',
                'start_date' => '2025-07-21 00:00:00',
                'items' => [
                    ['type_id' => 55, 'model_id' => 374, 'reasoning' => 'PHR JP', 'assets' => [['asset_id' => 11772, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-07-0005',
                'user_npk' => '255544',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-07-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7889, 'condition' => 'bagus', 'location_id' => 230]]],
                ],
            ],
            [
                'request_number' => '2025-08-0001',
                'user_npk' => '194747',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-08-01 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5178, 'condition' => 'bagus', 'location_id' => 139], ['asset_id' => 6540, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 55, 'model_id' => 367, 'reasoning' => null, 'assets' => [['asset_id' => 11773, 'condition' => 'bagus', 'location_id' => 120], ['asset_id' => 11774, 'condition' => 'bagus', 'location_id' => 120]]],
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 11775, 'condition' => 'bagus', 'location_id' => 120]]],
                ],
            ],
            [
                'request_number' => '2025-08-0002',
                'user_npk' => '114200',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-08-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4121, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-08-0003',
                'user_npk' => '245461',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-08-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 164, 'reasoning' => null, 'assets' => [['asset_id' => 11776, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2025-08-0004',
                'user_npk' => '255562',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-08-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8103, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2025-08-0005',
                'user_npk' => '255559',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-08-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7874, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-08-0006',
                'user_npk' => '083913',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-08-29 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 11777, 'condition' => 'bagus', 'location_id' => 232]]],
                    ['type_id' => 55, 'model_id' => 367, 'reasoning' => null, 'assets' => [['asset_id' => 11778, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-09-0001',
                'user_npk' => '114191',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'FREEPORT',
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 163, 'reasoning' => 'FREEPORT', 'assets' => [['asset_id' => 10762, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-09-0002',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PHR JP',
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => 'PHR JP', 'assets' => [['asset_id' => 7839, 'condition' => 'bagus', 'location_id' => 215]]],
                    ['type_id' => 55, 'model_id' => 374, 'reasoning' => 'PHR JP', 'assets' => [['asset_id' => 10761, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-09-0003',
                'user_npk' => '194778',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10531, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2025-09-0004',
                'user_npk' => '245413',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7846, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2025-09-0005',
                'user_npk' => '245425',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => null, 'assets' => [['asset_id' => 10536, 'condition' => 'bagus', 'location_id' => 230]]],
                ],
            ],
            [
                'request_number' => '2025-09-0006',
                'user_npk' => '255475',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7897, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2025-09-0007',
                'user_npk' => '255508',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 10566, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2025-09-0008',
                'user_npk' => '255513',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7868, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2025-10-0001',
                'user_npk' => '255577',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 131, 'reasoning' => null, 'assets' => [['asset_id' => 4089, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2025-10-0002',
                'user_npk' => '114195',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10718, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-10-0003',
                'user_npk' => '184679',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6516, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-10-0004',
                'user_npk' => '225160',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6420, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-10-0005',
                'user_npk' => '225173',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6228, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-10-0006',
                'user_npk' => '245402',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 6378, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-10-0007',
                'user_npk' => '255481',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4123, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-10-0008',
                'user_npk' => '255500FI',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'FREEPORT',
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => 'FREEPORT', 'assets' => [['asset_id' => 11781, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-10-0009',
                'user_npk' => '255569',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7842, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2025-10-0010',
                'user_npk' => '255573FI',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'FREEPORT',
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 154, 'reasoning' => 'FREEPORT', 'assets' => [['asset_id' => 11780, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2025-10-0011',
                'user_npk' => '255580',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8116, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-10-0012',
                'user_npk' => '255571',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-21 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6275, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2025-10-0013',
                'user_npk' => '255581',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-21 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5280, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2025-10-0014',
                'user_npk' => '225168',
                'admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-10-31 00:00:00',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 2212, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2025-12-0002',
                'user_npk' => '023013',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-12-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 10600, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-01-0003',
                'user_npk' => '205009',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-12 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 11864, 'condition' => 'bagus', 'location_id' => 121]]],
                    ['type_id' => 55, 'model_id' => 373, 'reasoning' => null, 'assets' => [['asset_id' => 11865, 'condition' => 'bagus', 'location_id' => 121], ['asset_id' => 11866, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-01-0004',
                'user_npk' => '235287',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-13 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 11855, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-01-0005',
                'user_npk' => '245423',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7895, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0006',
                'user_npk' => '255578',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4113, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0007',
                'user_npk' => '245423',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6262, 'condition' => 'bagus', 'location_id' => 222]]],
                ],
            ],
            [
                'request_number' => '2026-01-0008',
                'user_npk' => '020036',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 254, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 1184, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0009',
                'user_npk' => '033340',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 238, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1366, 'condition' => 'bagus', 'location_id' => 223], ['asset_id' => 1855, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 2, 'model_id' => 302, 'reasoning' => null, 'assets' => [['asset_id' => 8707, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0010',
                'user_npk' => '053573',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 302, 'reasoning' => null, 'assets' => [['asset_id' => 8704, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0011',
                'user_npk' => '124278',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 8974, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-01-0012',
                'user_npk' => '130090',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 250, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 2, 'model_id' => 302, 'reasoning' => null, 'assets' => [['asset_id' => 8701, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0013',
                'user_npk' => '144472',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1555, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0014',
                'user_npk' => '194757',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10527, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0015',
                'user_npk' => '194889',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 8989, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-01-0016',
                'user_npk' => '215050',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 302, 'reasoning' => null, 'assets' => [['asset_id' => 8703, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0017',
                'user_npk' => '215078',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 8990, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-01-0018',
                'user_npk' => '225154',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 304, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1675, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0019',
                'user_npk' => '225163',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 8994, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-01-0020',
                'user_npk' => '235315',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 334, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0021',
                'user_npk' => '235361',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 302, 'reasoning' => null, 'assets' => [['asset_id' => 8706, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0022',
                'user_npk' => '245417',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 929, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1702, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0023',
                'user_npk' => '255521',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10743, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2026-01-0024',
                'user_npk' => '255562',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 8992, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-01-0025',
                'user_npk' => '255578',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 1191, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0026',
                'user_npk' => '300317',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 148, 'reasoning' => null, 'assets' => [['asset_id' => 10741, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-01-0027',
                'user_npk' => '306117',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 3, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0028',
                'user_npk' => '606718',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-19 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 1, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 1183, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1350, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-01-0029',
                'user_npk' => '134362',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10541, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-01-0030',
                'user_npk' => '245365',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-21 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 255, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-01-0031',
                'user_npk' => '255587',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 10583, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-01-0032',
                'user_npk' => '022020',
                'admin_npk' => '140133',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-26 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 289, 'reasoning' => null, 'assets' => [['asset_id' => 8969, 'condition' => 'bagus', 'location_id' => 137]]],
                    ['type_id' => 4, 'model_id' => 279, 'reasoning' => null, 'assets' => [['asset_id' => 8980, 'condition' => 'bagus', 'location_id' => 137]]],
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 9006, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-01-0033',
                'user_npk' => '032029',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-26 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 297, 'reasoning' => null, 'assets' => [['asset_id' => 8977, 'condition' => 'bagus', 'location_id' => 246]]],
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 9004, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-01-0034',
                'user_npk' => '114229',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-26 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 8997, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-01-0035',
                'user_npk' => '134408',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-26 00:00:00',
                'items' => [
                    ['type_id' => 2, 'model_id' => 297, 'reasoning' => null, 'assets' => [['asset_id' => 8975, 'condition' => 'bagus', 'location_id' => 174]]],
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 8995, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-01-0036',
                'user_npk' => '300317',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-26 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 241, 'reasoning' => null, 'assets' => [['asset_id' => 9005, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-01-0037',
                'user_npk' => '7921166',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-01-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 155, 'reasoning' => null, 'assets' => [['asset_id' => 11876, 'condition' => 'bagus', 'location_id' => 155]]],
                ],
            ],
            [
                'request_number' => '2026-02-0004',
                'user_npk' => '140133',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6391, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-02-0005',
                'user_npk' => '225171',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-09 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 10593, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-02-0006',
                'user_npk' => '245386',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6518, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 10582, 'condition' => 'bagus', 'location_id' => 120]]],
                ],
            ],
            [
                'request_number' => '2026-02-0007',
                'user_npk' => '032029',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 146, 'reasoning' => null, 'assets' => [['asset_id' => 11890, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-02-0008',
                'user_npk' => '235309',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 10646, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-02-0010',
                'user_npk' => '245438',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-23 00:00:00',
                'items' => [
                    ['type_id' => 60, 'model_id' => 410, 'reasoning' => null, 'assets' => [['asset_id' => 8105, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-02-0011',
                'user_npk' => '255522',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 10760, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-02-0012',
                'user_npk' => '255480',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-26 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8060, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-03-0002',
                'user_npk' => '104103',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 10648, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-03-0003',
                'user_npk' => '255514',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8062, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2026-03-0004',
                'user_npk' => '073770',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-05 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8044, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-03-0005',
                'user_npk' => '124330',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8045, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-03-0006',
                'user_npk' => '315118',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8076, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-03-0007',
                'user_npk' => '134358',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-12 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8049, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-03-0008',
                'user_npk' => '114175',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8051, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-03-0009',
                'user_npk' => '130072',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-13 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 10644, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-03-0010',
                'user_npk' => '073775',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-17 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 251, 'reasoning' => null, 'assets' => [['asset_id' => 11927, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-04-0003',
                'user_npk' => '255585',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8040, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-04-0004',
                'user_npk' => '063706',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6267, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-04-0005',
                'user_npk' => '265610',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8050, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-04-0006',
                'user_npk' => '255592',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-24 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8059, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-04-0007',
                'user_npk' => '255495',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Asset Di Freeport',
                'start_date' => '2026-04-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => 'Asset Di Freeport', 'assets' => [['asset_id' => 5155, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-04-0008',
                'user_npk' => '255585',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-27 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7837, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2026-04-0009',
                'user_npk' => '083913',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6491, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-04-0011',
                'user_npk' => '255486',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8052, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-04-0012',
                'user_npk' => '255488',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4099, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8053, 'condition' => 'bagus', 'location_id' => 245], ['asset_id' => 10643, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-04-0013',
                'user_npk' => '265603',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6477, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-04-0014',
                'user_npk' => '265609',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6289, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-04-0015',
                'user_npk' => '265611',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 6310, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-04-0016',
                'user_npk' => '265612',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6179, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-04-0017',
                'user_npk' => '265623',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5191, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-04-0018',
                'user_npk' => '265625',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6226, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-04-0019',
                'user_npk' => '265626',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-28 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6171, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-04-0020',
                'user_npk' => '255495',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-04-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 7939, 'condition' => 'bagus', 'location_id' => 243]]],
                ],
            ],
            [
                'request_number' => '2026-05-0003',
                'user_npk' => '255583',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-04 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8191, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-05-0004',
                'user_npk' => '245376',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-05 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8041, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-05-0005',
                'user_npk' => '265630',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-05 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 159, 'reasoning' => null, 'assets' => [['asset_id' => 8111, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-05-0006',
                'user_npk' => '023058',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 11945, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-05-0007',
                'user_npk' => '225154',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-11 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 7877, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 165, 'reasoning' => null, 'assets' => [['asset_id' => 11947, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-05-0008',
                'user_npk' => '033232',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-18 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6517, 'condition' => 'bagus', 'location_id' => 221]]],
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8065, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-05-0009',
                'user_npk' => '235330',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-18 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4142, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7844, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2026-05-0010',
                'user_npk' => '245374',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-19 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10528, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-05-0011',
                'user_npk' => '104136',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8121, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 11950, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-05-0012',
                'user_npk' => '124293',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7884, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 11952, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2026-05-0013',
                'user_npk' => '130096',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7602, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 11951, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-05-0014',
                'user_npk' => '205002',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 11946, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2026-05-0015',
                'user_npk' => '235264',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 163, 'reasoning' => null, 'assets' => [['asset_id' => 10763, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2026-05-0018',
                'user_npk' => '134391',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10524, 'condition' => 'bagus', 'location_id' => 139]]],
                ],
            ],
            [
                'request_number' => '2026-07-0003',
                'user_npk' => '255537',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-07-03 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6526, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10534, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2026-07-0004',
                'user_npk' => '265641',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-07-03 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4101, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
            [
                'request_number' => '2026-07-0006',
                'user_npk' => '020036',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-07-15 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 251, 'reasoning' => null, 'assets' => [['asset_id' => 11982, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-07-0007',
                'user_npk' => '245385',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-07-15 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 251, 'reasoning' => null, 'assets' => [['asset_id' => 11973, 'condition' => 'bagus', 'location_id' => 121], ['asset_id' => 11974, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-07-0008',
                'user_npk' => '265656',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-07-27 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6187, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2026-08-0004',
                'user_npk' => '184708',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-06 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 12016, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-08-0005',
                'user_npk' => '023224',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-07 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6202, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-08-0006',
                'user_npk' => '194821',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6568, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10540, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-08-0007',
                'user_npk' => '265664',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-11 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6301, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2026-08-0008',
                'user_npk' => '134370',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'Lokasi FREEPORT',
                'start_date' => '2026-08-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 149, 'reasoning' => 'Lokasi FREEPORT', 'assets' => [['asset_id' => 12017, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-08-0009',
                'user_npk' => '194768',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 10590, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-08-0010',
                'user_npk' => '265660',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 6380, 'condition' => 'bagus', 'location_id' => 230]]],
                ],
            ],
            [
                'request_number' => '2026-08-0011',
                'user_npk' => '265663',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7856, 'condition' => 'bagus', 'location_id' => 175]]],
                ],
            ],
            [
                'request_number' => '2026-08-0012',
                'user_npk' => '265665',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7886, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-08-0013',
                'user_npk' => '114220',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 149, 'reasoning' => null, 'assets' => [['asset_id' => 12019, 'condition' => 'bagus', 'location_id' => 245]]],
                ],
            ],
            [
                'request_number' => '2026-08-0014',
                'user_npk' => '194786',
                'admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => 'MAGANG PIPING',
                'start_date' => '2026-08-20 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'MAGANG PIPING', 'assets' => [['asset_id' => 6495, 'condition' => 'bagus', 'location_id' => 114]]],
                ],
            ],
            [
                'request_number' => '2026-08-0015',
                'user_npk' => '225171',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-20 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 4070, 'condition' => 'bagus', 'location_id' => 223]]],
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6388, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2026-08-0016',
                'user_npk' => '063675',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-31 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 12018, 'condition' => 'bagus', 'location_id' => 136]]],
                ],
            ],
            [
                'request_number' => '2026-08-0017',
                'user_npk' => '083898',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-08-31 00:00:00',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3648, 'condition' => 'rusak', 'location_id' => 77]]],
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 12020, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-09-0003',
                'user_npk' => '265629',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10525, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-09-0004',
                'user_npk' => '265666',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6418, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2026-09-0005',
                'user_npk' => '300917',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10610, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2026-09-0006',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-08 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 103, 'reasoning' => null, 'assets' => [['asset_id' => 8085, 'condition' => 'bagus', 'location_id' => 229]]],
                ],
            ],
            [
                'request_number' => '2026-09-0007',
                'user_npk' => '235358',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7855, 'condition' => 'bagus', 'location_id' => 225]]],
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 7876, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2026-09-0008',
                'user_npk' => '265655',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 12022, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2026-09-0009',
                'user_npk' => '265667',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-08 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6287, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-09-0010',
                'user_npk' => '104140',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-10 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 103, 'reasoning' => null, 'assets' => [['asset_id' => 8084, 'condition' => 'bagus', 'location_id' => 154]]],
                ],
            ],
            [
                'request_number' => '2026-09-0011',
                'user_npk' => '073866',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7829, 'condition' => 'bagus', 'location_id' => 117]]],
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 12021, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-09-0012',
                'user_npk' => '235306',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-14 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10529, 'condition' => 'bagus', 'location_id' => 223]]],
                ],
            ],
            [
                'request_number' => '2026-09-0013',
                'user_npk' => '235278',
                'admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-18 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8061, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-09-0014',
                'user_npk' => '265640',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-18 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 165, 'reasoning' => null, 'assets' => [['asset_id' => 12037, 'condition' => 'bagus', 'location_id' => 231]]],
                ],
            ],
            [
                'request_number' => '2026-09-0015',
                'user_npk' => '265664',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-21 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 12023, 'condition' => 'bagus', 'location_id' => 242]]],
                ],
            ],
            [
                'request_number' => '2026-09-0016',
                'user_npk' => '265639',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-23 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 12038, 'condition' => 'bagus', 'location_id' => 231]]],
                ],
            ],
            [
                'request_number' => '2026-09-0017',
                'user_npk' => '245409',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-28 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7919, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-09-0018',
                'user_npk' => '235355',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 11861, 'condition' => 'bagus', 'location_id' => 117]]],
                ],
            ],
            [
                'request_number' => '2026-09-0019',
                'user_npk' => '255598',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-29 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 131, 'reasoning' => null, 'assets' => [['asset_id' => 6377, 'condition' => 'bagus', 'location_id' => 153]]],
                ],
            ],
            [
                'request_number' => '2026-10-0007',
                'user_npk' => '265626',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 132, 'reasoning' => null, 'assets' => [['asset_id' => 4106, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-10-0008',
                'user_npk' => '265658',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 10584, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-10-0009',
                'user_npk' => '235303',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 12055, 'condition' => 'bagus', 'location_id' => 236]]],
                ],
            ],
            [
                'request_number' => '2026-10-0010',
                'user_npk' => '265636',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-08 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10530, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-10-0011',
                'user_npk' => '194768',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-15 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 251, 'reasoning' => null, 'assets' => [['asset_id' => 12027, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-10-0012',
                'user_npk' => '194711',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 161, 'reasoning' => null, 'assets' => [['asset_id' => 10526, 'condition' => 'bagus', 'location_id' => 215]]],
                ],
            ],
            [
                'request_number' => '2026-10-0013',
                'user_npk' => '265671',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-16 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7887, 'condition' => 'bagus', 'location_id' => 229]]],
                ],
            ],
            [
                'request_number' => '2026-10-0014',
                'user_npk' => '255490',
                'admin_npk' => '255578',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-26 00:00:00',
                'items' => [
                    ['type_id' => 1, 'model_id' => 242, 'reasoning' => null, 'assets' => [['asset_id' => 8864, 'condition' => 'bagus', 'location_id' => 121]]],
                ],
            ],
            [
                'request_number' => '2026-10-0015',
                'user_npk' => '094081',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 12056, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-10-0016',
                'user_npk' => '124264',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 12072, 'condition' => 'bagus', 'location_id' => 137]]],
                ],
            ],
            [
                'request_number' => '2026-10-0017',
                'user_npk' => '194925',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6383, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-10-0018',
                'user_npk' => '235253',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7905, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-10-0019',
                'user_npk' => '265668',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-10-30 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7833, 'condition' => 'bagus', 'location_id' => 232]]],
                ],
            ],
            [
                'request_number' => '2026-11-0007',
                'user_npk' => '104103',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-11-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 12073, 'condition' => 'bagus', 'location_id' => 140]]],
                ],
            ],
            [
                'request_number' => '2026-11-0008',
                'user_npk' => '245368',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-11-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 12074, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-11-0009',
                'user_npk' => '255543',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-11-17 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 12075, 'condition' => 'bagus', 'location_id' => 221]]],
                ],
            ],
            [
                'request_number' => '2026-12-0001',
                'user_npk' => '094077',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-12-01 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 140, 'reasoning' => null, 'assets' => [['asset_id' => 12069, 'condition' => 'bagus', 'location_id' => 176]]],
                ],
            ],
            [
                'request_number' => '2026-12-0002',
                'user_npk' => '245365',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-12-02 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 12105, 'condition' => 'bagus', 'location_id' => 138]]],
                ],
            ],
            [
                'request_number' => '2026-12-0003',
                'user_npk' => '235292',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-12-07 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 12106, 'condition' => 'bagus', 'location_id' => 225]]],
                ],
            ],
            [
                'request_number' => '2026-12-0004',
                'user_npk' => '302417',
                'admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-12-10 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 12107, 'condition' => 'bagus', 'location_id' => 115]]],
                ],
            ],
        ];

        $employeeRows = DB::connection('user_hris')
            ->table('hrd_employee')
            ->select(['id', 'employee_id', 'employee_name', 'orgchart_id', 'active'])
            ->orderByDesc('active')
            ->orderBy('id')
            ->get();

        $employeesByNpk = [];
        foreach ($employeeRows as $emp) {
            $npk = trim((string) ($emp->employee_id ?? ''));
            if ($npk !== '' && !isset($employeesByNpk[$npk])) {
                $employeesByNpk[$npk] = $emp;
            }
        }

        $fallbackAdmin = null;
        foreach (['225164', '053573', '255578', '130090', '306117'] as $candidateNpk) {
            if (isset($employeesByNpk[$candidateNpk])) {
                $fallbackAdmin = $employeesByNpk[$candidateNpk];
                break;
            }
        }
        if ($fallbackAdmin === null && !empty($employeeRows)) {
            $fallbackAdmin = $employeeRows->first();
        }

        $existingReqNumbers = [];
        $monthSeq = [];
        foreach (DB::table('requests')->pluck('request_number') as $rn) {
            $rnStr = (string) $rn;
            $existingReqNumbers[$rnStr] = true;
            if (preg_match('/^(\d{4}-\d{2}-)(\d+)$/', $rnStr, $matches)) {
                $prefix = $matches[1];
                $seqVal = (int) $matches[2];
                if ($seqVal > ($monthSeq[$prefix] ?? 0)) {
                    $monthSeq[$prefix] = $seqVal;
                }
            }
        }

        $activeFulfilledAssets = [];
        foreach (
            DB::table('request_fulfillments')
                ->whereNull('return_id')
                ->whereNull('opname_transfer_from_at')
                ->whereNotNull('asset_id')
                ->pluck('asset_id') as $aid
        ) {
            $activeFulfilledAssets[(int) $aid] = true;
        }

        $existingAssets = [];
        foreach (DB::table('assets')->pluck('id') as $aid) {
            $existingAssets[(int) $aid] = true;
        }

        $seededRequests = 0;
        $seededAssets = 0;
        $skippedAlreadyActive = 0;
        $skippedMissingUser = 0;
        $skippedInactiveUser = 0;
        $nullOrgCount = 0;
        $reassignedNumberCount = 0;

        DB::transaction(function () use (
            $records,
            $employeesByNpk,
            $fallbackAdmin,
            &$existingReqNumbers,
            &$monthSeq,
            &$activeFulfilledAssets,
            $existingAssets,
            &$seededRequests,
            &$seededAssets,
            &$skippedAlreadyActive,
            &$skippedMissingUser,
            &$skippedInactiveUser,
            &$nullOrgCount,
            &$reassignedNumberCount
        ) {
            $adminConfirmBatch = [];
            $statusLogBatch = [];
            $lifecycleBatch = [];

            foreach ($records as $req) {
                $filteredItems = [];
                foreach ($req['items'] as $item) {
                    $filteredAssets = [];
                    foreach ($item['assets'] as $assetInfo) {
                        $aid = (int) $assetInfo['asset_id'];
                        if (!isset($existingAssets[$aid]) || isset($activeFulfilledAssets[$aid])) {
                            $skippedAlreadyActive++;
                            continue;
                        }
                        $filteredAssets[] = $assetInfo;
                    }
                    if (!empty($filteredAssets)) {
                        $filteredItems[] = [
                            'type_id' => $item['type_id'],
                            'model_id' => $item['model_id'],
                            'reasoning' => $item['reasoning'],
                            'assets' => $filteredAssets,
                        ];
                    }
                }

                if (empty($filteredItems)) {
                    continue;
                }

                $assignee = $employeesByNpk[$req['user_npk']] ?? null;
                if ($assignee === null) {
                    $skippedMissingUser++;
                    $this->command?->warn("ActualActiveRequestSeeder: Skipping {$req['request_number']} - employee_id {$req['user_npk']} not found in USER_HRIS.hrd_employee.");
                    continue;
                }
                if ((int) ($assignee->active ?? 0) !== 1) {
                    $skippedInactiveUser++;
                    $this->command?->warn("ActualActiveRequestSeeder: Skipping {$req['request_number']} - employee_id {$req['user_npk']} is inactive (active != 1) in USER_HRIS.hrd_employee.");
                    continue;
                }

                $userId = (int) $assignee->id;
                $userName = trim((string) ($assignee->employee_name ?? '-')) ?: '-';
                $orgId = $assignee->orgchart_id !== null ? (int) $assignee->orgchart_id : null;
                if ($orgId === null) {
                    $nullOrgCount++;
                }

                $adminEmp = $employeesByNpk[$req['admin_npk']] ?? $fallbackAdmin;
                $adminId = $adminEmp !== null ? (int) $adminEmp->id : $userId;

                $requestNumber = $req['request_number'];
                if (isset($existingReqNumbers[$requestNumber])) {
                    $lastDash = strrpos($requestNumber, '-');
                    $prefix = $lastDash !== false ? substr($requestNumber, 0, $lastDash + 1) : substr($requestNumber, 0, 8);
                    $seq = ($monthSeq[$prefix] ?? 0) + 1;
                    while (isset($existingReqNumbers[$prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT)])) {
                        $seq++;
                    }
                    $monthSeq[$prefix] = $seq;
                    $requestNumber = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                    $reassignedNumberCount++;
                }
                $existingReqNumbers[$requestNumber] = true;

                $startDate = $req['start_date'];
                $isSt = $req['req_type'] === 'st';
                $newAssetStatus = $isSt ? 'dipinjam_st' : 'di_assign_lt';
                $lifecycleActionType = $isSt ? 'peminjaman' : 'assignment';
                $actionTypeLabel = $isSt ? 'Peminjaman (ST)' : 'Assignment (LT)';
                $defaultNote = $isSt
                    ? 'Peminjaman manual (ST) dikonfirmasi oleh Admin'
                    : 'Assignment manual (LT) dikonfirmasi oleh Admin';
                $confirmNote = $req['reasoning'] ?? $defaultNote;

                $requestId = DB::table('requests')->insertGetId([
                    'uuid' => (string) Str::uuid7(),
                    'request_number' => $requestNumber,
                    'user_id' => $userId,
                    'approver_id' => null,
                    'utilization' => 'corporate',
                    'org_id' => $orgId,
                    'project_id' => null,
                    'reasoning' => $req['reasoning'],
                    'form_url' => null,
                    'status' => 'borrow',
                    'origin' => 'manual',
                    'opname_id' => null,
                    'created_at' => $startDate,
                    'updated_at' => $startDate,
                ]);

                foreach ($filteredItems as $item) {
                    $requestItemId = DB::table('request_items')->insertGetId([
                        'request_id' => $requestId,
                        'type_id' => $item['type_id'],
                        'model_id' => $item['model_id'],
                        'quantity_requested' => count($item['assets']),
                        'start_date' => $startDate,
                        'end_date' => null,
                        'reasoning' => $item['reasoning'],
                        'status' => 'fulfilled',
                        'created_at' => $startDate,
                        'updated_at' => $startDate,
                    ]);

                    $effectiveReasoning = $item['reasoning'] ?? $req['reasoning'];
                    $catatanPart = !empty($effectiveReasoning)
                        ? ' Catatan: ' . rtrim((string) $effectiveReasoning, '.') . '.'
                        : '';
                    $lifecycleNote = "{$actionTypeLabel} {$requestNumber} untuk {$userName} ({$req['user_npk']}).{$catatanPart}";

                    foreach ($item['assets'] as $assetInfo) {
                        $assetId = (int) $assetInfo['asset_id'];

                        $fulfillmentId = DB::table('request_fulfillments')->insertGetId([
                            'request_item_id' => $requestItemId,
                            'asset_id' => $assetId,
                            'lot_id' => null,
                            'handover_id' => null,
                            'opname_transfer_to_at' => null,
                            'return_id' => null,
                            'opname_transfer_from_at' => null,
                            'quantity_fulfilled' => 1,
                            'assigned_at' => $startDate,
                            'created_at' => $startDate,
                            'updated_at' => $startDate,
                        ]);

                        DB::table('asset_lifecycles')
                            ->where('asset_id', $assetId)
                            ->whereNull('end_date')
                            ->update(['end_date' => $startDate]);

                        $lifecycleBatch[] = [
                            'asset_id' => $assetId,
                            'request_id' => $requestId,
                            'fulfillment_id' => $fulfillmentId,
                            'action_type' => $lifecycleActionType,
                            'status' => $newAssetStatus,
                            'condition' => $assetInfo['condition'],
                            'location_id' => $assetInfo['location_id'],
                            'start_date' => $startDate,
                            'end_date' => null,
                            'actor_id' => $userId,
                            'note' => $lifecycleNote,
                            'previous_state' => json_encode(['status' => 'tersedia'], JSON_UNESCAPED_UNICODE),
                            'new_state' => json_encode([
                                'status' => $newAssetStatus,
                                'borrower_id' => $userId,
                                'request_number' => $requestNumber,
                            ], JSON_UNESCAPED_UNICODE),
                        ];

                        $activeFulfilledAssets[$assetId] = true;
                        $seededAssets++;
                    }
                }

                $adminConfirmBatch[] = [
                    'request_id' => $requestId,
                    'admin_id' => $adminId,
                    'action' => 'confirm',
                    'note' => $confirmNote,
                    'decided_at' => $startDate,
                    'created_at' => $startDate,
                    'updated_at' => $startDate,
                ];

                $statusLogBatch[] = [
                    'request_id' => $requestId,
                    'status_from' => 'draft',
                    'status_to' => 'borrow',
                    'changed_by' => $adminId,
                    'note' => $confirmNote,
                    'created_at' => $startDate,
                ];

                $seededRequests++;
            }

            foreach (array_chunk($adminConfirmBatch, 100) as $chunk) {
                DB::table('request_admin_confirmations')->insert($chunk);
            }

            foreach (array_chunk($statusLogBatch, 100) as $chunk) {
                DB::table('request_status_logs')->insert($chunk);
            }

            foreach (array_chunk($lifecycleBatch, 100) as $chunk) {
                DB::table('asset_lifecycles')->insert($chunk);
            }
        });

        $this->command?->info("ActualActiveRequestSeeder: Seeded {$seededRequests} request(s) covering {$seededAssets} asset(s).");
        if ($skippedAlreadyActive > 0) {
            $this->command?->info("ActualActiveRequestSeeder: Skipped {$skippedAlreadyActive} already-active/missing asset(s).");
        }
        if ($skippedMissingUser > 0) {
            $this->command?->warn("ActualActiveRequestSeeder: Skipped {$skippedMissingUser} request(s) due to missing USER_HRIS employee.");
        }
        if ($skippedInactiveUser > 0) {
            $this->command?->warn("ActualActiveRequestSeeder: Skipped {$skippedInactiveUser} request(s) due to inactive USER_HRIS employee (active != 1).");
        }
        if ($nullOrgCount > 0) {
            $this->command?->warn("ActualActiveRequestSeeder: {$nullOrgCount} seeded request(s) have null org_id (employee orgchart_id is null in USER_HRIS).");
        }
        if ($reassignedNumberCount > 0) {
            $this->command?->warn("ActualActiveRequestSeeder: Reassigned {$reassignedNumberCount} request_number(s) to avoid collision with existing requests.");
        }
    }
}
