<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ActualHistoricalRequestSeeder extends Seeder
{
    /**
     * Run the migrated historical (already returned) Assignment (LT) and Borrowing (ST) request seeds from AMS.
     * Total requests: 188 (357 historical fulfillments)
     */
    public function run(): void
    {
        $records = [
            [
                'request_number' => '2018-03-0001',
                'user_npk' => '022001',
                'admin_npk' => '053573',
                'return_admin_npk' => '302716',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-03-27 00:00:00',
                'return_date' => '2018-03-27 13:53:58',
                'items' => [
                    ['type_id' => 52, 'model_id' => 171, 'reasoning' => null, 'assets' => [['asset_id' => 4004, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2018-03-27 00:00:00', 'return_at' => '2018-03-27 13:53:58']]],
                ],
            ],
            [
                'request_number' => '2018-04-0001',
                'user_npk' => '020036',
                'admin_npk' => '225164',
                'return_admin_npk' => '302716',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2018-04-16 00:00:00',
                'return_date' => '2018-04-16 15:18:49',
                'items' => [
                    ['type_id' => 51, 'model_id' => 121, 'reasoning' => null, 'assets' => [['asset_id' => 4046, 'condition' => 'bagus', 'location_id' => 230, 'assigned_at' => '2018-04-16 00:00:00', 'return_at' => '2018-04-16 15:18:49']]],
                ],
            ],
            [
                'request_number' => '2019-02-0045',
                'user_npk' => '033232',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 14:20:35',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4138, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 14:20:35']]],
                ],
            ],
            [
                'request_number' => '2019-02-0046',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Process All',
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 15:09:27',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => 'Process All', 'assets' => [['asset_id' => 3736, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 15:09:27']]],
                ],
            ],
            [
                'request_number' => '2019-02-0047',
                'user_npk' => '104160',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 14:03:30',
                'items' => [
                    ['type_id' => 50, 'model_id' => 110, 'reasoning' => null, 'assets' => [['asset_id' => 3767, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 14:03:30']]],
                ],
            ],
            [
                'request_number' => '2019-02-0048',
                'user_npk' => '124274',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 09:56:24',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5266, 'condition' => 'bagus', 'location_id' => 225, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 09:56:24']]],
                ],
            ],
            [
                'request_number' => '2019-02-0049',
                'user_npk' => '124303',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 14:55:26',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5188, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 14:55:26']]],
                ],
            ],
            [
                'request_number' => '2019-02-0050',
                'user_npk' => '134382',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 11:10:54',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4107, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 11:10:54']]],
                ],
            ],
            [
                'request_number' => '2019-02-0051',
                'user_npk' => '134417',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 14:10:48',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3651, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 14:10:48']]],
                ],
            ],
            [
                'request_number' => '2019-02-0052',
                'user_npk' => '164610',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 14:26:13',
                'items' => [
                    ['type_id' => 50, 'model_id' => 110, 'reasoning' => null, 'assets' => [['asset_id' => 3748, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 14:26:13']]],
                ],
            ],
            [
                'request_number' => '2019-02-0053',
                'user_npk' => '164610',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 14:26:17',
                'items' => [
                    ['type_id' => 50, 'model_id' => 110, 'reasoning' => null, 'assets' => [['asset_id' => 3748, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 14:26:17']]],
                ],
            ],
            [
                'request_number' => '2019-02-0054',
                'user_npk' => '184655',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 09:50:37',
                'items' => [
                    ['type_id' => 50, 'model_id' => 110, 'reasoning' => null, 'assets' => [['asset_id' => 3768, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 09:50:37']]],
                ],
            ],
            [
                'request_number' => '2019-02-0055',
                'user_npk' => '184656',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 12:58:34',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5188, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 12:58:34']]],
                ],
            ],
            [
                'request_number' => '2019-02-0056',
                'user_npk' => '184669',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 15:05:18',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5188, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 15:05:18']]],
                ],
            ],
            [
                'request_number' => '2019-02-0057',
                'user_npk' => '184672',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 10:03:42',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3936, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 10:03:42']]],
                ],
            ],
            [
                'request_number' => '2019-02-0058',
                'user_npk' => '184689',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 13:26:09',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5280, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 13:26:09']]],
                ],
            ],
            [
                'request_number' => '2019-02-0059',
                'user_npk' => '300917',
                'admin_npk' => '306117',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 11:12:54',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5195, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 11:12:54']]],
                ],
            ],
            [
                'request_number' => '2019-02-0060',
                'user_npk' => '300917',
                'admin_npk' => '306117',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 11:13:13',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5195, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 11:13:13']]],
                ],
            ],
            [
                'request_number' => '2019-02-0061',
                'user_npk' => '300917',
                'admin_npk' => '306117',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 11:13:59',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5195, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 11:13:59']]],
                ],
            ],
            [
                'request_number' => '2019-02-0062',
                'user_npk' => '308818',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 13:02:38',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3392, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 13:02:38']]],
                ],
            ],
            [
                'request_number' => '2019-02-0063',
                'user_npk' => '313418',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 13:28:19',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5205, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 13:28:19']]],
                ],
            ],
            [
                'request_number' => '2019-02-0064',
                'user_npk' => '314518',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 13:39:03',
                'items' => [
                    ['type_id' => 50, 'model_id' => 101, 'reasoning' => null, 'assets' => [['asset_id' => 3466, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 13:39:03']]],
                ],
            ],
            [
                'request_number' => '2019-02-0065',
                'user_npk' => '315218',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-18 13:19:35',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3334, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-18 13:19:35']]],
                ],
            ],
            [
                'request_number' => '2019-02-0066',
                'user_npk' => '120052',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-22 09:19:45',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5231, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-22 09:19:45']]],
                ],
            ],
            [
                'request_number' => '2019-02-0067',
                'user_npk' => '300917',
                'admin_npk' => '306117',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2019-02-22 10:23:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5195, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2019-02-22 10:23:00']]],
                ],
            ],
            [
                'request_number' => '2019-02-0068',
                'user_npk' => '104142',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2023-01-12 15:21:55',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5162, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2023-01-12 15:21:55']]],
                ],
            ],
            [
                'request_number' => '2019-02-0069',
                'user_npk' => '316318',
                'admin_npk' => '306117',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2023-01-13 09:57:58',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5233, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2023-01-13 09:57:58']]],
                ],
            ],
            [
                'request_number' => '2019-02-0070',
                'user_npk' => '120037',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2023-10-28 23:10:17',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 4144, 'condition' => 'bagus', 'location_id' => 175, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2023-10-28 23:10:17']]],
                ],
            ],
            [
                'request_number' => '2019-02-0071',
                'user_npk' => '304217',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2023-10-28 22:45:42',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5255, 'condition' => 'bagus', 'location_id' => 231, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2023-10-28 22:45:42']]],
                ],
            ],
            [
                'request_number' => '2019-02-0072',
                'user_npk' => '184649',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2023-11-06 15:29:11',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5241, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2023-11-06 15:29:11']]],
                ],
            ],
            [
                'request_number' => '2019-02-0073',
                'user_npk' => '308418',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2025-01-13 08:26:21',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4113, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2025-01-13 08:26:21']]],
                ],
            ],
            [
                'request_number' => '2019-02-0074',
                'user_npk' => '124303',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-18 00:00:00',
                'return_date' => '2025-02-07 21:23:32',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5188, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2019-02-18 00:00:00', 'return_at' => '2025-02-07 21:23:32']]],
                ],
            ],
            [
                'request_number' => '2019-02-0075',
                'user_npk' => '300917',
                'admin_npk' => '306117',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-22 00:00:00',
                'return_date' => '2019-02-22 10:23:22',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5195, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2019-02-22 00:00:00', 'return_at' => '2019-02-22 10:23:22']]],
                ],
            ],
            [
                'request_number' => '2019-02-0076',
                'user_npk' => '184657',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-22 00:00:00',
                'return_date' => '2023-10-28 22:57:33',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5231, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2019-02-22 00:00:00', 'return_at' => '2023-10-28 22:57:33']]],
                ],
            ],
            [
                'request_number' => '2019-02-0077',
                'user_npk' => '130076',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-02-22 00:00:00',
                'return_date' => '2025-10-20 19:31:04',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5280, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2019-02-22 00:00:00', 'return_at' => '2025-10-20 19:31:04']]],
                ],
            ],
            [
                'request_number' => '2019-05-0001',
                'user_npk' => '130089',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2019-05-13 00:00:00',
                'return_date' => '2023-01-13 10:01:39',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 5295, 'condition' => 'hilang', 'location_id' => 223, 'assigned_at' => '2019-05-13 00:00:00', 'return_at' => '2023-01-13 10:01:39']]],
                ],
            ],
            [
                'request_number' => '2020-05-0052',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3361, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3384, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3385, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3386, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3387, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3391, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3395, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3396, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3487, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3363, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3734, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3753, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3845, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3870, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3936, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3976, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3989, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 101, 'reasoning' => null, 'assets' => [['asset_id' => 3470, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 51, 'model_id' => 120, 'reasoning' => null, 'assets' => [['asset_id' => 3548, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 105, 'reasoning' => null, 'assets' => [['asset_id' => 3556, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 99, 'reasoning' => null, 'assets' => [['asset_id' => 3612, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 100, 'reasoning' => null, 'assets' => [['asset_id' => 3626, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3630, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3635, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3637, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3638, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 3650, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3652, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3657, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3658, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3659, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3660, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3662, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3663, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3923, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3924, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6333, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 110, 'reasoning' => null, 'assets' => [['asset_id' => 3718, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3747, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3748, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3749, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3769, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3814, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 53, 'model_id' => 174, 'reasoning' => null, 'assets' => [['asset_id' => 3908, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3909, 'condition' => 'bagus', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4080, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4093, 'condition' => 'bagus', 'location_id' => 225, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4095, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6250, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6251, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6252, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6332, 'condition' => 'rusak', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6395, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6396, 'condition' => 'bagus', 'location_id' => 139, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4107, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4108, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4134, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4140, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4141, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4142, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 4143, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 4145, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5145, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5146, 'condition' => 'bagus', 'location_id' => 139, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5164, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5197, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5211, 'condition' => 'bagus', 'location_id' => 120, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5221, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5225, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5235, 'condition' => 'bagus', 'location_id' => 245, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5243, 'condition' => 'bagus', 'location_id' => 95, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5247, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5249, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5253, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5270, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5278, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6163, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6175, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6179, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6187, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6191, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6193, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6210, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6224, 'condition' => 'rusak', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6226, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6236, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6295, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6297, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6301, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6303, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6312, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6318, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6324, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6337, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6339, 'condition' => 'bagus', 'location_id' => 151, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6343, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6347, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6351, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6397, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6401, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6403, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6405, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6407, 'condition' => 'bagus', 'location_id' => 139, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6409, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6415, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6444, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6446, 'condition' => 'bagus', 'location_id' => 139, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6448, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6451, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6456, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6458, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6483, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6485, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6489, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6493, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6495, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6542, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 5257, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5284, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5285, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5286, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5287, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5288, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6378, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6379, 'condition' => 'bagus', 'location_id' => 225, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6380, 'condition' => 'bagus', 'location_id' => 230, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 5258, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5259, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5289, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5290, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5291, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5292, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5293, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5294, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 5295, 'condition' => 'hilang', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6159, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6248, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6249, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6254, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6255, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6257, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6258, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6259, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6261, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6262, 'condition' => 'bagus', 'location_id' => 222, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6263, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6264, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6266, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6372, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6373, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6374, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6375, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6388, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6389, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6390, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6391, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6420, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6422, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6430, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6528, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6529, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 6559, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 6426, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                ],
            ],
            [
                'request_number' => '2020-05-0053',
                'user_npk' => '053573',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'st',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2020-05-22 00:00:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 128, 'reasoning' => null, 'assets' => [['asset_id' => 3899, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3900, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00'], ['asset_id' => 3901, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-05-22 00:00:00']]],
                ],
            ],
            [
                'request_number' => '2020-05-0054',
                'user_npk' => '184699',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2020-11-09 15:16:48',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5266, 'condition' => 'bagus', 'location_id' => 225, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-11-09 15:16:48']]],
                ],
            ],
            [
                'request_number' => '2020-05-0055',
                'user_npk' => '073860',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2020-11-23 10:48:45',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4098, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2020-11-23 10:48:45']]],
                ],
            ],
            [
                'request_number' => '2020-05-0056',
                'user_npk' => '204944',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-10 17:18:12',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6562, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-10 17:18:12']]],
                ],
            ],
            [
                'request_number' => '2020-05-0057',
                'user_npk' => '304017',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-10 17:14:30',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4119, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-10 17:14:30']]],
                ],
            ],
            [
                'request_number' => '2020-05-0058',
                'user_npk' => '104156',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-12 10:17:30',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5191, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-12 10:17:30']]],
                ],
            ],
            [
                'request_number' => '2020-05-0059',
                'user_npk' => '144502',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-12 10:03:36',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3352, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-12 10:03:36']]],
                ],
            ],
            [
                'request_number' => '2020-05-0060',
                'user_npk' => '312318',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-12 13:25:48',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5168, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-12 13:25:48']]],
                ],
            ],
            [
                'request_number' => '2020-05-0061',
                'user_npk' => '023096',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-13 15:00:31',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3824, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-13 15:00:31']]],
                ],
            ],
            [
                'request_number' => '2020-05-0062',
                'user_npk' => '104094',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-13 15:02:35',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5272, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-13 15:02:35']]],
                ],
            ],
            [
                'request_number' => '2020-05-0063',
                'user_npk' => '164601',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-13 14:08:19',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3973, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-13 14:08:19']]],
                ],
            ],
            [
                'request_number' => '2020-05-0064',
                'user_npk' => '184655',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-13 13:40:24',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5205, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-13 13:40:24']]],
                ],
            ],
            [
                'request_number' => '2020-05-0065',
                'user_npk' => '194862',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-13 15:01:24',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6341, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-13 15:01:24']]],
                ],
            ],
            [
                'request_number' => '2020-05-0066',
                'user_npk' => '033268',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-01-20 10:52:20',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3979, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-01-20 10:52:20']]],
                ],
            ],
            [
                'request_number' => '2020-05-0067',
                'user_npk' => '194771',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-10-27 22:04:37',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6214, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-10-27 22:04:37']]],
                ],
            ],
            [
                'request_number' => '2020-05-0068',
                'user_npk' => '301817',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-10-27 22:13:18',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6491, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-10-27 22:13:18']]],
                ],
            ],
            [
                'request_number' => '2020-05-0069',
                'user_npk' => '184659',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-10-28 23:07:54',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5201, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-10-28 23:07:54']]],
                ],
            ],
            [
                'request_number' => '2020-05-0070',
                'user_npk' => '194922',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-10-28 23:03:50',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6481, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-10-28 23:03:50']]],
                ],
            ],
            [
                'request_number' => '2020-05-0071',
                'user_npk' => '304217',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2023-10-28 22:45:47',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5255, 'condition' => 'bagus', 'location_id' => 231, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2023-10-28 22:45:47']]],
                ],
            ],
            [
                'request_number' => '2020-05-0072',
                'user_npk' => '033019',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2025-01-24 09:42:35',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5193, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2025-01-24 09:42:35']]],
                ],
            ],
            [
                'request_number' => '2020-05-0073',
                'user_npk' => '073833',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2025-02-15 23:37:44',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5213, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2025-02-15 23:37:44']]],
                ],
            ],
            [
                'request_number' => '2020-05-0074',
                'user_npk' => '194738',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2025-02-16 04:11:50',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6189, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2025-02-16 04:11:50']]],
                ],
            ],
            [
                'request_number' => '2020-05-0075',
                'user_npk' => '194845',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2025-02-16 05:32:04',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6326, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2025-02-16 05:32:04']]],
                ],
            ],
            [
                'request_number' => '2020-05-0076',
                'user_npk' => '083933',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-05-22 00:00:00',
                'return_date' => '2025-02-21 10:05:26',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4117, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-05-22 00:00:00', 'return_at' => '2025-02-21 10:05:26']]],
                ],
            ],
            [
                'request_number' => '2020-06-0002',
                'user_npk' => '022020',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-06-16 00:00:00',
                'return_date' => '2021-02-09 05:51:21',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 7574, 'condition' => 'bagus', 'location_id' => 224, 'assigned_at' => '2020-06-16 00:00:00', 'return_at' => '2021-02-09 05:51:21']]],
                ],
            ],
            [
                'request_number' => '2020-09-0017',
                'user_npk' => '194795',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-09-24 00:00:00',
                'return_date' => '2020-09-24 15:48:02',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 6512, 'condition' => 'bagus', 'location_id' => 153, 'assigned_at' => '2020-09-24 00:00:00', 'return_at' => '2020-09-24 15:48:02']]],
                ],
            ],
            [
                'request_number' => '2020-10-0062',
                'user_npk' => '023058',
                'admin_npk' => '130090',
                'return_admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'return_date' => '2020-10-19 13:22:33',
                'items' => [
                    ['type_id' => 3, 'model_id' => 268, 'reasoning' => null, 'assets' => [['asset_id' => 1339, 'condition' => 'bagus', 'location_id' => 175, 'assigned_at' => '2020-10-19 00:00:00', 'return_at' => '2020-10-19 13:22:33']]],
                ],
            ],
            [
                'request_number' => '2020-10-0063',
                'user_npk' => '124271',
                'admin_npk' => '130090',
                'return_admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'return_date' => '2020-10-19 09:44:38',
                'items' => [
                    ['type_id' => 2, 'model_id' => 295, 'reasoning' => null, 'assets' => [['asset_id' => 1053, 'condition' => 'bagus', 'location_id' => 192, 'assigned_at' => '2020-10-19 00:00:00', 'return_at' => '2020-10-19 09:44:38']]],
                ],
            ],
            [
                'request_number' => '2020-10-0064',
                'user_npk' => '194759',
                'admin_npk' => '130090',
                'return_admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'return_date' => '2020-10-19 09:45:06',
                'items' => [
                    ['type_id' => 2, 'model_id' => 295, 'reasoning' => null, 'assets' => [['asset_id' => 1054, 'condition' => 'bagus', 'location_id' => 192, 'assigned_at' => '2020-10-19 00:00:00', 'return_at' => '2020-10-19 09:45:06']]],
                ],
            ],
            [
                'request_number' => '2020-10-0065',
                'user_npk' => '304217',
                'admin_npk' => '130090',
                'return_admin_npk' => '130090',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-19 00:00:00',
                'return_date' => '2020-10-19 09:28:34',
                'items' => [
                    ['type_id' => 2, 'model_id' => 295, 'reasoning' => null, 'assets' => [['asset_id' => 1048, 'condition' => 'bagus', 'location_id' => 192, 'assigned_at' => '2020-10-19 00:00:00', 'return_at' => '2020-10-19 09:28:34']]],
                ],
            ],
            [
                'request_number' => '2020-10-0066',
                'user_npk' => '194758',
                'admin_npk' => '225164',
                'return_admin_npk' => '316118',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2020-10-22 14:06:41',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4107, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2020-10-22 14:06:41']]],
                ],
            ],
            [
                'request_number' => '2020-10-0067',
                'user_npk' => '194922',
                'admin_npk' => '225164',
                'return_admin_npk' => '316118',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2020-10-22 14:08:49',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6481, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2020-10-22 14:08:49']]],
                ],
            ],
            [
                'request_number' => '2020-10-0068',
                'user_npk' => '194862',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2022-09-13 09:34:21',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6395, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2022-09-13 09:34:21']]],
                ],
            ],
            [
                'request_number' => '2020-10-0069',
                'user_npk' => '194782',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2022-10-27 11:07:17',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6532, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2022-10-27 11:07:17']]],
                ],
            ],
            [
                'request_number' => '2020-10-0070',
                'user_npk' => '144502',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2023-01-12 10:03:43',
                'items' => [
                    ['type_id' => 50, 'model_id' => 98, 'reasoning' => null, 'assets' => [['asset_id' => 3352, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2023-01-12 10:03:43']]],
                ],
            ],
            [
                'request_number' => '2020-10-0071',
                'user_npk' => '023096',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2023-01-13 14:59:54',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3824, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2023-01-13 14:59:54']]],
                ],
            ],
            [
                'request_number' => '2020-10-0072',
                'user_npk' => '300516',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2023-01-13 14:59:06',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3824, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2023-01-13 14:59:06']]],
                ],
            ],
            [
                'request_number' => '2020-10-0073',
                'user_npk' => '300516',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2023-01-13 14:59:11',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3824, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2023-01-13 14:59:11']]],
                ],
            ],
            [
                'request_number' => '2020-10-0074',
                'user_npk' => '300516',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2023-01-13 14:59:38',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3824, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2023-01-13 14:59:38']]],
                ],
            ],
            [
                'request_number' => '2020-10-0075',
                'user_npk' => '304217',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2023-10-28 22:45:50',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5255, 'condition' => 'bagus', 'location_id' => 231, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2023-10-28 22:45:50']]],
                ],
            ],
            [
                'request_number' => '2020-10-0076',
                'user_npk' => '033019',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2025-01-24 09:42:42',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5193, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2025-01-24 09:42:42']]],
                ],
            ],
            [
                'request_number' => '2020-10-0077',
                'user_npk' => '033019',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-22 00:00:00',
                'return_date' => '2025-01-24 09:42:45',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5193, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-10-22 00:00:00', 'return_at' => '2025-01-24 09:42:45']]],
                ],
            ],
            [
                'request_number' => '2020-10-0078',
                'user_npk' => '204932',
                'admin_npk' => '225164',
                'return_admin_npk' => '316118',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-10-26 00:00:00',
                'return_date' => '2020-10-26 10:53:54',
                'items' => [
                    ['type_id' => 53, 'model_id' => 174, 'reasoning' => null, 'assets' => [['asset_id' => 3905, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2020-10-26 00:00:00', 'return_at' => '2020-10-26 10:53:54']]],
                ],
            ],
            [
                'request_number' => '2020-11-0012',
                'user_npk' => '184670',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-09 00:00:00',
                'return_date' => '2020-11-09 15:25:08',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5221, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2020-11-09 00:00:00', 'return_at' => '2020-11-09 15:25:08']]],
                ],
            ],
            [
                'request_number' => '2020-11-0013',
                'user_npk' => '194871',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-09 00:00:00',
                'return_date' => '2023-01-12 16:47:39',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5235, 'condition' => 'bagus', 'location_id' => 245, 'assigned_at' => '2020-11-09 00:00:00', 'return_at' => '2023-01-12 16:47:39']]],
                ],
            ],
            [
                'request_number' => '2020-11-0014',
                'user_npk' => '194741',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'RTO 1 Lantai 2',
                'start_date' => '2020-11-09 00:00:00',
                'return_date' => '2025-02-15 22:39:44',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'RTO 1 Lantai 2', 'assets' => [['asset_id' => 6175, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2020-11-09 00:00:00', 'return_at' => '2025-02-15 22:39:44']]],
                ],
            ],
            [
                'request_number' => '2020-11-0015',
                'user_npk' => '063614',
                'admin_npk' => '053573',
                'return_admin_npk' => '316118',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-10 00:00:00',
                'return_date' => '2020-11-10 11:03:49',
                'items' => [
                    ['type_id' => 50, 'model_id' => 90, 'reasoning' => null, 'assets' => [['asset_id' => 2816, 'condition' => 'rusak', 'location_id' => 77, 'assigned_at' => '2020-11-10 00:00:00', 'return_at' => '2020-11-10 11:03:49']]],
                ],
            ],
            [
                'request_number' => '2020-11-0016',
                'user_npk' => '194709',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-10 00:00:00',
                'return_date' => '2022-11-08 09:00:51',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6181, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2020-11-10 00:00:00', 'return_at' => '2022-11-08 09:00:51']]],
                ],
            ],
            [
                'request_number' => '2020-11-0017',
                'user_npk' => '194772',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-10 00:00:00',
                'return_date' => '2023-01-12 10:16:50',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6212, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-11-10 00:00:00', 'return_at' => '2023-01-12 10:16:50']]],
                ],
            ],
            [
                'request_number' => '2020-11-0018',
                'user_npk' => '315218',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-10 00:00:00',
                'return_date' => '2023-10-27 22:45:48',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6405, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2020-11-10 00:00:00', 'return_at' => '2023-10-27 22:45:48']]],
                ],
            ],
            [
                'request_number' => '2020-11-0019',
                'user_npk' => '194798',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-10 00:00:00',
                'return_date' => '2025-01-21 09:25:54',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6230, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-11-10 00:00:00', 'return_at' => '2025-01-21 09:25:54']]],
                ],
            ],
            [
                'request_number' => '2020-11-0020',
                'user_npk' => '306817',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2020-11-16 00:00:00',
                'return_date' => '2023-01-12 15:21:43',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5162, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2020-11-16 00:00:00', 'return_at' => '2023-01-12 15:21:43']]],
                ],
            ],
            [
                'request_number' => '2021-02-0008',
                'user_npk' => '134370',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2021-02-09 00:00:00',
                'return_date' => '2021-02-09 06:39:40',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7579, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2021-02-09 00:00:00', 'return_at' => '2021-02-09 06:39:40']]],
                ],
            ],
            [
                'request_number' => '2021-02-0009',
                'user_npk' => '205014',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'Dipakai di rumah',
                'start_date' => '2021-02-09 00:00:00',
                'return_date' => '2021-02-09 06:49:43',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'Dipakai di rumah', 'assets' => [['asset_id' => 7583, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2021-02-09 00:00:00', 'return_at' => '2021-02-09 06:49:43']]],
                ],
            ],
            [
                'request_number' => '2021-02-0010',
                'user_npk' => '194816',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2021-02-22 00:00:00',
                'return_date' => '2021-02-22 14:52:20',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6421, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2021-02-22 00:00:00', 'return_at' => '2021-02-22 14:52:20']]],
                ],
            ],
            [
                'request_number' => '2022-08-0025',
                'user_npk' => '124293',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-04 00:00:00',
                'return_date' => '2022-08-04 15:40:00',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7891, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2022-08-04 00:00:00', 'return_at' => '2022-08-04 15:40:00']]],
                ],
            ],
            [
                'request_number' => '2022-08-0026',
                'user_npk' => '124293',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-04 00:00:00',
                'return_date' => '2026-05-25 13:29:12',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7891, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2022-08-04 00:00:00', 'return_at' => '2026-05-25 13:29:12']]],
                ],
            ],
            [
                'request_number' => '2022-08-0027',
                'user_npk' => '053598',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'return_date' => '2022-08-29 15:23:28',
                'items' => [
                    ['type_id' => 57, 'model_id' => 449, 'reasoning' => null, 'assets' => [['asset_id' => 6551, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2022-08-29 00:00:00', 'return_at' => '2022-08-29 15:23:28']]],
                ],
            ],
            [
                'request_number' => '2022-08-0028',
                'user_npk' => '194778',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'return_date' => '2022-08-29 15:01:28',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7839, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2022-08-29 00:00:00', 'return_at' => '2022-08-29 15:01:28']]],
                ],
            ],
            [
                'request_number' => '2022-08-0029',
                'user_npk' => '205002',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'return_date' => '2022-08-29 14:43:38',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7840, 'condition' => 'bagus', 'location_id' => 115, 'assigned_at' => '2022-08-29 00:00:00', 'return_at' => '2022-08-29 14:43:38']]],
                ],
            ],
            [
                'request_number' => '2022-08-0030',
                'user_npk' => '205002',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-08-29 00:00:00',
                'return_date' => '2022-08-29 15:01:53',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7840, 'condition' => 'bagus', 'location_id' => 115, 'assigned_at' => '2022-08-29 00:00:00', 'return_at' => '2022-08-29 15:01:53']]],
                ],
            ],
            [
                'request_number' => '2022-09-0002',
                'user_npk' => '225147',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-09-14 00:00:00',
                'return_date' => '2023-01-13 11:43:37',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7598, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2022-09-14 00:00:00', 'return_at' => '2023-01-13 11:43:37']]],
                ],
            ],
            [
                'request_number' => '2022-09-0003',
                'user_npk' => '225153',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-09-14 00:00:00',
                'return_date' => '2023-01-13 11:47:24',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7883, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2022-09-14 00:00:00', 'return_at' => '2023-01-13 11:47:24']]],
                ],
            ],
            [
                'request_number' => '2022-09-0004',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-09-14 00:00:00',
                'return_date' => '2026-10-02 11:00:19',
                'items' => [
                    ['type_id' => 51, 'model_id' => 132, 'reasoning' => null, 'assets' => [['asset_id' => 4106, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2022-09-14 00:00:00', 'return_at' => '2026-10-02 11:00:19']]],
                ],
            ],
            [
                'request_number' => '2022-09-0005',
                'user_npk' => '154565',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-09-15 00:00:00',
                'return_date' => '2023-01-13 09:54:11',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6265, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2022-09-15 00:00:00', 'return_at' => '2023-01-13 09:54:11']]],
                ],
            ],
            [
                'request_number' => '2022-10-0005',
                'user_npk' => '184670',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-10-31 00:00:00',
                'return_date' => '2024-04-16 13:39:25',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5239, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2022-10-31 00:00:00', 'return_at' => '2024-04-16 13:39:25']]],
                ],
            ],
            [
                'request_number' => '2022-11-0023',
                'user_npk' => '215075',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-02 00:00:00',
                'return_date' => '2023-01-13 14:20:43',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7861, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2022-11-02 00:00:00', 'return_at' => '2023-01-13 14:20:43']]],
                ],
            ],
            [
                'request_number' => '2022-11-0024',
                'user_npk' => '184691',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-08 00:00:00',
                'return_date' => '2022-11-08 08:56:35',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6397, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2022-11-08 00:00:00', 'return_at' => '2022-11-08 08:56:35']]],
                ],
            ],
            [
                'request_number' => '2022-11-0025',
                'user_npk' => '315318',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-08 00:00:00',
                'return_date' => '2023-01-13 14:42:47',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6181, 'condition' => 'bagus', 'location_id' => 166, 'assigned_at' => '2022-11-08 00:00:00', 'return_at' => '2023-01-13 14:42:47']]],
                ],
            ],
            [
                'request_number' => '2022-11-0026',
                'user_npk' => '204992',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-18 00:00:00',
                'return_date' => '2022-11-18 11:28:58',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5160, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2022-11-18 00:00:00', 'return_at' => '2022-11-18 11:28:58']]],
                ],
            ],
            [
                'request_number' => '2022-11-0027',
                'user_npk' => '205014',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-18 00:00:00',
                'return_date' => '2022-11-18 11:21:40',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7583, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2022-11-18 00:00:00', 'return_at' => '2022-11-18 11:21:40']]],
                ],
            ],
            [
                'request_number' => '2022-11-0028',
                'user_npk' => '063680',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-21 00:00:00',
                'return_date' => '2022-11-21 16:12:38',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 6514, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2022-11-21 00:00:00', 'return_at' => '2022-11-21 16:12:38']]],
                ],
            ],
            [
                'request_number' => '2022-11-0029',
                'user_npk' => '311518',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-21 00:00:00',
                'return_date' => '2022-11-21 13:54:07',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 5152, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2022-11-21 00:00:00', 'return_at' => '2022-11-21 13:54:07']]],
                ],
            ],
            [
                'request_number' => '2022-11-0030',
                'user_npk' => '225168',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-21 00:00:00',
                'return_date' => '2022-12-09 13:32:35',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6421, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2022-11-21 00:00:00', 'return_at' => '2022-12-09 13:32:35']]],
                ],
            ],
            [
                'request_number' => '2022-11-0031',
                'user_npk' => '130072',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-21 00:00:00',
                'return_date' => '2023-01-13 13:31:21',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5160, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2022-11-21 00:00:00', 'return_at' => '2023-01-13 13:31:21']]],
                ],
            ],
            [
                'request_number' => '2022-11-0032',
                'user_npk' => '225156',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-21 00:00:00',
                'return_date' => '2023-01-13 13:44:47',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6475, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2022-11-21 00:00:00', 'return_at' => '2023-01-13 13:44:47']]],
                ],
            ],
            [
                'request_number' => '2022-11-0033',
                'user_npk' => '225161',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-22 00:00:00',
                'return_date' => '2023-01-13 11:39:07',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4094, 'condition' => 'bagus', 'location_id' => 115, 'assigned_at' => '2022-11-22 00:00:00', 'return_at' => '2023-01-13 11:39:07']]],
                ],
            ],
            [
                'request_number' => '2022-11-0034',
                'user_npk' => '124328',
                'admin_npk' => '053573',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2022-11-29 00:00:00',
                'return_date' => '2023-01-13 15:41:33',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4096, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2022-11-29 00:00:00', 'return_at' => '2023-01-13 15:41:33']]],
                ],
            ],
            [
                'request_number' => '2023-01-0050',
                'user_npk' => '225147',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'return_date' => '2023-01-13 11:50:34',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7598, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2023-01-13 00:00:00', 'return_at' => '2023-01-13 11:50:34']]],
                ],
            ],
            [
                'request_number' => '2023-01-0051',
                'user_npk' => '225148',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'return_date' => '2023-01-16 10:40:49',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7895, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2023-01-13 00:00:00', 'return_at' => '2023-01-16 10:40:49']]],
                ],
            ],
            [
                'request_number' => '2023-01-0052',
                'user_npk' => '225159',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'return_date' => '2023-02-02 16:51:32',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7870, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2023-01-13 00:00:00', 'return_at' => '2023-02-02 16:51:32']]],
                ],
            ],
            [
                'request_number' => '2023-01-0053',
                'user_npk' => '184705',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'return_date' => '2024-04-17 14:47:51',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 6524, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2023-01-13 00:00:00', 'return_at' => '2024-04-17 14:47:51']]],
                ],
            ],
            [
                'request_number' => '2023-01-0054',
                'user_npk' => '225129',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-13 00:00:00',
                'return_date' => '2025-07-21 08:51:16',
                'items' => [
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => null, 'assets' => [['asset_id' => 7874, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2023-01-13 00:00:00', 'return_at' => '2025-07-21 08:51:16']]],
                ],
            ],
            [
                'request_number' => '2023-01-0055',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-01-20 00:00:00',
                'return_date' => '2023-01-20 10:32:26',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 7939, 'condition' => 'bagus', 'location_id' => 243, 'assigned_at' => '2023-01-20 00:00:00', 'return_at' => '2023-01-20 10:32:26']]],
                ],
            ],
            [
                'request_number' => '2023-06-0008',
                'user_npk' => '124299',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-21 00:00:00',
                'return_date' => '2023-06-21 17:23:05',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8046, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2023-06-21 00:00:00', 'return_at' => '2023-06-21 15:39:59']]],
                    ['type_id' => 69, 'model_id' => 485, 'reasoning' => null, 'assets' => [['asset_id' => 8047, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2023-06-21 00:00:00', 'return_at' => '2023-06-21 17:23:05']]],
                ],
            ],
            [
                'request_number' => '2023-06-0009',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-23 00:00:00',
                'return_date' => '2023-06-23 14:32:03',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8052, 'condition' => 'bagus', 'location_id' => 245, 'assigned_at' => '2023-06-23 00:00:00', 'return_at' => '2023-06-23 14:32:03']]],
                ],
            ],
            [
                'request_number' => '2023-06-0010',
                'user_npk' => '225174',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-06-23 00:00:00',
                'return_date' => '2023-06-23 15:23:22',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8064, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2023-06-23 00:00:00', 'return_at' => '2023-06-23 15:23:22']]],
                ],
            ],
            [
                'request_number' => '2023-09-0003',
                'user_npk' => '134408',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-09-08 00:00:00',
                'return_date' => '2023-09-08 11:08:09',
                'items' => [
                    ['type_id' => 69, 'model_id' => 487, 'reasoning' => null, 'assets' => [['asset_id' => 8073, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2023-09-08 00:00:00', 'return_at' => '2023-09-08 11:08:09']]],
                ],
            ],
            [
                'request_number' => '2023-10-0028',
                'user_npk' => '235293',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-02 00:00:00',
                'return_date' => '2024-04-16 13:58:18',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4094, 'condition' => 'bagus', 'location_id' => 115, 'assigned_at' => '2023-10-02 00:00:00', 'return_at' => '2024-04-16 13:58:18']]],
                ],
            ],
            [
                'request_number' => '2023-10-0029',
                'user_npk' => '104103',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-04 00:00:00',
                'return_date' => '2023-10-04 17:57:11',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 8080, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2023-10-04 00:00:00', 'return_at' => '2023-10-04 17:57:11']]],
                ],
            ],
            [
                'request_number' => '2023-10-0030',
                'user_npk' => '235331',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-06 00:00:00',
                'return_date' => '2023-10-06 09:07:05',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6389, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2023-10-06 00:00:00', 'return_at' => '2023-10-06 09:07:05']]],
                ],
            ],
            [
                'request_number' => '2023-10-0031',
                'user_npk' => '300317',
                'admin_npk' => '225164',
                'return_admin_npk' => '306117',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-10-27 00:00:00',
                'return_date' => '2023-10-27 17:06:26',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6255, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2023-10-27 00:00:00', 'return_at' => '2023-10-27 17:06:26']]],
                ],
            ],
            [
                'request_number' => '2023-11-0006',
                'user_npk' => '140133',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-11-06 00:00:00',
                'return_date' => '2024-04-25 11:29:07',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6399, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2023-11-06 00:00:00', 'return_at' => '2024-04-25 11:29:07']]],
                ],
            ],
            [
                'request_number' => '2023-11-0007',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2023-11-06 00:00:00',
                'return_date' => '2024-12-10 15:29:42',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4101, 'condition' => 'bagus', 'location_id' => 115, 'assigned_at' => '2023-11-06 00:00:00', 'return_at' => '2024-12-10 15:29:42']]],
                ],
            ],
            [
                'request_number' => '2024-01-0033',
                'user_npk' => '023064',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'return_date' => '2024-03-12 08:34:37',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => null, 'assets' => [['asset_id' => 4124, 'condition' => 'bagus', 'location_id' => 138, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 08:34:37']]],
                ],
            ],
            [
                'request_number' => '2024-01-0034',
                'user_npk' => '023208',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'return_date' => '2024-03-12 09:49:25',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6337, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 09:49:25']]],
                ],
            ],
            [
                'request_number' => '2024-01-0035',
                'user_npk' => '073770',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'return_date' => '2024-03-12 08:37:23',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4134, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 08:37:23']]],
                ],
            ],
            [
                'request_number' => '2024-01-0036',
                'user_npk' => '073770',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'return_date' => '2024-03-12 08:37:29',
                'items' => [
                    ['type_id' => 50, 'model_id' => 107, 'reasoning' => null, 'assets' => [['asset_id' => 4134, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 08:37:29']]],
                ],
            ],
            [
                'request_number' => '2024-01-0037',
                'user_npk' => '114195',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'dm',
                'start_date' => '2024-01-22 00:00:00',
                'return_date' => '2024-03-12 09:24:31',
                'items' => [
                    ['type_id' => 50, 'model_id' => 111, 'reasoning' => null, 'assets' => [['asset_id' => 3967, 'condition' => 'rusak', 'location_id' => 139, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 08:26:10']]],
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'dm', 'assets' => [['asset_id' => 6285, 'condition' => 'bagus', 'location_id' => 245, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 09:24:31']]],
                ],
            ],
            [
                'request_number' => '2024-01-0038',
                'user_npk' => '184679',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-22 00:00:00',
                'return_date' => '2024-03-12 09:46:15',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 6335, 'condition' => 'bagus', 'location_id' => 139, 'assigned_at' => '2024-01-22 00:00:00', 'return_at' => '2024-03-12 09:46:15']]],
                ],
            ],
            [
                'request_number' => '2024-01-0039',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-23 09:17:59',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8120, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-23 09:17:59']]],
                ],
            ],
            [
                'request_number' => '2024-01-0040',
                'user_npk' => '194809',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-23 09:25:13',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6458, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-23 09:25:13']]],
                ],
            ],
            [
                'request_number' => '2024-01-0041',
                'user_npk' => '225215Z4',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-23 10:01:01',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6189, 'condition' => 'bagus', 'location_id' => 176, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-23 10:01:01']]],
                ],
            ],
            [
                'request_number' => '2024-01-0042',
                'user_npk' => '235291',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-23 08:57:42',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6532, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-23 08:57:42']]],
                ],
            ],
            [
                'request_number' => '2024-01-0043',
                'user_npk' => '235291',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-23 08:57:51',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6532, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-23 08:57:51']]],
                ],
            ],
            [
                'request_number' => '2024-01-0044',
                'user_npk' => '308418',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-23 09:19:58',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8121, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-23 09:19:58']]],
                ],
            ],
            [
                'request_number' => '2024-01-0045',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-24 17:31:12',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8077, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-24 17:31:12']]],
                ],
            ],
            [
                'request_number' => '2024-01-0046',
                'user_npk' => '124310',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-24 16:54:50',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 8123, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-24 16:54:50']]],
                ],
            ],
            [
                'request_number' => '2024-01-0047',
                'user_npk' => '308418',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-01-24 16:54:42',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8121, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-01-24 16:54:42']]],
                ],
            ],
            [
                'request_number' => '2024-01-0048',
                'user_npk' => '063614',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-03-12 09:59:34',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7825, 'condition' => 'bagus', 'location_id' => 232, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-12 09:59:34']]],
                ],
            ],
            [
                'request_number' => '2024-01-0049',
                'user_npk' => '184706',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-03-12 09:53:49',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6419, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-12 09:53:49']]],
                ],
            ],
            [
                'request_number' => '2024-01-0050',
                'user_npk' => '225152',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-03-13 10:38:20',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6262, 'condition' => 'bagus', 'location_id' => 222, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-13 10:38:20']]],
                ],
            ],
            [
                'request_number' => '2024-01-0051',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'DM',
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-03-25 11:28:30',
                'items' => [
                    ['type_id' => 51, 'model_id' => 130, 'reasoning' => 'DM', 'assets' => [['asset_id' => 4099, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-25 11:16:05']]],
                    ['type_id' => 51, 'model_id' => 152, 'reasoning' => 'DM', 'assets' => [['asset_id' => 7883, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-25 11:28:30']]],
                ],
            ],
            [
                'request_number' => '2024-01-0052',
                'user_npk' => '114191',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => 'DM',
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-03-26 15:04:48',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => 'DM', 'assets' => [['asset_id' => 8081, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-26 15:04:48'], ['asset_id' => 8082, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-03-26 15:04:01']]],
                ],
            ],
            [
                'request_number' => '2024-01-0053',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'DM',
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-04-01 09:13:56',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => 'DM', 'assets' => [['asset_id' => 7869, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-04-01 09:13:56']]],
                ],
            ],
            [
                'request_number' => '2024-01-0054',
                'user_npk' => '194809',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-04-24 08:56:08',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6458, 'condition' => 'bagus', 'location_id' => 165, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-04-24 08:56:08']]],
                ],
            ],
            [
                'request_number' => '2024-01-0055',
                'user_npk' => '204983',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-05-08 08:34:25',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7849, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-05-08 08:34:25']]],
                ],
            ],
            [
                'request_number' => '2024-01-0056',
                'user_npk' => '225144',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2024-07-08 10:15:20',
                'items' => [
                    ['type_id' => 51, 'model_id' => 157, 'reasoning' => null, 'assets' => [['asset_id' => 8079, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2024-07-08 10:15:20']]],
                ],
            ],
            [
                'request_number' => '2024-01-0057',
                'user_npk' => '144511',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2025-02-13 08:50:05',
                'items' => [
                    ['type_id' => 51, 'model_id' => 143, 'reasoning' => null, 'assets' => [['asset_id' => 7827, 'condition' => 'bagus', 'location_id' => 175, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2025-02-13 08:50:05']]],
                ],
            ],
            [
                'request_number' => '2024-01-0058',
                'user_npk' => '194711',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2025-02-16 04:46:05',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7887, 'condition' => 'bagus', 'location_id' => 229, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2025-02-16 04:46:05']]],
                ],
            ],
            [
                'request_number' => '2024-01-0059',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PC TRAINING',
                'start_date' => '2024-01-23 00:00:00',
                'return_date' => '2025-03-26 14:50:42',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'PC TRAINING', 'assets' => [['asset_id' => 6308, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2024-01-23 00:00:00', 'return_at' => '2025-03-26 14:50:42']]],
                ],
            ],
            [
                'request_number' => '2024-03-0032',
                'user_npk' => '194797',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-12 00:00:00',
                'return_date' => '2025-01-15 10:49:11',
                'items' => [
                    ['type_id' => 53, 'model_id' => 173, 'reasoning' => null, 'assets' => [['asset_id' => 6310, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2024-03-12 00:00:00', 'return_at' => '2025-01-15 10:49:11']]],
                ],
            ],
            [
                'request_number' => '2024-03-0033',
                'user_npk' => '225152',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-03-13 00:00:00',
                'return_date' => '2024-11-13 13:33:29',
                'items' => [
                    ['type_id' => 51, 'model_id' => 138, 'reasoning' => null, 'assets' => [['asset_id' => 6262, 'condition' => 'bagus', 'location_id' => 222, 'assigned_at' => '2024-03-13 00:00:00', 'return_at' => '2024-11-13 13:33:29']]],
                ],
            ],
            [
                'request_number' => '2024-04-0042',
                'user_npk' => '073752',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-04-17 00:00:00',
                'return_date' => '2024-04-25 11:12:32',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5188, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2024-04-17 00:00:00', 'return_at' => '2024-04-25 11:12:32']]],
                ],
            ],
            [
                'request_number' => '2024-05-0010',
                'user_npk' => '022005',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-05-08 00:00:00',
                'return_date' => '2025-02-14 14:37:40',
                'items' => [
                    ['type_id' => 51, 'model_id' => 118, 'reasoning' => null, 'assets' => [['asset_id' => 6514, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2024-05-08 00:00:00', 'return_at' => '2025-02-14 14:37:40']]],
                ],
            ],
            [
                'request_number' => '2024-05-0011',
                'user_npk' => '053573',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => 'PC TRAINING',
                'start_date' => '2024-05-31 00:00:00',
                'return_date' => '2024-06-03 08:12:28',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => 'PC TRAINING', 'assets' => [['asset_id' => 6477, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2024-05-31 00:00:00', 'return_at' => '2024-06-03 08:12:28']]],
                ],
            ],
            [
                'request_number' => '2024-06-0007',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-03 00:00:00',
                'return_date' => '2024-06-03 09:04:57',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 5205, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2024-06-03 00:00:00', 'return_at' => '2024-06-03 09:04:57']]],
                ],
            ],
            [
                'request_number' => '2024-06-0008',
                'user_npk' => '124299',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-06-03 00:00:00',
                'return_date' => '2026-04-28 14:44:21',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6477, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2024-06-03 00:00:00', 'return_at' => '2026-04-28 14:44:21']]],
                ],
            ],
            [
                'request_number' => '2024-11-0004',
                'user_npk' => '114195',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-11-13 00:00:00',
                'return_date' => '2024-12-13 13:53:14',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 10568, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2024-11-13 00:00:00', 'return_at' => '2024-12-13 13:53:14']]],
                ],
            ],
            [
                'request_number' => '2024-12-0029',
                'user_npk' => '184678',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-04 00:00:00',
                'return_date' => '2025-01-15 13:23:12',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 10574, 'condition' => 'bagus', 'location_id' => 139, 'assigned_at' => '2024-12-04 00:00:00', 'return_at' => '2025-01-15 13:23:12']]],
                ],
            ],
            [
                'request_number' => '2024-12-0030',
                'user_npk' => '073860',
                'admin_npk' => '053573',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-11 00:00:00',
                'return_date' => '2024-12-11 08:09:04',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6415, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2024-12-11 00:00:00', 'return_at' => '2024-12-11 08:09:04']]],
                ],
            ],
            [
                'request_number' => '2024-12-0031',
                'user_npk' => '154565',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-11 00:00:00',
                'return_date' => '2025-01-17 14:07:05',
                'items' => [
                    ['type_id' => 50, 'model_id' => 89, 'reasoning' => null, 'assets' => [['asset_id' => 8082, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2024-12-11 00:00:00', 'return_at' => '2025-01-17 14:07:05']]],
                ],
            ],
            [
                'request_number' => '2024-12-0032',
                'user_npk' => '063622',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-11 00:00:00',
                'return_date' => '2025-02-15 23:26:56',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7924, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2024-12-11 00:00:00', 'return_at' => '2025-02-15 23:26:56']]],
                ],
            ],
            [
                'request_number' => '2024-12-0033',
                'user_npk' => '110018',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-13 00:00:00',
                'return_date' => '2024-12-13 16:26:30',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 6380, 'condition' => 'bagus', 'location_id' => 230, 'assigned_at' => '2024-12-13 00:00:00', 'return_at' => '2024-12-13 16:26:30']]],
                ],
            ],
            [
                'request_number' => '2024-12-0034',
                'user_npk' => '245385',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-13 00:00:00',
                'return_date' => '2024-12-13 17:18:50',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 5284, 'condition' => 'bagus', 'location_id' => 114, 'assigned_at' => '2024-12-13 00:00:00', 'return_at' => '2024-12-13 17:18:50'], ['asset_id' => 6380, 'condition' => 'bagus', 'location_id' => 230, 'assigned_at' => '2024-12-13 00:00:00', 'return_at' => '2024-12-13 16:26:34']]],
                ],
            ],
            [
                'request_number' => '2024-12-0035',
                'user_npk' => '114236',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-13 00:00:00',
                'return_date' => '2025-02-16 07:35:49',
                'items' => [
                    ['type_id' => 51, 'model_id' => 156, 'reasoning' => null, 'assets' => [['asset_id' => 7919, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2024-12-13 00:00:00', 'return_at' => '2025-02-16 07:35:49']]],
                ],
            ],
            [
                'request_number' => '2024-12-0036',
                'user_npk' => '073775',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'return_date' => '2024-12-27 11:24:40',
                'items' => [
                    ['type_id' => 51, 'model_id' => 150, 'reasoning' => null, 'assets' => [['asset_id' => 7835, 'condition' => 'bagus', 'location_id' => 120, 'assigned_at' => '2024-12-27 00:00:00', 'return_at' => '2024-12-27 11:24:40']]],
                ],
            ],
            [
                'request_number' => '2024-12-0037',
                'user_npk' => '134408',
                'admin_npk' => '225164',
                'return_admin_npk' => '053573',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'return_date' => '2024-12-27 16:13:29',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 10603, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2024-12-27 00:00:00', 'return_at' => '2024-12-27 16:13:29']]],
                ],
            ],
            [
                'request_number' => '2024-12-0038',
                'user_npk' => '110018',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'return_date' => '2025-02-15 22:48:23',
                'items' => [
                    ['type_id' => 51, 'model_id' => 137, 'reasoning' => null, 'assets' => [['asset_id' => 6380, 'condition' => 'bagus', 'location_id' => 230, 'assigned_at' => '2024-12-27 00:00:00', 'return_at' => '2025-02-15 22:48:23']]],
                ],
            ],
            [
                'request_number' => '2024-12-0039',
                'user_npk' => '194711',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2024-12-27 00:00:00',
                'return_date' => '2025-02-16 04:46:19',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7887, 'condition' => 'bagus', 'location_id' => 229, 'assigned_at' => '2024-12-27 00:00:00', 'return_at' => '2025-02-16 04:46:19']]],
                ],
            ],
            [
                'request_number' => '2025-01-0020',
                'user_npk' => '033019',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-01-24 00:00:00',
                'return_date' => '2025-01-24 11:19:37',
                'items' => [
                    ['type_id' => 50, 'model_id' => 97, 'reasoning' => null, 'assets' => [['asset_id' => 6532, 'condition' => 'bagus', 'location_id' => 223, 'assigned_at' => '2025-01-24 00:00:00', 'return_at' => '2025-01-24 11:19:37']]],
                ],
            ],
            [
                'request_number' => '2025-02-0020',
                'user_npk' => '114236',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-16 00:00:00',
                'return_date' => '2026-05-04 14:34:39',
                'items' => [
                    ['type_id' => 51, 'model_id' => 136, 'reasoning' => null, 'assets' => [['asset_id' => 4116, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2025-02-16 00:00:00', 'return_at' => '2026-05-04 14:34:39']]],
                ],
            ],
            [
                'request_number' => '2025-02-0021',
                'user_npk' => '114200',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-02-28 00:00:00',
                'return_date' => '2025-08-04 09:42:50',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7857, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2025-02-28 00:00:00', 'return_at' => '2025-08-04 09:42:50']]],
                ],
            ],
            [
                'request_number' => '2025-03-0009',
                'user_npk' => '309018',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-03-18 00:00:00',
                'return_date' => '2025-03-18 14:33:48',
                'items' => [
                    ['type_id' => 51, 'model_id' => 160, 'reasoning' => null, 'assets' => [['asset_id' => 10717, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2025-03-18 00:00:00', 'return_at' => '2025-03-18 14:33:48']]],
                ],
            ],
            [
                'request_number' => '2025-09-0009',
                'user_npk' => '255513',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2025-09-23 00:00:00',
                'return_date' => '2025-09-23 17:41:52',
                'items' => [
                    ['type_id' => 51, 'model_id' => 145, 'reasoning' => null, 'assets' => [['asset_id' => 7868, 'condition' => 'bagus', 'location_id' => 221, 'assigned_at' => '2025-09-23 00:00:00', 'return_at' => '2025-09-23 17:41:52']]],
                ],
            ],
            [
                'request_number' => '2026-02-0013',
                'user_npk' => '300317',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-02-20 00:00:00',
                'return_date' => '2026-02-23 09:07:19',
                'items' => [
                    ['type_id' => 60, 'model_id' => 410, 'reasoning' => null, 'assets' => [['asset_id' => 8105, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2026-02-20 00:00:00', 'return_at' => '2026-02-23 09:07:19']]],
                ],
            ],
            [
                'request_number' => '2026-03-0011',
                'user_npk' => '130072',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-03-04 00:00:00',
                'return_date' => '2026-03-13 11:23:28',
                'items' => [
                    ['type_id' => 51, 'model_id' => 158, 'reasoning' => null, 'assets' => [['asset_id' => 8051, 'condition' => 'bagus', 'location_id' => 121, 'assigned_at' => '2026-03-04 00:00:00', 'return_at' => '2026-03-13 11:23:28']]],
                ],
            ],
            [
                'request_number' => '2026-05-0019',
                'user_npk' => '235330',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-18 00:00:00',
                'return_date' => '2026-05-18 16:35:20',
                'items' => [
                    ['type_id' => 51, 'model_id' => 151, 'reasoning' => null, 'assets' => [['asset_id' => 7844, 'condition' => 'bagus', 'location_id' => 140, 'assigned_at' => '2026-05-18 00:00:00', 'return_at' => '2026-05-18 16:35:20']]],
                ],
            ],
            [
                'request_number' => '2026-05-0020',
                'user_npk' => '130096',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'return_date' => '2026-05-25 16:18:20',
                'items' => [
                    ['type_id' => 51, 'model_id' => 166, 'reasoning' => null, 'assets' => [['asset_id' => 11951, 'condition' => 'bagus', 'location_id' => 117, 'assigned_at' => '2026-05-25 00:00:00', 'return_at' => '2026-05-25 16:18:20']]],
                ],
            ],
            [
                'request_number' => '2026-05-0021',
                'user_npk' => '235264',
                'admin_npk' => '225164',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-05-25 00:00:00',
                'return_date' => '2026-05-25 13:58:24',
                'items' => [
                    ['type_id' => 51, 'model_id' => 163, 'reasoning' => null, 'assets' => [['asset_id' => 10763, 'condition' => 'bagus', 'location_id' => 242, 'assigned_at' => '2026-05-25 00:00:00', 'return_at' => '2026-05-25 13:58:24']]],
                ],
            ],
            [
                'request_number' => '2026-09-0020',
                'user_npk' => '194711',
                'admin_npk' => '053573',
                'return_admin_npk' => '225164',
                'req_type' => 'lt',
                'reasoning' => null,
                'start_date' => '2026-09-14 00:00:00',
                'return_date' => '2026-09-18 17:38:39',
                'items' => [
                    ['type_id' => 51, 'model_id' => 139, 'reasoning' => null, 'assets' => [['asset_id' => 8061, 'condition' => 'bagus', 'location_id' => 215, 'assigned_at' => '2026-09-14 00:00:00', 'return_at' => '2026-09-18 17:38:39']]],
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

        $existingAssets = [];
        foreach (DB::table('assets')->select(['id', 'status', 'updated_at'])->get() as $assetRow) {
            $existingAssets[(int) $assetRow->id] = [
                'status' => (string) ($assetRow->status ?? 'tersedia'),
                'updated_at' => $assetRow->updated_at ? substr((string) $assetRow->updated_at, 0, 19) : null,
            ];
        }

        $existingHistoricalKeys = [];
        $existingHistRows = DB::table('request_fulfillments as rf')
            ->join('request_items as ri', 'ri.id', '=', 'rf.request_item_id')
            ->join('requests as r', 'r.id', '=', 'ri.request_id')
            ->join('request_returns as rr', 'rr.id', '=', 'rf.return_id')
            ->whereNotNull('rf.asset_id')
            ->whereNotNull('rf.return_id')
            ->select(['rf.asset_id', 'r.user_id', 'rf.assigned_at', 'rr.completed_at'])
            ->get();
        foreach ($existingHistRows as $eh) {
            $k = (int) $eh->asset_id . '|' . (int) $eh->user_id . '|' . substr((string) $eh->assigned_at, 0, 19) . '|' . substr((string) $eh->completed_at, 0, 19);
            $existingHistoricalKeys[$k] = true;
        }

        $seededRequests = 0;
        $seededAssets = 0;
        $skippedDuplicateOrMissingAsset = 0;
        $skippedMissingUser = 0;
        $nullOrgCount = 0;
        $reassignedNumberCount = 0;

        DB::transaction(function () use (
            $records,
            $employeesByNpk,
            $fallbackAdmin,
            &$existingReqNumbers,
            &$monthSeq,
            $existingAssets,
            &$existingHistoricalKeys,
            &$seededRequests,
            &$seededAssets,
            &$skippedDuplicateOrMissingAsset,
            &$skippedMissingUser,
            &$nullOrgCount,
            &$reassignedNumberCount
        ) {
            $adminConfirmBatch = [];
            $statusLogBatch = [];
            $pendingLifecyclesByAsset = [];

            foreach ($records as $req) {
                $assignee = $employeesByNpk[$req['user_npk']] ?? null;
                if ($assignee === null) {
                    $skippedMissingUser++;
                    $this->command?->warn("ActualHistoricalRequestSeeder: Skipping {$req['request_number']} - employee_id {$req['user_npk']} not found in USER_HRIS.hrd_employee.");
                    continue;
                }

                $userId = (int) $assignee->id;
                $userName = trim((string) ($assignee->employee_name ?? '-')) ?: '-';
                $orgId = $assignee->orgchart_id !== null ? (int) $assignee->orgchart_id : null;

                $filteredItems = [];
                foreach ($req['items'] as $item) {
                    $filteredAssets = [];
                    foreach ($item['assets'] as $assetInfo) {
                        $aid = (int) $assetInfo['asset_id'];
                        $histKey = $aid . '|' . $userId . '|' . $assetInfo['assigned_at'] . '|' . $assetInfo['return_at'];
                        if (!isset($existingAssets[$aid]) || isset($existingHistoricalKeys[$histKey])) {
                            $skippedDuplicateOrMissingAsset++;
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

                if ($orgId === null) {
                    $nullOrgCount++;
                }

                $issuingAdminEmp = $employeesByNpk[$req['admin_npk']] ?? $fallbackAdmin;
                $issuingAdminId = $issuingAdminEmp !== null ? (int) $issuingAdminEmp->id : $userId;

                $returnAdminEmp = $employeesByNpk[$req['return_admin_npk']] ?? $fallbackAdmin ?? $issuingAdminEmp;
                $returnAdminId = $returnAdminEmp !== null ? (int) $returnAdminEmp->id : $issuingAdminId;
                $returnAdminName = trim((string) ($returnAdminEmp?->employee_name ?? 'Admin')) ?: 'Admin';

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
                $returnDate = $req['return_date'];
                $isSt = $req['req_type'] === 'st';
                $newAssetStatus = $isSt ? 'dipinjam_st' : 'di_assign_lt';
                $lifecycleActionType = $isSt ? 'peminjaman' : 'assignment';
                $returnLifecycleActionType = $isSt ? 'pengembalian' : 'pengembalian_assignment';
                $actionTypeLabel = $isSt ? 'Peminjaman (ST)' : 'Assignment (LT)';
                $actionWordLower = $isSt ? 'peminjaman' : 'assignment';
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
                    'status' => 'success',
                    'origin' => 'manual',
                    'opname_id' => null,
                    'created_at' => $startDate,
                    'updated_at' => $returnDate,
                ]);

                $returnId = DB::table('request_returns')->insertGetId([
                    'request_id' => $requestId,
                    'admin_id' => $returnAdminId,
                    'method' => null,
                    'scheduled_date' => null,
                    'location' => null,
                    'proof_url' => null,
                    'is_auto_set' => false,
                    'completed_at' => $returnDate,
                    'created_at' => $returnDate,
                    'updated_at' => $returnDate,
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
                        'updated_at' => $returnDate,
                    ]);

                    $effectiveReasoning = $item['reasoning'] ?? $req['reasoning'];
                    $catatanPart = !empty($effectiveReasoning)
                        ? ' Catatan: ' . rtrim((string) $effectiveReasoning, '.') . '.'
                        : '';
                    $assignNote = "{$actionTypeLabel} {$requestNumber} untuk {$userName} ({$req['user_npk']}).{$catatanPart}";
                    $returnNote = "Pengembalian {$actionTypeLabel} {$requestNumber} dari {$userName} ({$req['user_npk']}).";

                    foreach ($item['assets'] as $assetInfo) {
                        $assetId = (int) $assetInfo['asset_id'];
                        $assignedAt = $assetInfo['assigned_at'];
                        $assetReturnAt = $assetInfo['return_at'];

                        $fulfillmentId = DB::table('request_fulfillments')->insertGetId([
                            'request_item_id' => $requestItemId,
                            'asset_id' => $assetId,
                            'lot_id' => null,
                            'handover_id' => null,
                            'opname_transfer_to_at' => null,
                            'return_id' => $returnId,
                            'opname_transfer_from_at' => null,
                            'quantity_fulfilled' => 1,
                            'assigned_at' => $assignedAt,
                            'created_at' => $assignedAt,
                            'updated_at' => $assetReturnAt,
                        ]);

                        $pendingLifecyclesByAsset[$assetId][] = [
                            'assign' => [
                                'asset_id' => $assetId,
                                'request_id' => $requestId,
                                'fulfillment_id' => $fulfillmentId,
                                'action_type' => $lifecycleActionType,
                                'status' => $newAssetStatus,
                                'condition' => $assetInfo['condition'],
                                'location_id' => $assetInfo['location_id'],
                                'start_date' => $assignedAt,
                                'end_date' => $assetReturnAt,
                                'actor_id' => $userId,
                                'note' => $assignNote,
                                'previous_state' => json_encode(['status' => 'tersedia'], JSON_UNESCAPED_UNICODE),
                                'new_state' => json_encode([
                                    'status' => $newAssetStatus,
                                    'borrower_id' => $userId,
                                    'request_number' => $requestNumber,
                                ], JSON_UNESCAPED_UNICODE),
                            ],
                            'return' => [
                                'asset_id' => $assetId,
                                'request_id' => $requestId,
                                'fulfillment_id' => $fulfillmentId,
                                'action_type' => $returnLifecycleActionType,
                                'status' => 'tersedia',
                                'condition' => $assetInfo['condition'],
                                'location_id' => null,
                                'start_date' => $assetReturnAt,
                                'end_date' => null,
                                'actor_id' => $returnAdminId,
                                'note' => $returnNote,
                                'previous_state' => json_encode(['status' => $newAssetStatus], JSON_UNESCAPED_UNICODE),
                                'new_state' => json_encode(['status' => 'tersedia'], JSON_UNESCAPED_UNICODE),
                            ],
                        ];

                        $histKey = $assetId . '|' . $userId . '|' . $assignedAt . '|' . $assetReturnAt;
                        $existingHistoricalKeys[$histKey] = true;
                        $seededAssets++;
                    }
                }

                $adminConfirmBatch[] = [
                    'request_id' => $requestId,
                    'admin_id' => $issuingAdminId,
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
                    'changed_by' => $issuingAdminId,
                    'note' => $confirmNote,
                    'created_at' => $startDate,
                ];

                $statusLogBatch[] = [
                    'request_id' => $requestId,
                    'status_from' => 'borrow',
                    'status_to' => 'success',
                    'changed_by' => $returnAdminId,
                    'note' => "Seluruh {$actionWordLower} diselesaikan secara manual oleh Admin {$returnAdminName}.",
                    'created_at' => $returnDate,
                ];

                $seededRequests++;
            }

            // Compute chronological end_date for historical Pengembalian lifecycles without mutating active lifecycles
            $lifecycleBatch = [];
            if (!empty($pendingLifecyclesByAsset)) {
                $targetAssetIds = array_keys($pendingLifecyclesByAsset);
                $existingAssignDatesByAsset = [];
                foreach (
                    DB::table('asset_lifecycles')
                        ->whereIn('asset_id', $targetAssetIds)
                        ->whereIn('action_type', ['assignment', 'peminjaman'])
                        ->select(['asset_id', 'start_date'])
                        ->get() as $exRow
                ) {
                    $existingAssignDatesByAsset[(int) $exRow->asset_id][] = substr((string) $exRow->start_date, 0, 19);
                }

                foreach ($pendingLifecyclesByAsset as $assetId => $pairs) {
                    usort($pairs, fn ($a, $b) => strcmp($a['assign']['start_date'], $b['assign']['start_date']) ?: strcmp($a['return']['start_date'], $b['return']['start_date']));

                    $allAssignStarts = $existingAssignDatesByAsset[$assetId] ?? [];
                    foreach ($pairs as $pair) {
                        $allAssignStarts[] = $pair['assign']['start_date'];
                    }
                    sort($allAssignStarts);

                    $assetMeta = $existingAssets[$assetId];
                    $isCurrentlyActiveLoan = in_array($assetMeta['status'], ['di_assign_lt', 'dipinjam_st'], true);
                    $isCurrentlyDeleted = $assetMeta['status'] === 'dihapus';

                    foreach ($pairs as $idx => $pair) {
                        $lifecycleBatch[] = $pair['assign'];

                        $retEntry = $pair['return'];
                        $retStart = $retEntry['start_date'];

                        $nextStart = null;
                        if (isset($pairs[$idx + 1])) {
                            $cand = $pairs[$idx + 1]['assign']['start_date'];
                            if ($cand >= $retStart) {
                                $nextStart = $cand;
                            }
                        }
                        if ($nextStart === null) {
                            foreach ($allAssignStarts as $cand) {
                                if ($cand >= $retStart && $cand !== $pair['assign']['start_date']) {
                                    $nextStart = $cand;
                                    break;
                                }
                            }
                        }

                        if ($nextStart !== null) {
                            $retEntry['end_date'] = $nextStart;
                        } elseif ($isCurrentlyActiveLoan) {
                            $retEntry['end_date'] = $retStart;
                        } elseif ($isCurrentlyDeleted) {
                            $retEntry['end_date'] = ($assetMeta['updated_at'] && $assetMeta['updated_at'] >= $retStart)
                                ? $assetMeta['updated_at']
                                : $retStart;
                        }

                        $lifecycleBatch[] = $retEntry;
                    }
                }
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

        $this->command?->info("ActualHistoricalRequestSeeder: Seeded {$seededRequests} request(s) covering {$seededAssets} historical fulfillment(s).");
        if ($skippedDuplicateOrMissingAsset > 0) {
            $this->command?->info("ActualHistoricalRequestSeeder: Skipped {$skippedDuplicateOrMissingAsset} already-seeded/missing asset fulfillment(s).");
        }
        if ($skippedMissingUser > 0) {
            $this->command?->warn("ActualHistoricalRequestSeeder: Skipped {$skippedMissingUser} request(s) due to missing USER_HRIS employee.");
        }
        if ($nullOrgCount > 0) {
            $this->command?->warn("ActualHistoricalRequestSeeder: {$nullOrgCount} seeded request(s) have null org_id (employee orgchart_id is null in USER_HRIS).");
        }
        if ($reassignedNumberCount > 0) {
            $this->command?->warn("ActualHistoricalRequestSeeder: Reassigned {$reassignedNumberCount} request_number(s) to avoid collision with existing requests.");
        }
    }
}
