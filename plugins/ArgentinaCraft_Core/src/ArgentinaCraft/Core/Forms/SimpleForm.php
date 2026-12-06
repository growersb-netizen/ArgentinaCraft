<?php

declare(strict_types=1);

namespace ArgentinaCraft\Core\Forms;

use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

/** Menú de botones (formulario nativo de Bedrock). Sin librerías externas. */
final class SimpleForm implements Form {

    /**
     * @param list<string> $buttons
     * @param \Closure(Player,int):void $onSelect
     */
    public function __construct(
        private string $title,
        private string $content,
        private array $buttons,
        private \Closure $onSelect,
    ) {}

    public function jsonSerialize(): array {
        return [
            "type" => "form",
            "title" => $this->title,
            "content" => $this->content,
            "buttons" => array_map(fn(string $t): array => ["text" => $t], $this->buttons),
        ];
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            return; // cerró el menú
        }
        if (!is_int($data) || $data < 0 || $data >= count($this->buttons)) {
            throw new FormValidationException("Opción inválida");
        }
        ($this->onSelect)($player, $data);
    }
}
