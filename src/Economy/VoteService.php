<?php
declare(strict_types=1);

namespace Network\Core\Economy;

use Network\Core\Storage\JsonFileStore;

/**
 * Vote rewards, live where the wiki publishes them (Getting Started page):
 *
 * - Startup Fund: "Claim $100,000 Startup Fund from the vote store — no
 *   voting required." One claim per player, ever, paid from the economy
 *   into the real wallet.
 * - Daily vote rewards are BLOCKED, not faked: voting happens on
 *   vote.cosmicpe.me (CosmicPE's own site) and the wiki never lists the
 *   rewards; there is no vote-verification API for this server, so
 *   /vote claim cannot verify a vote. It says so plainly instead of
 *   handing out unverified rewards. Shaakir's decision needed: a vote
 *   site / verification endpoint for this server.
 * - Vote Store items (Coin Flip Tax Reduction, CosmicPE Graphics,
 *   Cosmo-Slot Bot Ticket Scraps, Gaming Chair Disguise, Near Upgrade,
 *   Ocean Chunk Buster, Startup Fund) have no Vote Point prices anywhere
 *   on the wiki — also blocked on his decision, not invented.
 */
final class VoteService{
    public const STARTUP_FUND = 100000;

    private string $path;
    /** @var array<string, int> player uuid => claimed at (unix) */
    private array $claimed = [];

    public function __construct(string $path){
        $this->path = $path;
        $this->load();
    }

    private function load() : void{
        if(!is_file($this->path)){ $this->save(); return; }
        $decoded = json_decode((string)file_get_contents($this->path), true);
        if(!is_array($decoded) || ($decoded["version"] ?? null) !== 1 || !is_array($decoded["claimed"] ?? null)){
            @copy($this->path, $this->path . ".corrupt-" . time() . ".bak");
            $this->claimed = [];
            $this->save();
            return;
        }
        $this->claimed = $decoded["claimed"];
    }

    private function save() : void{
        $json = json_encode(["version" => 1, "claimed" => $this->claimed], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if(!JsonFileStore::write($this->path, $json)){ throw new \RuntimeException("Unable to persist vote fund claims."); }
    }

    public function hasClaimedFund(string $uuid) : bool{ return isset($this->claimed[$uuid]); }

    /** Record a Startup Fund claim. False when already claimed. */
    public function claimFund(string $uuid, ?int $now = null) : bool{
        if($uuid === "" || isset($this->claimed[$uuid])){ return false; }
        $this->claimed[$uuid] = $now ?? time();
        $this->save();
        return true;
    }
}
