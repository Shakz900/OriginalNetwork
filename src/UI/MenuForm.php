<?php
declare(strict_types=1);
namespace Network\Core\UI;
use Closure;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;
final class MenuForm implements Form{
    public function __construct(private string $title, private string $content, private array $buttons, private Closure $onSelect){}
    public function jsonSerialize() : array{
        return ["type" => "form", "title" => $this->title, "content" => $this->content, "buttons" => array_map(static fn(string $button) : array => ["text" => $button], $this->buttons)];
    }
    public function handleResponse(Player $player, $data) : void{
        if($data === null){ return; }
        if(!is_int($data) || !array_key_exists($data, $this->buttons)){ throw new FormValidationException("Invalid menu selection"); }
        ($this->onSelect)($player, $data);
    }
}
