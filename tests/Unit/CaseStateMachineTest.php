<?php

namespace Tests\Unit;

use App\Exceptions\InvalidTransitionException;
use App\Models\DisputeCase;
use App\Services\CaseStateMachine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CaseStateMachineTest extends TestCase
{
    /**
     * Table-driven seluruh pasangan (status asal x status tujuan) = 7 x 7 = 49 kombinasi.
     *
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function transitionMatrixProvider(): array
    {
        $allStatuses = array_keys(CaseStateMachine::TRANSITIONS);
        $cases = [];

        foreach ($allStatuses as $from) {
            $allowed = CaseStateMachine::TRANSITIONS[$from];
            foreach ($allStatuses as $to) {
                $expected = in_array($to, $allowed, true);
                $cases["{$from}_to_{$to}"] = [$from, $to, $expected];
            }
        }

        return $cases;
    }

    #[DataProvider('transitionMatrixProvider')]
    public function test_transition_matrix_matches_official_map(string $from, string $to, bool $expected): void
    {
        $machine = new CaseStateMachine;

        $this->assertSame($expected, $machine->canTransition($from, $to));

        $case = new DisputeCase(['status' => $from]);

        if ($expected) {
            $machine->assertTransition($case, $to);
            $this->assertTrue(true);
        } else {
            try {
                $machine->assertTransition($case, $to);
                $this->fail("Transisi ilegal '{$from}' -> '{$to}' seharusnya melempar InvalidTransitionException.");
            } catch (InvalidTransitionException $e) {
                $this->assertSame(422, $e->getCode());
                $this->assertSame($from, $e->from);
                $this->assertSame($to, $e->to);
            }
        }
    }

    public function test_escalation_and_terminal_states_and_labels(): void
    {
        $machine = new CaseStateMachine;

        $this->assertSame(['drafting', 'sent', 'won', 'lost'], $machine->allowedFrom('escalate_ready'));
        $this->assertSame([], $machine->allowedFrom('won'));
        $this->assertSame([], $machine->allowedFrom('lost'));
        $this->assertFalse($machine->canTransition('need_evidence', 'sent'));
        $this->assertFalse($machine->canTransition('need_evidence', 'approval'));
        $this->assertFalse($machine->canTransition('unknown_status', 'sent'));
        $this->assertSame('Menunggu Persetujuan', CaseStateMachine::label('approval'));
        $this->assertSame('Siap Eskalasi', CaseStateMachine::label('escalate_ready'));
    }
}
