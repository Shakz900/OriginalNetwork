<?php
declare(strict_types=1);
namespace Network\Core\UI;
use Closure;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;
final class MenuForm implements Form{
    /**
     * @param array<int, string|array{0:string, 1:string}> $buttons each button
     *        is either plain text, or [text, vanilla texture path] to show a
     *        Bedrock form button icon (e.g. "textures/items/diamond_sword").
     *        Icons are cosmetic only: a missing texture path is ignored by
     *        the client and the button still works.
     */
    public function __construct(private string $title, private string $content, private array $buttons, private Closure $onSelect){}
    public function jsonSerialize() : array{
        return ["type" => "form", "title" => $this->title, "content" => $this->content, "buttons" => array_map(static function(string|array $button) : array {
            if(is_array($button)){
                return ["text" => $button[0], "image" => ["type" => "path", "data" => $button[1]]];
            }
            return ["text" => $button];
        }, $this->buttons)];
    }
    public function handleResponse(Player $player, $data) : void{
        if($data === null){ return; }
        if(!is_int($data) || !array_key_exists($data, $this->buttons)){ throw new FormValidationException("Invalid menu selection"); }
        ($this->onSelect)($player, $data);
    }
}
