<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class EMIService
{
    public function process(): array
    {
        // Advisory lock serializes publishers on this MySQL server.
        if ((int) DB::selectOne("SELECT GET_LOCK('emi_schedule_publish', 5) AS acquired", [], false)->acquired !== 1) {
            throw new RuntimeException('Another EMI publication is in progress');
        }

        try {
            $loans = DB::table('loan_details')->orderBy('clientid')->get();
            if ($loans->isEmpty()) {
                return ['months' => [], 'data' => collect()];
            }
            $start = CarbonImmutable::parse($loans->min('first_payment_date'))->startOfMonth();
            $end = CarbonImmutable::parse($loans->max('last_payment_date'))->startOfMonth();
            if ($end->lt($start) || $start->diffInMonths($end) >= 600) {
                throw new InvalidArgumentException('Invalid or oversized payment schedule');
            }

            $months = [];
            for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addMonth()) {
                $months[] = $cursor->format('Y_M');
            }
            $rows = [];
            foreach ($loans as $loan) {
                $first = CarbonImmutable::parse($loan->first_payment_date)->startOfMonth();
                $last = CarbonImmutable::parse($loan->last_payment_date)->startOfMonth();
                $period = [];
                for ($cursor = $first; $cursor->lte($last); $cursor = $cursor->addMonth()) {
                    $period[] = $cursor->format('Y_M');
                }
                if (count($period) !== (int) $loan->num_of_payment || !$period) {
                    throw new InvalidArgumentException('Payment count disagrees with schedule');
                }
                $installments = array_combine($period, InstallmentCalculator::distribute((string)$loan->loan_amount, count($period)));
                $row = ['clientid' => $loan->clientid];
                foreach ($months as $month) {
                    $row[$month] = $installments[$month] ?? '0.00';
                }
                $rows[] = $row;
            }

            // Build a new schedule without altering the currently published table.
            DB::statement('DROP TABLE IF EXISTS emi_details_stage');
            $columns = ['`clientid` INT NOT NULL'];
            foreach ($months as $month) {
                $columns[] = "`$month` DECIMAL(14,2) NOT NULL DEFAULT 0.00";
            }
            $columns[] = 'PRIMARY KEY (`clientid`)';
            DB::statement('CREATE TABLE emi_details_stage (' . implode(',', $columns) . ') ENGINE=InnoDB');
            DB::transaction(function () use ($rows): void {
                foreach ($rows as $row) {
                    DB::table('emi_details_stage')->insert($row);
                }
            });
            if (Schema::hasTable('emi_details')) {
                DB::statement('DROP TABLE IF EXISTS emi_details_previous');
                DB::statement('RENAME TABLE emi_details TO emi_details_previous, emi_details_stage TO emi_details');
            } else {
                DB::statement('RENAME TABLE emi_details_stage TO emi_details');
            }

            return ['months' => $months, 'data' => DB::table('emi_details')->orderBy('clientid')->get()];
        } finally {
            DB::selectOne("SELECT RELEASE_LOCK('emi_schedule_publish')", [], false);
        }
    }
}
