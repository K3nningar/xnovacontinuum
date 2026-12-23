<?php

/*
 * Author / Contributor : Nicolas BOUTINAUD (Kenningar)
 * Code Version : 0.6.0-alpha
 * Revision : 34ddc84
 * Description : Defines the technology-tree application configuration.
 */

return [
    'building_rarities' => [
        'metal' => 'ordinary',
        'crystal' => 'ordinary',
        'deuterium' => 'ordinary',
        'solar' => 'ordinary',
        'fusion' => 'remarkable',
        'robot_factory' => 'remarkable',
        'nano_factory' => 'epic',
        'defence_center' => 'exceptional',
        'hangar' => 'exceptional',
        'metal_storage' => 'remarkable',
        'crystal_storage' => 'remarkable',
        'deuterium_storage' => 'remarkable',
        'laboratory' => 'exceptional',
        'terraformer' => 'epic',
        'alliance_depot' => 'epic',
        'missile_silo' => 'exceptional',
    ],
    'buildings' => [
        ['metal', 1, 'metal_mine_level'], ['crystal', 2, 'crystal_mine_level'],
        ['deuterium', 3, 'deuterium_synthesizer_level'], ['solar', 4, 'solar_plant_level'],
        ['fusion', 12, 'fusion_plant_level', [3 => 5, 113 => 3]],
        ['robot_factory', 14, 'robot_factory_level'], ['nano_factory', 15, 'nano_factory_level', [14 => 10, 108 => 10]],
        ['defence_center', 20, 'defence_center_level'],
        ['hangar', 21, 'hangar_level', [14 => 2]],
        ['metal_storage', 22, 'metal_storage_level'], ['crystal_storage', 23, 'crystal_storage_level'],
        ['deuterium_storage', 24, 'deuterium_storage_level'], ['laboratory', 31, 'laboratory_level'],
        ['terraformer', 33, 'terraformer_level', [15 => 1, 113 => 12]], ['alliance_depot', 34, 'alliance_depot_level'],
        ['missile_silo', 44, 'missile_silo_level'],
    ],
    'moon_buildings' => [
        ['moon_base', 4101, 'moon_base_level', 'ordinary', []],
        ['phalanx', 4102, 'phalanx_level', 'epic', [4101 => 1]],
        ['jump_gate', 4103, 'jump_gate_level', 'legendary', [4101 => 1, 114 => 7]],
        ['missile_silo', 4104, 'missile_silo_level', 'exceptional', [4101 => 1]],
        ['spatial_dock', 4105, null, 'exceptional', []],
    ],
];
