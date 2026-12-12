<?php
declare(strict_types=1);
namespace Network\Core\UI;
use Closure;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

/**
 * A one-field text-input form (PMMP 5 ships only the Form interface —
 * see MenuForm for the button form). The callback receives the typed
 * text, or null when the player closes the form without submitting.
 */
final class TextInputForm implements Form{
    /** @param Closure(Player, ?string): void $onSubmit */
    public function __construct(private string $title, private string $content, private string $placeholder, private Closure $onSubmit){}
    public function jsonSerialize() : array{
        return ["type" => "custom_form", "title" => $this->title, "content" => [
            ["type" => "label", "text" => $this->content],
            ["type" => "input", "text" => "", "placeholder" => $this->placeholder, "default" => ""],
        ]];
    }
    public function handleResponse(Player $player, $data) : void{
        if($data === null){ ($this->onSubmit)($player, null); return; }
        if(!is_array($data) || !array_key_exists(1, $data) || !is_string($data[1])){ throw new FormValidationException("Invalid text input response"); }
        ($this->onSubmit)($player, $data[1]);
    }
}
