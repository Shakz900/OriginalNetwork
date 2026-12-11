<?php
declare(strict_types=1);

namespace Network\Core\Gear;

/**
 * Data-driven catalogue of CosmicPE Item Mods (wiki: Item Mods).
 *
 * Every entry is a wiki "Available Item Mods" row: name, the piece it goes
 * on, and its wiki description. Numeric fields carry ONLY unconditional flat
 * modifiers stated on the wiki; everything conditional, proc-based or tied
 * to a system this plugin does not have (pets, soul-mode costs, /end-only
 * rules) stays in "desc" as text and is NOT faked into a number.
 *
 * Field conventions (all decimals, e.g. 0.075 = +7.5%):
 *  out      unconditional outgoing damage bonus
 *  in       unconditional incoming damage reduction (positive = less damage)
 *  projIn   unconditional incoming projectile damage reduction
 *  pveOut   unconditional outgoing damage vs mobs/bosses
 *  bossOut  unconditional outgoing damage vs bosses
 *  axeOut   unconditional outgoing damage while wielding an axe
 *  swordOut unconditional outgoing damage while wielding a sword
 *  bowOut   unconditional outgoing damage with a bow (negative = penalty)
 *  hearts   unconditional +max hearts
 *  dodge    unconditional dodge chance
 *  flags    string tokens for immunities / behaviours (see CosmicGearCombat)
 *
 * Slots: helmet, amulet (chestplate), backpack (chestplate), belt
 * (leggings), boots, sword, axe, pickaxe, tool, weapon. Chestplate and
 * leggings mods need an Armor Socket of the matching type first (wiki:
 * Item Mods); boots, helmets, swords, axes and pickaxes do not.
 *
 * Multi-Mods (one item carrying up to three mods) are pre-set on CosmicPE
 * and cannot be made; this catalogue lists single mods only.
 */
