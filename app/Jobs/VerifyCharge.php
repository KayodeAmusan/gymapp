<?php

namespace App\Jobs;

use App\Billing\Settlement;
use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class VerifyCharge implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public $tries = 4;

    public $uniqueFor = 1200;

    public $backoff = [30, 120, 600];

    public function __construct(public int $id) {}

    public function uniqueId(): string
    {
        return (string) $this->id;
    }

    public function handle(Settlement $service): void
    {
        $p = Payment::find($this->id);
        if ($p) {
            $service->verify($p);
        }
    }
}
