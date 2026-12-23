<?php

namespace App\Agents\Tools;

interface AgentTool
{
    public function name(): string;

    public function description(): string;

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handle(array $args): array;
}