final class CosmicItemModCatalog{
    /** @var array<string, array<string, mixed>> */
    private const MODS = [
        "40k_gold_chain" => ["name" => "40K Gold Chain", "slot" => "amulet", "desc" => "+2% /sell prices."],
        "amulet_of_angels" => ["name" => "Amulet of Angels", "slot" => "amulet", "desc" => "Immune to Nature's Wrath. Immune to Revenge of Yijki.", "flags" => ["immune_nature_wrath", "immune_revenge_of_yijki"]],
        "amulet_of_corruption" => ["name" => "Amulet of Corruption", "slot" => "amulet", "desc" => "Immune to enemy armor crystals of same type on attached item."],
        "amulet_of_destruction" => ["name" => "Amulet of Destruction", "slot" => "amulet", "desc" => "+7.5% Outgoing Damage.", "out" => 0.075],
        "amulet_of_kings" => ["name" => "Amulet of Kings", "slot" => "amulet", "desc" => "15% chance for /end envoy chest loot to auto-/collect."],
        "anti_corona_mask" => ["name" => "Anti Corona Mask", "slot" => "helmet", "desc" => "Immune to Teleblock. 2% chance to proc Regeneration 2 for 25s.", "flags" => ["immune_teleblock"]],
        "autumn_amulet" => ["name" => "Autumn Amulet", "slot" => "amulet", "desc" => "+33% healing from Divine Enlighted. Each time you enter combat: no cooldown on 1st Phoenix proc, -15% Incoming Damage for 20s, Absorption V for 20s."],
        "baby_reindeer" => ["name" => "Baby Reindeer", "slot" => "backpack", "desc" => "Breaks enemy Silence, Blackout (33% chance on incoming damage). Blood Pact ability (50% chance for incoming damage that would kill you or bring your health to <= 6HP to be redirected at a nearby in-combat ally within 8 blocks for 2x the damage; if no allies are within 8 blocks, you receive -25% incoming damage when <= 6HP). Furry Friend ability (receive Absorption V for 8s if an incoming attack brings your health to <= 20HP, 30s cooldown)."],
        "bandolier_belt" => ["name" => "Bandolier Belt", "slot" => "belt", "desc" => "Bypass enemy Witch Hat. Immune to Deep Bleed slowness. Limits enemy stackable enchant level by 50%.", "flags" => ["immune_deep_bleed_slowness"]],
        "big_timbs" => ["name" => "Big Timbs", "slot" => "boots", "desc" => "35% chance on incoming damage to negate enemy Rage stack multipliers. Immune to Hero Killer. 40% chance to negate enemy outgoing Heroic Pet abilities. Gears IV.", "flags" => ["immune_hero_killer", "gears"]],
        "blade_of_darkness" => ["name" => "Blade of Darkness", "slot" => "sword", "desc" => "2% chance to proc Revenge of Yijki. 4% Chain Lifesteal V. 33% chance to reflect Traps. Soul Siphon III. Headless III. Immune to Blindness.", "flags" => ["immune_blindness"]],
        "blade_of_love" => ["name" => "Blade of Love", "slot" => "sword", "desc" => "2% Chain Lifesteal V."],
        "blighted_life_support" => ["name" => "Blighted Life Support", "slot" => "backpack", "desc" => "Juiced Up Ability (+1.5% Outgoing Damage for every 10% HP you are down). -35% Incoming Projectile Damage. Immune to Tombstone. 10% chance to negate enemy (Vengeful) Diminish.", "projIn" => 0.35, "flags" => ["immune_tombstone"]],
        "blood_diamond_amulet" => ["name" => "Blood Diamond Amulet", "slot" => "amulet", "desc" => "50% chance to reduce Blacksmith Pet's EXP cost by 25%. Immune to World Destroyer Cage tick damage. Immune to Hero Killer. Dulled Strikes Ability (2.5% chance to increasingly reduce incoming damage per incoming attack up to a max of -15% for 8s; each hit received during this time converts to increased outgoing damage up to a max of 7.5% and increased soul Enchant damage by +50% for 8s following the initial proc).", "flags" => ["immune_hero_killer"]],
        "bone_grinder" => ["name" => "Bone Grinder", "slot" => "pickaxe", "desc" => "Telepathy IV. Insta-break Netherrack (even when flying). Atomic Detonate V. Auto Sell. Auto Smelt III. Fuse. Obsidian Destroyer V. Explosives Expert. -7% Incoming Damage. Immune to Explosions.", "in" => 0.07, "flags" => ["immune_explosions", "auto_sell", "auto_smelt", "telepathy"]],
        "boosted_chainsaw" => ["name" => "Boosted Chainsaw", "slot" => "axe", "desc" => "50% chance to bypass (Martyr) Valor. Double Strike III. 2.5% chance to silence enemy Soul Enchants for 8s. Negate enemy Preserved Snowflake."],
        "boots_of_retaliation" => ["name" => "Boots of Retaliation", "slot" => "boots", "desc" => "+15% Outgoing Damage to Bosses. +10% Incoming Damage.", "bossOut" => 0.15, "in" => -0.10],
        "bug_out_bag" => ["name" => "Bug-Out Bag", "slot" => "backpack", "desc" => "10% chance to keep each equipped item on death."],
        "bunny_ears" => ["name" => "Bunny Ears", "slot" => "helmet", "desc" => "Ethereal Dodge II."],
        "bunny_slippers" => ["name" => "Bunny Slippers", "slot" => "boots", "desc" => "Lava Walker. 2% Dodge.", "dodge" => 0.02, "flags" => ["lava_strider"]],
        "calculator" => ["name" => "Calculator", "slot" => "axe", "desc" => "Opening Combo V. Soul Master IV. 50% chance to block Divine Immolation. 3% chance when dealing damage to silence your enemy's Heroic Weapon Enchants for 5s. 2.5% chance when dealing damage to make your enemy's Soul Enchants cost 10x more for 5s."],
        "camouflage_yeezys" => ["name" => "Camouflage Yeezys", "slot" => "boots", "desc" => "40% chance to negate Soul Trap. Demonic Gateway V.", "flags" => ["immune_soul_trap"]],
        "candy_blade" => ["name" => "Candy Blade", "slot" => "sword", "desc" => "Chain Lifesteal X. Sugar Burst Ability (10% chance to deal damage 20% more often for 3s)."],
        "carver" => ["name" => "Carver", "slot" => "sword", "desc" => "15% chance to deal 2x Divine Immolation tick damage (costs 2x extra souls on proc). 33% chance to bypass Heroic Armor. Damage you dodge has 3% chance to deal +50% Outgoing Soul Enchant Damage for 5s. 66% chance to silence your enemy's Rogue for 8s."],
        "chad_sunglasses" => ["name" => "Chad Sunglasses", "slot" => "helmet", "desc" => "Immune to Abominable Snowman. Immune to World Destroyer.", "flags" => ["immune_world_destroyer"]],
        "chain_belt" => ["name" => "Chain Belt", "slot" => "belt", "desc" => "Auto Bless. 2x damage to /stronghold blocks. +2.5% Outgoing Damage.", "out" => 0.025, "flags" => ["auto_bless"]],
        "corona_beer_bottle" => ["name" => "Corona Beer Bottle", "slot" => "sword", "desc" => "+3.5% Outgoing Damage. Mighty Cleave V.", "out" => 0.035],
        "corpse_grinder" => ["name" => "Corpse Grinder", "slot" => "axe", "desc" => "Double Strike II. Bypasses Dodge. 2x Outgoing Durability Damage. +15% Outgoing Damage for 30s whenever you kill an enemy player. Death Coffin III."],
        "corrupt_cosmonaut_helmet" => ["name" => "Corrupt Cosmonaut Helmet", "slot" => "helmet", "desc" => "Immune to Neutralize. 50% Silence Duration.", "flags" => ["immune_neutralize"]],
        "corrupt_greataxe" => ["name" => "Corrupt Greataxe", "slot" => "axe", "desc" => "Bypass Defensive Armor Set Bonuses."],
        "cosmic_cape" => ["name" => "Cosmic Cape", "slot" => "backpack", "desc" => "Immune to Hero Killer. Decreases incoming damage from Soul Enchants by 15%. 2.5% chance to negate enemy Shockwave and (Guided) Rocket Escape on outgoing damage for 10 seconds. Increases outgoing damage by up to 15% when under 50% HP.", "flags" => ["immune_hero_killer"]],
        "cosmic_key" => ["name" => "Cosmic Key", "slot" => "axe", "desc" => "Up to 10% chance to dodge Deathbringer (when health is below 10 HP). Up to +10% Outgoing Damage (when health is below 15 HP). Divine Immolation IV. Titan Attribute: Atlas 3."],
        "cosmicpe_hat" => ["name" => "CosmicPE Hat", "slot" => "helmet", "desc" => "5% chance to not consume Stellar Stone on spin."],
        "cowboy_boots" => ["name" => "Cowboy Boots", "slot" => "boots", "desc" => "Immune to enemy enchants when under 6HP. +1% Outgoing Damage per 2HP when under 20HP."],
        "cranked_amulet" => ["name" => "Cranked Amulet", "slot" => "amulet", "desc" => "Immune to Hero Killer. 8% chance to double proc offensive Heroic Enchants. 3% chance to silence enemy Soul Enchants for 6s. Escape Hatch Ability (if your health is below 8 HP and a player uses a Heroic Pet on you, they are launched into the air; cooldown: 2 minutes).", "flags" => ["immune_hero_killer"]],
        "crocs_gators" => ["name" => "Crocs Gators", "slot" => "boots", "desc" => "33% chance to reflect cage back at the user. Immune to Slownesses/Freezes. 2% chance when (Mighty) Cactus procs to deal +10% Outgoing Damage and receive -3% Incoming Damage for 5s.", "flags" => ["immune_slowness", "immune_freeze"]],
        "cupids_heart" => ["name" => "Cupid's Heart", "slot" => "belt", "desc" => "Bypass enemy (Paladin) Armored. Holy Aegis VII. +10% Outgoing Damage to Silenced enemies."],
        "cursed_wings" => ["name" => "Cursed Wings", "slot" => "backpack", "desc" => "-75% Silence Duration. Blocks all enemy Rocket Escape. -3% Incoming Damage.", "in" => 0.03, "flags" => ["immune_rocket_escape"]],
        "dead_end_backpack" => ["name" => "Dead End Backpack", "slot" => "backpack", "desc" => "Immune to (Titan) Trap. Overworld Effects: 15% chance to deal double Bleed stacks, -20% Incoming Soul Enchant Damage. /end Effects: 15% chance to negate Bleed stacks, 35% chance to double the /end envoy timer reduction when killing mobs, -7.5% Incoming Axe Damage in the /end.", "flags" => ["immune_trap"]],
        "deadpuddle" => ["name" => "Deadpuddle", "slot" => "helmet", "desc" => "25% chance to receive 2x items in /end envoy chests. +25% Outgoing PvE Damage in /end. 5% chance to proc Teleblock in /end."],
        "deep_space_backpack" => ["name" => "Deep Space Backpack", "slot" => "backpack", "desc" => "+3% Outgoing Damage. Immune to Soul Trap.", "out" => 0.03, "flags" => ["immune_soul_trap"]],
        "divine_sash" => ["name" => "Divine Sash", "slot" => "belt", "desc" => "Auto Bless.", "flags" => ["auto_bless"]],
        "doomsday_helmet" => ["name" => "Doomsday Helmet", "slot" => "helmet", "desc" => "Able to see invisible players (Feign Death)."],
        "doomsday_machete" => ["name" => "Doomsday Machete", "slot" => "sword", "desc" => "Increases outgoing damage from Soul Enchants by 1.25x."],
        "drinking_helmet" => ["name" => "Drinking Helmet", "slot" => "helmet", "desc" => "Ghostly Ghost III."],
        "easter_basket" => ["name" => "Easter Basket", "slot" => "tool", "desc" => "2x damage to /stronghold blocks. 10% chance for 2x /lms rewards. -10% Incoming Damage.", "in" => 0.10],
        "firework_rocket" => ["name" => "Firework Rocket", "slot" => "axe", "desc" => "Titan Trap III."],
        "first_aid_fannyy_pack" => ["name" => "First-Aid Fannyy Pack", "slot" => "belt", "desc" => "50% chance to negate Blackout proc."],
        "flaming_halo" => ["name" => "Flaming Halo", "slot" => "helmet", "desc" => "+4% Outgoing Damage.", "out" => 0.04],
        "frostbound_sword" => ["name" => "Frostbound Sword", "slot" => "sword", "desc" => "Opening Combo VI. 2.5% chance to silence enemy (Demonic) Lifesteal for 3s. 1% chance to silence enemy Titan Attributes for 3s. +5% Outgoing Damage. Increases outgoing damage from Soul Enchants by 1.25x.", "out" => 0.05],
        "golden_admirer" => ["name" => "Golden Admirer", "slot" => "axe", "desc" => "Disables enemy Cursed Wings and Witch Hat for 10s. Outgoing Damage has 50% chance to remove any active Trap/Slowness effect on you."],
        "grim_axe" => ["name" => "Grim Axe", "slot" => "axe", "desc" => "Opening Combo V. Soul Master VI. 1% chance to silence enemy Soul Harvester for 3s. +2% Outgoing Damage to enemies with Soul Mode active."],
        "grim_cloak" => ["name" => "Grim Cloak", "slot" => "backpack", "desc" => "-50% Incoming Rogue Damage. Increases Combat Tag on players by 3s. 1% chance to /fix all when taking damage."],
        "gucci_belt" => ["name" => "Gucci Belt", "slot" => "belt", "desc" => "-25% Incoming Projectile Damage. All pearls act as Escapist Pearls.", "projIn" => 0.25, "flags" => ["escapist_pearls"]],
        "hazmat_boots" => ["name" => "Hazmat Boots", "slot" => "boots", "desc" => "Auto Bless. Chance to activate Stitches Pet (7x7 for 20s).", "flags" => ["auto_bless"]],
        "hazmat_helmet" => ["name" => "Hazmat Helmet", "slot" => "helmet", "desc" => "Immune to Freezes.", "flags" => ["immune_freeze"]],
        "heartbreaker" => ["name" => "Heartbreaker", "slot" => "sword", "desc" => "Bypass enemy (Vengeful) Diminish. +1% Damage for each enemy level of (Planetary) Deathbringer. Martyr Valor V. Reality Inversion V."],
        "ice_crown" => ["name" => "Ice Crown", "slot" => "helmet", "desc" => "-5% Incoming Damage. Reflects (Titan) Trap effect on enemy.", "in" => 0.05, "flags" => ["immune_trap"]],
        "icicle_amulet" => ["name" => "Icicle Amulet", "slot" => "amulet", "desc" => "Immune to enemy Amulet of Corruption. Immune to Soul Tether, Soul Trap. Immune to Hero Killer. +15% Outgoing Soul Enchant Damage. -25% damage from enemy Rage.", "flags" => ["immune_soul_trap", "immune_hero_killer"]],
        "infinity_belt" => ["name" => "Infinity Belt", "slot" => "belt", "desc" => "Equipped armor will regain to 10% durability instead of breaking (Cooldown: 10m). Immune to Soul Trap. Immune to (Obsidian) Guardians. Negates enemy (Reinforced) Tank.", "flags" => ["immune_soul_trap"]],
        "jelly_roll" => ["name" => "Jelly Roll", "slot" => "belt", "desc" => "+5% Outgoing PvP Damage when using an axe. Auto Bless. Immune to Banshee/Bloodhound Pet when below 20% HP. Silence enemy's Blackout when they're below 10HP. Allows 1 Ender Pearl use at /strongholds every 5m.", "axeOut" => 0.05, "flags" => ["auto_bless"]],
        "jumbo_chocolate_sword" => ["name" => "Jumbo Chocolate Sword", "slot" => "sword", "desc" => "Devour V. +15% Outgoing PvE Damage.", "pveOut" => 0.15],
        "keg" => ["name" => "Keg", "slot" => "backpack", "desc" => "-75% Silence Duration. Blocks all enemy Ragdoll and Rocket Escape. -15% Incoming Soul Enchant Damage.", "flags" => ["immune_rocket_escape"]],
        "kings_sceptre" => ["name" => "King's Sceptre", "slot" => "sword", "desc" => "Master Inquisitive V. 2x mob drops from spawner mobs. Auto /sell spawner mob drops."],
        "knights_helmet" => ["name" => "Knight's Helmet", "slot" => "helmet", "desc" => "Immune to Teleblock. Aquatic. All pearls act as Escapist Pearls. 2% chance to proc Arcane TNT when damaged.", "flags" => ["immune_teleblock", "aquatic", "escapist_pearls"]],
        "leviathan_trophy" => ["name" => "Leviathan Trophy", "slot" => "helmet", "desc" => "Immune to enemy Amulet of Corruption. +1 Max Heart. 3% chance to silence enemy Soul Enchants (7 block radius, 7s).", "hearts" => 1],
        "lost_amulet" => ["name" => "Lost Amulet", "slot" => "amulet", "desc" => "50% Neutralize Negation. -5% Incoming Damage. Increases outgoing damage from Soul Enchants by 1.1x.", "in" => 0.05],
        "luau_lei" => ["name" => "Luau Lei", "slot" => "amulet", "desc" => "+25% Outgoing Soul Enchant Damage. Chance to block Soul Enchant Damage Multipliers."],
        "mainframe_boots" => ["name" => "Mainframe Boots", "slot" => "boots", "desc" => "Gears IV. 5% chance to silence enemy (Heroic) Enchant Reflect for 5s. Immune to Deep Bleed slowness and Soul Trap. 5% chance to negate enemy rogue for 5s when their health is below 20 HP.", "flags" => ["immune_deep_bleed_slowness", "immune_soul_trap", "gears"]],
        "matrix_master_belt" => ["name" => "Matrix Master Belt", "slot" => "belt", "desc" => "Limits enemy stackable enchant level by 50%. Immune to World Destroyer Pet. 10% chance to block Soul Enchant Damage Multipliers. 25% chance to not proc pet cooldowns.", "flags" => ["immune_world_destroyer"]],
        "memento_mori" => ["name" => "Memento Mori", "slot" => "amulet", "desc" => "Nature Wrath V (cannot be blocked by Amulet of Angels / Preserved Snowflake item mods). 2% chance to proc EMP pulse, combat tagging enemies (Radius: 10x48x10). +5% Outgoing Damage to players wielding Diamond weapons."],
        "moon_boots" => ["name" => "Moon Boots", "slot" => "boots", "desc" => "Increases outgoing armor set bonus / crystal damage by 1.2x."],
        "morningstar" => ["name" => "Morningstar", "slot" => "axe", "desc" => "Negates outgoing Knockback. Immune to Exploding Turkey. Immune to Shockwave.", "flags" => ["immune_shockwave"]],
        "multi_colored_popsicle" => ["name" => "Multi-Colored Popsicle", "slot" => "sword", "desc" => "Immune to Soul Trap.", "flags" => ["immune_soul_trap"]],
        "mutated_blood_diamond_amulet" => ["name" => "Mutated Blood Diamond Amulet", "slot" => "amulet", "desc" => "50% chance to reduce Blacksmith Pet's EXP cost by 25%. Immune to World Destroyer Cage tick damage. Immune to Hero Killer. Dulled Strikes Ability (2.5% chance to increasingly reduce incoming damage per incoming attack up to a max of -15% for 8s; each hit received during this time converts to increased outgoing damage up to a max of 7.5% and increased soul Enchant damage by +50% for 8s following the initial proc). World Destroyer Pet tick damage heals instead of hurts you. 50% chance to reduce Blacksmith Pet's EXP cost by a total of 50%.", "flags" => ["immune_hero_killer"]],
        "mutated_cranked_amulet" => ["name" => "Mutated Cranked Amulet", "slot" => "amulet", "desc" => "Immune to Hero Killer. 8% chance to double proc offensive Heroic Enchants. 3% chance to silence enemy Soul Enchants for 6s. Escape Hatch Ability (if your health is below 8 HP and a player uses a Heroic Pet on you, they are launched into the air; cooldown: 2 minutes). Mage Thief Ability (3.5% chance to block nearby enemy's Soul Enchant Damage Multipliers for 10s in 7x7 area; gain +5% Soul Enchant Damage (up to a max of +35%) per enemy blocked with Mage Thief; cooldown: 2 minutes).", "flags" => ["immune_hero_killer"]],
        "mutated_mary_janes_boots" => ["name" => "Mutated Mary Jane's Boots", "slot" => "boots", "desc" => "Gears IV. A Little (M)Alice Ability: when entering combat, damage is collected in a bank for 30s. When the bank reaches certain thresholds, crouch to activate the applicable effects: Tier I (Gears V for 15s, Silence enemies within 3 blocks for 10s, Proc Blackout V on the next enemy you hit); Tier II (-10% Incoming Damage for 15s, Silence enemy pets within 5 blocks for 15s, Chance to pull enemy toward you when dealing damage for 15s); Tier III (Freeze all enemies within 7 blocks for 0.5s, Bypass enemy (Paladin) Armored and (Martyr) Valor when dealing damage for 10s, (Obsidian) Guardians do not target you for 15s, Block enemy Phoenix for 15s, Block enemy Rocket Escape for 15s).", "flags" => ["gears"]],
        "mutated_seasons_beatings" => ["name" => "Mutated Season's Beatings", "slot" => "sword", "desc" => "+7% Outgoing Damage to players wielding weapons with Hero Killer. +10% Outgoing Damage to enemies with Soul Mode activated. 3.5% chance to silence enemy (Reflective) Block for 8s. (Demonic) Lifesteal also repairs your armor by up to 3%. Outgoing Damage while Frozen or Slowed has a 12.5% chance to remove the Freeze or Slow effect. +10% Rage Damage. Soul Master VI."],
        "mutated_spinal_tap" => ["name" => "Mutated Spinal Tap", "slot" => "sword", "desc" => "Hysteria Ability (every player you hit grants you 1 Hysteria stack up to a max of 5 stacks for 4s; for every stack you have you receive +2% Outgoing Damage and +4% Outgoing Soul Enchant Damage; on your first hit at 5 stacks, you are guaranteed to proc Blackout 4). 2% chance to proc Rogue II (when attacking enemies from behind). 4% chance to negate enemy Witch Hats for 10s. 10% chance to block Divine Immolation."],
        "mutated_tommy_tail" => ["name" => "Mutated Tommy Tail", "slot" => "backpack", "desc" => "+5% Outgoing PvP Damage when using a sword. Immune to Hero Killer. 7.5% chance to block Soul Enchant Damage. 2% chance to activate a LVL 10 Banshee Pet effect (when taking damage). Double Strike on any hit that makes your enemy's (Guided) Rocket Escape proc. Immune to (Lethal) Sniper. Increases outgoing damage by up to 10% when under 60% HP.", "swordOut" => 0.05, "flags" => ["immune_hero_killer"]],
        "mutated_whisk_taker" => ["name" => "Mutated Whisk Taker", "slot" => "axe", "desc" => "3% chance when hit to proc an AoE explosion which deals 5HP to all enemies in a 5x5 radius and makes you deal 20% Outgoing Damage to all affected enemies for 6s. +2.5% Outgoing Damage. 15% chance when your Rogue procs to make your enemy 45% slower for 1s. 5% chance to Teleblock. 4% chance to silence enemy Divine Immolation for 8s. Immune to Soul Tether. +3% Outgoing Damage to enemies with soul mode activated.", "out" => 0.025, "flags" => ["immune_soul_trap"]],
        "neon_emotions" => ["name" => "Neon Emotions", "slot" => "helmet", "desc" => "+6% Outgoing Damage. -2% Incoming Damage. Immune to Slowness Potion Effect.", "out" => 0.06, "in" => 0.02, "flags" => ["immune_slowness"]],
        "north_star" => ["name" => "North Star", "slot" => "helmet", "desc" => "+33% chance to negate Monopoly Mask. -33% enemy Blackout duration. Blocks all enemy (Guided) Rocket Escape. Divine Enlighted IV. +1 Max Heart.", "hearts" => 1, "flags" => ["immune_rocket_escape"]],
        "ornamental_carnage" => ["name" => "Ornamental Carnage", "slot" => "sword", "desc" => "-5% Incoming Damage. -15% Incoming Damage from enemies with Soul Mode active. Titan Trap V. +10% Outgoing Damage to trapped players. +2 blocks Divine Immolation radius. 2% chance for Dimensional Shift ability.", "in" => 0.05],
        "party_blade" => ["name" => "Party Blade", "slot" => "sword", "desc" => "Bypass enemy (Heroic) Aegis. Immune to enemy Leadership. +20% Outgoing Damage when (Titan) Trapped/Frozen."],
        "party_killer" => ["name" => "Party Killer", "slot" => "sword", "desc" => "Anti Gank II. 1% Outgoing Damage per combat tagged enemy player in your chunk (max +5%). Attacks have a 20% chance to pull target slightly towards you and push nearby enemies within a 3x3 radius of target away. Attacks combat tag all enemies within a 4x64x4 radius of target. 50% Pet Leash Negation."],
        "pepe_clapper" => ["name" => "Pepe Clapper", "slot" => "weapon", "desc" => "Convert hit players into a rare pepe."],
        "pie_belt" => ["name" => "Pie Belt", "slot" => "belt", "desc" => "+0.5% Outgoing Damage for each enemy Hunger missing. 5% chance to form a Pie Hypnosis stack. Incoming Damage is absorbed and converted into a Pie Hypnosis stack (each Pie Hypnosis stack deals +25% durability damage and increases outgoing damage by 0.5%). Pie Explosion Ability (eat a Pumpkin Pie when Pie Hypnosis stack reaches 10 to trigger Pie Explosion, healing you for 33% of total HP, fixing your armor for 25% per piece, slowing all nearby enemies and knocking them away)."],
        "portable_picnic" => ["name" => "Portable Picnic", "slot" => "backpack", "desc" => "No Food Loss. -4% Incoming Damage. +1% Food to nearby allies within 10 blocks every 10s.", "in" => 0.04],
        "power_belt" => ["name" => "Power Belt", "slot" => "belt", "desc" => "Godly Overload V."],
        "power_core" => ["name" => "Power Core", "slot" => "belt", "desc" => "Aquatic I. Lava Strider I. Ghostly Ghost III. Obsidianshield I. Gears IV.", "flags" => ["aquatic", "lava_strider", "gears"]],
        "preserved_snowflake" => ["name" => "Preserved Snowflake", "slot" => "amulet", "desc" => "Immune to Soul Tether, Soul Trap. Immune to Nature's Wrath. Able to see invisible players (Feign Death).", "flags" => ["immune_soul_trap", "immune_nature_wrath"]],
        "pylon_head" => ["name" => "Pylon Head", "slot" => "helmet", "desc" => "+1 Max Heart. Reduces the duration of active Silence or Blackout by 40% on outgoing damage. Limits enemy Amulet of Corruption so that it affects defensive Armor Crystal attributes only.", "hearts" => 1],
        "rainbow_backpack" => ["name" => "Rainbow Backpack", "slot" => "backpack", "desc" => "+1 Max Heart.", "hearts" => 1],
        "rainbow_belt" => ["name" => "Rainbow Belt", "slot" => "belt", "desc" => "-7.5% Incoming Damage when in enemy/neutral territory."],
        "ray_sabre" => ["name" => "Ray Sabre", "slot" => "sword", "desc" => "Soul Master VI. Increases outgoing damage from Soul Enchants by 1.25x. 33% chance to block Divine Immolation."],
        "rocket_boots" => ["name" => "Rocket Boots", "slot" => "boots", "desc" => "Immune to Sabotage. Gears IV.", "flags" => ["gears"]],
        "rose_amulet" => ["name" => "Rose Amulet", "slot" => "amulet", "desc" => "Immune to Snowflake Axe abilities. -50% damage from enemy Rage. Automatic Phoenix Feather (30m cooldown)."],
        "royal_belt" => ["name" => "Royal Belt", "slot" => "belt", "desc" => "25% chance to not proc pet cooldowns."],
        "royal_crown" => ["name" => "Royal Crown", "slot" => "helmet", "desc" => "Capture, destroy /stronghold caps 25% faster. -5% Incoming Damage. Immune to all types of enemy Guardians/Ruse minions.", "in" => 0.05],
        "rubber_chicken" => ["name" => "Rubber Chicken", "slot" => "pickaxe", "desc" => "Auto Sell. Atomic Detonate IV. Explosives Expert.", "flags" => ["auto_sell"]],
        "sack_of_goodies" => ["name" => "Sack of Goodies", "slot" => "backpack", "desc" => "-2% Incoming Damage. +2% Outgoing Damage. 1% chance on incoming damage to activate Skrrt / Titan Unbreaking / Witcher pet effects. 1% chance on outgoing damage to activate Banshee RKO / Bloodhound Tag pet effects.", "in" => 0.02, "out" => 0.02],
        "santa_boots" => ["name" => "Santa Boots", "slot" => "boots", "desc" => "+2 Max Hearts. -4% Incoming Damage.", "hearts" => 2, "in" => 0.04],
        "seasons_beatings" => ["name" => "Season's Beatings", "slot" => "sword", "desc" => "+7% Outgoing Damage to players wielding weapons with Hero Killer. +10% Outgoing Damage to enemies with Soul Mode activated. 3.5% chance to silence enemy (Reflective) Block for 8s. (Demonic) Lifesteal also repairs your armor by up to 3%. Outgoing Damage while Frozen or Slowed has a 12.5% chance to remove the Freeze or Slow effect. +10% Rage Damage."],
        "shock_therapy" => ["name" => "Shock Therapy", "slot" => "belt", "desc" => "Immune to Teleblock. 2.5% chance to proc Revenge of Yijki. Decreases enemy (Martyr) Valor protection (60% less damage reduction). Auto Bless.", "flags" => ["immune_teleblock", "auto_bless"]],
        "silent_death" => ["name" => "Silent Death", "slot" => "amulet", "desc" => "5% chance to afflict enemy with Silent Death ability (enemy receives +20% Incoming DMG until caster has been hit 5 times or 15 seconds has elapsed). Immune to Silent Death ability. +3% Outgoing Damage.", "out" => 0.03],
        "skull_scythe" => ["name" => "Skull Scythe", "slot" => "weapon", "desc" => "+2.5% Outgoing Damage. 10% chance to silence Amulet of Corruption for 10s.", "out" => 0.025],
        "snowflake" => ["name" => "Snowflake", "slot" => "axe", "desc" => "Snowflake Snowball ability (right-click to launch snowflake snowball; any enemy players hit receive Slowness II for 2s and take +8% Incoming Damage for 3s; 30s cooldown). Icy Wrath ability (4% chance to Deep Freeze targets, slowing them for 2s and increasing their incoming damage by +5%. 33% chance to AoE Silence enemy enchants including active soul enchants for 2s. Pulls nearby enemies towards you. Reduces outgoing enemy damage by 1% each hit for 10s up to a max of 10%). Icy Blood ability (reduces enemy health regeneration by 1% for 6s for each bleed stack they have up to a max of 20%)."],
        "soul_harvester" => ["name" => "Soul Harvester", "slot" => "sword", "desc" => "Increases outgoing damage from Soul Enchants by 1.3x. +10% Outgoing Damage to enemies with Soul Mode active. 50% chance to block Divine Immolation. -25% Soul Enchants Cost."],
        "space_belt" => ["name" => "Space Belt", "slot" => "belt", "desc" => "+5% Black Scroll Success Rate. +2% chance to not consume book on apply."],
        "sparkler" => ["name" => "Sparkler", "slot" => "sword", "desc" => "Transforms any creeper you hit into a Raid Creeper."],
        "spiked_baseball_bat" => ["name" => "Spiked Baseball Bat", "slot" => "axe", "desc" => "-5% Incoming Damage from enemies wielding Sword. +10% Outgoing Damage to enemies wielding Sword. Immune to Banshee RKO."],
        "spinal_tap" => ["name" => "Spinal Tap", "slot" => "sword", "desc" => "Hysteria Ability (every player you hit grants you 1 Hysteria stack up to a max of 5 stacks for 4s; for every stack you have you receive +2% Outgoing Damage and +4% Outgoing Soul Enchant Damage; on your first hit at 5 stacks, you are guaranteed to proc Blackout 4). 2% chance to proc Rogue II (when attacking enemies from behind). 4% chance to negate enemy Witch Hats for 10s."],
        "staff_pass" => ["name" => "Staff Pass", "slot" => "amulet", "desc" => "Immune to Arrows. -35% Outgoing Arrow Damage.", "bowOut" => -0.35, "flags" => ["immune_arrows"]],
        "stormbreaker" => ["name" => "Stormbreaker", "slot" => "axe", "desc" => "Blackout IV. Divine Immolation I. Titan Attribute: Kronos 8."],
        "surfboard" => ["name" => "Surfboard", "slot" => "backpack", "desc" => "Chance to not activate PvP custom block cooldown."],
        "surgical_mask" => ["name" => "Surgical Mask", "slot" => "helmet", "desc" => "No wiki effect listed."],
        "tactical_belt" => ["name" => "Tactical Belt", "slot" => "belt", "desc" => "Increases pet ability duration by 1.5x (Shackled Golem, Stitches, Sell Bot, Warlock, Tesla, XP Booster)."],
        "teddy_backpack" => ["name" => "Teddy Backpack", "slot" => "backpack", "desc" => "Immune to (Lethal) Sniper. Immune to Hero Killer. +2% Outgoing Damage.", "out" => 0.02, "flags" => ["immune_hero_killer"]],
        "teddy_slippers" => ["name" => "Teddy Slippers", "slot" => "boots", "desc" => "Nerf enemy Special Armor Set weapon Outgoing Damage bonuses by 50%. 33% chance to reflect enemy (Titan) Trap. -2% Incoming Damage. +1% Outgoing Damage.", "in" => 0.02, "out" => 0.01, "flags" => ["immune_trap"]],
        "the_crumble" => ["name" => "The Crumble", "slot" => "amulet", "desc" => "7.5% chance to receive -2.5% Damage (up to a max of -15% for 8s when receiving Divine Immolation damage). 5% chance to silence your enemy's Phoenix (for 6s when they're under 15HP). Immune to enemy Amulet of Corruption."],
        "the_feast" => ["name" => "The Feast", "slot" => "sword", "desc" => "Soul Tether V. -1 Food on enemy on Outgoing Damage. 20% chance to gain 1HP as you feed on your enemy. 20% chance to afflict enemies with Hunger IV for 3s."],
        "tiki_mask" => ["name" => "Tiki Mask", "slot" => "helmet", "desc" => "Limits enemy Amulet of Corruption to 1 armor set type. 25% chance to block enemy Silence. Limits enemy Silence to 60% duration."],
        "tommy_tail" => ["name" => "Tommy Tail", "slot" => "backpack", "desc" => "+5% Outgoing PvP Damage when using a sword. Immune to Hero Killer. 7.5% chance to block Soul Enchant Damage. 2% chance to activate a LVL 10 Banshee Pet effect (when taking damage). Double Strike on any hit that makes your enemy's (Guided) Rocket Escape proc. Immune to (Lethal) Sniper.", "swordOut" => 0.05, "flags" => ["immune_hero_killer"]],
        "trident_of_the_deep" => ["name" => "Trident of the Deep", "slot" => "sword", "desc" => "Blessed IV. Hex V. Mark of the Beast III (not negated by Anti M-Kit Crystals). 25% chance to bypass armor defensive bonuses."],
        "watchman_amulet" => ["name" => "Watchman Amulet", "slot" => "amulet", "desc" => "Pied Piper Effect (convert summoned enemy Guardians into your own when you hit them; you will also not be hurt by enemy (Obsidian) Guardians). Immune to World Destroyer Pet. Immune to Slownesses/Freezes.", "flags" => ["immune_world_destroyer", "immune_slowness", "immune_freeze"]],
        "whisk_taker" => ["name" => "Whisk Taker", "slot" => "axe", "desc" => "3% chance when hit to proc an AoE explosion which deals 5HP to all enemies in a 5x5 radius and makes you deal 20% Outgoing Damage to all affected enemies for 6s. +2.5% Outgoing Damage. 15% chance when your Rogue procs to make your enemy 45% slower for 1s. 5% chance to Teleblock. 4% chance to silence enemy Divine Immolation for 8s. Immune to Soul Tether. +3% Outgoing Damage to enemies with soul mode activated.", "out" => 0.025, "flags" => ["immune_soul_trap"]],
        "witch_hat" => ["name" => "Witch Hat", "slot" => "helmet", "desc" => "-25% Silence Duration. Immune to offensive Titan Attributes (Atlas, Ouranos and Prometheus). Immune to Trap. Immune to Bloodhound and Banshee Pet. 10% chance to deflect Incoming Damage onto a nearby enemy. 2% chance to activate a LVL 10 Banshee Pet effect when damaged.", "flags" => ["immune_titan_offensive", "immune_trap"]],
    ];

