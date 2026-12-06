<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Storage/Database.php';

use Network\Core\Storage\Database;

$path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'originalnetwork-db-test-' . bin2hex(random_bytes(4)) . '.sqlite';
$db = new Database($path);

try{
    $db->initialize();
    $db->touchPlayer('uuid-winner', 'Winner');
    $db->touchPlayer('uuid-loser', 'Loser');
    $db->touchPlayer('uuid-leader', 'Leader');
    $db->touchPlayer('uuid-member', 'Member');

    if($db->getPracticeRating('uuid-winner', 'nodebuff') !== 1000){
        throw new RuntimeException('Default kit rating should be 1000');
    }

    $db->recordPracticeDuel(
        'match-test-1',
        'nodebuff',
        true,
        'uuid-winner',
        'uuid-loser',
        1016,
        984,
        100,
        160
    );

    if($db->getPracticeRating('uuid-winner', 'nodebuff') !== 1016){
        throw new RuntimeException('Winner rating was not persisted');
    }
    if($db->getPracticeRating('uuid-loser', 'nodebuff') !== 984){
        throw new RuntimeException('Loser rating was not persisted');
    }
    if($db->getPracticeRating('uuid-winner', 'soup') !== 1000){
        throw new RuntimeException('Kit-specific ratings are not isolated');
    }

    $db->createFaction('faction-test', 'Knights', 'uuid-leader', 200);
    $db->addFactionMember('faction-test', 'uuid-member', 201);
    $faction = $db->getFactionForPlayer('uuid-member');
    if(($faction['name'] ?? null) !== 'Knights' || ($faction['role'] ?? null) !== 'member' || (int) ($faction['member_count'] ?? 0) !== 2){
        throw new RuntimeException('Faction membership lookup failed');
    }
    if(!$db->isFactionNameTaken('knights')){
        throw new RuntimeException('Faction name lookup should be case-insensitive');
    }
    if(count($db->getFactionMembers('faction-test')) !== 2){
        throw new RuntimeException('Faction member list count is incorrect');
    }
    if(!$db->removeFactionMember('uuid-member') || $db->getFactionForPlayer('uuid-member') !== null){
        throw new RuntimeException('Faction member removal failed');
    }
    if(!$db->deleteFaction('faction-test') || $db->getFactionForPlayer('uuid-leader') !== null){
        throw new RuntimeException('Faction deletion did not cascade to memberships');
    }

    $db->upsertEnchantmentDefinition(
        'vampiric', 'Vampiric', 'rare', 5, 'on_hit', 'Restore a little health.',
        ['effect' => 'heal', 'base_chance' => 0.08, 'cooldown_seconds' => 8]
    );
    $db->upsertEnchantmentDefinition(
        'frostbite', 'Frostbite', 'rare', 5, 'on_hit', 'Slow the target.',
        ['effect' => 'slow', 'base_chance' => 0.08, 'cooldown_seconds' => 12]
    );
    $db->upsertEnchantmentDefinition(
        'guardian', 'Guardian', 'epic', 3, 'on_damaged', 'Reduce incoming damage.',
        ['effect' => 'damage_reduction', 'base_chance' => 0.10, 'cooldown_seconds' => 10]
    );
    $db->setPlayerEnchantment('uuid-winner', 'vampiric', 3, 'helmet', 2);
    $db->setPlayerEnchantment('uuid-winner', 'frostbite', 2, 'helmet', 2);
    if(count($db->getPlayerEnchantments('uuid-winner', 'helmet')) !== 2){
        throw new RuntimeException('Player enchantments were not persisted');
    }

    $limitRejected = false;
    try{
        $db->setPlayerEnchantment('uuid-winner', 'guardian', 1, 'helmet', 2);
    }catch(RuntimeException){
        $limitRejected = true;
    }
    if(!$limitRejected){
        throw new RuntimeException('Per-item enchantment limit was not enforced');
    }

    $levelRejected = false;
    try{
        $db->setPlayerEnchantment('uuid-winner', 'vampiric', 6, 'chestplate', 2);
    }catch(RuntimeException){
        $levelRejected = true;
    }
    if(!$levelRejected){
        throw new RuntimeException('Enchantment maximum level was not enforced');
    }

    if(!$db->removePlayerEnchantment('uuid-winner', 'vampiric', 'helmet')){
        throw new RuntimeException('Player enchantment removal failed');
    }

    echo "PASS: SQLite schema, kit-specific ratings, atomic match results, faction CRUD and enchantment persistence/limits" . PHP_EOL;
}finally{
    $db->close();
    foreach([$path, $path . '-wal', $path . '-shm'] as $file){
        if(is_file($file)){
            unlink($file);
        }
    }
}
