<?php

namespace App\Agents\Tools;

use InvalidArgumentException;

class ToolRegistry
{
    /** @var array<string, AgentTool> */
    private array $tools = [];

    /**
     * @param  array<int, AgentTool>  $tools
     */
    public function __construct(array $tools = [])
    {
        foreach ($tools as $tool) {
            $this->register($tool);
        }
    }

    public function register(AgentTool $tool): void
    {
        $this->tools[$tool->name()] = $tool;
    }

    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    public function get(string $name): AgentTool
    {
        if (! isset($this->tools[$name])) {
            throw new InvalidArgumentException("Tool agen tidak dikenal: '{$name}'.");
        }

        return $this->tools[$name];
    }

    /**
     * @return array<string, AgentTool>
     */
    public function all(): array
    {
        return $this->tools;
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->tools);
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(string $name, array $args): array
    {
        return $this->get($name)->handle($args);
    }
}