    /** @return array<string, array<string, mixed>> */
    public static function all(): array{ return self::MODS; }

    /** @return array<string, mixed>|null */
    public static function get(string $id): ?array{ return self::MODS[strtolower(trim($id))] ?? null; }

    public static function normalize(string $name): ?string{
        $key = strtolower(trim($name));
        $key = str_replace([" ", "-", "'"], ["_", "_", ""], $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key) ?? "";
        if(isset(self::MODS[$key])){ return $key; }
        foreach(self::MODS as $id => $mod){
            if(strtolower($mod["name"]) === strtolower(trim($name))){ return $id; }
        }
        return null;
    }

    /** @return string[] ids for one equipment slot ("amulet", "backpack", "belt", "helmet", "boots", "sword", "axe", "pickaxe", "tool", "weapon") */
    public static function forSlot(string $slot): array{
        $slot = strtolower(trim($slot));
        $result = [];
        foreach(self::MODS as $id => $mod){
            if($mod["slot"] === $slot){ $result[] = $id; }
        }
        return $result;
    }

    /** Armor Socket type a chestplate/leggings mod needs, or null when no socket is required (wiki: Item Mods). */
    public static function socketType(string $id): ?string{
        $mod = self::get($id);
        if($mod === null){ return null; }
        return match($mod["slot"]){
            "amulet" => "amulet",
            "backpack" => "backpack",
            "belt" => "belt",
            default => null,
        };
    }
}
